@extends('layouts.index')

@section('title', 'Riwayat Hasil')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-admin.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-mahasiswa.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-riwayat.css') }}">
@endsection

@section('content')
<div class="rh-page rh-index">
    {{-- Hero Header --}}
    <header class="dash-hero rh-index-hero">
        <div class="dash-hero-copy">
            <div class="rh-index-eyebrow">EVALUASI PEMBELAJARAN</div>
            <h1>Riwayat Hasil</h1>
            <p>Lihat kembali hasil latihan dan perkembangan belajarmu.</p>

            @php
                $mahasiswaRiwayat = request()->user()->mahasiswa()->firstOrFail();
                $latihanSelesai = $mahasiswaRiwayat->percobaan()
                    ->where('status_percobaan', 'selesai')
                    ->whereHas('pertemuan', fn ($p) => $p->where('status_pertemuan', 'published'));
                $jumlahLatihanSelesai = (clone $latihanSelesai)->count();
                $jumlahPertemuanDievaluasi = (clone $latihanSelesai)
                    ->where('status_hasil', 'final')
                    ->whereNotNull('nilai_akhir')
                    ->distinct()
                    ->count('id_pertemuan');
            @endphp

            <div class="rh-hero-summary">
                <div class="rh-hero-stat">
                    <span class="rh-hero-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="5" y="3" width="14" height="18" rx="3" />
                            <path d="m8 10 3 3 5-6 M8 17h8" />
                        </svg>
                    </span>
                    <span><strong>{{ $jumlahLatihanSelesai }} latihan</strong> selesai</span>
                </div>

                <div class="rh-hero-stat">
                    <span class="rh-hero-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 5C9 2 5 3 2 4v16c4-2 7-1 10 1 3-2 6-3 10-1V4c-3-1-7-2-10 1v16 M5 8l4 1 M15 9l4-1 M5 13l4 1 M15 14l4-1" />
                        </svg>
                    </span>
                    <span><strong>{{ $jumlahPertemuanDievaluasi }} pertemuan</strong> dievaluasi</span>
                </div>
            </div>
        </div>
        <svg class="rh-hero-art" viewBox="0 0 235 160" aria-hidden="true">
            <g transform="rotate(-8 105 80)">
                <rect x="53" y="21" width="108" height="130" rx="13" fill="#dce5f5" opacity=".4" />
                <rect x="50" y="15" width="108" height="130" rx="13" fill="#ffffff" stroke="#d7e1f0" />
                <rect x="82" y="7" width="44" height="18" rx="5" fill="#6386e6" />
                <path d="M 67 48 L 71 52 L 78 44 M 67 69 L 71 73 L 78 65" fill="none" stroke="#19a88c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M 88 48 H 139 M 88 69 H 139" fill="none" stroke="#d7e1f4" stroke-width="5" stroke-linecap="round" />
                <rect x="68" y="112" width="13" height="17" rx="3" fill="#6386e6" />
                <rect x="87" y="101" width="13" height="28" rx="3" fill="#6386e6" />
                <rect x="106" y="108" width="13" height="21" rx="3" fill="#6386e6" />
                <rect x="125" y="88" width="13" height="41" rx="3" fill="#19a88c" />
            </g>
            <circle cx="160" cy="105" r="30" fill="#ddfaf4" stroke="#ffffff" stroke-width="4" />
            <circle cx="160" cy="105" r="18" fill="none" stroke="#08705d" stroke-width="2.5" />
            <path d="M 160 91 V 105 L 170 111" fill="none" stroke="#08705d" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </header>

    @if (isset($grafik, $adaHasilFinal))
        @include('mahasiswa._grafik-riwayat')
    @endif

    {{-- Riwayat pertemuan --}}
    <section class="rh-panel rh-history-panel" aria-labelledby="rh-history-title">
        <div class="rh-toolbar">
            <div>
                <h2 id="rh-history-title">Riwayat pertemuan</h2>
                <p>{{ $riwayat->count() }} pertemuan ditampilkan</p>
            </div>

            <form method="GET" action="{{ route('latihan.riwayat') }}" class="rh-filters">
                <div class="rh-filter-control">
                    <i class="ti ti-archive" aria-hidden="true"></i>
                    <select name="arsip" class="form-select" aria-label="Status materi"
                        onchange="this.form.elements.pertemuan.value = ''; this.form.submit()">
                        <option value="aktif" @selected(($filter['arsip'] ?? 'aktif') === 'aktif')>Materi aktif</option>
                        <option value="arsip" @selected(($filter['arsip'] ?? '') === 'arsip')>Materi diarsipkan</option>
                        <option value="semua" @selected(($filter['arsip'] ?? '') === 'semua')>Semua materi</option>
                    </select>
                </div>
                <div class="rh-filter-control">
                    <i class="ti ti-filter" aria-hidden="true"></i>
                    <select
                        name="pertemuan"
                        class="form-select"
                        aria-label="Pertemuan"
                        onchange="this.form.submit()"
                    >
                        <option value="">Semua pertemuan</option>
                        @foreach ($daftarPertemuan as $p)
                            <option
                                value="{{ $p->getKey() }}"
                                @selected(($filter['pertemuan'] ?? '') == $p->getKey())
                            >
                                Pertemuan {{ $p->nomor_pertemuan }}{{ $p->status_pertemuan === 'archived' ? ' (Arsip)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="rh-filter-control">
                    <i class="ti ti-calendar" aria-hidden="true"></i>
                    @include('mahasiswa._riwayat-tanggal')
                </div>
                <div class="rh-filter-control">
                    <i class="ti ti-sort-descending" aria-hidden="true"></i>

                    <select
                        name="urut"
                        class="form-select"
                        aria-label="Urutan"
                        onchange="this.form.submit()"
                    >
                        <option value="terbaru">Terbaru</option>
                        <option value="nomor" @selected(($filter['urut'] ?? '') === 'nomor')>
                            Nomor pertemuan
                        </option>
                    </select>
                </div>

                <noscript>
                    <button class="btn btn-primary">Terapkan</button>
                </noscript>
            </form>
        </div>

        <div class="rh-history-list">
            {{-- Daftar Riwayat Pertemuan --}}
            @forelse ($riwayat as $r)
                @php
                    $nomor = str_pad($r['pertemuan']->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
                    $tanggalTerakhir = $r['terakhir']?->locale('id')->translatedFormat('d F Y') ?? '—';
                    $nilaiAkhir = $r['hasil']
                        ? number_format($r['hasil']->nilai_akhir, 2, ',', '.') . '%'
                        : '—';
                    $detailUrl = route('latihan.riwayat.detail', [
                        'pertemuan' => $r['pertemuan'],
                        'tanggal' => $tanggal,
                    ]);
                @endphp

                <article class="rh-meeting">
                    <div class="rh-number rh-{{ $r['status'][1] }}">
                        <small>PERTEMUAN</small>
                        <strong>{{ $nomor }}</strong>
                    </div>

                    <div class="rh-info">
                        <h3>{{ $r['pertemuan']->judul_pertemuan }}</h3>
                        @if ($r['pertemuan']->status_pertemuan === 'archived')
                            <span class="rh-status rh-neutral">Materi diarsipkan</span>
                        @endif
                        <span class="rh-status rh-{{ $r['status'][1] }}">{{ $r['status'][0] }}</span>
                        <p>{{ $r['jumlah'] }} percobaan · Terakhir dikerjakan {{ $tanggalTerakhir }}</p>
                    </div>

                    <div class="rh-score">
                        <small>Nilai final terakhir</small>
                        <strong>{{ $nilaiAkhir }}</strong>
                    </div>

                    <a class="btn btn-light-primary rh-action" href="{{ $detailUrl }}">
                        Lihat riwayat <i class="ti ti-arrow-right"></i>
                    </a>
                </article>
            @empty
                <div class="rh-empty">
                    <i class="ti ti-history"></i>
                    <h3>Belum ada riwayat yang sesuai</h3>
                    <p>Coba ubah filter atau mulai latihan pada pertemuan yang tersedia.</p>
                    <a href="{{ route('latihan.riwayat') }}">Reset filter</a>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection

@section('ExtraJS')
        <script src="{{ asset('assets/js/dashboard-mahasiswa.js') }}" defer></script>
@endsection
