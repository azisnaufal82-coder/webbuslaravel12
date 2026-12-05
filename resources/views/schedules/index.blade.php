@extends('layouts.app')

@section('title', 'Cari Jadwal Bus')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Cari Jadwal</h1>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('schedules.public') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small text-muted mb-1">Dari</label>
                    <input type="text" name="origin" value="{{ request('origin') }}" class="form-control" list="daftarKota" placeholder="Kota asal">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-muted mb-1">Ke</label>
                    <input type="text" name="destination" value="{{ request('destination') }}" class="form-control" list="daftarKota" placeholder="Kota tujuan">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted mb-1">Tanggal</label>
                    <input type="date" name="date" value="{{ request('date') }}" min="{{ now()->toDateString() }}" class="form-control">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="fas fa-search"></i> Cari</button>
                    <a href="{{ route('schedules.public') }}" class="btn btn-outline-secondary" title="Reset"><i class="fas fa-rotate-left"></i></a>
                </div>
                <datalist id="daftarKota">@foreach($kota as $k)<option value="{{ $k }}">@endforeach</datalist>
            </form>
        </div>
    </div>

    <p class="text-muted small mb-2">{{ $schedules->total() }} jadwal ditemukan</p>

    @forelse($schedules as $s)
        @php($sisa = $s->kursiTersisa())
        <div class="card mb-3">
            <div class="card-body">
                <div class="row align-items-center g-3">
                    <div class="col-md-3">
                        <div class="fw-semibold">{{ $s->bus->name }}</div>
                        <span class="badge bg-light text-dark border">{{ $s->bus->bus_class }}</span>
                        <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($s->bus->facilities, 40) }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="text-center">
                                <div class="fs-5 fw-bold">{{ $s->departure_time->format('H:i') }}</div>
                                <div class="small text-muted">{{ $s->route->origin }}</div>
                            </div>
                            <div class="flex-fill text-center small text-muted">
                                {{ $s->durasi() }}
                                <div class="border-top"></div>
                                {{ $s->departure_time->translatedFormat('d M Y') }}
                            </div>
                            <div class="text-center">
                                <div class="fs-5 fw-bold">{{ $s->arrival_time->format('H:i') }}</div>
                                <div class="small text-muted">{{ $s->route->destination }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 text-md-center">
                        @if($sisa > 0)
                            <span class="badge {{ $sisa <= 5 ? 'bg-warning text-dark' : 'bg-success' }}">Sisa {{ $sisa }} kursi</span>
                        @else
                            <span class="badge bg-secondary">Penuh</span>
                        @endif
                    </div>
                    <div class="col-md-3 text-md-end">
                        <div class="fs-5 fw-bold text-primary mb-1">Rp {{ number_format($s->price, 0, ',', '.') }}</div>
                        <a href="{{ route('schedules.show', $s) }}" class="btn btn-primary btn-sm px-4 @if($sisa < 1) disabled @endif">Pilih Kursi</a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card"><div class="card-body text-center py-5 text-muted">
            <i class="fas fa-bus fa-3x mb-3"></i>
            <div>Tidak ada jadwal yang cocok. Coba ubah kota atau tanggal.</div>
        </div></div>
    @endforelse

    <div class="mt-3">{{ $schedules->links() }}</div>
</div>
@endsection
