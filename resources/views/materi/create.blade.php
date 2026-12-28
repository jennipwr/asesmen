@extends('layouts.index')
@section('title', 'Pertemuan & Pengelolaan Materi')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/materi-upload.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('assets/css/materi-latihan.css') }}?v=5">
    <link rel="stylesheet" href="{{ asset('assets/css/materi/upload-polish.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/materi/ekstraksi.css') }}">
@endsection

@section('content')
@php
    // Kompatibel dengan controller lama yang belum menggunakan withCount('materi').
    if ($pertemuan->contains(fn ($p) => !array_key_exists('materi_count', $p->getAttributes()))) {
        $pertemuan->loadCount('materi');
    }
    $pertemuan = $pertemuan->keyBy('nomor_pertemuan');
    $terpakai = $pertemuan->filter(fn ($p) => (int) $p->materi_count > 0)->keys();
    $jumlahTersedia = collect(range(1, 16))->reject(fn ($nomor) => $terpakai->contains($nomor))->count();
@endphp
<div id="materi-nlp" data-blueprint="{{ route('materi.nlp.blueprint') }}" data-pantau="{{ route('materi.nlp.pantau') }}" data-ekstraksi="{{ route('materi.nlp.ekstraksi') }}" data-buang="{{ route('materi.nlp.buang') }}" data-mulai="{{ route('materi.nlp.mulai') }}" data-kembali="{{ route('materi.index') }}">
    <div class="upload-page-heading mb-3">
        <a class="btn-back materi-back" href="{{ route('materi.index') }}" aria-label="Kembali ke Pertemuan dan Materi">
            <i class="ti ti-chevron-left" aria-hidden="true"></i>
        </a>
        <div>
            <div class="upload-eyebrow">MANAJEMEN PEMBELAJARAN</div>
            <h1>Unggah Materi</h1>
        </div>
    </div>

    <header class="upload-hero mb-4">
        <div class="upload-hero-copy">
            <div class="upload-eyebrow">PERSIAPAN PEMBELAJARAN</div>
            <h2>Siapkan Materi Pertemuan</h2>
            <p>Unggah dokumen, atur latihan, dan bentuk bank soal pertemuan.</p>
            <div class="upload-current-step" aria-live="polite">
                <span data-upload-step="1">Langkah 1 dari 3</span>
                <span data-upload-step="2">Langkah 2 dari 3</span>
                <span data-upload-step="3">Langkah 3 dari 3</span>
            </div>
        </div>
        <svg class="upload-hero-art" viewBox="0 0 235 160" aria-hidden="true" focusable="false">
            <g transform="translate(28 13) rotate(-9 57 65)">
                <rect x="1" y="3" width="112" height="130" rx="15" fill="#dce4f3" opacity=".45" />
                <rect width="112" height="130" rx="15" fill="white" stroke="#dbe2ee" />
                <rect x="25" y="23" width="29" height="37" rx="5" fill="#4169d8" />
                <path d="M39.5 51 V32 M32 39 L39.5 32 L47 39" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M25 80 H86 M25 94 H72 M25 108 H58" stroke="#dce3f4" stroke-width="6" stroke-linecap="round" />
            </g>
            <g transform="translate(130 74) rotate(7 43 35)">
                <rect x="1" y="3" width="88" height="69" rx="12" fill="#dce4f3" opacity=".45" />
                <rect width="88" height="69" rx="12" fill="white" stroke="#dbe2ee" />
                <path d="M17 22 Q17 18 21 18 H36 L43 25 H68 Q72 25 72 29 V49 Q72 53 68 53 H21 Q17 53 17 49 Z" fill="#4169d8" />
                <path d="M17 33 H72 V49 Q72 53 68 53 H21 Q17 53 17 49 Z" fill="#6384ed" />
            </g>
        </svg>
    </header>

    <div class="alert alert-danger d-none" data-error role="alert"></div>

    <ol class="materi-steps list-unstyled mb-4" aria-label="Tahapan pengelolaan materi">
        @foreach ([
            1 => ['Unggah materi', 'Informasi dan dokumen', 'ti-file-upload'],
            2 => ['Atur latihan', 'Topik, kuota dan KKM', 'ti-adjustments-horizontal'],
            3 => ['Bentuk bank soal', 'Siapkan soal latihan', 'ti-list-details'],
        ] as $urutan => $tahap)
            <li data-tahap="{{ $urutan }}" @if ($urutan === 1) aria-current="step" @endif>
                <button type="button" class="materi-step {{ $urutan === 1 ? 'bg-light-primary border-primary' : 'bg-white' }}" data-tahap-kartu @disabled($urutan !== 1)>
                    <span class="upload-step-icon" aria-hidden="true">
                        <i class="ti {{ $tahap[2] }}"></i>
                    </span>
                    <div class="minw0">
                        <div class="small fw-semibold upload-step-title">
                            <span data-tahap-nomor>{{ $urutan }}.</span>
                            <span>{{ $tahap[0] }}</span>
                        </div>
                        <div class="materi-step-desc">{{ $tahap[1] }}</div>
                    </div>
                </button>
            </li>
        @endforeach
    </ol>

    <section class="card mb-4 d-none extraction-inline ekstraksi-card" data-overlay aria-labelledby="ekstraksi-judul">
        <div class="card-body p-3 p-lg-4">
            <div class="ekstraksi-heading">
                <span class="ekstraksi-icon"><i class="ti ti-file-search"></i></span>
                <div class="flex-grow-1">
                    <h2 class="h5 mb-1" id="ekstraksi-judul">Ekstraksi Materi</h2>
                    <div class="text-muted small" data-fase aria-live="polite">Mengunggah berkas…</div>
                </div>
                <strong class="ekstraksi-status" data-ekstraksi-persen>Memproses</strong>
            </div>
            <div class="ekstraksi-document">
                <i class="ti ti-file-type-pdf"></i>
                <div class="min-w-0">
                    <strong class="d-block text-break" data-ekstraksi-file></strong>
                    <span class="small text-muted" data-ekstraksi-pertemuan></span>
                </div>
            </div>
            <div class="ekstraksi-progress-box">
                <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                    <strong>Progres ekstraksi</strong>
                    <span class="small text-muted" data-ekstraksi-durasi></span>
                </div>
                <div class="ekstraksi-progress" role="progressbar" aria-label="Progres ekstraksi" data-ekstraksi-progres>
                    <div></div>
                </div>
                <div class="small mt-3" data-ekstraksi-detail></div>
            </div>
            <h3 class="h6 mt-4 mb-3">Tahapan pemrosesan</h3>
            <ol class="ekstraksi-steps">
                @foreach (['Pengunggahan dokumen', 'Menunggu pemrosesan', 'Ekstraksi materi', 'Penyimpanan hasil ekstraksi'] as $tahapEkstraksi)
                    <li data-ekstraksi-step>
                        <span class="ekstraksi-step-icon"><i class="ti ti-circle"></i></span>
                        <span class="flex-grow-1">{{ $tahapEkstraksi }}</span>
                        <span class="small ekstraksi-step-status">Menunggu</span>
                    </li>
                @endforeach
            </ol>
            <div class="ekstraksi-info mt-3" data-ekstraksi-info>
                <i class="ti ti-info-circle"></i>
                <span>Setelah dokumen diterima, proses berjalan di latar belakang.</span>
            </div>
            <div class="text-end mt-3 d-none" data-ekstraksi-selesai>
                <button type="button" class="btn btn-primary" data-ekstraksi-lanjut>
                    Lanjut ke pengaturan <i class="ti ti-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </section>


    <div class="row g-3 mb-4">
        <div class="col-12" data-informasi>
            <section class="card materi-form-card h-100 mb-0">
                <div class="card-body p-3 p-lg-4">
                    <div class="materi-section-heading mb-4">
                        <span class="materi-section-icon" aria-hidden="true">
                            <i class="ti ti-calendar-event fs-5"></i>
                        </span>
                        <div>
                            <h2 class="h5 mb-1">Informasi pertemuan</h2>
                            <p class="small text-muted mb-0">Tentukan pertemuan untuk materi ini.</p>
                        </div>
                    </div>

                    <form
                        id="unggah-materi"
                        action="{{ route('materi.nlp.ekstraksi') }}"
                        method="POST"
                        enctype="multipart/form-data"
                    >
                        @csrf

                        <div class="row g-3 mb-4">
                            <div class="col-sm-4">
                                <label class="form-label" for="nomor-pertemuan">Pertemuan ke- <span class="text-danger">*</span></label>
                                <div class="materi-picker" data-pertemuan-picker>
                                    <select class="form-select" id="nomor-pertemuan" name="nomor_pertemuan" aria-describedby="petunjuk-pertemuan" required @disabled($jumlahTersedia === 0)>
                                        <option value="" selected disabled>Pilih pertemuan</option>
                                        @for ($nomor = 1; $nomor <= 16; $nomor++)
                                            @php
                                                $item = $pertemuan->get($nomor);
                                                $terisi = $terpakai->contains($nomor);
                                            @endphp
                                            <option value="{{ $nomor }}" data-judul="{{ $item?->judul_pertemuan }}" data-status="{{ $terisi ? 'terisi' : ($item ? 'kosong' : 'baru') }}" @disabled($terisi)>
                                                Pertemuan {{ str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) }}{{ $terisi ? ' — Sudah terisi' : ($item ? ' — Belum ada materi' : '') }}
                                            </option>
                                        @endfor
                                    </select>
                                    <button type="button" class="materi-picker-trigger" id="pilih-pertemuan" data-picker-trigger aria-expanded="false" aria-controls="daftar-pilihan-pertemuan" aria-label="Pilih pertemuan" aria-describedby="petunjuk-pertemuan" hidden>
                                        <i class="ti ti-calendar-event materi-picker-icon" aria-hidden="true"></i>
                                        <span class="materi-picker-value" data-picker-value>Pilih pertemuan</span>
                                        <i class="ti ti-chevron-down materi-picker-chevron" aria-hidden="true"></i>
                                    </button>
                                    <div class="materi-picker-panel" id="daftar-pilihan-pertemuan" data-picker-panel role="group" aria-label="Daftar pilihan pertemuan" hidden>
                                        <div class="materi-picker-head">
                                            <strong>Pilih pertemuan</strong>
                                            <span>{{ $jumlahTersedia }} dapat dipilih</span>
                                        </div>
                                        <div class="materi-picker-list">
                                            @for ($nomor = 1; $nomor <= 16; $nomor++)
                                                @php
                                                    $item = $pertemuan->get($nomor);
                                                    $terisi = $terpakai->contains($nomor);
                                                @endphp
                                                <button type="button" class="materi-picker-option" data-picker-option="{{ $nomor }}" @disabled($terisi)>
                                                    <span class="materi-picker-number">{{ str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) }}</span>
                                                    <span class="materi-picker-description">
                                                        <span class="materi-picker-name">{{ $item?->judul_pertemuan ?: 'Pertemuan '.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) }}</span>
                                                        <span class="materi-picker-status {{ $terisi ? 'status-terisi' : ($item ? 'status-kosong' : 'status-baru') }}">{{ $terisi ? 'Sudah memiliki materi' : ($item ? 'Belum ada materi' : 'Belum dibuat') }}</span>
                                                    </span>
                                                    <i class="ti {{ $terisi ? 'ti-lock' : 'ti-check' }} materi-picker-mark" aria-hidden="true"></i>
                                                </button>
                                            @endfor
                                        </div>
                                    </div>
                                </div>
                                <div class="small text-danger mt-1" data-picker-error hidden>Pilih nomor pertemuan terlebih dahulu.</div>
                                <div class="form-text" id="petunjuk-pertemuan">Satu pertemuan hanya dapat memiliki satu materi.</div>
                            </div>
                            <div class="col-sm-8">
                                <label class="form-label" for="judul-pertemuan">Nama pertemuan <span class="text-danger">*</span></label>
                                <input class="form-control materi-judul-input" id="judul-pertemuan" name="judul_pertemuan" maxlength="200" placeholder="Contoh: Pemodelan Proses Bisnis" required>
                            </div>
                        </div>

                        @if ($jumlahTersedia === 0)
                            <div class="alert alert-warning mb-4">Semua pertemuan sudah memiliki materi. Hapus materi yang tidak diperlukan sebelum mengunggah kembali.</div>
                        @endif

                        <div class="materi-section-heading materi-section-divider mb-3">
                            <span class="materi-section-icon"><i class="ti ti-file-text" aria-hidden="true"></i></span>
                            <div>
                                <h3 class="h5 mb-1">Materi pembelajaran</h3>
                                <p class="small text-muted mb-0">Pilih satu dokumen sumber pembelajaran.</p>
                            </div>
                        </div>

                        <div data-pilih-berkas>
                            <div class="materi-dropzone" data-dropzone>
                                <div class="materi-dropzone__isi">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="materi-dropzone__ikon" aria-hidden="true">
                                            <i class="ti ti-file-upload"></i>
                                        </span>
                                        <div>
                                            <p class="fw-semibold text-dark mb-1" data-dropzone-petunjuk>
                                                Seret dan lepas berkas di sini
                                            </p>
                                            <p class="small text-muted mb-0" id="ketentuan-berkas-materi">
                                                PDF · Maksimal 20 MB
                                            </p>
                                        </div>
                                    </div>

                                    <div class="materi-dropzone__pilih">
                                        <input
                                            id="berkas-materi"
                                            name="file"
                                            type="file"
                                            class="btn-check"
                                            accept=".pdf"
                                            aria-describedby="ketentuan-berkas-materi"
                                            required
                                        >
                                        <label class="btn btn-outline-primary" for="berkas-materi" data-label-berkas>
                                            Pilih berkas
                                        </label>
                                    </div>
                                </div>

                                <div aria-live="polite">
                                    <div class="materi-dropzone__berkas d-none" data-ringkasan-berkas>
                                        <i class="ti ti-file-check text-primary" aria-hidden="true"></i>
                                        <div class="minw0">
                                            <p class="small fw-semibold text-break mb-0" data-berkas-dipilih></p>
                                            <p class="small text-muted mb-0" data-ukuran-berkas></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
                                <p class="small text-muted mb-0">Setelah diunggah, materi akan langsung diproses.</p>
                                <button class="btn btn-primary" type="submit" @disabled($jumlahTersedia === 0)>
                                    <i class="ti ti-upload me-1" aria-hidden="true"></i>
                                    Unggah materi
                                </button>
                            </div>
                        </div>

                        <div class="d-none" data-berkas-siap>
                            <div class="materi-file-ready">
                                <div class="materi-section-icon"><i class="ti ti-file-check" aria-hidden="true"></i></div>
                                <div class="minw0 flex-grow-1">
                                    <strong class="d-block text-break mb-1" data-nama-berkas></strong>
                                    <span class="pill pill-success"><i class="ti ti-check me-1"></i>Ekstraksi NLP selesai</span>
                                </div>
                            </div>
                            <p class="small text-muted mt-2 mb-0">Materi disimpan saat pembentukan bank soal dimulai.</p>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <a class="btn btn-sm btn-outline-primary d-none" data-preview-pdf target="_blank" rel="noopener noreferrer"><i class="ti ti-eye me-1"></i> Buka PDF</a>
                                <button type="button" class="btn btn-sm btn-light d-none" data-ubah-materi><i class="ti ti-edit me-1"></i> Ubah materi</button>
                                <button type="button" class="btn btn-sm btn-primary d-none" data-lanjut-latihan>Lanjut ke pengaturan <i class="ti ti-chevron-right"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-5 d-none" data-pengaturan>
            <section class="card materi-form-card h-100 mb-0">
                <div class="card-body d-flex flex-column p-3 p-lg-4">
                    <div class="materi-section-heading mb-4">
                        <span class="materi-section-icon"><i class="ti ti-adjustments" aria-hidden="true"></i></span>
                        <div>
                            <h2 class="h5 mb-1">Pengaturan latihan</h2>
                            <p class="small text-muted mb-0">Tentukan kuota dan batas penguasaan.</p>
                        </div>
                    </div>

                    <label class="form-label" for="minimum-topik">Minimum soal per topik</label>
                    <select class="form-select mb-3" id="minimum-topik">
                        <option value="" selected disabled>Pilih minimum soal</option>
                        <option value="6">6 soal</option>
                        <option value="7">7 soal</option>
                        <option value="8">8 soal</option>
                    </select>

                    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                        <div><div class="fw-semibold small">Distribusi Taksonomi Bloom</div><small class="text-muted" data-nlp-bloom-status>Pilih minimum soal terlebih dahulu.</small></div>
                        <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-nlp-bloom-open disabled>Atur distribusi</button>
                    </div>
                    <div class="materi-kkm-panel mb-3">
                    <div class="d-flex justify-content-between align-items-center gap-3 mb-1">
                        <label class="materi-kkm-label fw-semibold mb-0" for="kkm-topik">
                            Batas KKM per topik
                        </label>

                        <div class="d-flex align-items-center gap-1">
                            <input
                                class="form-control materi-kkm-angka"
                                id="kkm-angka"
                                type="number"
                                min="0"
                                max="100"
                                step="1"
                                value="70"
                                inputmode="numeric"
                                aria-label="Persentase KKM per topik"
                                required
                            >
                            <span class="fw-bold" aria-hidden="true">%</span>
                        </div>
                    </div>

                    <input
                        class="form-range materi-kkm-range"
                        id="kkm-topik"
                        type="range"
                        min="0"
                        max="100"
                        step="1"
                        value="70"
                        aria-describedby="petunjuk-kkm"
                    >
                    <div class="materi-kkm-tanda" aria-hidden="true"></div>
                    <div class="d-flex justify-content-between small text-muted mt-1" aria-hidden="true">
                        <span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span>
                    </div>
                    <p class="small text-muted mt-2 mb-3" id="petunjuk-kkm">
                        Geser atau ketik nilai KKM (0–100).
                    </p>
                    </div>

                    <div class="form-check form-switch materi-latihan-switch d-flex justify-content-between align-items-center gap-3 ps-0 py-2 mb-3">
                        <label class="form-check-label" for="tinjauan-jawaban">
                            Tampilkan tinjauan jawaban mahasiswa
                        </label>
                        <input class="form-check-input m-0" type="checkbox" role="switch" id="tinjauan-jawaban" checked>
                    </div>

                    <p class="small text-muted mb-0">Pengaturan disimpan saat bank soal dibentuk.</p>

                    <div class="mt-auto pt-3">
                        <button type="button" class="btn btn-primary w-100 rounded-2" data-bentuk disabled>
                            Bentuk Bank Soal
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <section class="card d-none mb-3" data-hasil>
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                <div class="materi-section-heading">
                    <span class="materi-section-icon"><i class="ti ti-list-details" aria-hidden="true"></i></span>
                    <div>
                        <h2 class="h5 mb-1">Hasil pemrosesan materi</h2>
                        <p class="small text-muted mb-0"><span data-jumlah-topik></span> topik ditemukan</p>
                    </div>
                </div>
                <span class="pill pill-muted">NLP</span>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-2">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Topik</th>
                            <th scope="col">Subtopik</th>
                            <th scope="col">Soal tersedia</th>
                            <th scope="col">Kuota awal</th>
                        </tr>
                    </thead>
                    <tbody data-topik-baris></tbody>
                </table>
            </div>
            <p class="materi-kuota-summary small fw-semibold mb-0" data-ringkasan>Pilih minimum soal untuk melihat kuota awal.</p>
        </div>
    </section>

    <div
        class="modal fade"
        id="konfirmasi-minimum-soal"
        tabindex="-1"
        aria-labelledby="judul-minimum-soal"
        aria-describedby="pesan-minimum-soal"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-minimum-soal">Jumlah soal belum mencukupi</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <p id="pesan-minimum-soal" data-pesan-kuota></p>
                    <p class="small text-muted mb-0">
                        Setelah kuota disesuaikan, klik <strong>Bentuk Bank Soal</strong> untuk memulai.
                    </p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" data-terapkan-kuota></button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="nlp-bloom-modal" tabindex="-1" aria-labelledby="nlp-bloom-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-5" id="nlp-bloom-title">Atur distribusi Taksonomi Bloom</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Atur jumlah soal sesuai kapasitas setiap topik. Level tanpa kapasitas bernilai 0. Setiap topik memiliki dua soal uraian.</p>
                <div class="table-responsive"><table class="table align-middle">
                    <thead><tr><th rowspan="2">Topik</th><th colspan="4" class="text-center text-primary">Pilihan ganda</th><th colspan="2" class="text-center">Uraian</th><th rowspan="2">Total</th></tr><tr>
                    @foreach (['Mengingat','Memahami','Menerapkan','Menganalisis','Mengevaluasi','Mencipta'] as $i => $label)
                        <th class="text-center" title="{{ $label }}">C{{ $i+1 }}</th>
                    @endforeach
                    </tr></thead><tbody data-nlp-bloom-rows></tbody>
                </table></div><p class="small mb-0" data-nlp-bloom-count aria-live="polite"></p>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light me-auto" data-nlp-bloom-reset>Reset rekomendasi</button><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" data-nlp-bloom-apply>Terapkan</button></div>
        </div></div>
    </div>

    <div class="modal fade" id="konfirmasi-ubah-materi" tabindex="-1" aria-labelledby="judul-ubah-materi" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-ubah-materi">Ubah materi?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">Hasil ekstraksi dan pengaturan latihan akan direset. Unggah kembali materi setelah mengubah informasi atau berkas.</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" data-konfirmasi-ubah>Ubah Materi</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="konfirmasi-tinggalkan-materi" tabindex="-1" aria-labelledby="judul-tinggalkan-materi" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="judul-tinggalkan-materi">Tinggalkan unggahan?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    Materi dan hasil ekstraksi ini belum disimpan. Jika keluar sekarang, kamu perlu mengunggahnya lagi.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tetap di sini</button>
                    <button type="button" class="btn btn-danger" data-tinggalkan>Tinggalkan</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/materi-pilih-pertemuan.js') }}?v=1"></script>
    <script src="{{ asset('assets/js/materi-nlp.js') }}?v=13"></script>
@endpush
