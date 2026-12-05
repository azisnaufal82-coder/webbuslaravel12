@extends('layouts.app')

@section('title', 'Detail Pemesanan ' . $booking->booking_code)

@section('content')
<div class="container" style="max-width: 900px;">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h1 class="h4 mb-0">Detail Pemesanan</h1>
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="fs-4 fw-bold font-monospace text-primary">{{ $booking->booking_code }}</span>
                <span class="badge bg-{{ $booking->warnaStatus() }} fs-6">{{ $booking->labelStatus() }}</span>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="small text-muted">Akun pemesan</div>
                    <div class="fw-semibold">{{ $booking->user->name ?? '-' }}</div>
                    <div class="text-muted small">{{ $booking->user->email ?? '' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Penumpang</div>
                    <div class="fw-semibold">{{ $booking->passenger_name ?: '-' }}</div>
                    <div class="text-muted small">{{ $booking->passenger_phone }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Bus</div>
                    <div class="fw-semibold">{{ $booking->schedule->bus->name ?? '-' }}</div>
                    <div class="text-muted small">{{ $booking->schedule->bus->plate_number ?? '' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Rute</div>
                    <div>{{ $booking->schedule->route->origin ?? '-' }} → {{ $booking->schedule->route->destination ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Berangkat</div>
                    <div>{{ optional($booking->schedule->departure_time)->format('d M Y H:i') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Nomor kursi</div>
                    <div class="fw-semibold">{{ $booking->nomorKursi() ?: '-' }} ({{ $booking->num_of_seats }} kursi)</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Total</div>
                    <div class="fw-semibold">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Waktu</div>
                    <div class="small">Dipesan {{ $booking->created_at->format('d M Y H:i') }}</div>
                    @if($booking->expires_at && $booking->status === 'pending')<div class="small">Batas bayar {{ $booking->expires_at->format('d M Y H:i') }}</div>@endif
                    @if($booking->paid_at)<div class="small">Lunas {{ $booking->paid_at->format('d M Y H:i') }}</div>@endif
                    @if($booking->cancelled_at)<div class="small">Dibatalkan {{ $booking->cancelled_at->format('d M Y H:i') }}</div>@endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h2 class="h6">Bukti transfer</h2>
            @if($booking->payment_proof)
                <a href="{{ route('admin.bookings.proof', $booking) }}" target="_blank">
                    <img src="{{ route('admin.bookings.proof', $booking) }}" alt="Bukti transfer {{ $booking->booking_code }}" class="img-fluid rounded border" style="max-height: 420px;">
                </a>
            @else
                <p class="text-muted mb-0">Belum ada bukti transfer.</p>
            @endif
        </div>
    </div>

    <div class="d-flex gap-2">
        @if($booking->status === 'pending' && ! $booking->sudahKedaluwarsa())
            <form action="{{ route('admin.bookings.update', $booking) }}" method="POST" onsubmit="return confirm('Konfirmasi pembayaran ini?')">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="confirmed">
                <button class="btn btn-success"><i class="fas fa-check me-1"></i>Konfirmasi Lunas</button>
            </form>
        @endif
        @if($booking->status !== 'cancelled')
            <form action="{{ route('admin.bookings.update', $booking) }}" method="POST" onsubmit="return confirm('Batalkan pemesanan dan lepas kursinya?')">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="cancelled">
                <button class="btn btn-outline-danger"><i class="fas fa-xmark me-1"></i>Batalkan</button>
            </form>
        @endif
    </div>
</div>
@endsection
