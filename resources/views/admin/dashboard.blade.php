@extends('layouts.app')

@section('title', 'Ringkasan Admin')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Ringkasan</h1>
            <p class="text-muted mb-0">{{ now()->translatedFormat('l, d F Y') }}</p>
        </div>
        @if($stats['verifikasi_count'] > 0)
            <a href="{{ route('admin.bookings.index', ['status' => 'verifikasi']) }}" class="btn btn-warning"><i class="fas fa-bell me-1"></i>{{ $stats['verifikasi_count'] }} perlu verifikasi</a>
        @endif
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="text-muted small">Pendapatan bulan ini</div><div class="number fs-4">Rp {{ number_format($stats['pendapatan_bulan_ini'], 0, ',', '.') }}</div><div class="small text-muted">Total: Rp {{ number_format($stats['pendapatan'], 0, ',', '.') }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="text-muted small">Pemesanan hari ini</div><div class="number">{{ $stats['bookings_today'] }}</div><div class="small text-muted">Semua: {{ $stats['bookings_count'] }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="text-muted small">Lunas / menunggu bayar</div><div class="number">{{ $stats['confirmed_count'] }} <span class="fs-6 text-muted">/ {{ $stats['pending_count'] }}</span></div></div></div>
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="text-muted small">Pelanggan</div><div class="number">{{ $stats['users_count'] }}</div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><a href="{{ route('admin.schedules.index') }}" class="stat-card d-block text-decoration-none text-dark"><i class="fas fa-calendar-alt text-success me-2"></i><b>{{ $stats['schedules_count'] }}</b> jadwal akan datang</a></div>
        <div class="col-md-4"><a href="{{ route('admin.routes.index') }}" class="stat-card d-block text-decoration-none text-dark"><i class="fas fa-route text-primary me-2"></i><b>{{ $stats['routes_count'] }}</b> rute</a></div>
        <div class="col-md-4"><a href="{{ route('admin.buses.index') }}" class="stat-card d-block text-decoration-none text-dark"><i class="fas fa-bus text-info me-2"></i><b>{{ $stats['buses_count'] }}</b> bus</a></div>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Pemesanan terbaru</h5>
            <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-outline-primary">Semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Kode</th><th>Pemesan</th><th>Rute</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead>
                <tbody>
                    @forelse($recentBookings as $b)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $b) }}" class="font-monospace fw-semibold text-decoration-none">{{ $b->booking_code }}</a></td>
                            <td>{{ $b->passenger_name ?: ($b->user->name ?? '-') }}</td>
                            <td>{{ $b->schedule->route->origin ?? '-' }} → {{ $b->schedule->route->destination ?? '-' }}</td>
                            <td>Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
                            <td><span class="badge bg-{{ $b->warnaStatus() }}">{{ $b->labelStatus() }}</span></td>
                            <td class="small text-muted">{{ $b->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pemesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
