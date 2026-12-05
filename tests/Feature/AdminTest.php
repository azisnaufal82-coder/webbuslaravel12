<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Bus;
use App\Models\Route as BusRoute;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Bus $bus;
    private BusRoute $rute;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $this->bus = Bus::create(['name' => 'Scania', 'bus_class' => 'Eksekutif', 'capacity' => 40, 'plate_number' => 'B 1 XY']);
        $this->rute = BusRoute::create(['origin' => 'Jakarta', 'destination' => 'Bandung']);
    }

    private function jadwal($berangkat = null): Schedule
    {
        $berangkat ??= now()->addDay()->setTime(8, 0);

        return Schedule::create(['bus_id' => $this->bus->id, 'route_id' => $this->rute->id, 'departure_time' => $berangkat, 'arrival_time' => $berangkat->copy()->addHours(3), 'price' => 100000]);
    }

    public function test_semua_halaman_admin_terbuka(): void
    {
        $this->jadwal();
        $this->actingAs($this->admin);
        foreach (['admin.dashboard', 'admin.buses.index', 'admin.buses.create', 'admin.routes.index', 'admin.schedules.index', 'admin.bookings.index', 'admin.users.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('admin.buses.edit', $this->bus))->assertOk()->assertSee('B 1 XY');
    }

    public function test_user_biasa_dan_tamu_tidak_bisa_masuk_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('admin.buses.store'), [])->assertForbidden();
    }

    public function test_pendaftar_tidak_bisa_menjadikan_dirinya_admin(): void
    {
        $this->post(route('register'), [
            'name' => 'Penyusup', 'email' => 'p@x.com', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin',
        ])->assertRedirect(route('user.dashboard'));
        $this->assertSame('user', User::where('email', 'p@x.com')->first()->role);
    }

    public function test_bus_tidak_bisa_dihapus_jika_masih_punya_jadwal(): void
    {
        $this->jadwal();
        $this->actingAs($this->admin)->delete(route('admin.buses.destroy', $this->bus))->assertSessionHas('error');
        $this->assertModelExists($this->bus);

        $kosong = Bus::create(['name' => 'Hino', 'bus_class' => 'Ekonomi', 'capacity' => 30, 'plate_number' => 'B 9']);
        $this->actingAs($this->admin)->delete(route('admin.buses.destroy', $kosong))->assertSessionHas('success');
        $this->assertModelMissing($kosong);
    }

    public function test_tambah_dan_edit_bus(): void
    {
        $this->actingAs($this->admin)->post(route('admin.buses.store'), ['name' => 'Hino', 'bus_class' => 'Ekonomi', 'capacity' => 30, 'plate_number' => 'b  2  yz', 'facilities' => 'AC ,  Toilet,,'])
            ->assertRedirect(route('admin.buses.index'));
        $b = Bus::where('name', 'Hino')->first();
        $this->assertSame('B 2 YZ', $b->plate_number);
        $this->assertSame('AC, Toilet', $b->facilities);

        $this->actingAs($this->admin)->post(route('admin.buses.store'), ['name' => 'Dobel', 'bus_class' => 'E', 'capacity' => 30, 'plate_number' => 'B 2 YZ'])->assertSessionHasErrors('plate_number');
        $this->actingAs($this->admin)->put(route('admin.buses.update', $b), ['name' => 'Hino RN', 'bus_class' => 'Ekonomi', 'capacity' => 32, 'plate_number' => 'B 2 YZ'])->assertSessionHasNoErrors();
        $this->assertSame(32, $b->fresh()->capacity);
    }

    public function test_kapasitas_bus_tidak_bisa_dikecilkan_di_bawah_kursi_terpesan(): void
    {
        $s = $this->jadwal();
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('user.bookings.store'), ['schedule_id' => $s->id, 'seats' => [30], 'passenger_name' => 'A', 'passenger_phone' => '081234567890']);
        $this->actingAs($this->admin)->put(route('admin.buses.update', $this->bus), ['name' => 'Scania', 'bus_class' => 'Eksekutif', 'capacity' => 20, 'plate_number' => 'B 1 XY'])->assertSessionHasErrors('capacity');
        $this->assertSame(40, $this->bus->fresh()->capacity);
    }

    public function test_kelola_rute(): void
    {
        $this->actingAs($this->admin)->post(route('admin.routes.store'), ['origin' => 'Depok', 'destination' => 'Bogor', 'distance_km' => 40, 'is_active' => 1])->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.routes.store'), ['origin' => 'Depok', 'destination' => 'Bogor'])->assertSessionHasErrors('destination');
        $this->actingAs($this->admin)->post(route('admin.routes.store'), ['origin' => 'Depok', 'destination' => 'Depok'])->assertSessionHasErrors('destination');

        $r = BusRoute::where('origin', 'Depok')->first();
        $this->actingAs($this->admin)->put(route('admin.routes.update', $r), ['origin' => 'Depok', 'destination' => 'Bogor'])->assertSessionHas('success');
        $this->assertFalse($r->fresh()->is_active); // checkbox tidak dicentang = nonaktif

        $this->jadwal();
        $this->actingAs($this->admin)->delete(route('admin.routes.destroy', $this->rute))->assertSessionHas('error');
        $this->actingAs($this->admin)->delete(route('admin.routes.destroy', $r))->assertSessionHas('success');
    }

    public function test_tambah_jadwal_dan_tolak_bentrok_bus(): void
    {
        $data = fn ($jam) => [
            'bus_id' => $this->bus->id, 'route_id' => $this->rute->id,
            'departure_time' => now()->addDays(2)->setTime($jam, 0)->format('Y-m-d\TH:i'),
            'arrival_time' => now()->addDays(2)->setTime($jam + 3, 0)->format('Y-m-d\TH:i'), 'price' => 120000,
        ];
        $this->actingAs($this->admin)->post(route('admin.schedules.store'), $data(8))->assertSessionHas('success');
        $this->actingAs($this->admin)->post(route('admin.schedules.store'), $data(10))->assertSessionHas('error');   // bus sama, jam tumpang tindih
        $this->actingAs($this->admin)->post(route('admin.schedules.store'), $data(12))->assertSessionHas('success'); // sesudah tiba = boleh
        $this->assertSame(2, Schedule::count());

        $lalu = $data(8);
        $lalu['departure_time'] = now()->subDay()->format('Y-m-d\TH:i');
        $this->actingAs($this->admin)->post(route('admin.schedules.store'), $lalu)->assertSessionHasErrors('departure_time');

        $terbalik = $data(15);
        $terbalik['arrival_time'] = now()->addDays(2)->setTime(14, 0)->format('Y-m-d\TH:i');
        $this->actingAs($this->admin)->post(route('admin.schedules.store'), $terbalik)->assertSessionHasErrors('arrival_time');
    }

    public function test_jadwal_dengan_pemesanan_aktif_tidak_bisa_dihapus(): void
    {
        $s = $this->jadwal();
        $this->actingAs(User::factory()->create())->post(route('user.bookings.store'), ['schedule_id' => $s->id, 'seats' => [1], 'passenger_name' => 'A', 'passenger_phone' => '081234567890']);
        $this->actingAs($this->admin)->delete(route('admin.schedules.destroy', $s))->assertSessionHas('error');
        $this->assertModelExists($s);
    }

    public function test_admin_melihat_bukti_transfer_tapi_user_lain_tidak(): void
    {
        Storage::fake('local');
        $s = $this->jadwal();
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('user.bookings.store'), ['schedule_id' => $s->id, 'seats' => [1], 'passenger_name' => 'A', 'passenger_phone' => '081234567890']);
        $b = Booking::first();
        $this->actingAs($u)->post(route('user.bookings.proof', $b), ['payment_proof' => UploadedFile::fake()->image('bukti.png')]);

        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['status' => 'verifikasi']))->assertOk()->assertSee($b->booking_code);
        $this->actingAs($this->admin)->get(route('admin.bookings.show', $b))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.bookings.proof', $b))->assertOk();
        $this->actingAs($u)->get(route('admin.bookings.proof', $b))->assertForbidden();
        $this->assertStringStartsNotWith('public', $b->fresh()->payment_proof);
    }

    public function test_kelola_user(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), ['name' => 'Dodi', 'email' => 'd@x.com', 'password' => 'rahasia123', 'role' => 'admin'])->assertSessionHas('success');
        $this->assertSame('admin', User::where('email', 'd@x.com')->value('role'));

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), ['name' => 'A', 'email' => $this->admin->email, 'role' => 'user'])->assertSessionHas('error');
        $this->assertSame('admin', $this->admin->fresh()->role);

        $s = $this->jadwal();
        $pembeli = User::factory()->create();
        $this->actingAs($pembeli)->post(route('user.bookings.store'), ['schedule_id' => $s->id, 'seats' => [1], 'passenger_name' => 'A', 'passenger_phone' => '081234567890']);
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $pembeli))->assertSessionHas('error');
        $this->assertModelExists($pembeli);
    }
}
