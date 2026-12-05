@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Halo, {{ auth()->user()->name }}</h1>
            <p class="text-muted mb-0">Kelola perjalanan dan pemesanan tiket bus Anda</p>
        </div>
        <a href="{{ route('schedules.public') }}" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Pesan Tiket</a>
    </div>

    @if($perjalananBerikut)
        <div class="card mb-4 border-start border-4 border-primary">
            <div class="card-body d-flex flex-column flex-md-row justify-content-between gap-2">
                <div>
                    <div class="small text-muted">Perjalanan berikutnya</div>
                    <div class="fw-semibold">{{ $perjalananBerikut->schedule->route->origin }} → {{ $perjalananBerikut->schedule->route->destination }}</div>
                    <div class="small">{{ $perjalananBerikut->schedule->departure_time->translatedFormat('l, d M Y • H:i') }} • Kursi {{ $perjalananBerikut->nomorKursi() }}</div>
                </div>
                <a href="{{ route('user.bookings.show', $perjalananBerikut) }}" class="btn btn-outline-primary align-self-md-center">Lihat E-Tiket</a>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="stat-card"><i class="fas fa-ticket-alt text-primary mb-2"></i><div class="number">{{ $stats['total'] }}</div><div class="text-muted small">Total Pemesanan</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><i class="fas fa-clock text-warning mb-2"></i><div class="number">{{ $stats['menunggu'] }}</div><div class="text-muted small">Menunggu Pembayaran</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><i class="fas fa-check-circle text-success mb-2"></i><div class="number">{{ $stats['lunas'] }}</div><div class="text-muted small">Lunas</div></div></div>
        <div class="col-6 col-md-3"><div class="stat-card"><i class="fas fa-wallet text-info mb-2"></i><div class="number fs-5">Rp {{ number_format($stats['pengeluaran'], 0, ',', '.') }}</div><div class="text-muted small">Total Pembayaran</div></div></div>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Pemesanan Terbaru</h5>
            <a href="{{ route('user.bookings') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            @if($recentBookings->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Kode</th><th>Rute</th><th>Berangkat</th><th>Kursi</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($recentBookings as $booking)
                                <tr>
                                    <td><a href="{{ route('user.bookings.show', $booking) }}" class="fw-bold font-monospace text-decoration-none">{{ $booking->booking_code }}</a></td>
                                    <td>{{ $booking->schedule->route->origin }} → {{ $booking->schedule->route->destination }}</td>
                                    <td>{{ $booking->schedule->departure_time->translatedFormat('d M Y H:i') }}</td>
                                    <td>{{ $booking->nomorKursi() ?: $booking->num_of_seats }}</td>
                                    <td class="text-end">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</td>
                                    <td><span class="badge bg-{{ $booking->warnaStatus() }}">{{ $booking->labelStatus() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada pemesanan</h5>
                    <a href="{{ route('schedules.public') }}" class="btn btn-primary mt-2">Cari Jadwal</a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
