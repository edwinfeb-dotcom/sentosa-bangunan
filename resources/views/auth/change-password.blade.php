@extends('layouts.app')

@section('title', 'Ganti Password Akun')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="page-header">
            <div>
                <h2 class="page-title">Ganti Password Saya</h2>
                <p class="page-subtitle">Perbarui kata sandi akun Anda secara berkala demi keamanan akses toko.</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="ph ph-lock-key text-accent me-2"></i>Keamanan Akun: {{ auth()->user()->name }}
            </div>
            <div class="card-body p-4">
                <form action="{{ route('profile.password.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter (campur huruf & angka)">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Ulangi Password Baru</label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="6" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ph ph-check-circle"></i> Simpan Password Baru
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
