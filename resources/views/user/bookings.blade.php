@extends('layouts.app')

@section('title', 'Tiket Saya')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Tiket Saya</h1>
            <p class="text-muted mb-0">Semua pemesanan Anda</p>
        </div>
        <a href="{{ route('schedules.public') }}" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Pesan Tiket</a>
    </div>

    @if($bookings->count() > 0)
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode Booking</th>
                            <th>Rute</th>
                            <th>Berangkat</th>
                            <th>Kursi</th>
                            <th class="text-end">Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookings as $booking)
                            <tr>
                                <td><strong class="text-primary font-monospace">{{ $booking->booking_code }}</strong></td>
                                <td>
                                    <div class="fw-semibold">{{ $booking->schedule->route->origin }} → {{ $booking->schedule->route->destination }}</div>
                                    <small class="text-muted">{{ $booking->schedule->bus->name }}</small>
                                </td>
                                <td>
                                    <div>{{ $booking->schedule->departure_time->translatedFormat('d M Y') }}</div>
                                    <small class="text-muted">{{ $booking->schedule->departure_time->format('H:i') }}</small>
                                </td>
                                <td>{{ $booking->nomorKursi() ?: $booking->num_of_seats . ' kursi' }}</td>
                                <td class="text-end"><strong>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong></td>
                                <td><span class="badge bg-{{ $booking->warnaStatus() }}">{{ $booking->labelStatus() }}</span></td>
                                <td class="text-end"><a href="{{ route('user.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $bookings->links() }}</div>
    @else
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-ticket-alt fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">Belum ada pemesanan</h4>
                <p class="text-muted mb-4">Mulai pesan tiket pertama Anda</p>
                <a href="{{ route('schedules.public') }}" class="btn btn-primary">Cari Jadwal</a>
            </div>
        </div>
    @endif
</div>
@endsection
