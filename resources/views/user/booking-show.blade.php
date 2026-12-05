@extends('layouts.app')

@section('title', 'Tiket ' . $booking->booking_code)

@push('styles')
<style>
    @media print {
        nav, .admin-nav, footer, .no-print, .alert { display: none !important; }
        body { background: #fff; }
        .card { box-shadow: none; border: 1px solid #333; }
    }
</style>
@endpush

@section('content')
<div class="container" style="max-width: 820px;">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="{{ route('user.bookings') }}" class="small text-decoration-none">← Tiket Saya</a>
        @if($booking->status === \App\Models\Booking::CONFIRMED)
            <button onclick="window.print()" class="btn btn-outline-primary btn-sm"><i class="fas fa-print me-1"></i>Cetak E-Tiket</button>
        @endif
    </div>

    <div class="card mb-3">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="small text-muted">Kode Booking</div>
                    <div class="fs-3 fw-bold text-primary font-monospace">{{ $booking->booking_code }}</div>
                </div>
                <span class="badge bg-{{ $booking->warnaStatus() }} fs-6">{{ $booking->labelStatus() }}</span>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="small text-muted">Rute</div>
                    <div class="fw-semibold">{{ $booking->schedule->route->origin }} → {{ $booking->schedule->route->destination }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Bus</div>
                    <div class="fw-semibold">{{ $booking->schedule->bus->name }} ({{ $booking->schedule->bus->bus_class }})</div>
                    <div class="small text-muted">{{ $booking->schedule->bus->plate_number }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Berangkat</div>
                    <div class="fw-semibold">{{ $booking->schedule->departure_time->translatedFormat('l, d M Y • H:i') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Tiba (perkiraan)</div>
                    <div class="fw-semibold">{{ $booking->schedule->arrival_time->translatedFormat('l, d M Y • H:i') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Penumpang</div>
                    <div class="fw-semibold">{{ $booking->passenger_name ?: $booking->user->name }}</div>
                    <div class="small text-muted">{{ $booking->passenger_phone }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted">Nomor Kursi</div>
                    <div class="fw-semibold">{{ $booking->nomorKursi() ?: '-' }} <span class="text-muted small">({{ $booking->num_of_seats }} kursi)</span></div>
                </div>
            </div>
            <hr>
            <div class="d-flex justify-content-between">
                <span>Total</span>
                <span class="fs-5 fw-bold">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    @if($booking->status === \App\Models\Booking::PENDING && ! $booking->sudahKedaluwarsa())
        <div class="card mb-3 no-print">
            <div class="card-body">
                @if($booking->payment_proof)
                    <h2 class="h6"><i class="fas fa-hourglass-half text-warning me-2"></i>Bukti transfer sudah dikirim</h2>
                    <p class="small text-muted mb-3">Admin sedang memverifikasi pembayaran. Status berubah menjadi <b>Lunas</b> setelah diverifikasi. Salah kirim? Unggah ulang di bawah.</p>
                @else
                    <h2 class="h6">Selesaikan pembayaran</h2>
                    <p class="small mb-1">Batas waktu: <b id="hitungMundur" data-batas="{{ $booking->expires_at?->toIso8601String() }}">{{ $booking->expires_at?->format('H:i') }}</b>. Lewat dari itu, kursi dilepas otomatis.</p>
                @endif
                <div class="bg-light rounded p-3 small my-3">
                    Transfer <b>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</b> ke:<br>
                    <b>{{ config('busticket.bank.nama') }}</b> {{ config('busticket.bank.nomor') }} a.n. {{ config('busticket.bank.atas_nama') }}<br>
                    Berita transfer: <b>{{ $booking->booking_code }}</b>
                </div>
                <form method="POST" action="{{ route('user.bookings.proof', $booking) }}" enctype="multipart/form-data" class="d-flex flex-column flex-md-row gap-2">
                    @csrf
                    <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" class="form-control @error('payment_proof') is-invalid @enderror" required>
                    <button class="btn btn-primary text-nowrap">Kirim Bukti</button>
                </form>
                @error('payment_proof')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
        </div>
    @endif

    @if($booking->bisaDibatalkanPemesan() && ! $booking->sudahKedaluwarsa())
        <form method="POST" action="{{ route('user.bookings.cancel', $booking) }}" class="text-end no-print" onsubmit="return confirm('Batalkan pemesanan ini? Kursi akan dilepas.')">
            @csrf
            <button class="btn btn-link text-danger btn-sm">Batalkan pemesanan</button>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const el = document.getElementById('hitungMundur');
    if (!el || !el.dataset.batas) return;
    const batas = new Date(el.dataset.batas).getTime();
    const tick = () => {
        const s = Math.max(0, Math.floor((batas - Date.now()) / 1000));
        el.textContent = s > 0 ? `${Math.floor(s / 60)} menit ${String(s % 60).padStart(2, '0')} detik lagi` : 'waktu habis — muat ulang halaman';
        if (s > 0) setTimeout(tick, 1000);
    };
    tick();
})();
</script>
@endpush
