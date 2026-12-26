@extends('layouts.quiz')

@section('title', 'Kerjakan Latihan')

@section('content')
    @php
        $pertemuan = $percobaan->pertemuan;
        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
        $tautanPertemuan = \Illuminate\Support\Facades\Route::has('latihan.detail')
            ? route('latihan.detail', $pertemuan)
            : route('latihan.index');
        $soal = $percobaan->soalPercobaan;
        $soal->loadMissing('topik:id_topik,nama_topik');
        $total = $soal->count();
        $detik = (int) ($percobaan->durasi_aktif_detik ?? 0);
        $jenis = match ($percobaan->jenis_latihan ?? $percobaan->tipe_percobaan) {
            'awal' => 'Latihan awal',
            'remedial' => 'Latihan remedial',
            'penguatan' => 'Latihan penguatan',
            'mandiri' => 'Latihan mandiri',
            default => 'Latihan ulang adaptif',
        };
        $batasUraian = \App\Http\Requests\SimpanLatihanRequest::BATAS_URAIAN;
        $keyakinan = [1 => 'Tidak yakin', 2 => 'Cukup yakin', 3 => 'Yakin'];
    @endphp

    <div class="quiz-page">
        <header class="dash-hero active-hero quiz-hero mb-4">
            <div class="dash-hero-copy">
                <h1>Latihan Pertemuan {{ $nomor }}</h1>
                <p>{{ $pertemuan->judul_pertemuan }} · {{ $jenis }}</p>
                <div class="quiz-hero-meta">
                    <i class="ti ti-list-details" aria-hidden="true"></i>
                    {{ $total }} soal latihan
                </div>
            </div>
            <div class="dash-hero-art" aria-hidden="true">
                <div class="dash-art-card active-art-card">
                    <div class="active-art-clip"></div>
                    @foreach (range(1, 3) as $baris)
                        <div class="active-art-row">
                            <i class="ti ti-check"></i>
                            <span></span>
                        </div>
                    @endforeach
                </div>
                <svg class="quiz-art-pencil" viewBox="0 0 32 100" aria-hidden="true">
                    <rect x="6" y="3" width="20" height="72" rx="5" fill="#6386e6"/>
                    <rect x="6" y="3" width="20" height="14" rx="4" fill="#a9bde9"/>
                    <path d="M6 75 H26 L16 96 Z" fill="#e6cbb0"/>
                    <path d="M12 88 H20 L16 96 Z" fill="#405579"/>
                </svg>
            </div>
        </header>

        @if ($total > 0)
            <form id="quiz-aktif" method="POST" action="{{ route('latihan.simpan', $percobaan) }}"
                  data-exit-url="{{ route('latihan.aktif') }}" data-attempt="{{ $percobaan->getKey() }}"  data-elapsed="{{ $detik }}" data-timer-url="{{ route('latihan.durasi', $percobaan) }}">
                <input type="hidden" name="durasi_aktif_detik" value="{{ $detik }}" data-timer-value>
                @csrf

                <div class="row g-3 align-items-start">
                    <div class="col-lg-8 col-xl-9">
                        <section class="card rounded-3 mb-0" aria-label="Soal latihan">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <p class="small fw-semibold text-muted text-uppercase mb-0">
                                        Soal <span data-current>01</span> dari {{ $total }}
                                    </p>

                                    <button class="btn quiz-report" type="button" data-report
                                            data-bs-toggle="modal" data-bs-target="#modal-laporan-soal"
                                            aria-label="Laporkan soal bermasalah" title="Laporkan soal bermasalah">
                                        <i class="ti ti-flag" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <progress class="d-block w-100 mb-4" value="1" max="{{ $total }}"
                                          aria-label="Posisi soal saat ini" data-progress></progress>

                                <p class="alert alert-warning mb-3" data-message role="alert" hidden></p>
                                <p class="alert alert-success mb-3" data-report-success role="status" hidden></p>

                                @foreach ($soal as $s)
                                    @php
                                        $id = $s->getKey();
                                        $pilihan = old('jawaban.' . $id, $s->jawaban?->jawaban_dipilih_snapshot);
                                        $yakin = (int) old('keyakinan.' . $id, $s->jawaban?->tingkat_keyakinan);
                                    @endphp

                                    <div data-question data-report-url="{{ route('latihan.lapor', $s) }}"
                                         data-topic="{{ $s->topik?->nama_topik ?? '' }}"
                                         data-report-type="{{ $s->tipe_soal_snapshot }}">
                                        <fieldset class="quiz-answer mb-4">
                                            <legend class="quiz-question-text mb-3 prewrap" tabindex="-1" data-question-text>{{ trim($s->pertanyaan_snapshot) }}</legend>

                                            @if ($s->tipe_soal_snapshot === 'uraian')
                                                <label class="form-label" for="uraian-{{ $id }}">Jawaban uraian</label>
                                                <textarea class="form-control @error('jawaban_teks.' . $id) is-invalid @enderror"
                                                          id="uraian-{{ $id }}"
                                                          name="jawaban_teks[{{ $id }}]"
                                                          data-essay
                                                          data-limit="{{ $batasUraian }}"
                                                          aria-describedby="jumlah-karakter-{{ $id }}"
                                                          rows="6"
                                                          placeholder="Tuliskan jawaban Anda di sini...">{{ old('jawaban_teks.' . $id, $s->jawaban?->jawaban_teks) }}</textarea>
                                                <div class="form-text text-end" id="jumlah-karakter-{{ $id }}" data-essay-count>
                                                    Maksimal {{ number_format($batasUraian, 0, ',', '.') }} karakter
                                                </div>
                                                @error('jawaban_teks.' . $id)
                                                    <div class="invalid-feedback d-block" data-essay-error>{{ $message }}</div>
                                                @enderror
                                            @else
                                                <div class="d-grid gap-2">
                                                    @foreach ($s->opsi_snapshot as $o)
                                                        @php($opsiId = 'jawaban-' . $id . '-' . $loop->iteration)

                                                        <input class="btn-check" type="radio" data-answer
                                                               name="jawaban[{{ $id }}]" id="{{ $opsiId }}"
                                                               value="{{ $o['label_opsi'] }}"
                                                               @checked($pilihan === $o['label_opsi'])>
                                                        <label class="quiz-choice btn d-flex align-items-center gap-3 px-3 py-2 text-start"
                                                               for="{{ $opsiId }}">
                                                            <span class="quiz-letter rounded-circle border bg-white d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-semibold">
                                                                {{ $o['label_opsi'] }}
                                                            </span>
                                                            <span class="prewrap">{{ $o['isi_opsi'] ?? '—' }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </fieldset>

                                        @if ($s->tipe_soal_snapshot !== 'uraian')
                                            <fieldset class="quiz-answer">
                                                <legend class="h6 fw-semibold mb-2">Tingkat keyakinan</legend>
                                                <div class="row g-2">
                                                    @foreach ($keyakinan as $nilai => $label)
                                                        <div class="col-12 col-sm-4">
                                                            <input class="btn-check" type="radio" data-confidence
                                                                   name="keyakinan[{{ $id }}]" id="yakin-{{ $id }}-{{ $nilai }}"
                                                                   value="{{ $nilai }}" @checked($yakin === $nilai)>
                                                            <label class="quiz-choice btn d-flex align-items-center justify-content-center w-100"
                                                                   for="yakin-{{ $id }}-{{ $nilai }}">
                                                                {{ $label }}
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </fieldset>
                                        @endif
                                    </div>
                                @endforeach

                                <div class="quiz-answer d-flex justify-content-between gap-2 mt-4">
                                    <button class="btn btn-outline-primary quiz-step" type="button" data-prev>
                                        <i class="ti ti-chevron-left" aria-hidden="true"></i> Sebelumnya
                                    </button>
                                    <button class="btn quiz-primary quiz-step" type="button" data-next>
                                        Selanjutnya <i class="ti ti-chevron-right" aria-hidden="true"></i>
                                    </button>
                                    <button class="btn quiz-primary quiz-step" type="button" data-final hidden disabled>
                                        Submit latihan
                                    </button>
                                </div>
                                <p class="small text-muted text-end mt-2 mb-0" data-incomplete hidden>
                                    Lengkapi seluruh jawaban sebelum mengumpulkan latihan.
                                </p>
                            </div>
                        </section>
                    </div>

                    <div class="col-lg-4 col-xl-3">
                        <aside class="card rounded-3 mb-0" aria-label="Progres latihan">
                            <div class="card-body p-3 p-md-4">
                                <div>
                                    <h2 class="h6 fw-bold mb-3">Navigasi soal</h2>
                                    <div class="quiz-nav d-grid gap-2">
                                        @foreach ($soal as $s)
                                            <button class="quiz-number btn btn-outline-primary px-1 py-1"
                                                    type="button" data-go="{{ $loop->index }}">
                                                {{ $loop->iteration }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="quiz-legend">
                                    <span>
                                        <i class="answered" aria-hidden="true"></i>
                                        Sudah dijawab
                                    </span>

                                    <span>
                                        <i class="unanswered" aria-hidden="true"></i>
                                        Belum dijawab
                                    </span>
                                </div>


                            </div>
                        </aside>
                    </div>
                </div>
            </form>

            @include('mahasiswa._modal-laporan-soal')

            <div class="modal fade" id="quiz-submit-modal" tabindex="-1" aria-labelledby="quiz-submit-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <span class="quiz-modal-icon quiz-modal-icon-submit"><i class="ti ti-clipboard-check" aria-hidden="true"></i></span>
                            <h2 class="modal-title h5" id="quiz-submit-title">Kumpulkan latihan?</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p>Pastikan kamu sudah memeriksa kembali seluruh jawaban.</p>
                            <div class="alert alert-warning mb-0"><i class="ti ti-alert-triangle me-2" aria-hidden="true"></i>Jawaban yang sudah dikumpulkan tidak dapat diubah kembali.</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Periksa kembali</button>
                            <button type="submit" form="quiz-aktif" name="aksi" value="selesai" class="btn btn-primary" data-confirm-submit>Ya, kumpulkan</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="quiz-exit-modal" tabindex="-1" aria-labelledby="quiz-exit-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <span class="quiz-modal-icon quiz-modal-icon-exit"><i class="ti ti-alert-triangle" aria-hidden="true"></i></span>
                            <h2 class="modal-title h5" id="quiz-exit-title">Keluar dari latihan?</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p>Perubahan jawaban sejak penyimpanan terakhir akan hilang jika kamu keluar tanpa menyimpan.</p>
                            <div class="d-grid gap-2">
                                <button type="submit" form="quiz-aktif" name="aksi" value="sementara" class="btn btn-primary">Simpan sementara dan keluar</button>
                                <button type="button" class="btn btn-outline-danger" data-discard>Keluar tanpa menyimpan</button>
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Lanjutkan pengerjaan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <p class="alert alert-info">Belum ada soal yang tersedia untuk latihan ini.</p>
        @endif
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-admin.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/latihan-aktif.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa/kerjakan.css') }}?v=20261226-polish">
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/mahasiswa/kerjakan.js') . '?v=20261226-focus' }}"></script>
@endsection