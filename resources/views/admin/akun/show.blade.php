@extends('layouts.index')

@section('title', 'Detail Mahasiswa')

@section('content')
    @php
        $user = $mahasiswa->user;
        $aktif = $user->status_akun === 'aktif';
        $inisial = collect(preg_split('/\s+/u', trim($user->nama), -1, PREG_SPLIT_NO_EMPTY))
            ->take(2)->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
    @endphp
    <div class="detail-mahasiswa">
        <nav class="d-flex align-items-center gap-3 mb-4" aria-label="Breadcrumb">
            <a class="dm-back" href="{{ route('akun.index') }}" aria-label="Kembali ke Data Mahasiswa"><i class="ti ti-chevron-left"></i></a>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('akun.index') }}">Data Mahasiswa</a></li>
                <li class="breadcrumb-item active" aria-current="page">Detail Mahasiswa</li>
            </ol>
        </nav>
        <!-- <header class="mb-3">
            <h1 class="h3 mb-1">Detail Mahasiswa</h1>
            <p class="text-muted mb-0">Informasi mahasiswa dan akun yang terdaftar.</p>
        </header> -->
        <section class="dm-card">
            <div class="dm-identity">
                <div class="dm-avatar" aria-hidden="true">{{ $inisial }}</div>
                <div class="dm-name">
                    <h2 class="h4 mb-1">{{ $user->nama }}</h2>
                    <p class="text-muted mb-1">{{ $mahasiswa->nrp }}</p>
                    <span class="dm-status {{ $aktif ? 'dm-active' : 'dm-inactive' }}"><span></span>Akun {{ $user->status_akun }}</span>
                </div>
                <a class="btn btn-primary dm-edit" href="{{ route('akun.edit', $mahasiswa) }}"><i class="ti ti-edit me-1"></i> Edit mahasiswa</a>
            </div>
            <div class="dm-body">
                <h2 class="h5 mb-2">Informasi mahasiswa</h2>
                <dl class="dm-data mb-0">
                    <div><dt>Nama lengkap</dt><dd>{{ $user->nama }}</dd></div>
                    <div><dt>NRP</dt><dd>{{ $mahasiswa->nrp }}</dd></div>
                    <div><dt>Alamat email</dt><dd>{{ $user->email }}</dd></div>
                    <div><dt>Program studi</dt><dd>{{ $mahasiswa->program_studi ?? '—' }}</dd></div>
                    <div><dt>Angkatan</dt><dd>{{ $mahasiswa->angkatan ?? '—' }}</dd></div>
                    <div><dt>Status akun</dt><dd>{{ ucfirst($user->status_akun) }}</dd></div>
                </dl>
                <h2 class="h5 mt-4 mb-3">Riwayat latihan</h2>
                <div class="dm-history-row">
                    <div>
                        <div class="dm-label">Percobaan latihan</div>
                        <div class="fw-semibold">{{ number_format($mahasiswa->percobaan_count, 0, ',', '.') }} percobaan</div>
                    </div>
                    <a class="btn dm-history" href="{{ route('riwayat.show', $mahasiswa) }}">Lihat riwayat <i class="ti ti-arrow-right ms-1"></i></a>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/akun.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/akun-detail.css') }}">
@endsection
