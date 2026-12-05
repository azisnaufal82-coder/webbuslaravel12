<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Bus;
use App\Models\Route as BusRoute;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\BuktiTransferMasuk;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\StatusPemesanan;
use App\Services\Pemesanan;
use App\Services\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private Schedule $jadwal;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $bus = Bus::create(['name' => 'Scania', 'bus_class' => 'Eksekutif', 'capacity' => 8, 'plate_number' => 'B 1 XY']);
        $rute = BusRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung']);
        $this->jadwal = Schedule::create(['bus_id' => $bus->id, 'route_id' => $rute->id, 'departure_time' => now()->addDay(), 'arrival_time' => now()->addDay()->addHours(3), 'price' => 100000]);
        $this->user = User::factory()->create(['phone' => '081111111111']);
    }

    private function pesan(array $kursi = [1]): Booking
    {
        $this->actingAs($this->user)->post(route('user.bookings.store'), [
            'schedule_id' => $this->jadwal->id, 'seats' => $kursi, 'passenger_name' => 'Budi', 'passenger_phone' => '0812-3456-7890',
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->first();
    }

    public function test_kabar_dikirim_di_setiap_perubahan_status(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $b = $this->pesan();
        Notification::assertSentTo($this->user, StatusPemesanan::class, fn ($n, $saluran) => $n->jenis === 'dibuat' && in_array('mail', $saluran) && in_array(WhatsAppChannel::class, $saluran));

        Storage::fake('local');
        $this->post(route('user.bookings.proof', $b), ['payment_proof' => UploadedFile::fake()->image('b.jpg')]);
        Notification::assertSentTo($admin, BuktiTransferMasuk::class);

        $this->actingAs($admin)->patch(route('admin.bookings.update', $b), ['status' => 'confirmed']);
        Notification::assertSentTo($this->user, StatusPemesanan::class, fn ($n) => $n->jenis === 'lunas');

        $b2 = $this->pesan([2]);
        $this->post(route('user.bookings.cancel', $b2));
        Notification::assertSentTo($this->user, StatusPemesanan::class, fn ($n) => $n->jenis === 'dibatalkan' && $n->booking->is($b2));
    }

    public function test_kedaluwarsa_dikabari_sekali_saja(): void
    {
        Notification::fake();
        $b = $this->pesan();
        $this->travel(Booking::BATAS_BAYAR_MENIT + 1)->minutes();

        $this->assertSame(1, Pemesanan::lepasKedaluwarsa());
        $this->assertSame(0, Pemesanan::lepasKedaluwarsa());
        Notification::assertSentToTimes($this->user, StatusPemesanan::class, 2); // dibuat + kedaluwarsa
        Notification::assertSentTo($this->user, StatusPemesanan::class, fn ($n) => $n->jenis === 'kedaluwarsa' && $n->booking->is($b));
    }

    public function test_isi_email_dan_wa_lengkap(): void
    {
        $b = $this->pesan([3, 1]);
        $b->load(['schedule.bus', 'schedule.route', 'seats']);
        $n = new StatusPemesanan($b, StatusPemesanan::DIBUAT);

        $mail = $n->toMail($this->user);
        $teks = implode("\n", $mail->introLines);
        $this->assertStringContainsString($b->booking_code, $mail->subject);
        foreach ([$b->booking_code, 'Jakarta → Bandung', 'Kursi: 1, 3', 'Rp 200.000', config('busticket.bank.nomor')] as $harus) {
            $this->assertStringContainsString($harus, $teks);
        }
        $this->assertSame(route('user.bookings.show', $b), $mail->actionUrl);

        $wa = $n->toWhatsApp($this->user);
        $this->assertStringContainsString($b->booking_code, $wa);
        $this->assertStringContainsString('Kursi: 1, 3', $wa);
        $this->assertSame('081234567890', $n->nomorWhatsApp($this->user)); // disimpan rapi tanpa tanda hubung
    }

    public function test_normalisasi_nomor_wa(): void
    {
        $this->assertSame('6281234567890', WhatsApp::normalisasi('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsApp::normalisasi('+62 812 3456 7890'));
        $this->assertSame('6281234567890', WhatsApp::normalisasi('6281234567890'));
        $this->assertNull(WhatsApp::normalisasi('12345'));
        $this->assertNull(WhatsApp::normalisasi(null));
    }

    public function test_fonnte_dikirim_dengan_token_dan_nomor_benar(): void
    {
        config(['busticket.wa.driver' => 'fonnte', 'busticket.wa.token' => 'token-uji']);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);

        $this->assertTrue(app(WhatsApp::class)->kirim('0812-3456-7890', 'halo'));
        Http::assertSent(fn ($r) => $r->url() === 'https://api.fonnte.com/send'
            && $r->hasHeader('Authorization', 'token-uji') && $r['target'] === '6281234567890' && $r['message'] === 'halo');
    }

    public function test_wa_gagal_tidak_membuat_pemesanan_gagal(): void
    {
        config(['busticket.wa.driver' => 'fonnte', 'busticket.wa.token' => 'token-uji']);
        Http::fake(['api.fonnte.com/*' => Http::response('server down', 500)]);

        $b = $this->pesan();
        $this->assertSame('pending', $b->status);
        $this->assertSame(1, Booking::count());
    }

    public function test_wa_off_tidak_mengirim(): void
    {
        config(['busticket.wa.driver' => 'off']);
        Http::fake();
        $this->assertFalse(app(WhatsApp::class)->kirim('081234567890', 'halo'));
        Http::assertNothingSent();
    }

    public function test_tanpa_cron_kursi_kedaluwarsa_dilepas_oleh_kunjungan_web(): void
    {
        Notification::fake();
        $b = $this->pesan();
        $this->travel(Booking::BATAS_BAYAR_MENIT + 1)->minutes();
        Cache::flush();

        // Kunjungan halaman apa pun (bukan halaman jadwal itu) memicu bersih-bersih sesudah respons.
        $this->get(route('user.dashboard'))->assertOk();
        $this->app->terminate();
        $this->assertSame('cancelled', $b->fresh()->status);
    }
}
