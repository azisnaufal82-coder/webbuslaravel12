@extends('layouts.app')

@section('title', 'Pilih Kursi - ' . $schedule->route->origin . ' → ' . $schedule->route->destination)

@push('styles')
<style>
    .denah { max-width: 300px; margin: 0 auto; background: #fff; border: 2px solid #dee2e6; border-radius: 18px 18px 8px 8px; padding: 14px; }
    .denah .depan { display: flex; justify-content: space-between; font-size: .75rem; color: #6c757d; border-bottom: 1px dashed #ced4da; padding-bottom: 8px; margin-bottom: 10px; }
    .baris { display: grid; grid-template-columns: repeat(2, 1fr) 22px repeat(2, 1fr); gap: 8px; margin-bottom: 8px; }
    .kursi { border: 1px solid #adb5bd; background: #fff; border-radius: 6px 6px 3px 3px; height: 40px; font-size: .8rem; font-weight: 600; cursor: pointer; }
    .kursi:hover:not(:disabled) { border-color: var(--primary); }
    .kursi.dipilih { background: var(--primary); border-color: var(--primary); color: #fff; }
    .kursi:disabled { background: #e9ecef; color: #adb5bd; cursor: not-allowed; text-decoration: line-through; }
    .legenda span { display: inline-block; width: 16px; height: 16px; border-radius: 3px; vertical-align: middle; margin-right: 4px; border: 1px solid #adb5bd; }
</style>
@endpush

@section('content')
<div class="container">
    <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('schedules.public') }}" class="small text-decoration-none">← Kembali</a>

    <div class="row g-4 mt-1">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <h1 class="h5 mb-3">Pilih kursi</h1>
                    <div class="legenda small text-muted text-center mb-3">
                        <span></span>Kosong &nbsp; <span style="background:var(--primary);border-color:var(--primary)"></span>Dipilih &nbsp; <span style="background:#e9ecef"></span>Terisi
                    </div>
                    <div class="denah" id="denah">
                        <div class="depan"><span><i class="fas fa-door-open"></i> Pintu</span><span>Sopir <i class="fas fa-dharmachakra"></i></span></div>
                        @php($kap = (int) $schedule->bus->capacity)
                        @for($awal = 1; $awal <= $kap; $awal += 4)
                            <div class="baris">
                                @for($j = 0; $j < 4; $j++)
                                    @if($j === 2)<div></div>@endif
                                    @php($no = $awal + $j)
                                    @if($no <= $kap)
                                        <button type="button" class="kursi" data-no="{{ $no }}" @disabled(in_array($no, $terisi) || ! $bisaDipesan) aria-label="Kursi {{ $no }}">{{ $no }}</button>
                                    @else
                                        <div></div>
                                    @endif
                                @endfor
                            </div>
                        @endfor
                    </div>
                    <p class="text-center small text-muted mt-3 mb-0">{{ $tersisa }} dari {{ $kap }} kursi masih kosong</p>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h2 class="h5 mb-1">{{ $schedule->route->origin }} → {{ $schedule->route->destination }}</h2>
                            <div class="text-muted small">{{ $schedule->bus->name }} • {{ $schedule->bus->bus_class }} • {{ $schedule->bus->plate_number }}</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-primary">Rp {{ number_format($schedule->price, 0, ',', '.') }}</div>
                            <div class="small text-muted">per kursi</div>
                        </div>
                    </div>
                    <hr>
                    <div class="row small">
                        <div class="col-6"><span class="text-muted">Berangkat</span><div class="fw-semibold">{{ $schedule->departure_time->translatedFormat('l, d M Y • H:i') }}</div></div>
                        <div class="col-6"><span class="text-muted">Tiba (perkiraan)</span><div class="fw-semibold">{{ $schedule->arrival_time->translatedFormat('l, d M Y • H:i') }}</div></div>
                    </div>
                    @if($schedule->bus->facilities_array)
                        <div class="mt-3">@foreach($schedule->bus->facilities_array as $f)<span class="badge bg-light text-dark border me-1 mb-1">{{ $f }}</span>@endforeach</div>
                    @endif
                </div>
            </div>

            @if(! $bisaDipesan)
                <div class="alert alert-secondary">Jadwal ini sudah berangkat dan tidak bisa dipesan lagi.</div>
            @elseif($tersisa < 1)
                <div class="alert alert-warning">Kursi sudah penuh. <a href="{{ route('schedules.public') }}">Cari jadwal lain</a>.</div>
            @else
                <div class="card">
                    <div class="card-body">
                        @if($errors->any())
                            <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                        @endif

                        @auth
                            @if(auth()->user()->isAdmin())
                                <div class="alert alert-info mb-0">Akun admin tidak bisa memesan tiket. Masuk dengan akun pelanggan.</div>
                            @else
                                <form method="POST" action="{{ route('user.bookings.store') }}" id="formPesan">
                                    @csrf
                                    <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">
                                    <div id="inputKursi"></div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Nama pemesan</label>
                                            <input type="text" name="passenger_name" class="form-control" maxlength="100" required value="{{ old('passenger_name', auth()->user()->name) }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">No. HP (WhatsApp)</label>
                                            <input type="tel" name="passenger_phone" class="form-control" required placeholder="081234567890" value="{{ old('passenger_phone', auth()->user()->phone) }}">
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center bg-light rounded p-3 my-3">
                                        <div>
                                            <div class="small text-muted">Kursi dipilih</div>
                                            <div class="fw-semibold" id="teksKursi">Belum ada</div>
                                        </div>
                                        <div class="text-end">
                                            <div class="small text-muted">Total</div>
                                            <div class="fs-5 fw-bold text-primary" id="teksTotal">Rp 0</div>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-lg w-100" id="tombolPesan" disabled>Pesan Sekarang</button>
                                    <p class="small text-muted text-center mt-2 mb-0">Maks. {{ \App\Http\Controllers\User\BookingController::MAKS_KURSI }} kursi per pemesanan. Kursi ditahan {{ \App\Models\Booking::BATAS_BAYAR_MENIT }} menit untuk pembayaran.</p>
                                </form>
                            @endif
                        @else
                            <p class="mb-3">Masuk dulu untuk memesan kursi.</p>
                            <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                            <a href="{{ route('register') }}" class="btn btn-outline-primary">Daftar</a>
                        @endauth
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const MAKS = {{ \App\Http\Controllers\User\BookingController::MAKS_KURSI }};
    const HARGA = {{ (int) $schedule->price }};
    const lama = @json(array_map('intval', (array) old('seats', [])));
    const dipilih = new Set();
    const tombol = document.getElementById('tombolPesan');
    const wadah = document.getElementById('inputKursi');

    function render() {
        const daftar = [...dipilih].sort((a, b) => a - b);
        document.querySelectorAll('.kursi').forEach(k => k.classList.toggle('dipilih', dipilih.has(+k.dataset.no)));
        if (!tombol) return;
        document.getElementById('teksKursi').textContent = daftar.length ? daftar.join(', ') : 'Belum ada';
        document.getElementById('teksTotal').textContent = 'Rp ' + (daftar.length * HARGA).toLocaleString('id-ID');
        wadah.innerHTML = daftar.map(n => `<input type="hidden" name="seats[]" value="${n}">`).join('');
        tombol.disabled = daftar.length === 0;
    }

    document.querySelectorAll('.kursi').forEach(k => k.addEventListener('click', () => {
        const no = +k.dataset.no;
        if (dipilih.has(no)) dipilih.delete(no);
        else if (dipilih.size >= MAKS) alert('Maksimal ' + MAKS + ' kursi per pemesanan.');
        else dipilih.add(no);
        render();
    }));

    lama.forEach(n => { const k = document.querySelector(`.kursi[data-no="${n}"]`); if (k && !k.disabled) dipilih.add(n); });
    document.getElementById('formPesan')?.addEventListener('submit', () => { tombol.disabled = true; tombol.textContent = 'Memproses…'; });
    render();
})();
</script>
@endpush
