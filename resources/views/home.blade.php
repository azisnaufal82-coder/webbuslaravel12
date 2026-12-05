@extends('layouts.app')

@section('title', 'Tiket Bus Online')

@section('content')
<div class="container">
    <div class="hero p-4 p-md-5 mb-5">
        <h1 class="display-6 fw-bold mb-2">Pesan tiket bus, pilih kursimu sendiri</h1>
        <p class="lead mb-4 opacity-75">Cek jadwal, pilih nomor kursi, bayar, dan dapatkan e-tiket dalam hitungan menit.</p>

        <form method="GET" action="{{ route('schedules.public') }}" class="row g-2 bg-white rounded-3 p-3 text-dark">
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Dari</label>
                <input type="text" name="origin" class="form-control" list="daftarKota" placeholder="Kota asal">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Ke</label>
                <input type="text" name="destination" class="form-control" list="daftarKota" placeholder="Kota tujuan">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Tanggal</label>
                <input type="date" name="date" class="form-control" min="{{ now()->toDateString() }}">
            </div>
            <div class="col-md-2 d-grid align-items-end">
                <button class="btn btn-primary mt-md-4"><i class="fas fa-search me-1"></i>Cari</button>
            </div>
            <datalist id="daftarKota">@foreach($kota as $k)<option value="{{ $k }}">@endforeach</datalist>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h4 mb-0">Keberangkatan terdekat</h2>
        <a href="{{ route('schedules.public') }}" class="small">Lihat semua jadwal →</a>
    </div>

    <div class="row g-3 mb-5">
        @forelse($popularSchedules as $schedule)
            @php($sisa = $schedule->kursiTersisa())
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <h5 class="card-title mb-1">{{ $schedule->route->origin }} → {{ $schedule->route->destination }}</h5>
                            <span class="badge bg-light text-dark border">{{ $schedule->bus->bus_class }}</span>
                        </div>
                        <div class="text-muted small mb-3">{{ $schedule->bus->name }}</div>
                        <div class="small mb-1"><i class="far fa-calendar me-2 text-muted"></i>{{ $schedule->departure_time->translatedFormat('D, d M Y • H:i') }}</div>
                        <div class="small mb-3"><i class="fas fa-chair me-2 text-muted"></i>
                            @if($sisa > 0) Sisa {{ $sisa }} kursi @else <span class="text-danger">Penuh</span> @endif
                        </div>
                        <div class="fs-5 fw-bold text-primary">Rp {{ number_format($schedule->price, 0, ',', '.') }} <small class="fs-6 text-muted fw-normal">/kursi</small></div>
                    </div>
                    <div class="card-footer bg-white border-0 pt-0">
                        <a href="{{ route('schedules.show', $schedule) }}" class="btn btn-primary w-100 @if($sisa < 1) disabled @endif">Pilih Kursi</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">Belum ada jadwal keberangkatan.</div></div></div>
        @endforelse
    </div>

    <div class="row g-4 text-center mb-4">
        <div class="col-md-4">
            <div class="fs-1 mb-2">💺</div>
            <h5>Pilih kursi sendiri</h5>
            <p class="text-muted small">Lihat denah bus dan pilih nomor kursi yang masih kosong.</p>
        </div>
        <div class="col-md-4">
            <div class="fs-1 mb-2">🔒</div>
            <h5>Kursi dijamin tidak dobel</h5>
            <p class="text-muted small">Kursi yang sudah kamu pesan tidak bisa diambil orang lain.</p>
        </div>
        <div class="col-md-4">
            <div class="fs-1 mb-2">🎫</div>
            <h5>E-tiket langsung</h5>
            <p class="text-muted small">Setelah pembayaran dikonfirmasi, e-tiket bisa dicetak atau disimpan.</p>
        </div>
    </div>
</div>
@endsection
