<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Bus;
use App\Models\Route as BusRoute;
use App\Models\Schedule;
use App\Models\User;
use App\Services\Pemesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PemesananTest extends TestCase
{
    use RefreshDatabase;

    private Bus $bus;
    private BusRoute $rute;
    private Schedule $jadwal;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->bus = Bus::create(['name' => 'Scania', 'bus_class' => 'Eksekutif', 'capacity' => 8, 'plate_number' => 'B 1 XY']);
        $this->rute = BusRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150]);
        $this->jadwal = $this->buatJadwal(now()->addDay());
        $this->user = User::factory()->create();
    }

    private function buatJadwal($berangkat, ?Bus $bus = null): Schedule
    {
        return Schedule::create([
            'bus_id' => ($bus ?? $this->bus)->id, 'route_id' => $this->rute->id,
            'departure_time' => $berangkat, 'arrival_time' => $berangkat->copy()->addHours(3), 'price' => 100000,
        ]);
    }

    private function pesan(array $kursi, ?User $u = null, ?Schedule $s = null)
    {
        return $this->actingAs($u ?? $this->user)->post(route('user.bookings.store'), [
            'schedule_id' => ($s ?? $this->jadwal)->id, 'seats' => $kursi,
            'passenger_name' => 'Budi', 'passenger_phone' => '081234567890',
        ]);
    }

    public function test_halaman_publik_terbuka(): void
    {
        $this->get('/')->assertOk()->assertSee('Jakarta');
        $this->get(route('schedules.public'))->assertOk()->assertSee('Scania');
        $this->get(route('schedules.public', ['origin' => 'Jak', 'date' => now()->addDay()->toDateString()]))->assertOk()->assertSee('Scania');
        $this->get(route('schedules.show', $this->jadwal))->assertOk()->assertSee('Pilih kursi');
    }

    public function test_pesan_kursi_berhasil_dengan_kode_dan_total(): void
    {
        $r = $this->pesan([3, 1]);
        $b = Booking::firstOrFail();
        $r->assertRedirect(route('user.bookings.show', $b));
        $this->assertMatchesRegularExpression('/^BT-[A-Z2-9]{6}$/', $b->booking_code);
        $this->assertSame(2, $b->num_of_seats);
        $this->assertEquals(200000, $b->total_price);
        $this->assertSame('pending', $b->status);
        $this->assertTrue($b->expires_at->isFuture());
        $this->assertSame([1, 3], $b->seats->pluck('seat_number')->all());
        $this->get(route('user.bookings.show', $b))->assertOk()->assertSee($b->booking_code)->assertSee('1, 3');
    }

    public function test_kursi_yang_sudah_dipesan_tidak_bisa_dipesan_lagi(): void
    {
        $this->pesan([2]);
        $lain = User::factory()->create();
        $this->pesan([2, 5], $lain)->assertSessionHasErrors('seats');
        $this->assertSame(1, Booking::count());
        $this->assertSame(1, BookingSeat::count());
    }

    public function test_database_menolak_kursi_ganda_walau_pengecekan_aplikasi_terlewat(): void
    {
        $this->pesan([4]);
        $this->expectException(\Illuminate\Database\QueryException::class);
        BookingSeat::create(['booking_id' => Booking::first()->id, 'schedule_id' => $this->jadwal->id, 'seat_number' => 4]);
    }

    public function test_validasi_pemesanan(): void
    {
        $this->pesan([9])->assertSessionHasErrors('seats');               // melebihi kapasitas 8
        $this->pesan([1, 1])->assertSessionHasErrors('seats.0');          // kursi ganda dalam 1 pesanan
        $this->pesan([1, 2, 3, 4, 5, 6, 7])->assertSessionHasErrors('seats'); // lebih dari 6
        $this->pesan([])->assertSessionHasErrors('seats');
        $this->actingAs($this->user)->post(route('user.bookings.store'), [
            'schedule_id' => $this->jadwal->id, 'seats' => [1], 'passenger_name' => 'Budi', 'passenger_phone' => '12345',
        ])->assertSessionHasErrors('passenger_phone');
        $this->assertSame(0, Booking::count());
    }

    public function test_jadwal_yang_sudah_berangkat_atau_rute_nonaktif_tidak_bisa_dipesan(): void
    {
        $lewat = $this->buatJadwal(now()->subHour(), Bus::create(['name' => 'X', 'bus_class' => 'E', 'capacity' => 8, 'plate_number' => 'B 2']));
        $this->pesan([1], null, $lewat)->assertSessionHasErrors('schedule_id');

        $this->rute->update(['is_active' => false]);
        $this->pesan([1])->assertSessionHasErrors('schedule_id');
        $this->get(route('schedules.public'))->assertOk()->assertDontSee('Scania');
        $this->assertSame(0, Booking::count());
    }

    public function test_tamu_dan_admin_tidak_bisa_memesan(): void
    {
        $this->post(route('user.bookings.store'), ['schedule_id' => $this->jadwal->id, 'seats' => [1]])->assertRedirect(route('login'));
        $this->assertSame(0, Booking::count());
    }

    public function test_kursi_dilepas_otomatis_jika_tidak_dibayar(): void
    {
        $this->pesan([1, 2]);
        $b = Booking::first();
        $this->travel(Booking::BATAS_BAYAR_MENIT + 1)->minutes();

        // Kursi kembali kosong untuk orang lain, bahkan sebelum perintah terjadwal berjalan.
        $this->assertSame(8, $this->jadwal->fresh()->kursiTersisa());
        $this->pesan([1], User::factory()->create())->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $b->fresh()->status);
        $this->artisan('pemesanan:lepas-kedaluwarsa')->assertSuccessful();
    }

    public function test_pemesanan_dengan_bukti_transfer_tidak_dilepas_otomatis(): void
    {
        Storage::fake('local');
        $this->pesan([1]);
        $b = Booking::first();
        $this->post(route('user.bookings.proof', $b), ['payment_proof' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHasNoErrors();
        $this->travel(Booking::BATAS_BAYAR_MENIT + 5)->minutes();
        $this->assertSame(0, Pemesanan::lepasKedaluwarsa());
        $this->assertSame('pending', $b->fresh()->status);
    }

    public function test_upload_bukti_hanya_gambar_dan_hanya_pemilik(): void
    {
        Storage::fake('local');
        $this->pesan([1]);
        $b = Booking::first();
        $this->post(route('user.bookings.proof', $b), ['payment_proof' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php')])->assertSessionHasErrors('payment_proof');
        $this->post(route('user.bookings.proof', $b), ['payment_proof' => UploadedFile::fake()->image('besar.jpg')->size(3000)])->assertSessionHasErrors('payment_proof');

        $orangLain = User::factory()->create();
        $this->actingAs($orangLain)->get(route('user.bookings.show', $b))->assertNotFound();
        $this->actingAs($orangLain)->post(route('user.bookings.proof', $b), ['payment_proof' => UploadedFile::fake()->image('b.jpg')])->assertNotFound();
        $this->actingAs($orangLain)->post(route('user.bookings.cancel', $b))->assertNotFound();
    }

    public function test_user_bisa_membatalkan_sebelum_bayar_dan_kursi_kembali(): void
    {
        $this->pesan([5]);
        $b = Booking::first();
        $this->post(route('user.bookings.cancel', $b))->assertRedirect(route('user.bookings'));
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->assertSame(0, BookingSeat::count());
        $this->pesan([5], User::factory()->create())->assertSessionHasNoErrors();
    }

    public function test_admin_konfirmasi_lalu_user_tidak_bisa_membatalkan_sendiri(): void
    {
        $this->pesan([1]);
        $b = Booking::first();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patch(route('admin.bookings.update', $b), ['status' => 'confirmed'])->assertSessionHas('success');
        $this->assertSame('confirmed', $b->fresh()->status);
        $this->assertNotNull($b->fresh()->paid_at);

        $this->actingAs($this->user)->post(route('user.bookings.cancel', $b))->assertSessionHas('error');
        $this->assertSame('confirmed', $b->fresh()->status);
    }

    public function test_admin_tidak_bisa_menghidupkan_lagi_pemesanan_yang_dibatalkan(): void
    {
        $this->pesan([1]);
        $b = Booking::first();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patch(route('admin.bookings.update', $b), ['status' => 'cancelled']);
        $this->actingAs($admin)->patch(route('admin.bookings.update', $b), ['status' => 'confirmed'])->assertSessionHas('error');
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->actingAs($admin)->patch(route('admin.bookings.update', $b), ['status' => 'pending'])->assertSessionHasErrors('status');
    }

    public function test_sisa_kursi_dihitung_dari_pemesanan_aktif(): void
    {
        $this->pesan([1, 2, 3]);
        $this->assertSame(5, $this->jadwal->fresh()->kursiTersisa());
        $daftar = Schedule::denganKursiTerpakai()->find($this->jadwal->id);
        $this->assertSame(5, $daftar->kursiTersisa());
        $this->get(route('schedules.public'))->assertSee('Sisa 5 kursi');
    }
}
