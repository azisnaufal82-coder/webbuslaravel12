@extends('layouts.app')

@section('title', 'Kelola Pemesanan')

@section('content')
<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Kelola Pemesanan</h1>
        @if($menungguVerifikasi > 0)
            <a href="{{ route('admin.bookings.index', ['status' => 'verifikasi']) }}" class="btn btn-warning btn-sm">
                <i class="fas fa-bell me-1"></i>{{ $menungguVerifikasi }} bukti transfer menunggu verifikasi
            </a>
        @endif
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.bookings.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">Cari</label>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Kode, nama, email…">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select">
                        <option value="" @selected($status === '')>Semua</option>
                        <option value="verifikasi" @selected($status === 'verifikasi')>Menunggu verifikasi</option>
                        <option value="pending" @selected($status === 'pending')>Menunggu pembayaran</option>
                        <option value="confirmed" @selected($status === 'confirmed')>Lunas</option>
                        <option value="cancelled" @selected($status === 'cancelled')>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Berangkat dari</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Sampai</label>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="form-control">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill" type="submit"><i class="fas fa-filter"></i> Filter</button>
                    <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="fas fa-rotate-left"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Kode</th><th>Pemesan</th><th>Bus & Rute</th><th>Berangkat</th><th>Kursi</th><th>Total</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($bookings as $b)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $b) }}" class="fw-semibold font-monospace text-decoration-none">{{ $b->booking_code }}</a></td>
                            <td>
                                <div class="fw-semibold">{{ $b->passenger_name ?: ($b->user->name ?? '-') }}</div>
                                <div class="text-muted small">{{ $b->passenger_phone ?: ($b->user->email ?? '') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $b->schedule->bus->name ?? '-' }}</div>
                                <div class="text-muted small">{{ $b->schedule->route->origin ?? '-' }} → {{ $b->schedule->route->destination ?? '-' }}</div>
                            </td>
                            <td class="text-nowrap">{{ optional($b->schedule->departure_time)->format('d M Y H:i') }}</td>
                            <td>{{ $b->nomorKursi() ?: $b->num_of_seats }}</td>
                            <td class="text-nowrap">Rp{{ number_format($b->total_price, 0, ',', '.') }}</td>
                            <td><span class="badge bg-{{ $b->warnaStatus() }}">{{ $b->labelStatus() }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="fas fa-eye"></i></a>
                                @if($b->status === 'pending' && ! $b->sudahKedaluwarsa())
                                    <form action="{{ route('admin.bookings.update', $b) }}" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi pembayaran {{ $b->booking_code }}?')">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="confirmed">
                                        <button class="btn btn-sm btn-success" title="Konfirmasi lunas"><i class="fas fa-check"></i></button>
                                    </form>
                                @endif
                                @if($b->status !== 'cancelled')
                                    <form action="{{ route('admin.bookings.update', $b) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan {{ $b->booking_code }} dan lepas kursinya?')">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="cancelled">
                                        <button class="btn btn-sm btn-outline-danger" title="Batalkan"><i class="fas fa-xmark"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pemesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $bookings->links() }}</div>
</div>
@endsection
