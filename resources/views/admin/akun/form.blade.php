@extends('layouts.index')

@section('title', $mahasiswa ? 'Edit Mahasiswa' : 'Tambah Mahasiswa')

@section('content')
    @php
        $edit = $mahasiswa !== null;
        $judul = $edit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa';
        $status = old('status_akun', $mahasiswa?->user->status_akun ?? 'aktif');
        $action = $edit ? route('akun.update', $mahasiswa) : route('akun.store');
    @endphp

    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('akun.index') }}" class="btn-back"
            aria-label="Kembali ke Data Mahasiswa">
            <i class="ti ti-chevron-left"></i>
        </a>

        <div>
            <h1 class="h3 mb-1">{{ $judul }}</h1>
            <p class="text-muted mb-0">
                {{ $edit
                    ? 'Perbarui informasi dan status akses mahasiswa.'
                    : 'Lengkapi informasi untuk membuat akun mahasiswa baru.' }}
            </p>
        </div>
    </div>

    <div class="akun-form-wrap">
        <form id="formMahasiswa" method="POST" action="{{ $action }}"
            data-edit="{{ $edit ? '1' : '0' }}"
            data-id="{{ $mahasiswa?->getKey() }}"
            data-cek-url="{{ route('akun.cek') }}" novalidate>

            @csrf
            @if ($edit)
                @method('PUT')
            @endif

            <div class="card akun-card">
                <div class="card-body p-3 p-md-4">

                    <!-- Informasi Akun -->
                    <section class="akun-form-section">
                        <div class="akun-section-header">
                            <div class="akun-section-icon">
                                <i class="ti ti-user"></i>
                            </div>
                            <div>
                                <h2 class="h5 mb-1">Informasi Akun</h2>
                                <p class="text-muted small mb-0">
                                    Identitas dan informasi untuk masuk ke ProBisa.
                                </p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="nama" class="form-label">
                                    Nama lengkap <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="nama" name="nama"
                                    class="form-control @error('nama') is-invalid @enderror"
                                    value="{{ old('nama', $mahasiswa?->user->nama) }}"
                                    placeholder="Masukkan nama lengkap"
                                    maxlength="100" data-cek required>
                                <div class="invalid-feedback" aria-live="polite">
                                    {{ $errors->first('nama') }}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label">
                                    Email <span class="text-danger">*</span>
                                </label>
                                <input type="email" id="email" name="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email', $mahasiswa?->user->email) }}"
                                    placeholder="nama@example.com"
                                    maxlength="150" data-cek required>
                                <div class="invalid-feedback" aria-live="polite">
                                    {{ $errors->first('email') }}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="password" class="form-label">
                                    {{ $edit ? 'Password baru' : 'Password' }}
                                    @unless ($edit)
                                        <span class="text-danger">*</span>
                                    @endunless
                                </label>

                                <div class="input-group has-validation">
                                    <input type="password" id="password" name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        value="" placeholder="Minimal 8 karakter"
                                        autocomplete="new-password" maxlength="72"
                                        data-cek @if (!$edit) required @endif>

                                    <button type="button" id="togglePassword"
                                        class="btn btn-outline-primary d-flex align-items-center"
                                        aria-label="Tampilkan password" aria-pressed="false"
                                        aria-controls="password">

                                        <svg id="iconEye" xmlns="http://www.w3.org/2000/svg"
                                            width="20" height="20" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>

                                        <svg id="iconEyeOff" xmlns="http://www.w3.org/2000/svg"
                                            class="d-none" width="20" height="20"
                                            viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="1.8"
                                            stroke-linecap="round" stroke-linejoin="round"
                                            aria-hidden="true">
                                            <path d="M3 3l18 18"/>
                                            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                            <path d="M9.9 5.2A11.8 11.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-2.2 3"/>
                                            <path d="M6.2 6.2A18.6 18.6 0 0 0 2 12s3.6 7 10 7c1.8 0 3.3-.5 4.6-1.2"/>
                                        </svg>
                                    </button>

                                    <div class="invalid-feedback" aria-live="polite">
                                        {{ $errors->first('password') }}
                                    </div>
                                </div>

                                @if ($edit)
                                    <div class="form-text">
                                        Kosongkan jika tidak ingin mengganti password.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </section>

                    <!-- Informasi Akademik -->
                    <section class="akun-form-section">
                        <div class="akun-section-header">
                            <div class="akun-section-icon">
                                <i class="ti ti-school"></i>
                            </div>
                            <div>
                                <h2 class="h5 mb-1">Informasi Akademik</h2>
                                <p class="text-muted small mb-0">
                                    Lengkapi identitas akademik mahasiswa.
                                </p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nrp" class="form-label">
                                    NRP <span class="text-danger">*</span>
                                </label>
                                <input type="text" id="nrp" name="nrp"
                                    class="form-control @error('nrp') is-invalid @enderror"
                                    value="{{ $edit ? $mahasiswa->nrp : old('nrp') }}"
                                    placeholder="Contoh: 2372001"
                                    inputmode="numeric" maxlength="15"
                                    @readonly($edit)
                                    @unless($edit) data-cek @endunless required>
                                <div class="invalid-feedback" aria-live="polite">
                                    {{ $errors->first('nrp') }}
                                </div>

                                @if ($edit)
                                    <div class="form-text">NRP tidak dapat diubah.</div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label for="angkatan" class="form-label">Angkatan</label>
                                <input type="number" id="angkatan" name="angkatan"
                                    class="form-control @error('angkatan') is-invalid @enderror"
                                    value="{{ old('angkatan', $mahasiswa?->angkatan) }}"
                                    placeholder="Contoh: 2023"
                                    min="1900" max="2100" data-cek>
                                <div class="invalid-feedback" aria-live="polite">
                                    {{ $errors->first('angkatan') }}
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="program_studi" class="form-label">Program studi</label>
                                <input type="text" id="program_studi" name="program_studi"
                                    class="form-control @error('program_studi') is-invalid @enderror"
                                    value="{{ old('program_studi', $mahasiswa?->program_studi) }}"
                                    placeholder="Contoh: Teknik Informatika"
                                    maxlength="100" data-cek>
                                <div class="invalid-feedback" aria-live="polite">
                                    {{ $errors->first('program_studi') }}
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Status Akses -->
                    <section class="akun-form-section">
                        <div class="akun-section-header">
                            <div class="akun-section-icon">
                                <i class="ti ti-shield-check"></i>
                            </div>
                            <div>
                                <h2 class="h5 mb-1">Status Akses</h2>
                                <p class="text-muted small mb-0">
                                    Atur izin mahasiswa untuk menggunakan sistem.
                                </p>
                            </div>
                        </div>

                        <div class="akun-info-box">
                            <div class="row align-items-center g-3">
                                <div class="col-md">
                                    <label for="status_akun" class="form-label mb-1">
                                        Status akun
                                    </label>
                                    <p class="small text-muted mb-0">
                                        Akun aktif dapat masuk dan mengerjakan latihan.
                                        Akun nonaktif tidak dapat masuk ke sistem.
                                    </p>
                                </div>

                                <div class="col-md-4">
                                    <select id="status_akun" name="status_akun"
                                        class="form-select @error('status_akun') is-invalid @enderror">
                                        <option value="aktif" @selected($status === 'aktif')>
                                            Aktif
                                        </option>
                                        <option value="nonaktif" @selected($status === 'nonaktif')>
                                            Nonaktif
                                        </option>
                                    </select>
                                    <div class="invalid-feedback">
                                        {{ $errors->first('status_akun') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Form Actions -->
                <div class="card-footer bg-white p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            @if ($edit && $mahasiswa->percobaan_count === 0)
                                <button type="button" class="btn btn-outline-danger"
                                    data-bs-toggle="modal" data-bs-target="#hapusModal"
                                    data-url="{{ route('akun.destroy', $mahasiswa) }}"
                                    data-nama="{{ $mahasiswa->user->nama }}"
                                    data-nrp="{{ $mahasiswa->nrp }}">
                                    <i class="ti ti-trash me-1"></i> Hapus Akun
                                </button>
                            @else
                                <span class="small text-muted">
                                    <span class="text-danger">*</span> Wajib diisi
                                </span>
                            @endif
                        </div>

                        <div class="d-flex gap-2">
                            <a href="{{ route('akun.index') }}" class="btn btn-light px-4">
                                Batal
                            </a>
                            <button type="submit" class="btn btn-primary px-4"
                                id="simpanMahasiswa">
                                <i class="ti ti-device-floppy me-1"></i>
                                {{ $edit ? 'Simpan Perubahan' : 'Simpan Mahasiswa' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @include('admin.akun._hapus')
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/akun.css') }}">
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/admin/akun/form.js') }}?v=3"></script>
@endsection