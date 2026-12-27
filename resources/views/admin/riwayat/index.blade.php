@extends('layouts.index')
@section('title', 'Riwayat Pengerjaan')

@section('content')
    @php
        $kartuStatistik = [
            ['users', 'Mahasiswa peserta', $statistik['peserta'], 'Pernah memulai latihan'],
            ['clipboard-check', 'Latihan selesai', $statistik['selesai'], 'Seluruh percobaan yang selesai'],
            ['chart-bar', 'Rata-rata ketuntasan',
                $statistik['ketuntasan'] === null ? '—' : number_format($statistik['ketuntasan'], 1, ',', '.') . '%',
                'Seluruh mahasiswa · pertemuan terbit'],
        ];
    @endphp

    <div class="riwayat-page">
        <header class="bank-list-hero mb-4">
            <div class="bank-list-hero-copy">
                <div class="bank-list-eyebrow">MONITORING PEMBELAJARAN</div>
                <h1>Riwayat Pengerjaan</h1>
                <p>Pantau aktivitas dan perkembangan belajar mahasiswa.</p>
            </div>

            <svg class="bank-list-art" viewBox="0 0 235 160" fill="none" aria-hidden="true" focusable="false">
                <g transform="rotate(-9 94 78)">
                    <rect x="37" y="13" width="112" height="134" rx="14" fill="white" stroke="#D5E0F4" />
                    <rect x="53" y="30" width="43" height="43" rx="10" fill="#E8EFFD" />
                    <circle cx="74.5" cy="51.5" r="13" stroke="#416BE0" stroke-width="2.5" />
                    <path d="M74.5 43V52L82 56" stroke="#416BE0" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    <rect x="53" y="85" width="78" height="6" rx="3" fill="#DCE5F7" />
                    <rect x="53" y="99" width="62" height="6" rx="3" fill="#E5EBF8" />
                    <rect x="53" y="113" width="72" height="6" rx="3" fill="#E5EBF8" />
                </g>
                <g transform="rotate(8 160 105)">
                    <rect x="105" y="72" width="108" height="70" rx="12" fill="white" stroke="#D5E0F4" />
                    <rect x="120" y="108" width="14" height="20" rx="4" fill="#6080DF" />
                    <rect x="141" y="96" width="14" height="32" rx="4" fill="#6080DF" />
                    <rect x="162" y="102" width="14" height="26" rx="4" fill="#6080DF" />
                    <rect x="183" y="84" width="14" height="44" rx="4" fill="#18AE96" />
                </g>
            </svg>
        </header>

        <div class="row g-3 mb-4">
            @foreach ($kartuStatistik as [$ikon, $label, $nilai, $catatan])
                <div class="col-md-4">
                    <div class="card h-100 mb-0">
                        <div class="card-body riwayat-index-stat">
                            <div class="d-flex align-items-center gap-3">
                                <span class="riwayat-stat-icon riwayat-stat-{{ $loop->index }}">
                                    <i class="ti ti-{{ $ikon }}" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <div class="small text-muted mb-1">{{ $label }}</div>
                                    <div class="riwayat-stat-nilai fw-bold">{{ $nilai }}</div>
                                </div>
                            </div>
                            <p class="small text-muted mb-0 mt-3">{{ $catatan }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="card mb-0" aria-labelledby="judul-daftar">
            <div class="card-body p-3 p-lg-4">
                <!-- <h2 class="h5 mb-1" id="judul-daftar">Perkembangan Mahasiswa</h2>
                <p class="text-muted small mb-3">{{ $daftar->total() }} mahasiswa · {{ $jumlahPertemuan }} pertemuan terbit</p> -->

                <form class="row g-2 align-items-end mb-4" method="GET" action="{{ route('riwayat.index') }}">
                    <div class="col-lg-5">
                        <label class="form-label" for="q">Cari mahasiswa</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="ti ti-search"></i></span>
                            <input type="search" class="form-control" name="q" id="q"
                                value="{{ $q }}" placeholder="Nama atau NRP">
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-2">
                        <label class="form-label" for="angkatan">Angkatan</label>
                        <select class="form-select" name="angkatan" id="angkatan">
                            <option value="">Semua</option>
                            @foreach ($daftarAngkatan as $tahun)
                                <option value="{{ $tahun }}" @selected((string) $angkatan === (string) $tahun)>{{ $tahun }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="progres">Progres</label>
                        <select class="form-select" name="progres" id="progres">
                            <option value="">Semua progres</option>
                            <option value="belum_mulai" @selected($progres === 'belum_mulai')>Belum mulai</option>
                            <option value="belum_tuntas" @selected($progres === 'belum_tuntas')>Belum tuntas</option>
                            <option value="tuntas" @selected($progres === 'tuntas')>Tuntas semua</option>
                        </select>
                    </div>
                    <div class="col-lg-2 d-flex gap-2">
                        <button class="btn btn-primary flex-fill" type="submit">Cari</button>
                        @if ($q !== '' || $angkatan !== '' || $progres !== '')
                            <a class="btn btn-light" href="{{ route('riwayat.index') }}" aria-label="Reset filter" title="Reset filter">
                                <i class="ti ti-refresh"></i>
                            </a>
                        @endif
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover table-stack align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Ketuntasan pertemuan</th>
                                <th class="text-center">Latihan selesai</th>
                                <th>Aktivitas terakhir</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $m)
                                @php
                                    $nama = $m->user?->nama ?? 'Mahasiswa';
                                    $persen = $jumlahPertemuan ? 100 * $m->pertemuan_tuntas_count / $jumlahPertemuan : 0;
                                    $terakhir = max($m->terakhir_mulai, $m->terakhir_selesai);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3 text-start">
                                            <span class="avatar-inisial riwayat-avatar">{{ mb_strtoupper(mb_substr($nama, 0, 1)) }}</span>
                                            <div class="minw0">
                                                <div class="fw-semibold text-break">{{ $nama }}</div>
                                                <div class="small text-muted">{{ $m->nrp }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Ketuntasan">
                                        <div class="riwayat-progress-cell">
                                            <div class="small fw-semibold mb-2">
                                                {{ $m->pertemuan_tuntas_count }}/{{ $jumlahPertemuan }} pertemuan
                                            </div>
                                            <progress class="riwayat-meter {{ $persen >= 100 ? 'meter-success' : '' }}"
                                                value="{{ min(100, $persen) }}" max="100" aria-label="Persentase ketuntasan"></progress>
                                        </div>
                                    </td>
                                    <td class="text-center fw-semibold" data-label="Latihan selesai">{{ $m->latihan_selesai_count }}</td>
                                    <td class="text-nowrap" data-label="Aktivitas terakhir">
                                        @if ($terakhir)
                                            @php
                                                $waktuAktivitas = \Illuminate\Support\Carbon::parse($terakhir)
                                                    ->timezone('Asia/Jakarta')
                                                    ->locale('id');
                                            @endphp
                                            <div>{{ $waktuAktivitas->translatedFormat('d M Y') }}</div>
                                            <div class="small text-muted">{{ $waktuAktivitas->format('H:i') }} WIB</div>
                                        @else
                                            <span class="text-muted">Belum ada</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('riwayat.show', $m) }}">
                                            Lihat riwayat <i class="ti ti-chevron-right ms-1"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="riwayat-empty">
                                            <i class="ti ti-users"></i>
                                            <h3 class="h6 mb-1">Mahasiswa tidak ditemukan</h3>
                                            <p class="text-muted mb-0">Belum ada mahasiswa atau tidak ada data sesuai filter.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($daftar->hasPages())
                    <div class="riwayat-pagination d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3">
                        <span class="small text-muted">Menampilkan {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }} mahasiswa</span>
                        {{ $daftar->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/riwayat.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/header.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/riwayat-index.css') }}">
@endsection
