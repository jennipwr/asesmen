@extends('layouts.index')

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
        $detik = max(0, now()->timestamp - $percobaan->waktu_mulai->timestamp);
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
        <header class="mb-3">
            <h1 class="h3 fw-bold mb-2">Latihan Pertemuan {{ $nomor }}</h1>
            <p class="text-muted mb-2">{{ $pertemuan->judul_pertemuan }} · {{ $jenis }}</p>

            <nav aria-label="Lokasi halaman">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('mahasiswa.dashboard') }}">Beranda</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ $tautanPertemuan }}">Pertemuan {{ $nomor }}</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Latihan</li>
                </ol>
            </nav>
        </header>

        @if ($total > 0)
            <form id="quiz-aktif" method="POST" action="{{ route('latihan.simpan', $percobaan) }}"
                  data-attempt="{{ $percobaan->getKey() }}" data-elapsed="{{ $detik }}">
                @csrf

                <div class="row g-3 align-items-stretch">
                    <div class="col-lg-8 col-xl-9">
                        <section class="card rounded-3 h-100 mb-0" aria-label="Soal latihan">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <p class="small fw-semibold text-muted text-uppercase mb-0">
                                        Soal <span data-current>01</span> dari {{ $total }}
                                    </p>

                                    <button class="btn btn-sm btn-light border" type="button" data-report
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
                                            <legend class="h5 fw-bold mb-3 prewrap" tabindex="-1" data-question-text>{{ trim($s->pertanyaan_snapshot) }}</legend>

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
                                                <legend class="h6 fw-bold mb-2">Tingkat keyakinan</legend>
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
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-prev>
                                        <i class="ti ti-chevron-left" aria-hidden="true"></i> Sebelumnya
                                    </button>
                                    <button class="btn btn-sm quiz-primary" type="button" data-next>
                                        Selanjutnya <i class="ti ti-chevron-right" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </section>
                    </div>

                    <div class="col-lg-4 col-xl-3">
                        <aside class="card rounded-3 h-100 mb-0" aria-label="Progres latihan">
                            <div class="card-body p-3 p-md-4">
                                <p class="small text-muted mb-1">Waktu pengerjaan</p>
                                <p class="h4 fw-bold mb-3" data-timer>00:00</p>

                                <div class="border-top pt-3">
                                    <h2 class="h6 fw-bold mb-3">Navigasi soal</h2>
                                    <div class="quiz-nav d-grid gap-2">
                                        @foreach ($soal as $s)
                                            <button class="quiz-number btn btn-outline-secondary px-1 py-1"
                                                    type="button" data-go="{{ $loop->index }}">
                                                {{ $loop->iteration }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="d-grid gap-2 border-top mt-3 pt-3">
                                    <p class="small text-muted mb-1" data-summary aria-live="polite"></p>
                                    <button class="btn btn-sm quiz-primary" type="submit" name="aksi" value="selesai">
                                        Submit Latihan
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary"
                                            type="submit" name="aksi" value="sementara">
                                        Simpan sementara
                                    </button>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </form>

            @include('mahasiswa._modal-laporan-soal')
        @else
            <p class="alert alert-info">Belum ada soal yang tersedia untuk latihan ini.</p>
        @endif
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa/kerjakan.css') }}">
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/mahasiswa/kerjakan.js') . '?v=20261225-essay2' }}"></script>
@endsection