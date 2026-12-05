<?php

namespace App\Http\Controllers;

use App\Models\Route as BusRoute;
use App\Models\Schedule;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $popularSchedules = Schedule::query()
            ->with(['bus', 'route'])
            ->denganKursiTerpakai()
            ->akanDatang()
            ->whereHas('route', fn ($q) => $q->aktif())
            ->orderBy('departure_time')
            ->take(6)
            ->get();

        $kota = BusRoute::aktif()->get(['origin', 'destination'])
            ->flatMap(fn ($r) => [$r->origin, $r->destination])
            ->unique()->sort()->values();

        return view('home', compact('popularSchedules', 'kota'));
    }
}
