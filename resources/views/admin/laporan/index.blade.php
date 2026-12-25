@extends('layouts.index')

@section('title', 'Laporan Soal')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/laporan-detail.css') }}">
@endsection

@section('content')
@php
    $statuses = [
        'menunggu_admin' => ['Menunggu admin', '#DFA33E'],
        'gagal' => ['Pemeriksaan gagal', '#F18C72'],
        'menunggu' => ['Dalam antrean', '#A4ACBD'],
        'diproses' => ['Sedang diperiksa', '#5D87FF'],
        'selesai' => ['Selesai', '#18AD98'],
    ];

    $isPreview = $preview ?? false;
    $params = $isPreview ? ['preview' => 1] : [];
@endphp

{{-- Hero Header & Breadcrumb --}}
<header class="report-hero mb-3">
    <h1 class="h2 fw-bold mb-2">Laporan Soal</h1>
    <p class="text-muted mb-2">Pantau dan tindak lanjuti laporan soal bermasalah dari mahasiswa.</p>
    <nav aria-label="Lokasi halaman">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item">
                <a href="{{ route('admin.dashboard') }}">Beranda</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Laporan Soal</li>
        </ol>
    </nav>
</header>

@if ($isPreview)
    <p class="small text-muted">
        Mode preview · <a href="{{ route('laporan.index') }}">Keluar preview</a>
    </p>
@endif

{{-- Ringkasan Statistik per Status --}}
<div class="report-stats mb-3">
    @foreach ($statuses as $key => [$label, $color])
        @php
            $filterUrl = route('laporan.index', $params + [
                'q' => $q,
                'status' => $status === $key ? '' : $key,
            ]);
        @endphp
        <a
            class="report-stat {{ $status === $key ? 'selected' : '' }}"
            href="{{ $filterUrl }}"
        >
            <strong>{{ $ringkasan[$key] ?? 0 }}</strong>
            <span>
                <i class="report-dot" style="--dot: {{ $color }}"></i>{{ $label }}
            </span>
        </a>
    @endforeach
</div>

{{-- Tabel Daftar Laporan --}}
<section class="card mb-0">
    <div class="card-body p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Daftar Laporan</h2>
            <span class="small text-muted">{{ $daftar->total() }} laporan</span>
        </div>

        {{-- Filter Pencarian --}}
        <form method="GET" class="report-filter mb-3" role="search">
            @if ($isPreview)
                <input type="hidden" name="preview" value="1">
            @endif

            <input
                class="form-control"
                name="q"
                value="{{ $q }}"
                placeholder="Cari soal, pelapor, atau NRP..."
                aria-label="Cari laporan"
            >

            <select class="form-select" name="status" aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => [$label, $color])
                    <option value="{{ $key }}" @selected($status === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button class="btn btn-outline-primary">Cari</button>
        </form>

        <div class="table-responsive">
            <table class="table align-middle report-table">
                <thead>
                    <tr>
                        <th>Soal / Pelapor</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $l)
                        @php
                            $state = $statuses[$l->status_laporan] ?? [$l->status_laporan, '#A4ACBD'];
                            if ($l->status_laporan === 'menunggu_admin' && $l->pemeriksaan->first()?->keputusan_akhir === 'revise') {
                                $state = ['Menunggu perbaikan', '#DFA33E'];
                            }
                            $pertanyaanRingkas = \Illuminate\Support\Str::limit($l->soalPercobaan->pertanyaan_snapshot, 120);
                            $kategoriLabel = ucfirst(str_replace('_', ' ', $l->kategori));
                            $detailUrl = $isPreview
                                ? route('laporan.index', ['preview' => 1, 'contoh' => $l->getKey()])
                                : route('laporan.show', $l);
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $pertanyaanRingkas }}</div>
                                <small class="text-muted">
                                    {{ $l->pelapor->user->nama }} · {{ $l->nrp_pelapor }} · {{ $l->created_at->format('d/m/Y') }}
                                </small>
                            </td>
                            <td>{{ $kategoriLabel }}</td>
                            <td>
                                <span class="report-state">
                                    <i class="report-dot" style="--dot: {{ $state[1] }}"></i>{{ $state[0] }}
                                </span>
                            </td>
                            <td>
                                <a data-report-open class="text-primary fw-semibold" href="{{ $detailUrl }}">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                Tidak ada laporan yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $daftar->links() }}
    </div>
</section>

{{-- Dialog Detail Laporan --}}
<dialog id="report-dialog" aria-labelledby="report-title">
    <div id="report-dialog-content"></div>
</dialog>
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/laporan-admin.js') }}" defer></script>
@endsection