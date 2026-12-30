@extends('layouts.index')

@section('title', 'Detail Materi')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/materi-upload.css') }}?v=8">
    <link rel="stylesheet" href="{{ asset('assets/css/materi/upload-polish.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('assets/css/materi/show.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('assets/css/materi/ekstraksi.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/materi/detail-terbit.css') }}?v=1">
@endsection

@section('content')
@php
  $berhasil = $materi->status_pemrosesan === 'berhasil';
  $proses = $materi->generasiBank;
  $dalamProses = $proses?->status === 'diproses';
  $gagalBank = $proses?->status === 'gagal';
  $terbit = $materi->status_materi === 'published';
  $bankSiap = $terbit && (! $proses || $proses->status === 'berhasil');

  $pertemuan = $materi->pertemuan;
  $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
  $kkm = $terbit ? ($pertemuan->batas_penguasaan ?? 70) : ($proses?->kkm ?? $pertemuan->batas_penguasaan ?? 70);
  $topik = $berhasil ? $materi->topik : collect();
  $kuota = $proses
    ? $topik->count() * $proses->kuota_per_topik
    : $topik->sum('kuota_soal_awal');
  $persen = $dalamProses ? $proses->persentase() : 0;
  $tipe = strtolower($materi->tipe_file ?? '');

  $labelStatus = match ($materi->status_materi) {
    'published' => 'Terbit',
    'archived' => 'Diarsipkan',
    default => 'Draf',
  };
@endphp

<div id="materi-detail">
    @php
        $adaJobBank = $berhasil && $materi->nlp_registry_version
            && \Illuminate\Support\Facades\DB::table('job_bank_nlp')
                ->where('id_materi', $materi->getKey())
                ->exists();
        $langkahMateri = !$berhasil ? 1 : (($proses || $bankSiap || $adaJobBank) ? 3 : 2);
        $workflowNlp = $berhasil && $materi->nlp_registry_version && $materi->status_materi === 'draft';
        if ($workflowNlp && in_array(request('tahap'), ['2', '3'], true)) {
            $langkahMateri = (int) request('tahap');
        }
        $tahapanMateri = [
            1 => ['Unggah materi', $berhasil ? 'Dokumen dan ekstraksi selesai' : 'Informasi dan dokumen', 'ti-file-upload', '#informasi-materi'],
            2 => ['Atur latihan', 'Distribusi soal dan KKM', 'ti-adjustments-horizontal', $workflowNlp ? route('materi.show', ['materi' => $materi, 'tahap' => 2]) : '#pengaturan-latihan'],
            3 => ['Bentuk bank soal', 'Siapkan soal latihan', 'ti-list-details', $workflowNlp ? route('materi.show', ['materi' => $materi, 'tahap' => 3]) : '#kesiapan-bank'],
        ];
    @endphp

    <div class="upload-page-heading mb-3">
        <a class="btn-back materi-back" href="{{ route('materi.index') }}" aria-label="Kembali ke Pertemuan dan Materi">
            <i class="ti ti-chevron-left" aria-hidden="true"></i>
        </a>
        <div>
            <div class="upload-eyebrow">MANAJEMEN PEMBELAJARAN</div>
            <h1>{{ $terbit ? 'Detail Materi' : [1 => 'Unggah Materi', 2 => 'Atur Latihan', 3 => 'Bentuk Bank Soal'][$langkahMateri] }}</h1>
        </div>
        <span class="pill ms-auto {{ $terbit ? 'pill-success' : 'pill-muted' }}">{{ $labelStatus }}</span>
    </div>

    @if ($terbit)
        @include('materi._detail-terbit-hero')
    @else
        @include('materi._workflow-hero')
    @endif

    @unless ($terbit)

    <ol class="materi-steps list-unstyled mb-4" aria-label="Tahapan pengelolaan materi">
        @foreach ($tahapanMateri as $urutan => $tahap)
            @php
                $aktif = $urutan === $langkahMateri && !$bankSiap;
                $selesai = $urutan < $langkahMateri || $bankSiap;
                $tersedia = $urutan === 1 || $berhasil;
                $kelasTahap = $aktif ? 'bg-light-primary border-primary' : ($selesai ? 'materi-step-done' : 'bg-white');
            @endphp
            <li data-tahap="{{ $urutan }}" @if ($aktif) aria-current="step" @endif>
                @if ($tersedia)
                    <a href="{{ $tahap[3] }}" class="materi-step {{ $kelasTahap }}">
                @else
                    <div class="materi-step {{ $kelasTahap }}" aria-disabled="true">
                @endif
                    <span class="upload-step-icon" aria-hidden="true">
                        <i class="ti {{ $selesai ? 'ti-check' : $tahap[2] }}"></i>
                    </span>
                    <div class="minw0">
                        <div class="small fw-semibold upload-step-title">
                            <span>{{ $urutan }}.</span>
                            <span>{{ $tahap[0] }}</span>
                        </div>
                        <div class="materi-step-desc">{{ $tahap[1] }}</div>
                    </div>
                @if ($tersedia)
                    </a>
                @else
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
    @endunless

  @if ($workflowNlp && $langkahMateri === 3)
    @include('materi._bank-nlp')
  @elseif ($workflowNlp && $langkahMateri === 2)
    @include('materi._atur-latihan')
  @else
  @if ($materi->status_materi === 'draft' && $materi->nlp_request_id && !$berhasil)
    <section class="card mb-4 ekstraksi-card" id="informasi-materi" data-extraction-detail
      data-url="{{ route('materi.nlp.pantau') }}"
      data-token="{{ \Illuminate\Support\Facades\Crypt::encrypt(['admin' => (string) auth()->id(), 'materi' => $materi->getKey(), 'kedaluwarsa' => now()->addDay()->timestamp]) }}"
      data-csrf="{{ csrf_token() }}"
      data-job="{{ $materi->nlp_job_id ? '1' : '0' }}">
        <div class="card-body p-3 p-lg-4">
            <div class="ekstraksi-heading">
                <span class="ekstraksi-icon"><i class="ti ti-file-search"></i></span>
                <div class="flex-grow-1">
                    <h2 class="h5 mb-1" id="ekstraksi-judul">Ekstraksi Materi</h2>
                    <div class="text-muted small" data-fase aria-live="polite">Memeriksa status ekstraksi…</div>
                </div>
                <strong class="ekstraksi-status" data-ekstraksi-persen>Memproses</strong>
            </div>
            <div class="ekstraksi-document">
                <i class="ti ti-file-type-pdf"></i>
                <div class="min-w-0">
                    <strong class="d-block text-break" data-ekstraksi-file>{{ $materi->nama_file_asli }}</strong>
                    <span class="small text-muted" data-ekstraksi-pertemuan>Pertemuan {{ $nomor }} · {{ $pertemuan->judul_pertemuan }}</span>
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
                <a href="{{ route('materi.show', ['materi' => $materi, 'tahap' => 2]) }}" class="btn btn-primary" data-ekstraksi-lanjut>
                    Lanjut ke pengaturan <i class="ti ti-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </section>
  @elseif ($berhasil && $materi->status_materi === 'draft' && $materi->nlp_registry_version && !$proses)
    <section class="card mb-4">
      <div class="card-body p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h2 class="h6 mb-0">Ekstraksi materi selesai</h2>
          <strong class="text-success">100%</strong>
        </div>
        <div class="progress detail-progress" role="progressbar" aria-label="Ekstraksi selesai" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-bar bg-success w-100"></div>
        </div>
      </div>
    </section>
  @endif

  {{-- Banner Status Bank Soal --}}
  @if ($dalamProses)
    <section
      class="card detail-status mb-4"
      data-bank-progress="{{ route('materi.bank-lama.status', $materi) }}"
      data-bank-detail
    >
      <div class="card-body p-3 p-lg-4">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="detail-icon">
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
          </div>
          <div class="flex-grow-1">
            <h2 class="h5 mb-1">Sedang membentuk bank soal</h2>
            <p class="small text-muted mb-0" data-bank-pesan>Proses berjalan di latar belakang.</p>
          </div>
          <strong class="detail-progress-number" data-bank-persen>{{ $persen }}%</strong>
        </div>
        <div
          class="progress detail-progress"
          role="progressbar"
          aria-label="Progres pembentukan bank soal"
          aria-valuemin="0"
          aria-valuemax="100"
          aria-valuenow="{{ $persen }}"
        >
          <div
            class="progress-bar progress-bar-striped progress-bar-animated"
            style="width: {{ $persen }}%"
          ></div>
        </div>
      </div>
    </section>
  @elseif ($gagalBank)
    <div class="detail-status is-failed mb-4 d-flex flex-wrap align-items-center gap-3">
      <div class="detail-icon">
        <i class="ti ti-alert-circle"></i>
      </div>
      <div class="flex-grow-1">
        <h2 class="h6 mb-1">Pembentukan bank soal gagal</h2>
        <p class="small text-muted mb-0">Materi lama tetap tersimpan. Generasi dummy tidak dapat diulang.</p>
      </div>
      <span class="small text-muted">Generasi lama dinonaktifkan.</span>
    </div>
  @elseif ($bankSiap)
    <div class="detail-status is-ready mb-4 d-flex flex-wrap align-items-center gap-3">
      <div class="detail-icon">
        <i class="ti ti-circle-check"></i>
      </div>
      <div class="flex-grow-1">
        <h2 class="h6 mb-1">Bank soal siap digunakan</h2>
        <p class="small text-muted mb-0">Lihat kumpulan soal pada setiap topik pertemuan ini.</p>
      </div>
      <a href="{{ route('bank.pertemuan', $pertemuan) }}" class="btn btn-primary">
        Lihat Bank Soal <i class="ti ti-chevron-right ms-1"></i>
      </a>
    </div>
  @endif

  {{-- Informasi Materi & Pengaturan Latihan --}}
  @unless ($materi->status_materi === 'draft' && $materi->nlp_request_id && !$berhasil)
  <div class="row g-3 mb-4">
    <div class="col-12 {{ $berhasil ? 'col-lg-7' : '' }}" id="informasi-materi">
      <section class="card detail-card h-100 mb-0">
        <div class="card-body p-3 p-lg-4">
          <div class="detail-section-heading mb-4">
            <div class="detail-icon">
              <i class="ti ti-calendar-event"></i>
            </div>
            <div>
              <h2 class="h5 mb-1">Informasi pertemuan</h2>
              <p class="small text-muted mb-0">Identitas dan dokumen sumber pembelajaran.</p>
            </div>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-sm-4">
                @if ($terbit)
                    @php
                        $nomorSaatIni = $pertemuan->nomor_pertemuan;

                        $terpakai = $daftarPertemuan
                            ->reject(fn ($p) => $p->getKey() === $pertemuan->getKey())
                            ->keys();

                        $jumlahTersedia = 16 - $terpakai->count();
                    @endphp

                    <label class="detail-label" for="nomor-pertemuan">
                        Pertemuan ke-
                    </label>

                    <div class="materi-picker" data-pertemuan-picker data-picker-edit>
                        <select
                            class="form-select"
                            id="nomor-pertemuan"
                            name="nomor_pertemuan"
                            form="form-pengaturan-latihan"
                            required
                        >
                            @for ($i = 1; $i <= 16; $i++)
                                @php
                                    $item = $daftarPertemuan->get($i);
                                    $terisi = $terpakai->contains($i);
                                @endphp

                                <option
                                    value="{{ $i }}"
                                    data-judul="{{ $item?->judul_pertemuan }}"
                                    @selected((int) old('nomor_pertemuan', $nomorSaatIni) === $i && !$terisi)
                                    @disabled($terisi)
                                >
                                    Pertemuan {{ str_pad((string) $i, 2, '0', STR_PAD_LEFT) }}
                                </option>
                            @endfor
                        </select>

                        <button
                            type="button"
                            class="materi-picker-trigger"
                            id="pilih-pertemuan"
                            data-picker-trigger
                            aria-expanded="false"
                            aria-controls="daftar-pilihan-pertemuan"
                            aria-label="Pilih pertemuan"
                            hidden
                        >
                            <i class="ti ti-calendar-event materi-picker-icon" aria-hidden="true"></i>

                            <span class="materi-picker-value" data-picker-value>
                                Pertemuan {{ $nomor }}
                            </span>

                            <i class="ti ti-chevron-down materi-picker-chevron" aria-hidden="true"></i>
                        </button>

                        <div
                            class="materi-picker-panel"
                            id="daftar-pilihan-pertemuan"
                            data-picker-panel
                            role="group"
                            aria-label="Daftar pilihan pertemuan"
                            hidden
                        >
                            <div class="materi-picker-head">
                                <strong>Pilih pertemuan</strong>
                                <span>{{ $jumlahTersedia }} dapat dipilih</span>
                            </div>

                            <div class="materi-picker-list">
                                @for ($i = 1; $i <= 16; $i++)
                                    @php
                                        $item = $daftarPertemuan->get($i);
                                        $terisi = $terpakai->contains($i);
                                        $saatIni = $i === $nomorSaatIni;
                                    @endphp

                                    <button
                                        type="button"
                                        class="materi-picker-option"
                                        data-picker-option="{{ $i }}"
                                        @disabled($terisi)
                                    >
                                        <span class="materi-picker-number">
                                            {{ str_pad((string) $i, 2, '0', STR_PAD_LEFT) }}
                                        </span>

                                        <span class="materi-picker-description">
                                            <span class="materi-picker-name">
                                                {{ $item?->judul_pertemuan ?: 'Pertemuan ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT) }}
                                            </span>

                                            <span class="materi-picker-status {{ $terisi ? 'status-terisi' : 'status-baru' }}">
                                                {{ $saatIni ? 'Pertemuan saat ini' : ($terisi ? 'Sudah digunakan' : 'Belum dibuat') }}
                                            </span>
                                        </span>

                                        <i
                                            class="ti {{ $terisi ? 'ti-lock' : 'ti-check' }} materi-picker-mark"
                                            aria-hidden="true"
                                        ></i>
                                    </button>
                                @endfor
                            </div>
                        </div>
                    </div>

                    <div class="small text-danger mt-1" data-picker-error hidden>
                        Pilih nomor pertemuan terlebih dahulu.
                    </div>

                    @error('nomor_pertemuan')
                        <div class="small text-danger mt-1">
                            {{ $message }}
                        </div>
                    @enderror
                @else
                    <div class="detail-label">Pertemuan ke-</div>
                    <div class="detail-value">{{ $nomor }}</div>
                @endif
            </div>
            <div class="col-sm-8">
              <div class="detail-label">Nama pertemuan</div>
              @if ($terbit)
                <input type="text" class="form-control terbit-nama" name="judul_pertemuan"
                    form="form-pengaturan-latihan" required
                    value="{{ old('judul_pertemuan', $pertemuan->judul_pertemuan) }}">
              @else
                <div class="detail-value text-break">{{ $pertemuan->judul_pertemuan }}</div>
              @endif
            </div>
          </div>

          <h3 class="h6 mb-3">Materi pembelajaran</h3>
          <div class="detail-file">
            <div class="detail-file-icon">
              <i class="ti ti-file-text"></i>
            </div>
            <div class="flex-grow-1 minw0">
              <div class="fw-semibold text-break mb-1">{{ $materi->nama_file_asli }}</div>
              <span class="small text-muted">Dokumen {{ strtoupper($tipe) }}</span>
            </div>
            @if (in_array($tipe, ['pdf', 'pptx'], true) && \Illuminate\Support\Facades\Route::has('materi.berkas'))
              <a
                class="btn btn-sm btn-outline-primary text-nowrap"
                href="{{ route('materi.berkas', $materi) }}"
                @if ($tipe === 'pdf') target="_blank" rel="noopener noreferrer" @endif
              >
                {{ $tipe === 'pdf' ? 'Buka PDF' : 'Unduh PPTX' }}
                <i class="ti {{ $tipe === 'pdf' ? 'ti-external-link' : 'ti-download' }} ms-1" aria-hidden="true"></i>
              </a>
            @endif
          </div>

          @if ($materi->deskripsi)
            <p class="text-muted mt-3 mb-0">{{ $materi->deskripsi }}</p>
          @endif

          <!-- @if ($terbit)
            <div class="terbit-ringkasan mt-4">
              <h3 class="h6 mb-3">Ringkasan pembelajaran</h3>
              <div class="row g-2">
                <div class="col-6">
                  <div class="detail-metric">
                    <span>Jumlah topik</span>
                    <strong>{{ $topik->count() }} <small>topik</small></strong>
                  </div>
                </div>
                <div class="col-6">
                  <div class="detail-metric">
                    <span>Kuota latihan awal</span>
                    <strong>{{ $kuota }} <small>soal</small></strong>
                  </div>
                </div>
              </div>
            </div>
          @endif -->

          @unless ($terbit)
          <div class="mt-3">
            @if ($berhasil)
              <span class="pill pill-success">
                <i class="ti ti-check me-1"></i>
                {{ $proses ? 'Ekstraksi materi lama selesai' : 'Materi berhasil diproses' }}
              </span>
            @else
              <span class="pill pill-muted">
                {{ ucfirst(str_replace('_', ' ', $materi->status_pemrosesan)) }}
              </span>
            @endif
          </div>

          @endunless

          @if ($materi->pesan_error)
            <p class="text-danger mt-2 mb-0">{{ $materi->pesan_error }}</p>
          @endif
        </div>
      </section>
    </div>

    @if ($berhasil)
      <div class="col-12 col-lg-5" id="pengaturan-latihan">
        <section class="card detail-card h-100 mb-0">
          <div class="card-body p-3 p-lg-4">
            <div class="detail-section-heading mb-4">
              <div class="detail-icon">
                <i class="ti ti-adjustments"></i>
              </div>
              <div>
                <h2 class="h5 mb-1">Pengaturan latihan</h2>
                <p class="small text-muted mb-0">Kuota soal dan batas penguasaan tersimpan.</p>
              </div>
            </div>

            @if ($proses)
              <div class="row g-2 mb-3">
                <div class="col-6">
                  <div class="detail-metric">
                    <span>Minimum per topik</span>
                    <strong>{{ $proses->minimum_per_topik }} <small>soal</small></strong>
                  </div>
                </div>
                <div class="col-6">
                  <div class="detail-metric">
                    <span>Kuota efektif per topik</span>
                    <strong>{{ $proses->kuota_per_topik }} <small>soal</small></strong>
                  </div>
                </div>
              </div>
            @endif

            <div class="detail-kkm">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <div>
                  <h3 class="h6 mb-1">Batas KKM per topik</h3>
                  <span class="small text-muted">Batas penguasaan minimum</span>
                </div>
                <strong class="detail-kkm-number" id="detail-kkm-number">{{ old('kkm', $kkm) }}%</strong>
              </div>
              @if ($terbit)
                <input type="range" class="form-range stage2-range" id="detail-kkm-input"
                    name="kkm" form="form-pengaturan-latihan" min="0" max="100" step="1"
                    value="{{ old('kkm', $kkm) }}"
                    style="--kkm-fill: {{ max(0, min(100, (float) old('kkm', $kkm))) }}%"
                    aria-label="Batas KKM per topik">
              @else
              <div
                class="progress detail-kkm-track"
                role="progressbar"
                aria-label="KKM tersimpan"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{{ $kkm }}"
              >
                <div
                  class="progress-bar"
                  style="width: {{ max(0, min(100, (float) $kkm)) }}%"
                ></div>
              </div>
              @endif
              <div class="d-flex justify-content-between small text-muted mt-2">
                <span>0%</span>
                <span>25%</span>
                <span>50%</span>
                <span>75%</span>
                <span>100%</span>
              </div>
            </div>

            <form id="form-pengaturan-latihan" class="mt-4" method="POST" action="{{ route('materi.pengaturan', $materi) }}">
              @csrf
              @method('PATCH')
              @if ($workflowNlp)<input type="hidden" name="lanjut_bank" value="1">@endif

              @if (!$proses && !$terbit && $materi->status_materi === 'draft' && $topik->count() >= 3 && (!$materi->nlp_registry_version || ($pertemuan->status_pertemuan === 'draft' && !$pertemuan->percobaan()->exists() && $pertemuan->materi()->count() === 1 && !\Illuminate\Support\Facades\DB::table('job_bank_nlp')->where('id_materi', $materi->getKey())->exists() && $topik->every(fn ($t) => !$t->soal()->exists()))))
                @include('materi._blueprint')
              @elseif ($topik->isNotEmpty() && $topik->every(fn ($t) => is_array($t->blueprint_bloom_json)))
                <div class="d-flex justify-content-between align-items-center gap-2 border-bottom pb-3 mb-3">
                  <div><div class="fw-semibold">Distribusi Taksonomi Bloom</div><small class="text-muted">Blueprint tersimpan.</small></div>
                  <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#bloom-tersimpan">Lihat distribusi</button>
                </div>
                <div class="modal fade" id="bloom-tersimpan" tabindex="-1" aria-labelledby="judul-bloom-tersimpan" aria-hidden="true">
                  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title fs-5" id="judul-bloom-tersimpan">Distribusi Taksonomi Bloom</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body"><div class="table-responsive"><table class="table align-middle">
                      <thead><tr><th>Topik</th>@foreach (range(1,6) as $level)<th>C{{ $level }}</th>@endforeach<th>Total</th></tr></thead>
                      <tbody>@foreach ($topik as $t)<tr><td>{{ $t->nama_topik }}</td>@foreach (range(1,6) as $level)<td>{{ $t->blueprint_bloom_json['C'.$level] ?? 0 }}</td>@endforeach<td>{{ array_sum($t->blueprint_bloom_json) }}</td></tr>@endforeach</tbody>
                    </table></div><p class="small text-muted mb-0">Blueprint tidak dapat diubah setelah pembentukan bank dimulai.</p></div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
                  </div></div>
                </div>
              @endif
              <h3 class="h6 mb-2">Aturan latihan</h3>

              <input type="hidden" name="tampilkan_tinjauan_jawaban" value="0">

              <div class="form-check form-switch d-flex justify-content-between align-items-center gap-3 ps-0 py-3 mb-0">
                <label class="form-check-label fw-semibold mb-0" for="detail-tinjauan-jawaban">
                  Tampilkan tinjauan jawaban mahasiswa
                </label>
                <input class="form-check-input flex-shrink-0 m-0" type="checkbox" role="switch"
                  id="detail-tinjauan-jawaban" name="tampilkan_tinjauan_jawaban" value="1"
                  @checked(old('tampilkan_tinjauan_jawaban', $pertemuan->tampilkan_tinjauan_jawaban))>
              </div>

              @unless ($workflowNlp || $terbit)
              <button class="btn btn-primary w-100 mt-2" type="submit">
                <i class="ti ti-check me-1" aria-hidden="true"></i> Simpan pengaturan
              </button>
              @endunless
            </form>
          </div>
        </section>
      </div>
    @endif
  </div>


  @endunless

  @if ($terbit && $berhasil)
    <section class="card detail-card mb-4">
        <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="h6 mb-1">Pengaturan materi</h2>
                <p class="small text-muted mb-0">Simpan perubahan informasi pertemuan dan pengaturan latihan.</p>
            </div>
            <button class="btn btn-primary" type="submit" form="form-pengaturan-latihan">
                <i class="ti ti-check me-1" aria-hidden="true"></i> Simpan perubahan
            </button>
        </div>
    </section>
  @endif

  {{-- Tabel Hasil Pemrosesan Materi --}}
  @if ($berhasil)
    <section class="card detail-card mb-3" id="kesiapan-bank">
      <div class="card-body p-3 p-lg-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
          <div class="detail-section-heading">
            <div class="detail-icon">
              <i class="ti ti-list-details"></i>
            </div>
            <div>
              <h2 class="h5 mb-1">{{ $terbit ? 'Topik pembelajaran' : 'Hasil pemrosesan materi' }}</h2>
              <p class="small text-muted mb-0">{{ $topik->count() }} topik ditemukan</p>
            </div>
          </div>
          @if ($proses)
            <span class="pill pill-muted">Simulasi</span>
          @endif
        </div>

        <div class="detail-total flex-wrap mb-4">
          <span class="fw-semibold">
            <i class="ti ti-clipboard-list me-2"></i>Total kuota latihan awal
          </span>
          <strong class="text-nowrap">{{ $kuota }} soal</strong>
        </div>

        @if ($terbit)
            <div class="detail-table table-responsive">
                <div class="detail-published-tree" style="min-width: 520px;">
                    <div class="d-grid bg-light p-3 text-muted small" style="grid-template-columns: minmax(0,1fr) 100px 90px;">
                        <span>Topik pembelajaran</span><span>Tersedia</span><span>Kuota awal</span>
                    </div>
                    @foreach ($topik as $t)
                        @php
                            $nodes = [];
                            foreach (collect($t->subtopik_json)->filter(fn ($s) => is_string($s)) as $path) {
                                $branch = &$nodes;
                                foreach (array_filter(array_map('trim', explode(' > ', $path))) as $part) {
                                    $branch[$part] ??= [];
                                    $branch = &$branch[$part];
                                }
                                unset($branch);
                            }
                        @endphp
                        <details class="border-top">
                            <summary class="d-grid align-items-center p-3" style="grid-template-columns: minmax(0,1fr) 100px 90px; cursor:pointer; list-style:none;">
                                <span class="fw-semibold"><i class="ti ti-chevron-right text-primary me-2" aria-hidden="true"></i>{{ $t->nama_topik }}</span>
                                <span class="text-success">{{ $t->soal_valid }} soal</span>
                                <span>{{ $proses?->kuota_per_topik ?? $t->kuota_soal_awal }} soal</span>
                            </summary>
                            <div class="stage2-children bg-light p-3 ps-5">
                                @include('materi._subtopik-tree', ['nodes' => $nodes])
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
        @else
        <div class="table-responsive detail-table">
          <table class="table align-top mb-0 detail-topic-table">
            <thead class="table-light">
              <tr>
                <th scope="col">Topik</th>
                <th scope="col">Subtopik</th>
                <th scope="col" class="text-nowrap">Soal tersedia</th>
                <th scope="col" class="text-nowrap">Kuota awal</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($topik as $t)
                @php
                  $subtopik = [];
                  foreach (collect($t->subtopik_json)->filter(fn ($s) => is_string($s)) as $path) {
                    $parts = array_values(array_filter(array_map('trim', explode(' > ', $path)), fn ($part) => $part !== ''));
                    $branch = &$subtopik;
                    foreach ($parts as $part) {
                      if (!isset($branch[$part])) $branch[$part] = [];
                      $branch = &$branch[$part];
                    }
                    unset($branch);
                  }
                @endphp
                <tr>
                  <th scope="row" class="text-break">{{ $t->nama_topik }}</th>
                  <td class="text-muted">
                    @if (count($subtopik))
                      @include('materi._subtopik-tree', ['nodes' => $subtopik])
                    @else — @endif
                  </td>
                  <td class="text-nowrap">
                    <span class="pill {{ $t->soal_valid > 0 ? 'pill-success' : 'pill-muted' }}">
                      {{ $t->soal_valid }} soal
                    </span>
                  </td>
                  <td class="text-nowrap fw-semibold">
                    {{ $proses?->kuota_per_topik ?? $t->kuota_soal_awal }} soal
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-muted py-4">
                    Belum ada topik untuk materi ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @endif
      </div>
    </section>
  @endif
  @if ($workflowNlp)
    <div class="d-flex justify-content-end mb-3">
        <button class="btn btn-primary" type="submit" form="form-pengaturan-latihan">Simpan &amp; lanjutkan</button>
    </div>
  @endif
  @endif
</div>
@endsection

@if ($dalamProses)
  @push('scripts')
    <script src="{{ asset('assets/js/materi-bank-progress.js') }}"></script>
  @endpush
@endif

@push('scripts')
  @if ($terbit)
    <script src="{{ asset('assets/js/materi-detail-terbit.js') }}?v=2"></script>
  @endif
  <script src="{{ asset('assets/js/materi-blueprint.js') }}?v=2"></script>
  <script src="{{ asset('assets/js/materi-tahap-dua.js') }}?v=2"></script>
  <script src="{{ asset('assets/js/materi-pilih-pertemuan.js') }}?v=2"></script>
  <script src="{{ asset('assets/js/materi-ekstraksi-detail.js') }}?v=2"></script>
@endpush
