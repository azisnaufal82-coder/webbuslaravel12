<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BookingSeat;
use App\Models\Route as BusRoute;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $origin = $request->query('origin', '');
        $destination = $request->query('destination', '');
        $date = $request->query('date', '');

        $schedules = Schedule::query()
            ->with(['bus', 'route'])
            ->denganKursiTerpakai()
            ->when($origin || $destination, function ($query) use ($origin, $destination) {
                $query->whereHas('route', function ($q) use ($origin, $destination) {
                    if ($origin) {
                        $q->where('origin', 'like', "%{$origin}%");
                    }
                    if ($destination) {
                        $q->where('destination', 'like', "%{$destination}%");
                    }
                });
            })
            ->when($date, fn ($q) => $q->whereDate('departure_time', Carbon::parse($date)->toDateString()))
            ->orderByDesc('departure_time')
            ->paginate(10)
            ->withQueryString();

        $buses = Bus::orderBy('name')->get(['id', 'name', 'plate_number', 'capacity']);
        $routes = BusRoute::orderBy('origin')->orderBy('destination')->get(['id', 'origin', 'destination', 'is_active']);

        return view('admin.schedules.index', compact('schedules', 'buses', 'routes', 'origin', 'destination', 'date'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        if ($pesan = $this->bentrokBus($data)) {
            return back()->withInput()->with('error', $pesan);
        }

        Schedule::create($data);

        return back()->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function update(Request $request, Schedule $schedule)
    {
        $data = $this->validasi($request, $schedule);

        if ($pesan = $this->bentrokBus($data, $schedule)) {
            return back()->withInput()->with('error', $pesan);
        }

        $kursiTertinggi = (int) BookingSeat::where('schedule_id', $schedule->id)->max('seat_number');
        $kapasitasBaru = (int) Bus::whereKey($data['bus_id'])->value('capacity');
        if ($kursiTertinggi > $kapasitasBaru) {
            return back()->with('error', "Bus pengganti hanya {$kapasitasBaru} kursi, padahal kursi nomor {$kursiTertinggi} sudah dipesan.");
        }

        $schedule->update($data);

        return back()->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Schedule $schedule)
    {
        $aktif = $schedule->bookings()->memegangKursi()->count();
        if ($aktif > 0) {
            return back()->with('error', "Jadwal tidak bisa dihapus: masih ada {$aktif} pemesanan aktif. Batalkan pemesanannya dulu.");
        }

        $schedule->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    private function validasi(Request $request, ?Schedule $schedule = null): array
    {
        $aturanBerangkat = ['required', 'date'];
        if (! $schedule) {
            $aturanBerangkat[] = 'after:now';
        }

        $data = $request->validate([
            'bus_id' => ['required', 'exists:buses,id'],
            'route_id' => ['required', 'exists:routes,id'],
            'departure_time' => $aturanBerangkat,
            'arrival_time' => ['required', 'date', 'after:departure_time'],
            'price' => ['required', 'numeric', 'min:1000', 'max:10000000'],
        ], [
            'departure_time.after' => 'Waktu berangkat harus di masa depan.',
            'arrival_time.after' => 'Waktu tiba harus setelah waktu berangkat.',
        ]);

        $data['departure_time'] = Carbon::parse($data['departure_time']);
        $data['arrival_time'] = Carbon::parse($data['arrival_time']);

        return $data;
    }

    /** Satu bus tidak boleh punya dua jadwal yang waktunya tumpang tindih. */
    private function bentrokBus(array $data, ?Schedule $kecuali = null): ?string
    {
        $bentrok = Schedule::with('route')
            ->where('bus_id', $data['bus_id'])
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali->id))
            ->where('departure_time', '<', $data['arrival_time'])
            ->where('arrival_time', '>', $data['departure_time'])
            ->first();

        return $bentrok
            ? 'Bus ini sudah dijadwalkan ' . $bentrok->route?->nama() . ' pada ' . $bentrok->departure_time->format('d M Y H:i') . '–' . $bentrok->arrival_time->format('H:i') . '.'
            : null;
    }
}
