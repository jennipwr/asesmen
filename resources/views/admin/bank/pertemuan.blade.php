@extends('layouts.index')

@section('title', 'Topik Bank Soal')

@section('content')
    @php
        $nomorPertemuan = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
        $semuaTopik = $pertemuan->materi->flatMap(fn ($materi) => $materi->topik);
        $jumlahMateri = $pertemuan->materi->count();
        $jumlahTopik = $semuaTopik->count();
        $jumlahSoalSiap = $semuaTopik->sum('siap_count');
        $topikTanpaSoal = $semuaTopik->filter(fn ($topik) => $topik->siap_count < 1)->count();
        $urutanTopik = 0;
    @endphp

    <div class="bank-pertemuan-page">
        <div class="d-flex align-items-center gap-3 mb-3">
            <a class="bank-back" href="{{ route('bank.index') }}" aria-label="Kembali ke Bank Soal">
                <i class="ti ti-chevron-left" aria-hidden="true"></i>
            </a>
            <nav aria-label="Lokasi halaman">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('bank.index') }}">Bank Soal</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Pertemuan {{ $nomorPertemuan }}</li>
                </ol>
            </nav>
        </div>

        <!-- Informasi pertemuan -->
        <header class="bank-meeting-header mb-4">
            <div class="bank-meeting-icon"><i class="ti ti-books" aria-hidden="true"></i></div>
            <div class="minw0">
                <div class="bank-meeting-label mb-1">MANAJEMEN BANK SOAL</div>
                <h1 class="h3 fw-bold text-break mb-1">{{ $pertemuan->judul_pertemuan }}</h1>
                <p class="text-muted mb-0">Kelola soal berdasarkan topik dan subtopik pembelajaran.</p>
            </div>
        </header>

        <!-- Ringkasan bank soal -->
        <div class="bank-summary mb-4">
            <div class="bank-summary-item">
                <div class="bank-summary-icon"><i class="ti ti-layers-subtract" aria-hidden="true"></i></div>
                <div>
                    <span class="bank-summary-label">Total topik</span>
                    <strong class="bank-summary-number">{{ $jumlahTopik }}</strong>
                </div>
            </div>
            <div class="bank-summary-item">
                <div class="bank-summary-icon is-success"><i class="ti ti-clipboard-check" aria-hidden="true"></i></div>
                <div>
                    <span class="bank-summary-label">Soal siap pakai</span>
                    <strong class="bank-summary-number">{{ $jumlahSoalSiap }}</strong>
                </div>
            </div>
            <div class="bank-summary-item">
                <div class="bank-summary-icon {{ $topikTanpaSoal > 0 ? 'is-warning' : 'is-neutral' }}">
                    <i class="ti ti-alert-circle" aria-hidden="true"></i>
                </div>
                <div>
                    <span class="bank-summary-label">Topik tanpa soal siap</span>
                    <strong class="bank-summary-number">{{ $topikTanpaSoal }}</strong>
                </div>
            </div>
        </div>

        <!-- Daftar topik -->
        <section aria-labelledby="judul-daftar-topik">
            <div class="bank-list-toolbar mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1" id="judul-daftar-topik">Daftar topik</h2>
                    <p class="small text-muted mb-0">{{ $jumlahMateri }} materi · {{ $jumlahTopik }} topik</p>
                </div>
                @if ($jumlahTopik > 0)
                    <div class="bank-search">
                        <i class="ti ti-search" aria-hidden="true"></i>
                        <input type="search" class="form-control" id="cariTopik"
                            placeholder="Cari topik atau subtopik..." aria-label="Cari topik atau subtopik"
                            aria-controls="daftarTopik">
                        <button class="bank-search-clear" type="button" id="hapusPencarian"
                            aria-label="Hapus pencarian" hidden><i class="ti ti-x" aria-hidden="true"></i></button>
                    </div>
                @endif
            </div>

            <p id="jumlahHasil" class="small text-muted mb-3" role="status" aria-live="polite" hidden></p>

            <div id="daftarTopik">
                @forelse ($pertemuan->materi as $materi)
                    @php
                        $topikMateri = $materi->topik->sortBy('urutan_topik');
                    @endphp

                    <section class="card bank-material mb-3" data-materi-group
                        aria-labelledby="materi-{{ $materi->getKey() }}">
                        <div class="bank-material-header">
                            <div class="bank-material-icon"><i class="ti ti-file-text" aria-hidden="true"></i></div>
                            <div class="bank-material-title">
                                <div class="bank-material-label">Materi pembelajaran</div>
                                <h3 class="h6 fw-bold text-break mb-0" id="materi-{{ $materi->getKey() }}">
                                    {{ $materi->judul_materi }}
                                </h3>
                            </div>
                            <a class="btn btn-sm btn-outline-primary bank-material-link" href="{{ route('materi.show', $materi) }}">
                                <i class="ti ti-file-text me-1" aria-hidden="true"></i> Lihat materi
                            </a>
                        </div>

                        @if ($topikMateri->isNotEmpty())
                            <div class="bank-topic-columns" aria-hidden="true">
                                <span>Topik dan subtopik</span>
                                <span>Soal siap pakai</span>
                                <span>Aksi</span>
                            </div>
                        @endif

                        @forelse ($topikMateri as $topik)
                            @php
                                $nomorTopik = str_pad((string) ++$urutanTopik, 2, '0', STR_PAD_LEFT);
                                $subtopik = collect($topik->subtopik_json)
                                    ->filter(fn ($nama) => is_string($nama) && trim($nama) !== '')
                                    ->map(fn ($nama) => trim($nama))
                                    ->values();
                                $soalSiap = (int) $topik->siap_count;
                                $ringkasan = $subtopik->implode(' · ') ?: $topik->deskripsi_topik;
                            @endphp

                            <a class="bank-topic-row" href="{{ route('bank.topik', $topik) }}" data-topik-row
                                data-search="{{ $topik->nama_topik . ' ' . $subtopik->implode(' ') . ' ' . $topik->deskripsi_topik }}">
                                <div class="bank-topic-main">
                                    <span class="bank-topic-number">{{ $nomorTopik }}</span>
                                    <div class="minw0">
                                        <h4 class="bank-topic-name">{{ $topik->nama_topik }}</h4>
                                        @if (filled($ringkasan))
                                            <p class="bank-topic-description">{{ $ringkasan }}</p>
                                        @else
                                            <p class="bank-topic-description">Belum ada ringkasan topik.</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="bank-topic-stock">
                                    <span class="bank-stock-count {{ $soalSiap > 0 ? 'is-ready' : 'is-empty' }}">
                                        <i class="ti {{ $soalSiap > 0 ? 'ti-circle-check' : 'ti-circle-minus' }}" aria-hidden="true"></i>
                                        {{ $soalSiap }} soal
                                    </span>
                                    <span class="bank-stock-caption">{{ $soalSiap > 0 ? 'Siap pakai' : 'Belum tersedia' }}</span>
                                </div>
                                <span class="bank-topic-action">
                                    <span>Lihat soal</span><i class="ti ti-chevron-right" aria-hidden="true"></i>
                                </span>
                            </a>
                        @empty
                            <div class="bank-empty">
                                <div class="bank-empty-icon"><i class="ti ti-layers-subtract" aria-hidden="true"></i></div>
                                <h4 class="h6 fw-bold mb-1">Belum ada topik</h4>
                                <p class="small text-muted mb-0">Hasil ekstraksi materi ini belum tersedia.</p>
                            </div>
                        @endforelse
                    </section>
                @empty
                    <div class="card bank-material mb-0">
                        <div class="bank-empty">
                            <div class="bank-empty-icon"><i class="ti ti-file-off" aria-hidden="true"></i></div>
                            <h3 class="h5 fw-bold mb-1">Belum ada materi</h3>
                            <p class="text-muted mb-0">Pertemuan ini belum memiliki materi atau topik.</p>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="card bank-material mb-0" id="topikTidakDitemukan" hidden>
                <div class="bank-empty">
                    <div class="bank-empty-icon"><i class="ti ti-search" aria-hidden="true"></i></div>
                    <h3 class="h5 fw-bold mb-1">Topik tidak ditemukan</h3>
                    <p class="small text-muted mb-0">Coba gunakan kata kunci pencarian yang lain.</p>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/pertemuan.css') }}?v=3">
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/admin/bank/pertemuan.js') }}?v=2"></script>
@endsection
