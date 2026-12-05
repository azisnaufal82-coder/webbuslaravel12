@extends('layouts.app')

@section('title', 'Profil')

@section('content')
<div class="container" style="max-width: 720px;">
    <h1 class="h3 mb-4">Profil</h1>

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h6 mb-3">Data diri</h2>
            <form method="POST" action="{{ route('user.profile.update') }}">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Nama</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">No. HP (WhatsApp)</label>
                    <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="081234567890">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h6 mb-3">Ganti password</h2>
            <form method="POST" action="{{ route('user.profile.password') }}">
                @csrf @method('PUT')
                <div class="mb-3">
                    <label class="form-label">Password lama</label>
                    <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Password baru</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Ulangi password baru</label>
                    <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                </div>
                <button class="btn btn-outline-primary">Ganti Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
