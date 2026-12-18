@extends('layouts.index')

@section('title', 'Data Mahasiswa')

@section('content')
    <!-- Page Header -->
    <div class="akun-page-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="akun-header-icon"><i class="ti ti-users" aria-hidden="true"></i></div>
            <div>
                <div class="akun-header-label mb-1">MANAJEMEN PENGGUNA</div>
                <h1 class="h3 fw-bold mb-1">Data Mahasiswa</h1>
                <p class="text-muted mb-0">Kelola akun dan akses mahasiswa.</p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal"
                    data-bs-target="#imporMahasiswaModal">
                <i class="ti ti-upload me-1"></i>
                Impor CSV
            </button>
            <a href="{{ route('akun.create') }}" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i>
                Tambah Mahasiswa
            </a>
        </div>
    </div>

    <!-- Daftar Mahasiswa -->
    <div class="card akun-card">
        <div class="card-body p-3 p-lg-4">

            <!-- Table Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="h5 mb-1">Daftar Mahasiswa</h2>
                    <p class="text-muted small mb-0">
                        {{ $daftar->total() }} mahasiswa terdaftar
                        {{ $q ? 'sesuai pencarian' : 'dalam sistem' }}.
                    </p>
                </div>
                <form method="GET" action="{{ route('akun.index') }}" class="akun-search" role="search">
                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="ti ti-search"></i>
                        </span>
                        <input type="search" class="form-control" name="q" value="{{ $q }}"
                               placeholder="Cari mahasiswa..." aria-label="Cari NRP, nama, atau email">
                        <button type="submit" class="btn btn-primary">Cari</button>
                    </div>
                    @if ($q !== '')
                        <a href="{{ route('akun.index') }}" class="btn btn-light">Reset</a>
                    @endif
                </form>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-stack akun-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>NRP</th>
                            <th>Program Studi</th>
                            <th>Angkatan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftar as $mahasiswa)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-inisial akun-avatar" aria-hidden="true">
                                            {{ mb_strtoupper(
                                                mb_substr($mahasiswa->user->nama, 0, 1)
                                            ) }}
                                        </div>
                                        <div class="minw0 text-start">
                                            <div class="fw-semibold">{{ $mahasiswa->user->nama }}</div>
                                            <div class="small text-muted text-break">{{ $mahasiswa->user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="NRP">{{ $mahasiswa->nrp }}</td>
                                <td data-label="Program Studi">{{ $mahasiswa->program_studi ?? '—' }}</td>
                                <td data-label="Angkatan">{{ $mahasiswa->angkatan ?? '—' }}</td>
                                <td data-label="Status">
                                    @if ($mahasiswa->user->status_akun === 'aktif')
                                        <span class="pill pill-success">
                                            <span class="status-dot"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="pill pill-muted">
                                            <span class="status-dot"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-2">

                                        <!-- Detail -->
                                        <a href="{{ route('akun.show', $mahasiswa) }}"
                                           class="akun-action action-detail" title="Detail mahasiswa"
                                           aria-label="Detail mahasiswa">
                                            <i class="ti ti-eye"></i>
                                        </a>

                                        <!-- Edit -->
                                        <a href="{{ route('akun.edit', $mahasiswa) }}"
                                           class="akun-action action-edit" title="Edit mahasiswa"
                                           aria-label="Edit mahasiswa">
                                            <i class="ti ti-pencil"></i>
                                        </a>

                                        <!-- Hapus -->
                                        <button type="button" class="akun-action action-delete"
                                                data-bs-toggle="modal" data-bs-target="#hapusModal"
                                                data-url="{{ route('akun.destroy', $mahasiswa) }}"
                                                data-nama="{{ $mahasiswa->user->nama }}"
                                                data-nrp="{{ $mahasiswa->nrp }}"
                                                @disabled($mahasiswa->percobaan_count > 0)
                                                title="{{ $mahasiswa->percobaan_count > 0
                                                    ? 'Sudah memiliki riwayat latihan'
                                                    : 'Hapus akun' }}"
                                                aria-label="Hapus {{ $mahasiswa->user->nama }}">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="akun-empty">
                                        <div class="akun-empty-icon">
                                            <i class="ti ti-users"></i>
                                        </div>
                                        <h3 class="h5 mb-2">
                                            {{ $q !== ''
                                                ? 'Mahasiswa tidak ditemukan'
                                                : 'Belum ada mahasiswa' }}
                                        </h3>
                                        <p class="text-muted mb-3">
                                            {{ $q !== ''
                                                ? 'Coba gunakan kata kunci yang lain.'
                                                : 'Tambahkan mahasiswa secara manual atau melalui CSV.' }}
                                        </p>
                                        @if ($q !== '')
                                            <a href="{{ route('akun.index') }}" class="btn btn-light">Reset Pencarian</a>
                                        @else
                                            <a href="{{ route('akun.create') }}" class="btn btn-primary">Tambah Mahasiswa</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($daftar->total() > 0)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-4">
                    <span class="small text-muted">
                        Menampilkan {{ $daftar->firstItem() ?? 0 }}–{{ $daftar->lastItem() ?? 0 }}
                        dari {{ $daftar->total() }} mahasiswa.
                    </span>
                    {{ $daftar->links() }}
                </div>
            @endif
        </div>
    </div>
    @include('admin.akun._impor')
    @include('admin.akun._hapus')
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/akun.css') }}">
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/admin/akun/impor.js') }}"></script>
@endsection
