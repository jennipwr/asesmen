@extends('layouts.index')

@section('title', 'Edit akun saya')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/profile/edit.css') }}?v=4">
@endsection

@section('content')
@php
    $initial = collect(preg_split('/\s+/u', trim($user->nama), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
@endphp
<div class="profile-edit">
    <div class="mb-4">
        <div class="d-flex align-items-center gap-3 mb-4">
        <a class="profile-back" href="{{ route($user->dashboardRoute()) }}" aria-label="Kembali ke dashboard"><i class="ti ti-chevron-left" aria-hidden="true"></i></a>
        <nav aria-label="Lokasi halaman">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route($user->dashboardRoute()) }}">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit akun</li>
            </ol>
        </nav>
        </div>
        <h1 class="h3 mb-2">Edit akun saya</h1>
        <p class="text-muted mb-0">Kelola informasi pribadi dan keamanan akun Anda.</p>
    </div>
    <form id="formProfile" data-cek-url="{{ route('profile.cek') }}" novalidate method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')
        <div class="card profile-summary mb-4">
            <div class="profile-avatar" aria-hidden="true">{{ $initial }}</div>
            <div class="profile-identity">
                <h2 class="h5 mb-1">{{ $user->nama }}</h2>
                <p class="text-muted mb-0">{{ $user->email }}</p>
            </div>
            <div class="profile-meta">
                <div><span class="text-muted small">Peran akun</span><strong>{{ $user->isAdmin() ? 'Administrator' : 'Mahasiswa' }}</strong></div>
                <div><span class="text-muted small">Status akun</span><strong class="profile-status"><span></span>{{ ucfirst($user->status_akun) }}</strong></div>
            </div>
        </div>
        <div class="profile-grid">
            <section class="card mb-0" aria-labelledby="personal-heading">
                <div class="profile-section-heading">
                    <span class="profile-icon"><i class="ti ti-user" aria-hidden="true"></i></span>
                    <div><h2 id="personal-heading" class="h5 mb-1">Informasi pribadi</h2><p class="text-muted mb-0">Perbarui nama lengkap dan alamat email akun.</p></div>
                </div>
                <div class="profile-section-body">
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama lengkap</label>
                        <input id="nama" aria-describedby="nama-feedback" name="nama" autocomplete="name" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $user->nama) }}" required maxlength="100">
                        <div id="nama-feedback" class="invalid-feedback" aria-live="polite">{{ $errors->first('nama') }}</div>
                    </div>
                    <div>
                        <label for="email" class="form-label">Alamat email</label>
                        <input id="email" aria-describedby="email-feedback" type="email" name="email" autocomplete="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required maxlength="150">
                        <div id="email-feedback" class="invalid-feedback" aria-live="polite">{{ $errors->first('email') }}</div>
                        <div class="form-text">Email ini digunakan untuk masuk ke akun ProBisa.</div>
                    </div>
                </div>
            </section>
            <section class="card mb-0" aria-labelledby="security-heading">
                <div class="profile-section-heading">
                    <span class="profile-icon"><i class="ti ti-lock" aria-hidden="true"></i></span>
                    <div><h2 id="security-heading" class="h5 mb-1">Keamanan akun</h2><p class="text-muted mb-0">Kosongkan bagian ini jika tidak ingin mengubah kata sandi.</p></div>
                </div>
                <div class="profile-section-body">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Kata sandi saat ini</label>
                        <div class="input-group profile-password-toggle has-validation">
                            <input id="current_password" aria-describedby="current_password-feedback" name="current_password" type="password" autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror">
                            <button type="button" class="btn profile-password-button" data-password-toggle="current_password" aria-controls="current_password" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="ti ti-eye" aria-hidden="true"></i></button>
                        <div id="current_password-feedback" class="invalid-feedback" aria-live="polite">{{ $errors->first('current_password') }}</div>
                        </div>
                    </div>
                    <div class="profile-password-grid">
                        <div>
                            <label for="password" class="form-label">Kata sandi baru</label>
                            <div class="input-group profile-password-toggle has-validation">
                                <input id="password" aria-describedby="password-feedback" name="password" type="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" minlength="8" maxlength="72">
                                <button type="button" class="btn profile-password-button" data-password-toggle="password" aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="ti ti-eye" aria-hidden="true"></i></button>
                            <div id="password-feedback" class="invalid-feedback" aria-live="polite">{{ $errors->first('password') }}</div>
                            </div>
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>
                        <div>
                            <label for="password_confirmation" class="form-label">Ulangi kata sandi baru</label>
                            <div class="input-group profile-password-toggle has-validation">
                                <input id="password_confirmation" aria-describedby="password_confirmation-feedback" name="password_confirmation" type="password" autocomplete="new-password" class="form-control @error('password_confirmation') is-invalid @enderror" maxlength="72">
                                <button type="button" class="btn profile-password-button" data-password-toggle="password_confirmation" aria-controls="password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="ti ti-eye" aria-hidden="true"></i></button>
                                <div id="password_confirmation-feedback" class="invalid-feedback" aria-live="polite">{{ $errors->first('password_confirmation') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <div class="profile-actions mt-4">
                    <a href="{{ route($user->dashboardRoute()) }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="ti ti-check me-1" aria-hidden="true"></i> Simpan perubahan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/profile/edit.js') }}?v=4"></script>
@endpush
