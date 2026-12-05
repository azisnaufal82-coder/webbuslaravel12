<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Bus;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $lunas = Booking::where('status', Booking::CONFIRMED);

        $stats = [
            'users_count' => User::where('role', 'user')->count(),
            'buses_count' => Bus::count(),
            'routes_count' => Route::count(),
            'schedules_count' => Schedule::akanDatang()->count(),
            'bookings_count' => Booking::count(),
            'bookings_today' => Booking::whereDate('created_at', today())->count(),
            'confirmed_count' => (clone $lunas)->count(),
            'pending_count' => Booking::memegangKursi()->where('status', Booking::PENDING)->count(),
            'verifikasi_count' => Booking::where('status', Booking::PENDING)->whereNotNull('payment_proof')->count(),
            'pendapatan' => (clone $lunas)->sum('total_price'),
            'pendapatan_bulan_ini' => (clone $lunas)->where('paid_at', '>=', now()->startOfMonth())->sum('total_price'),
        ];

        $recentBookings = Booking::with(['user', 'schedule.route'])->latest()->take(8)->get();

        return view('admin.dashboard', compact('stats', 'recentBookings'));
    }
}
