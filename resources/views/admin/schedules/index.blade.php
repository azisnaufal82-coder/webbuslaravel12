@extends('layouts.app')

@section('title', 'Kelola Jadwal')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Kelola Jadwal</h1>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="card mb-4">
        <div class="card-header fw-semibold bg-white">Tambah Jadwal</div>
        <div class="card-body">
            @if($buses->isEmpty() || $routes->isEmpty())
                <p class="text-muted mb-0">Tambahkan <a href="{{ route('admin.buses.create') }}">bus</a> dan <a href="{{ route('admin.routes.index') }}">rute</a> dulu sebelum membuat jadwal.</p>
            @else
                <form method="POST" action="{{ route('admin.schedules.store') }}" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label small">Bus</label>
                        <select name="bus_id" class="form-select" required>
                            <option value="" hidden>Pilih bus</option>
                            @foreach($buses as $bus)
                                <option value="{{ $bus->id }}" @selected(old('bus_id') == $bus->id)>{{ $bus->name }} ({{ $bus->plate_number }}) • {{ $bus->capacity }} kursi</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <label class="form-label small">Rute</label>
                        <select name="route_id" class="form-select" required>
                            <option value="" hidden>Pilih rute</option>
                            @foreach($routes as $r)
                                <option value="{{ $r->id }}" @selected(old('route_id') == $r->id)>{{ $r->origin }} → {{ $r->destination }}{{ $r->is_active ? '' : ' (nonaktif)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label small">Berangkat</label>
                        <input type="datetime-local" name="departure_time" value="{{ old('departure_time') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label small">Tiba</label>
                        <input type="datetime-local" name="arrival_time" value="{{ old('arrival_time') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4 col-lg-2">
                        <label class="form-label small">Harga / kursi</label>
                        <input type="number" name="price" value="{{ old('price') }}" class="form-control" min="1000" step="500" required>
                    </div>
                    <div class="col-12"><button class="btn btn-success" type="submit"><i class="fas fa-plus me-1"></i>Tambah Jadwal</button></div>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('admin.schedules.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3"><input type="text" name="origin" value="{{ $origin }}" class="form-control form-control-sm" placeholder="Asal"></div>
                <div class="col-md-3"><input type="text" name="destination" value="{{ $destination }}" class="form-control form-control-sm" placeholder="Tujuan"></div>
                <div class="col-md-3"><input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm"></div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-sm btn-primary flex-fill" type="submit"><i class="fas fa-filter me-1"></i>Filter</button>
                    <a href="{{ route('admin.schedules.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr><th>Bus</th><th>Rute</th><th>Berangkat</th><th>Tiba</th><th>Harga</th><th>Sisa Kursi</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($schedules as $schedule)
                        @php($sisa = $schedule->kursiTersisa())
                        <tr @class(['text-muted' => $schedule->departure_time->isPast()])>
                            <td>{{ $schedule->bus->name }}<div class="small text-muted">{{ $schedule->bus->plate_number }}</div></td>
                            <td>{{ $schedule->route->origin }} → {{ $schedule->route->destination }}</td>
                            <td class="text-nowrap">{{ $schedule->departure_time->format('d M Y H:i') }}@if($schedule->departure_time->isPast())<div class="small">sudah berangkat</div>@endif</td>
                            <td class="text-nowrap">{{ $schedule->arrival_time->format('d M Y H:i') }}</td>
                            <td class="text-nowrap">Rp{{ number_format($schedule->price, 0, ',', '.') }}</td>
                            <td>
                                @if($sisa > 0)
                                    <span class="badge bg-success">{{ $sisa }} / {{ $schedule->bus->capacity }}</span>
                                @else
                                    <span class="badge bg-danger">Penuh</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit{{ $schedule->id }}" title="Edit"><i class="fas fa-edit"></i></button>
                                <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" class="d-inline" onsubmit="return confirm('Hapus jadwal ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <tr class="collapse bg-light" id="edit{{ $schedule->id }}">
                            <td colspan="7">
                                <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="row g-2 align-items-end p-2">
                                    @csrf @method('PATCH')
                                    <div class="col-md-3">
                                        <label class="form-label small">Bus</label>
                                        <select name="bus_id" class="form-select form-select-sm">
                                            @foreach($buses as $bus)
                                                <option value="{{ $bus->id }}" @selected($schedule->bus_id == $bus->id)>{{ $bus->name }} ({{ $bus->capacity }} kursi)</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small">Rute</label>
                                        <select name="route_id" class="form-select form-select-sm">
                                            @foreach($routes as $r)
                                                <option value="{{ $r->id }}" @selected($schedule->route_id == $r->id)>{{ $r->origin }} → {{ $r->destination }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small">Berangkat</label>
                                        <input type="datetime-local" name="departure_time" value="{{ $schedule->departure_time->format('Y-m-d\TH:i') }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small">Tiba</label>
                                        <input type="datetime-local" name="arrival_time" value="{{ $schedule->arrival_time->format('Y-m-d\TH:i') }}" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small">Harga</label>
                                        <input type="number" name="price" value="{{ (int) $schedule->price }}" class="form-control form-control-sm" min="1000" step="500" required>
                                    </div>
                                    <div class="col-12 d-flex gap-2">
                                        <button class="btn btn-sm btn-primary" type="submit">Simpan</button>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#edit{{ $schedule->id }}">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $schedules->links() }}</div>
</div>
@endsection
