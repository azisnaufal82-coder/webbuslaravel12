<?php

namespace App\Http\Controllers;

use App\Models\Route as BusRoute;
use App\Models\Schedule;
use App\Services\Pemesanan;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'origin' => ['nullable', 'string', 'max:100'],
            'destination' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date'],
        ]);

        $schedules = Schedule::query()
            ->with(['bus', 'route'])
            ->denganKursiTerpakai()
            ->akanDatang()
            ->whereHas('route', function ($q) use ($data) {
                $q->aktif();
                if (! empty($data['origin'])) {
                    $q->where('origin', 'like', '%' . $data['origin'] . '%');
                }
                if (! empty($data['destination'])) {
                    $q->where('destination', 'like', '%' . $data['destination'] . '%');
                }
            })
            ->when(! empty($data['date']), fn ($q) => $q->whereDate('departure_time', $data['date']))
            ->orderBy('departure_time')
            ->paginate(10)
            ->withQueryString();

        // Saran kota untuk isian asal/tujuan.
        $kota = BusRoute::aktif()->get(['origin', 'destination'])
            ->flatMap(fn ($r) => [$r->origin, $r->destination])
            ->unique()->sort()->values();

        return view('schedules.index', compact('schedules', 'kota'));
    }

    public function show(Schedule $schedule)
    {
        $schedule->load(['bus', 'route']);
        abort_unless(optional($schedule->route)->is_active, 404);

        Pemesanan::lepasKedaluwarsa($schedule->id);

        return view('schedules.show', [
            'schedule' => $schedule,
            'terisi' => $schedule->kursiTerisi(),
            'tersisa' => $schedule->kursiTersisa(),
            'bisaDipesan' => $schedule->departure_time->isFuture(),
        ]);
    }
}
