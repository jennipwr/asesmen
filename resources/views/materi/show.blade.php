@extends('layouts.index')

@section('title', 'Detail Materi')

@section('ExtraCSS')
  <link rel="stylesheet" href="{{ asset('assets/css/materi/show.css') }}?v=2">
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
  $kkm = $proses?->kkm ?? $pertemuan->batas_penguasaan ?? 70;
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
  {{-- Breadcrumb --}}
  <div class="d-flex align-items-center gap-3 mb-3">
    <a class="detail-back" href="{{ route('materi.index') }}" aria-label="Kembali ke daftar materi">
      <i class="ti ti-chevron-left"></i>
    </a>
    <nav aria-label="Lokasi halaman">
      <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item">
          <a href="{{ route('materi.index') }}">Pertemuan &amp; Materi</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Detail Materi</li>
      </ol>
    </nav>
  </div>

  {{-- Header --}}
  <header class="detail-header mb-4">
    <div class="detail-header-icon">
      <i class="ti ti-file-text"></i>
    </div>
    <div class="flex-grow-1 minw0">
      <div class="detail-eyebrow mb-1">PERTEMUAN {{ $nomor }}</div>
      <h1 class="h3 fw-bold text-break mb-1">{{ $pertemuan->judul_pertemuan }}</h1>
      <p class="text-muted mb-0">Informasi materi, pengaturan latihan, dan kesiapan bank soal.</p>
    </div>
    <span class="pill {{ $terbit ? 'pill-success' : 'pill-muted' }}">
      {{ $labelStatus }}
    </span>
  </header>

  {{-- Stepper Navigasi --}}
  <nav class="detail-steps mb-4" aria-label="Bagian detail materi">
    <a href="#informasi-materi" class="detail-step is-done">
      <span class="detail-step-number">
        <i class="ti ti-check"></i>
      </span>
      <div>
        <strong>Unggah materi</strong>
        <small>Dokumen tersimpan</small>
      </div>
    </a>

    @if ($berhasil)
      <a href="#pengaturan-latihan" class="detail-step {{ $proses || $bankSiap ? 'is-done' : 'is-active' }}">
        <span class="detail-step-number">
          @if ($proses || $bankSiap)
            <i class="ti ti-check"></i>
          @else
            2
          @endif
        </span>
        <div>
          <strong>Atur latihan</strong>
          <small>{{ $proses || $bankSiap ? 'Pengaturan tersimpan' : 'Pengaturan pertemuan' }}</small>
        </div>
      </a>
    @else
      <div class="detail-step">
        <span class="detail-step-number">2</span>
        <div>
          <strong>Atur latihan</strong>
          <small>Menunggu ekstraksi</small>
        </div>
      </div>
    @endif

    @if ($berhasil)
      @php
        $stepBankClass = $bankSiap
          ? 'is-done'
          : ($dalamProses ? 'is-active' : ($gagalBank ? 'is-failed' : ''));
        $stepBankSubtitle = $bankSiap
          ? 'Bank soal tersedia'
          : ($dalamProses ? 'Sedang diproses' : ($gagalBank ? 'Pembentukan gagal' : 'Belum diterbitkan'));
      @endphp
      <a href="#kesiapan-bank" class="detail-step {{ $stepBankClass }}">
        <span class="detail-step-number">
          @if ($bankSiap)
            <i class="ti ti-check"></i>
          @elseif ($gagalBank)
            <i class="ti ti-alert-circle"></i>
          @else
            3
          @endif
        </span>
        <div>
          <strong>Bentuk bank soal</strong>
          <small>{{ $stepBankSubtitle }}</small>
        </div>
      </a>
    @else
      <div class="detail-step">
        <span class="detail-step-number">3</span>
        <div>
          <strong>Bentuk bank soal</strong>
          <small>Menunggu ekstraksi</small>
        </div>
      </div>
    @endif
  </nav>

  {{-- Banner Status Bank Soal --}}
  @if ($dalamProses)
    <section
      class="card detail-status mb-4"
      data-bank-progress="{{ route('materi.demo.status', $materi) }}"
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
        <p class="small text-muted mb-0">Materi tetap tersimpan. Coba jalankan kembali pembentukan soal.</p>
      </div>
      <form action="{{ route('materi.demo.ulang', $materi) }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-outline-danger">
          <i class="ti ti-refresh me-1"></i> Coba lagi
        </button>
      </form>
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
  <div class="row g-3 mb-4">
    <div class="{{ $berhasil ? 'col-lg-7' : 'col-12' }}" id="informasi-materi">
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
              <div class="detail-label">Pertemuan ke-</div>
              <div class="detail-value">{{ $nomor }}</div>
            </div>
            <div class="col-sm-8">
              <div class="detail-label">Nama pertemuan</div>
              <div class="detail-value text-break">{{ $pertemuan->judul_pertemuan }}</div>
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
                <i class="ti {{ $tipe === 'pdf' ? 'ti-eye' : 'ti-download' }} me-1"></i>
                {{ $tipe === 'pdf' ? 'Buka PDF' : 'Unduh PPTX' }}
              </a>
            @endif
          </div>

          @if ($materi->deskripsi)
            <p class="text-muted mt-3 mb-0">{{ $materi->deskripsi }}</p>
          @endif

          <div class="mt-3">
            @if ($berhasil)
              <span class="pill pill-success">
                <i class="ti ti-check me-1"></i>
                {{ $proses ? 'Ekstraksi demo selesai' : 'Materi berhasil diproses' }}
              </span>
            @else
              <span class="pill pill-muted">
                {{ ucfirst(str_replace('_', ' ', $materi->status_pemrosesan)) }}
              </span>
            @endif
          </div>

          @if ($materi->pesan_error)
            <p class="text-danger mt-2 mb-0">{{ $materi->pesan_error }}</p>
          @endif
        </div>
      </section>
    </div>

    @if ($berhasil)
      <div class="col-lg-5" id="pengaturan-latihan">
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
                <strong class="detail-kkm-number">{{ $kkm }}%</strong>
              </div>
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
              <div class="d-flex justify-content-between small text-muted mt-2">
                <span>0%</span>
                <span>25%</span>
                <span>50%</span>
                <span>75%</span>
                <span>100%</span>
              </div>
            </div>

            <form class="mt-4" method="POST" action="{{ route('materi.pengaturan', $materi) }}">
              @csrf
              @method('PATCH')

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

              <button class="btn btn-primary w-100 mt-2" type="submit">
                <i class="ti ti-check me-1" aria-hidden="true"></i> Simpan pengaturan
              </button>
            </form>
          </div>
        </section>
      </div>
    @endif
  </div>


  {{-- Tabel Hasil Pemrosesan Materi --}}
  @if ($berhasil && $materi->nlp_registry_version && !$terbit)
    @include('materi._bank-nlp')
  @endif
  @if ($berhasil)
    <section class="card detail-card mb-3" id="kesiapan-bank">
      <div class="card-body p-3 p-lg-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
          <div class="detail-section-heading">
            <div class="detail-icon">
              <i class="ti ti-list-details"></i>
            </div>
            <div>
              <h2 class="h5 mb-1">Hasil pemrosesan materi</h2>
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
      </div>
    </section>
  @endif
</div>
@endsection

@if ($dalamProses)
  @push('scripts')
    <script src="{{ asset('assets/js/materi-bank-progress.js') }}"></script>
  @endpush
@endif

@push('scripts')
  <script src="{{ asset('assets/js/materi-blueprint.js') }}?v=2"></script>
@endpush
