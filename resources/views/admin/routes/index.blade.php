@extends('layouts.app')

@section('title', 'Rute')

@section('content')
<div class="container">
    <h1 class="h3 mb-1">Rute</h1>
    <p class="text-muted">Kota asal dan tujuan yang dilayani. Rute nonaktif tidak muncul di pencarian pelanggan.</p>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h6 mb-3">Tambah rute</h2>
            <form method="POST" action="{{ route('admin.routes.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-3"><label class="form-label small">Asal</label><input type="text" name="origin" value="{{ old('origin') }}" class="form-control" required maxlength="100" placeholder="Jakarta"></div>
                <div class="col-md-3"><label class="form-label small">Tujuan</label><input type="text" name="destination" value="{{ old('destination') }}" class="form-control" required maxlength="100" placeholder="Bandung"></div>
                <div class="col-md-2"><label class="form-label small">Jarak (km)</label><input type="number" name="distance_km" value="{{ old('distance_km') }}" class="form-control" min="1" max="5000"></div>
                <div class="col-md-2"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="aktifBaru" checked><label class="form-check-label" for="aktifBaru">Aktif</label></div></div>
                <div class="col-md-2 d-grid"><button class="btn btn-primary">Tambah</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="mb-3" style="max-width: 360px;">
                <div class="input-group">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari kota…">
                    <button class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Rute</th><th>Jarak</th><th>Jadwal</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse($routes as $r)
                            <tr>
                                <td class="fw-semibold">{{ $r->origin }} → {{ $r->destination }}</td>
                                <td>{{ $r->distance_km ? $r->distance_km . ' km' : '-' }}</td>
                                <td>{{ $r->schedules_count }}</td>
                                <td><span class="badge {{ $r->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit{{ $r->id }}" title="Edit"><i class="fas fa-edit"></i></button>
                                    <form action="{{ route('admin.routes.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus rute ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" @disabled($r->schedules_count > 0) title="{{ $r->schedules_count ? 'Masih dipakai jadwal' : 'Hapus' }}"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse bg-light" id="edit{{ $r->id }}">
                                <td colspan="5">
                                    <form method="POST" action="{{ route('admin.routes.update', $r) }}" class="row g-2 align-items-end p-2">
                                        @csrf @method('PUT')
                                        <div class="col-md-3"><input type="text" name="origin" value="{{ $r->origin }}" class="form-control form-control-sm" required></div>
                                        <div class="col-md-3"><input type="text" name="destination" value="{{ $r->destination }}" class="form-control form-control-sm" required></div>
                                        <div class="col-md-2"><input type="number" name="distance_km" value="{{ $r->distance_km }}" class="form-control form-control-sm" min="1"></div>
                                        <div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="aktif{{ $r->id }}" @checked($r->is_active)><label class="form-check-label small" for="aktif{{ $r->id }}">Aktif</label></div></div>
                                        <div class="col-md-2 d-grid"><button class="btn btn-sm btn-primary">Simpan</button></div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada rute.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $routes->links() }}
        </div>
    </div>
</div>
@endsection
