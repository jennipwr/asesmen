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

            $ringkasan[] = [
                'pertemuan' => $pertemuan,
                'jumlah_topik' => $topik->count(),
                'jumlah_soal' => $topik->sum('soal_count'),
                'jumlah_siap' => $jumlahSiap,
            ];

            if ($jumlahSiap > 0) {
                $totalTersedia++;
            }

            $totalSoalSiap += $jumlahSiap;
        }
    @endphp

    <!-- Page Header -->
    <header class="bank-page-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bank-header-icon">
                    <i class="ti ti-books" aria-hidden="true"></i>
                </div>
                <div>
                    <div class="bank-header-label mb-1">MANAJEMEN PEMBELAJARAN</div>
                    <h1 class="h3 fw-bold mb-1">Bank Soal</h1>
                    <p class="text-muted mb-0">
                        Kelola kumpulan soal berdasarkan pertemuan dan topik pembelajaran.
                    </p>
                </div>
            </div>

            <nav aria-label="Lokasi halaman">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('admin.dashboard') }}">Beranda</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Bank Soal</li>
                </ol>
            </nav>
        </div>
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
                    $tersedia = $jumlahSiap > 0;
                    $nomor = str_pad($pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
                @endphp

                <div class="col">
                    <article class="card bank-card h-100 mb-0">
                        <div class="card-body d-flex flex-column p-3 p-lg-4">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                <div class="bank-nomor">{{ $nomor }}</div>
                                <span class="pill {{ $tersedia ? 'pill-success' : 'pill-muted' }}">
                                    <span class="bank-status-dot"></span>
                                    {{ $tersedia ? 'Tersedia' : 'Draft' }}
                                </span>
                            </div>

                            <div class="bank-card-title mb-3">
                                <div class="bank-pertemuan-label mb-1">
                                    Pertemuan {{ $nomor }}
                                </div>
                                <h3 class="h5 fw-semibold text-break mb-0">
                                    {{ $pertemuan->judul_pertemuan }}
                                </h3>
                            </div>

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

                            <p class="bank-card-note small text-muted mt-3 mb-0">
                                @if ($tersedia)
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
                                <a href="{{ route('bank.pertemuan', $pertemuan) }}"
                                    class="bank-detail-link d-flex flex-grow-1 align-items-center
                                        justify-content-between gap-2"
                                    aria-label="Lihat detail pertemuan {{ $nomor }}">
                                    Lihat Detail
                                    <i class="ti ti-chevron-right" aria-hidden="true"></i>
                                </a>

                                <button type="button" class="bank-action-delete"
                                    data-bs-toggle="modal"
                                    data-bs-target="#konfirmasi-hapus-pertemuan"
                                    data-hapus-url="{{ route('bank.pertemuan.destroy', $pertemuan) }}"
                                    data-nama-pertemuan="{{ $pertemuan->judul_pertemuan }}"
                                    data-nomor-pertemuan="{{ $nomor }}"
                                    aria-label="Hapus pertemuan {{ $nomor }}"
                                    title="Hapus pertemuan">
                                    <i class="ti ti-trash" aria-hidden="true"></i>
                                </button>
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

    <!-- Modal Konfirmasi Hapus -->
    @if ($daftar->isNotEmpty())
        <div class="modal fade bank-modal" id="konfirmasi-hapus-pertemuan"
            tabindex="-1" aria-labelledby="judul-konfirmasi-hapus"
            aria-describedby="pesan-konfirmasi-hapus" aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" id="form-hapus-pertemuan">
                    @csrf
                    @method('DELETE')

                    <div class="modal-body p-4">
                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn-close"
                                data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="text-center mb-4">
                            <div class="bank-modal-icon">
                                <i class="ti ti-trash" aria-hidden="true"></i>
                            </div>
                            <h2 class="h4 mb-2" id="judul-konfirmasi-hapus">
                                Hapus pertemuan?
                            </h2>
                            <p class="text-muted mb-0" id="pesan-konfirmasi-hapus">
                                Materi, topik, dan seluruh bank soal pada pertemuan ini
                                akan dihapus secara permanen.
                            </p>
                        </div>

                        <div class="bank-modal-info d-flex align-items-center gap-3 mb-3">
                            <div class="bank-nomor" data-nomor-dipilih></div>
                            <div class="minw0">
                                <div class="small text-muted mb-1">Pertemuan yang dipilih</div>
                                <div class="fw-semibold text-break" data-pertemuan-dipilih></div>
                            </div>
                        </div>

                        <div class="bank-warning d-flex align-items-start gap-2">
                            <i class="ti ti-alert-triangle fs-5" aria-hidden="true"></i>
                            <span class="small">
                                Tindakan ini tidak dapat dibatalkan.
                                Pastikan pertemuan yang dipilih sudah benar.
                            </span>
                        </div>
                    </div>

                    <div class="modal-footer border-0 px-4 pb-4 pt-0">
                        <button type="button" class="btn btn-light flex-fill"
                            data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn bank-btn-hapus flex-fill" disabled>
                            Hapus Pertemuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Gagal Hapus -->
    @if (session('hapus_pertemuan_error'))
        <div class="modal fade bank-modal" id="error-hapus-pertemuan"
            tabindex="-1" aria-labelledby="judul-error-hapus"
            aria-describedby="pesan-error-hapus" aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body p-4">
                        <div class="d-flex justify-content-end">
                            <button type="button" class="btn-close"
                                data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="text-center mb-3">
                            <div class="bank-modal-icon bank-modal-icon-warning">
                                <i class="ti ti-alert-triangle" aria-hidden="true"></i>
                            </div>
                            <h2 class="h4 mb-2" id="judul-error-hapus">
                                Pertemuan tidak bisa dihapus
                            </h2>
                            <p class="text-muted mb-0" id="pesan-error-hapus">
                                {{ session('hapus_pertemuan_error') }}
                            </p>
                        </div>
                    </div>

                    <div class="modal-footer border-0 px-4 pb-4 pt-0">
                        <button type="button" class="btn btn-primary w-100"
                            data-bs-dismiss="modal">
                            Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/index.css') }}">
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/admin/bank/index.js') }}"></script>
@endsection