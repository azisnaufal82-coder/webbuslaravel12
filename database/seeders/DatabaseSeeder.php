<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Bus;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = new User();
        $admin->forceFill([
            'name' => 'Admin',
            'email' => 'admin@busticket.test',
            'phone' => '081200000000',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ])->save();

        $users = User::factory(5)->create();

        $buses = collect([
            ['name' => 'Scania Jetbus 3+', 'bus_class' => 'Eksekutif', 'capacity' => 40, 'plate_number' => 'B 1234 XYZ', 'facilities' => 'AC, Toilet, TV, Snack, WiFi, Charger, Bantal, Selimut'],
            ['name' => 'Mercedes-Benz OH 1626', 'bus_class' => 'Patas AC', 'capacity' => 32, 'plate_number' => 'B 5678 ABC', 'facilities' => 'AC, Toilet, TV, Charger'],
            ['name' => 'Hino RN 285', 'bus_class' => 'Ekonomi', 'capacity' => 44, 'plate_number' => 'B 9012 DEF', 'facilities' => 'AC, Charger'],
            ['name' => 'Volvo 9400', 'bus_class' => 'Super Eksekutif', 'capacity' => 24, 'plate_number' => 'B 3456 GHI', 'facilities' => 'AC, Toilet, TV, Snack, WiFi, Charger, Bantal, Selimut, Makan'],
        ])->map(fn ($b) => Bus::create($b));

        $routes = collect([
            ['origin' => 'Jakarta', 'destination' => 'Bandung', 'distance_km' => 150, 'jam' => 3],
            ['origin' => 'Jakarta', 'destination' => 'Surabaya', 'distance_km' => 780, 'jam' => 12],
            ['origin' => 'Bandung', 'destination' => 'Yogyakarta', 'distance_km' => 450, 'jam' => 8],
            ['origin' => 'Surabaya', 'destination' => 'Malang', 'distance_km' => 90, 'jam' => 2],
            ['origin' => 'Jakarta', 'destination' => 'Semarang', 'distance_km' => 430, 'jam' => 7],
            ['origin' => 'Depok', 'destination' => 'Bandung', 'distance_km' => 140, 'jam' => 3],
        ])->map(fn ($r) => tap(Route::create(collect($r)->except('jam')->all()), fn ($m) => $m->jam = $r['jam']));

        // Jadwal 14 hari ke depan, tiap bus jalan bergantian tanpa bentrok waktu.
        $jadwal = collect();
        foreach ($buses as $i => $bus) {
            $mulai = now()->addDay()->startOfDay()->addHours(6 + $i);
            for ($k = 0; $k < 6; $k++) {
                $rute = $routes[($i + $k) % $routes->count()];
                $berangkat = $mulai->copy()->addDays($k * 2);
                $jadwal->push(Schedule::create([
                    'bus_id' => $bus->id,
                    'route_id' => $rute->id,
                    'departure_time' => $berangkat,
                    'arrival_time' => $berangkat->copy()->addHours($rute->jam),
                    'price' => max(50000, round($rute->distance_km * 350 / 5000) * 5000),
                ]));
            }
        }

        // Contoh pemesanan (lunas & menunggu bayar) dengan nomor kursi yang konsisten.
        foreach ($jadwal->take(10) as $n => $s) {
            $user = $users[$n % $users->count()];
            $kursi = [1 + ($n % 5) * 2, 2 + ($n % 5) * 2];
            $lunas = $n % 3 !== 0;
            $b = Booking::create([
                'user_id' => $user->id,
                'schedule_id' => $s->id,
                'num_of_seats' => count($kursi),
                'passenger_name' => $user->name,
                'passenger_phone' => '0812' . str_pad((string) (1000000 + $n), 8, '0', STR_PAD_LEFT),
                'total_price' => $s->price * count($kursi),
                'status' => $lunas ? Booking::CONFIRMED : Booking::PENDING,
                'expires_at' => $lunas ? null : now()->addMinutes(Booking::BATAS_BAYAR_MENIT),
                'payment_method' => $lunas ? 'transfer' : null,
                'paid_at' => $lunas ? now() : null,
            ]);
            foreach ($kursi as $no) {
                BookingSeat::create(['booking_id' => $b->id, 'schedule_id' => $s->id, 'seat_number' => $no]);
            }
        }
    }
}
