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

<header class="report-hero mb-4">
    <div>
        <div class="report-eyebrow">MONITORING PEMBELAJARAN</div>
        <h1>Laporan Soal</h1>
        <p class="text-muted mb-0">Pantau pemeriksaan dan tindak lanjuti laporan soal bermasalah dari mahasiswa.</p>
    </div>
    <svg class="report-illustration" viewBox="0 0 140 120" aria-hidden="true">
        <g transform="translate(30 12) rotate(-8 37 48)">
            <rect width="74" height="100" rx="10" fill="white" stroke="#d6dfef"/>
            <rect x="20" y="-5" width="34" height="13" rx="4" fill="#6584dc"/>
            <path d="M17 23 V46 M17 24 H38 L32 31 L38 38 H17" fill="none" stroke="#5579d6" stroke-width="3" stroke-linejoin="round"/>
            <path d="M17 56 H59 M17 69 H53 M17 82 H59" stroke="#dbe4f5" stroke-width="5" stroke-linecap="round"/>
        </g>
        <circle cx="104" cy="91" r="21" fill="#fff0db" stroke="white" stroke-width="3"/>
        <path d="M104 80 V93 M104 99 V101" stroke="#b87925" stroke-width="3" stroke-linecap="round"/>
    </svg>
</header>

@if ($isPreview)
    <p class="small text-muted">
        Mode preview · <a href="{{ route('laporan.index') }}">Keluar preview</a>
    </p>
@endif

@php
    $statVisual = [
        'menunggu_admin' => ['flag', 'Perlu ditindaklanjuti'],
        'gagal' => ['alert-circle', 'Perlu diperiksa ulang'],
        'menunggu' => ['clock', 'Menunggu proses NLP'],
        'diproses' => ['refresh', 'Diproses oleh NLP'],
        'selesai' => ['circle-check', 'Laporan ditangani'],
    ];
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h5 mb-0">Ringkasan laporan</h2>
    <span class="small text-muted">{{ collect($ringkasan)->sum() }} total laporan</span>
</div>
<div class="report-stats mb-4">
    @foreach ($statuses as $key => [$label, $color])
        @php
            $filterUrl = route('laporan.index', $params + [
                'q' => $q,
                'status' => $status === $key ? '' : $key,
            ]);
        @endphp
        <a class="report-stat report-tone-{{ $key }} {{ $status === $key ? 'selected' : '' }}"
            href="{{ $filterUrl }}">
            <div class="report-stat-heading">
                <span class="report-stat-icon"><i class="ti ti-{{ $statVisual[$key][0] }}"></i></span>
                <span>{{ $label }}</span>
            </div>
            <strong>{{ $ringkasan[$key] ?? 0 }}</strong>
            <small>{{ $statVisual[$key][1] }}</small>
        </a>
    @endforeach
</div>

{{-- Tabel Daftar Laporan --}}
<section class="card report-list mb-0">
    <div class="card-body p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="report-list-icon"><i class="ti ti-flag"></i></span>
                <div>
                    <h2 class="h5 mb-1">Daftar Laporan</h2>
                    <p class="small text-muted mb-0">Kelola laporan dan hasil pemeriksaan soal.</p>
                </div>
            </div>
            <span class="small text-muted">{{ $daftar->total() }} laporan</span>
        </div>

        {{-- Filter Pencarian --}}
        <form method="GET" class="report-filter mb-3" role="search">
            @if ($isPreview)
                <input type="hidden" name="preview" value="1">
            @endif

            <div class="report-search">
                <i class="ti ti-search" aria-hidden="true"></i>
                <input
                class="form-control"
                name="q"
                value="{{ $q }}"
                placeholder="Cari soal, pelapor, atau NRP..."
                aria-label="Cari laporan"
                >
            </div>

            <select class="form-select" name="status" aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach ($statuses as $key => [$label, $color])
                    <option value="{{ $key }}" @selected($status === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button class="btn btn-primary">Cari</button>
        </form>

        <div class="table-responsive">
            <table class="table align-middle report-table">
                <thead>
                    <tr>
                        <th>Soal / Pelapor</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Dilaporkan</th>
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
                                    {{ $l->pelapor->user->nama }} · {{ $l->nrp_pelapor }}
                                </small>
                            </td>
                            <td>{{ $kategoriLabel }}</td>
                            <td>
                                <span class="report-state report-tone-{{ $l->status_laporan }}">
                                    <i class="report-dot" ></i>{{ $state[0] }}
                                </span>
                            </td>
                            <td class="text-nowrap">
                                {{ $l->created_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}
                                <small class="d-block text-muted">{{ $l->created_at->copy()->timezone('Asia/Jakarta')->format('H.i') }} WIB</small>
                            </td>
                            <td>
                                <a data-report-open class="btn btn-sm btn-outline-primary text-nowrap" href="{{ $detailUrl }}">
                                    Detail <i class="ti ti-chevron-right"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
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