@extends('layouts.app')

@section('title', 'Armada Bus')

@section('content')
<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Armada Bus</h1>
            <p class="text-muted mb-0">Kelola data armada bus</p>
        </div>
        <a href="{{ route('admin.buses.create') }}" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Tambah Bus</a>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="mb-3" style="max-width: 360px;">
                <div class="input-group">
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama, kelas, plat…">
                    <button class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr><th>Nama Bus</th><th>Kelas</th><th>Kapasitas</th><th>Plat</th><th>Fasilitas</th><th>Jadwal</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($buses as $bus)
                            <tr>
                                <td class="fw-semibold">{{ $bus->name }}</td>
                                <td><span class="badge bg-info text-dark">{{ $bus->bus_class }}</span></td>
                                <td>{{ $bus->capacity }} kursi</td>
                                <td class="text-nowrap">{{ $bus->plate_number }}</td>
                                <td><small>{{ \Illuminate\Support\Str::limit($bus->facilities, 50) }}</small></td>
                                <td>{{ $bus->schedules_count }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.buses.edit', $bus) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                    <form action="{{ route('admin.buses.destroy', $bus) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus bus {{ $bus->name }}?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ $bus->schedules_count ? 'Masih punya jadwal' : 'Hapus' }}" @disabled($bus->schedules_count > 0)><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data bus.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $buses->links() }}
            <p class="small text-muted mb-0"><i class="fas fa-info-circle me-1"></i>Bus yang masih punya jadwal tidak bisa dihapus.</p>
        </div>
    </div>
</div>
@endsection
