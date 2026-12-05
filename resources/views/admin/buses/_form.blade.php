@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Nama bus</label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $bus->name) }}" required maxlength="100" placeholder="cth: Scania Jetbus 3+">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Kelas</label>
        <input type="text" name="bus_class" class="form-control @error('bus_class') is-invalid @enderror" value="{{ old('bus_class', $bus->bus_class) }}" required maxlength="50" list="daftarKelas" placeholder="cth: Eksekutif">
        <datalist id="daftarKelas"><option value="Ekonomi"><option value="Patas AC"><option value="Bisnis"><option value="Eksekutif"><option value="Super Eksekutif"><option value="Sleeper"></datalist>
        @error('bus_class')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Kapasitas kursi</label>
        <input type="number" name="capacity" class="form-control @error('capacity') is-invalid @enderror" value="{{ old('capacity', $bus->capacity) }}" required min="1" max="80">
        @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Plat nomor</label>
        <input type="text" name="plate_number" class="form-control text-uppercase @error('plate_number') is-invalid @enderror" value="{{ old('plate_number', $bus->plate_number) }}" required maxlength="20" placeholder="B 1234 XYZ">
        @error('plate_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Fasilitas <span class="text-muted small">— pisahkan dengan koma</span></label>
        <input type="text" name="facilities" class="form-control @error('facilities') is-invalid @enderror" value="{{ old('facilities', $bus->facilities) }}" maxlength="500" placeholder="AC, Toilet, WiFi, Charger">
        @error('facilities')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary">Simpan</button>
    <a href="{{ route('admin.buses.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
