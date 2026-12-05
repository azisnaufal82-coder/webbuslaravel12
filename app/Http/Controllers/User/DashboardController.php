<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $recentBookings = $user->bookings()
            ->with(['schedule.bus', 'schedule.route', 'seats'])
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'total' => $user->bookings()->count(),
            'menunggu' => $user->bookings()->where('status', Booking::PENDING)->count(),
            'lunas' => $user->bookings()->where('status', Booking::CONFIRMED)->count(),
            'pengeluaran' => $user->bookings()->where('status', Booking::CONFIRMED)->sum('total_price'),
        ];

        $perjalananBerikut = $user->bookings()
            ->where('status', Booking::CONFIRMED)
            ->whereHas('schedule', fn ($q) => $q->akanDatang())
            ->with(['schedule.bus', 'schedule.route', 'seats'])
            ->get()
            ->sortBy(fn ($b) => $b->schedule->departure_time)
            ->first();

        return view('user.dashboard', compact('recentBookings', 'stats', 'perjalananBerikut'));
    }
}
