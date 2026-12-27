@extends('layouts.index')

@section('title', 'Bank Soal')

@section('content')
    @php
        $ringkasan = [];
        $totalTersedia = 0;
        $totalSoalSiap = 0;

        foreach ($daftar as $pertemuan) {
            $topik = $pertemuan->materi->flatMap(fn ($materi) => $materi->topik);
            $jumlahSiap = $topik->sum('siap_count');
            $jumlahAktif = $pertemuan->materi->where('status_materi', 'published')->flatMap(fn ($materi) => $materi->topik)->sum('siap_count');

            $ringkasan[] = [
                'pertemuan' => $pertemuan,
                'jumlah_topik' => $topik->count(),
                'jumlah_soal' => $topik->sum('soal_count'),
                'jumlah_siap' => $jumlahSiap,
            ];

            if ($jumlahAktif > 0) {
                $totalTersedia++;
            }

            $totalSoalSiap += $jumlahAktif;
        }
    @endphp

    <!-- Page Header -->
    <header class="bank-list-hero mb-4">
        <div class="bank-list-hero-copy">
            <div class="bank-list-eyebrow">MANAJEMEN PEMBELAJARAN</div>
            <h1>Bank Soal</h1>
            <p>Kelola kumpulan soal berdasarkan pertemuan dan topik pembelajaran.</p>
        </div>

        <svg class="bank-list-art" viewBox="0 0 235 160" fill="none" aria-hidden="true" focusable="false">
            <g transform="rotate(-9 94 78)">
                <rect x="37" y="13" width="112" height="134" rx="14" fill="white" stroke="#D5E0F4" />
                <rect x="53" y="30" width="43" height="43" rx="10" fill="#E8EFFD" />
                <rect x="63" y="36" width="25" height="31" rx="4" fill="#416BE0" />
                <path d="M69 44H71 M75 44H82 M69 51H71 M75 51H82 M69 58H71 M75 58H82" stroke="white" stroke-width="2" stroke-linecap="round" />
                <rect x="53" y="85" width="78" height="6" rx="3" fill="#DCE5F7" />
                <rect x="53" y="99" width="62" height="6" rx="3" fill="#E5EBF8" />
                <rect x="53" y="113" width="72" height="6" rx="3" fill="#E5EBF8" />
            </g>
            <g transform="rotate(8 160 105)">
                <rect x="105" y="72" width="108" height="70" rx="12" fill="white" stroke="#D5E0F4" />
                <rect x="120" y="84" width="12" height="12" rx="3" fill="#DCE5F7" />
                <rect x="120" y="101" width="12" height="12" rx="3" fill="#416BE0" />
                <rect x="120" y="118" width="12" height="12" rx="3" fill="#DCE5F7" />
                <path d="M123 107L126 110L130 104" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                <rect x="141" y="88" width="55" height="5" rx="2.5" fill="#C5D1EC" />
                <rect x="141" y="105" width="48" height="5" rx="2.5" fill="#C5D1EC" />
                <rect x="141" y="122" width="40" height="5" rx="2.5" fill="#C5D1EC" />
            </g>
        </svg>
    </header>

    <!-- Ringkasan Bank Soal -->
    <div class="row row-cols-1 row-cols-sm-3 g-3 mb-4">
        <div class="col">
            <div class="card bank-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bank-stat-icon">
                        <i class="ti ti-books" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="small text-muted mb-1">Total Pertemuan</p>
                        <h2 class="h4 fw-bold mb-0">{{ $daftar->count() }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card bank-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bank-stat-icon bank-icon-success">
                        <i class="ti ti-circle-check" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="small text-muted mb-1">Bank Soal Tersedia</p>
                        <h2 class="h4 fw-bold mb-0">{{ $totalTersedia }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card bank-stat-card h-100 mb-0">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bank-stat-icon bank-icon-purple">
                        <i class="ti ti-clipboard-check" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="small text-muted mb-1">Soal Siap Pakai</p>
                        <h2 class="h4 fw-bold mb-0">{{ $totalSoalSiap }}</h2>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($daftar->isNotEmpty())
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 g-lg-4">
            @foreach ($ringkasan as $item)
                @php
                    $pertemuan = $item['pertemuan'];
                    $jumlahTopik = $item['jumlah_topik'];
                    $jumlahSoal = $item['jumlah_soal'];
                    $jumlahSiap = $item['jumlah_siap'];
                    $arsip = $pertemuan->materi->isNotEmpty() && $pertemuan->materi->every(fn ($materi) => $materi->status_materi === 'archived');
                    $job = \Illuminate\Support\Facades\DB::table('job_bank_nlp')
                        ->whereIn('id_materi', $pertemuan->materi->pluck('id_materi'))
                        ->whereIn('status', ['baru', 'queued', 'processing', 'paused'])
                        ->latest('created_at')->first();
                    $tersedia = $jumlahSiap > 0 && !$arsip;
                    $nomor = str_pad($pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
                @endphp

                <div class="col">
                    <article class="card bank-card h-100 mb-0">
                        <div class="card-body d-flex flex-column p-0">
                            <div class="bank-card-head">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                <div class="bank-nomor">{{ $nomor }}</div>
                                <span class="pill {{ $job ? ($job->status === 'paused' ? 'bank-paused' : 'bank-running') : ($tersedia ? 'pill-success' : 'pill-muted') }}">
                                    <span class="bank-status-dot"></span>
                                    {{ $arsip ? 'Diarsipkan' : ($job ? ($job->status === 'paused' ? 'Dijeda' : 'Sedang dibentuk') : ($tersedia ? 'Tersedia' : 'Draf')) }}
                                </span>
                            </div>

                            <div class="bank-card-title">
                                <div class="bank-pertemuan-label mb-1">
                                    Pertemuan {{ $nomor }}
                                </div>
                                <h3 class="h5 fw-semibold text-break mb-0">
                                    {{ $pertemuan->judul_pertemuan }}
                                </h3>
                            </div>

                            </div>
                            <div class="bank-card-main">
                            <div class="bank-card-info mt-auto">
                                <div class="bank-card-metric">
                                    <div class="small text-muted mb-1">
                                        <i class="ti ti-layers-subtract me-1"></i> Topik
                                    </div>
                                    <div class="h5 fw-bold mb-0">{{ $jumlahTopik }}</div>
                                </div>
                                <div class="bank-card-metric">
                                    <div class="small text-muted mb-1">
                                        <i class="ti ti-clipboard-check me-1"></i> Soal siap pakai
                                    </div>
                                    <div class="h5 fw-bold mb-0">{{ $jumlahSiap }}</div>
                                </div>
                            </div>

                            <div @if ($job) hidden @endif class="progress mt-3" style="height: 5px" aria-label="Kesiapan soal">
                                <div class="progress-bar bank-ready-bar" style="width: {{ $jumlahSoal ? min(100, 100 * $jumlahSiap / $jumlahSoal) : 0 }}%"></div>
                            </div>
                            <p class="bank-card-note small text-muted mt-2 mb-0">
                                @if ($job)
                                    Pembentukan bank soal belum selesai.
                                @elseif ($arsip)
                                    Bank soal disimpan dalam arsip.
                                @elseif ($tersedia)
                                    {{ $jumlahSiap }} dari {{ $jumlahSoal }} soal siap digunakan.
                                @elseif ($pertemuan->materi->isEmpty())
                                    Menunggu materi pembelajaran.
                                @elseif ($jumlahSoal > 0)
                                    Belum ada soal siap pakai.
                                @else
                                    Belum memiliki bank soal.
                                @endif
                            </p>

                            <div class="bank-card-footer d-flex align-items-center gap-3 mt-3 pt-3">
                                <a href="{{ ($job ? route('materi.show', $job->id_materi).'?tahap=3' : route('bank.pertemuan', $pertemuan)) }}"
                                    class="bank-detail-link d-flex flex-grow-1 align-items-center
                                        justify-content-between gap-2"
                                    aria-label="Lihat detail pertemuan {{ $nomor }}">
                                    {{ $job ? 'Lihat progres' : 'Lihat detail bank soal' }}
                                    <i class="ti ti-chevron-right" aria-hidden="true"></i>
                                </a>
                            </div>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    @else
        <div class="card mb-0">
            <div class="card-body bank-empty">
                <div class="bank-empty-icon">
                    <i class="ti ti-books" aria-hidden="true"></i>
                </div>
                <h2 class="h5 mb-2">Belum ada pertemuan</h2>
                <p class="text-muted mb-3">
                    Unggah materi untuk mulai membentuk bank soal.
                </p>
                <a href="{{ route('materi.create') }}" class="btn btn-primary">
                    <i class="ti ti-upload me-1"></i> Unggah Materi
                </a>
            </div>
        </div>
    @endif

@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/index.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/finishing.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/header.css') }}?v=1">
@endsection

@section('ExtraJS')

@endsection