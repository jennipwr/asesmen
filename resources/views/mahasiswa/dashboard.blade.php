@extends('layouts.index')

@section('title', 'Dashboard Mahasiswa')

@section('ExtraCSS')
  <link rel="stylesheet" href="{{ asset('assets/css/dashboard-admin.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/dashboard-mahasiswa.css') }}">
@endsection

@section('content')
@php
  $nama = trim((string) auth()->user()?->nama);
  $adaHasilFinal = $grafik->contains(fn ($p) => $p['nilai'] !== null);
  $adaRiwayat = $ringkasan['riwayat'] > 0;
  $statistik = [
    ['Pertemuan terbuka', $ringkasan['terbuka'] . ' / ' . $ringkasan['total'], 'lock-open', 'latihan.index'],
    ['Pertemuan tuntas', $ringkasan['tuntas'], 'circle-check', 'latihan.index'],
    ['Perlu remedial', $ringkasan['remedial'], 'refresh', 'latihan.index'],
    ['Riwayat latihan', $ringkasan['riwayat'], 'clipboard-list', 'latihan.riwayat'],
  ];
@endphp

<div class="dash-admin dash-student">
  {{-- Hero Banner --}}
  <header class="dash-hero mb-4">
    <div class="dash-hero-copy">
      <div class="dash-eyebrow">
        <i class="ti ti-user me-2"></i>
        {{ $nama !== '' ? "Halo, {$nama}!" : 'Halo!' }}
      </div>
      <h1>Dashboard Mahasiswa</h1>
      <p>Pantau perkembangan belajar dan lanjutkan latihanmu.</p>
      <a class="btn btn-primary" href="{{ route('latihan.index') }}">
        <i class="ti ti-books me-1"></i> Lihat pertemuan
      </a>
    </div>

    <div class="dash-hero-art" aria-hidden="true">
      <div class="dash-art-card">
        <i class="ti ti-clipboard-check"></i>
        <span></span>
        <span></span>
      </div>
      <div class="dash-art-check">
        <i class="ti ti-check"></i>
      </div>
      <div class="dash-art-chart">
        <b></b><b></b><b></b><b></b>
      </div>
    </div>
  </header>

  {{-- Ringkasan Statistik --}}
  <section class="dash-metrics mb-4" aria-label="Ringkasan progres">
    @foreach ($statistik as [$label, $nilai, $ikon, $tujuan])
      <article class="card dash-metric mb-0">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="dash-icon dash-tone-{{ $loop->index }}">
            <i class="ti ti-{{ $ikon }}"></i>
          </span>
          @if ($tujuan !== 'latihan.riwayat' || $adaRiwayat)
            <a
              class="dash-arrow"
              href="{{ route($tujuan) }}"
              aria-label="Lihat {{ $label }}"
            >
              <i class="ti ti-arrow-up-right"></i>
            </a>
          @endif
        </div>
        <div class="dash-number">{{ $nilai }}</div>
        <h2>{{ $label }}</h2>
      </article>
    @endforeach
  </section>

  {{-- Grafik Perkembangan Hasil Latihan --}}
  <section class="card dash-panel mb-4">
    <div class="dash-heading">
      <div>
        <h2>Perkembangan hasil latihan</h2>
        <p>Skor final terakhir dan KKM setiap pertemuan.</p>
      </div>
      @if ($adaRiwayat)
        <a class="dash-link" href="{{ route('latihan.riwayat') }}">
          Riwayat <i class="ti ti-chevron-right"></i>
        </a>
      @endif
    </div>

    @if ($adaHasilFinal)
      @php
        $lebar = max(760, 90 + $grafik->count() * 62);
        $x = fn ($i) => 42 + ($lebar - 62) * ($i + 0.5) / $grafik->count();
        $y = fn ($n) => 180 - 1.5 * max(0, min(100, $n));
        $format = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
      @endphp

      <div class="student-chart-scroll" tabindex="0" aria-label="Grafik hasil latihan">
        <svg
          class="student-chart"
          viewBox="0 0 {{ $lebar }} 208"
          data-min-width="{{ max(320, 90 + $grafik->count() * 62) }}"
          preserveAspectRatio="xMidYMid meet"
          role="img"
          aria-label="Skor final terakhir dan KKM per pertemuan"
        >
          {{-- Garis Grid Y-Axis --}}
          @foreach ([0, 25, 50, 75, 100] as $n)
            <line
              x1="40"
              y1="{{ $y($n) }}"
              x2="{{ $lebar - 15 }}"
              y2="{{ $y($n) }}"
              class="student-gridline"
            />
            <text x="30" y="{{ $y($n) + 4 }}" text-anchor="end">{{ $n }}</text>
          @endforeach

          {{-- Area Skor --}}
          @foreach ($grafik as $i => $p)
            @php $prev = $grafik->get($i - 1); @endphp
            @if ($prev && $p['nilai'] !== null && $prev['nilai'] !== null)
              <path
                d="M{{ $x($i - 1) }} 180 L{{ $x($i - 1) }} {{ $y($prev['nilai']) }} L{{ $x($i) }} {{ $y($p['nilai']) }} L{{ $x($i) }} 180 Z"
                class="student-score-area"
              />
            @endif
          @endforeach

          {{-- Garis KKM & Skor --}}
          @foreach ($grafik as $i => $p)
            @php $prev = $grafik->get($i - 1); @endphp
            @if ($prev && $prev['kkm'] !== null && $p['kkm'] !== null)
              <line
                x1="{{ $x($i - 1) }}"
                y1="{{ $y($prev['kkm']) }}"
                x2="{{ $x($i) }}"
                y2="{{ $y($p['kkm']) }}"
                class="student-kkm-line"
              />
            @endif

            @if ($prev && $p['nilai'] !== null && $prev['nilai'] !== null)
              <line
                x1="{{ $x($i - 1) }}"
                y1="{{ $y($prev['nilai']) }}"
                x2="{{ $x($i) }}"
                y2="{{ $y($p['nilai']) }}"
                class="student-score-line"
              />
            @endif
          @endforeach

          {{-- Label X-Axis & Titik Data --}}
          @foreach ($grafik as $i => $p)
            <text x="{{ $x($i) }}" y="200" text-anchor="middle">
              P{{ str_pad($p['nomor'], 2, '0', STR_PAD_LEFT) }}
            </text>

            @if ($p['kkm'] !== null)
              <circle
                cx="{{ $x($i) }}"
                cy="{{ $y($p['kkm']) }}"
                r="3"
                class="student-kkm-point"
              >
                <title>
                  {{ $p['judul'] }}: KKM {{ $format($p['kkm']) }}
                  ({{ $p['nilai'] === null ? 'berlaku saat ini' : 'saat latihan' }})
                </title>
              </circle>
            @endif

            @if ($p['nilai'] !== null)
              <g>
                <title>
                  {{ $p['judul'] }} — {{ ucfirst($p['jenis'] ?? 'Latihan') }},
                  percobaan {{ $p['percobaan'] }}: skor {{ $format($p['nilai']) }}
                </title>
                <circle
                  cx="{{ $x($i) }}"
                  cy="{{ $y($p['nilai']) }}"
                  r="4.5"
                  class="student-score-point"
                />
                <text
                  x="{{ $x($i) }}"
                  y="{{ $y($p['nilai']) - 10 }}"
                  text-anchor="middle"
                  class="student-score-label"
                >
                  {{ $format($p['nilai']) }}
                </text>
              </g>
            @endif
          @endforeach
        </svg>
      </div>

      <div class="dash-legend student-legend">
        <span><b class="student-score-key"></b>Skor latihan</span>
        <span><b class="student-kkm-key"></b>KKM pertemuan</span>
      </div>
      <p class="student-chart-note mb-0">
        KKM mengikuti nilai saat latihan atau KKM yang berlaku jika belum ada hasil final. Ketuntasan mengikuti penguasaan topik.
      </p>
    @else
      {{-- Empty State Grafik --}}
      <div class="text-center py-3 px-2">
        <svg
          viewBox="0 0 220 145"
          width="190"
          height="125"
          class="d-block mx-auto mb-3"
          aria-hidden="true"
        >
          <circle cx="110" cy="72" r="67" fill="#ecf2ff" />
          <g transform="translate(32 22) rotate(-5 70 50)">
            <rect x="3" y="5" width="142" height="98" rx="12" fill="#cbd9f1" opacity=".5" />
            <rect width="142" height="98" rx="12" fill="white" stroke="#cbd9f1" />
            <path d="M17 23H126M17 43H126M17 63H126" stroke="#e6ebf3" stroke-dasharray="4 4" />
            <path d="M17 15V79H126" stroke="#c4d1e8" fill="none" />
            <g fill="#e4ebfc">
              <rect x="27" y="55" width="15" height="24" rx="4" />
              <rect x="51" y="39" width="15" height="40" rx="4" />
              <rect x="75" y="46" width="15" height="33" rx="4" />
              <rect x="99" y="25" width="15" height="54" rx="4" />
            </g>
          </g>
          <g transform="translate(137 75) rotate(9)">
            <rect width="55" height="58" rx="9" fill="white" stroke="#cbd9f1" />
            <rect x="15" y="-5" width="25" height="12" rx="4" fill="#5d87ff" />
            <path
              d="M10 19l3 3 5-6M10 31l3 3 5-6M10 43l3 3 5-6"
              stroke="#19b99b"
              stroke-width="2"
              fill="none"
              stroke-linecap="round"
            />
            <path
              d="M25 19H44M25 31H44M25 43H44"
              stroke="#b3c5e0"
              stroke-width="3"
              stroke-linecap="round"
            />
          </g>
        </svg>

        @if ($terbaru?->status_percobaan === 'dikerjakan')
          <h3 class="h6 mb-2">Belum ada hasil latihan</h3>
          <p class="text-muted small mb-3">
            Selesaikan latihan untuk melihat perkembangan hasil belajar Anda.
          </p>
          <a class="btn btn-primary" href="{{ route('latihan.kerjakan', $terbaru) }}">
            Lanjutkan latihan <i class="ti ti-chevron-right"></i>
          </a>
        @elseif ($terbaru?->status_percobaan === 'selesai' && in_array($terbaru?->status_hasil, ['sementara', 'belum_dinilai'], true))
          <h3 class="h6 mb-2">Hasil latihan masih sementara</h3>
          <p class="text-muted small mb-3">
            Grafik akan muncul setelah hasil latihan difinalisasi.
          </p>
          <a class="btn btn-primary" href="{{ route('latihan.hasil', $terbaru) }}">
            Lihat hasil sementara <i class="ti ti-chevron-right"></i>
          </a>
        @elseif ($grafik->isEmpty())
          <h3 class="h6 mb-2">Belum ada pertemuan</h3>
          <p class="text-muted small mb-0">Pertemuan belum diterbitkan.</p>
        @else
          <h3 class="h6 mb-2">Belum ada hasil latihan</h3>
          <p class="text-muted small mb-3">
            Selesaikan latihan pertama untuk melihat perkembangan hasil belajar Anda.
          </p>
          <a class="btn btn-primary" href="{{ route('latihan.index') }}">
            <i class="ti ti-books me-1"></i> Lihat pertemuan
          </a>
        @endif
      </div>
    @endif
  </section>

  {{-- Grid Bawah: Lanjutkan Pembelajaran & Aktivitas Terbaru --}}
  <div class="dash-grid student-bottom mb-4">
    {{-- Kolom Kiri: Lanjutkan Pembelajaran --}}
    <section class="card dash-panel mb-0">
      <div class="dash-heading">
        <div>
          <h2>Lanjutkan pembelajaran</h2>
        </div>
        <a class="dash-link" href="{{ route('latihan.index') }}">
          Semua pertemuan <i class="ti ti-chevron-right"></i>
        </a>
      </div>

      @php
        $fokus = $lanjutkan
          ->where('terbuka', true)
          ->sortBy(fn ($item) => match ($item['status']) {
            'berjalan' => 0,
            'remedial' => 1,
            'belum_mulai' => 2,
            'sementara' => 3,
            default => 4,
          })
          ->first();
      @endphp

      @if ($fokus)
        @php
          $fokusStatus = match ($fokus['status']) {
            'berjalan' => 'Latihan belum selesai',
            'remedial' => 'Perlu remedial',
            'belum_mulai' => 'Belum dikerjakan',
            'sementara' => 'Hasil sementara',
            default => 'Tinjau pembelajaran',
          };
        @endphp
        <div class="student-focus">
          <div class="student-focus-copy">
            <span class="text-muted small">Pertemuan {{ $fokus['nomor'] }}</span>
            <strong>{{ $fokus['pertemuan']->judul_pertemuan }}</strong>
            <span class="text-muted small">{{ $fokusStatus }}</span>
            <a class="btn btn-primary btn-sm" href="{{ route('latihan.detail', $fokus['pertemuan']) }}">
              {{ $fokus['status'] === 'berjalan' ? 'Lanjutkan latihan' : 'Buka pertemuan' }}
              <i class="ti ti-chevron-right"></i>
            </a>
          </div>
          <img class="student-art" src="{{ asset('assets/images/dashboard/latihan.svg') }}" alt="">
        </div>

        <div class="student-list-heading">
          <span>Pertemuan</span>
          <span>Skor terakhir</span>
        </div>
      @endif

      @forelse ($lanjutkan as $item)
        @php
          $p = $item['pertemuan'];
          $skor = $hasilFinal->get($p->getKey())?->nilai_akhir;
          [$label, $warna] = match ($item['status']) {
            'tuntas' => ['Tuntas', 'pill-success'],
            'remedial' => ['Perlu remedial', 'student-pill-warning'],
            'sementara' => ['Menunggu penilaian', 'student-pill-warning'],
            'berjalan' => ['Belum selesai', 'dash-pill-blue'],
            'belum_mulai' => ['Belum dikerjakan', 'dash-pill-blue'],
            'selesai' => ['Selesai', 'pill-success'],
            default => ['Terkunci', 'pill-muted'],
          };
        @endphp
        <div class="student-meeting">
          <span class="dash-file student-meeting-number">
            {{ str_pad($item['nomor'], 2, '0', STR_PAD_LEFT) }}
          </span>
          <div class="student-meeting-copy">
            <strong>{{ $p->judul_pertemuan }}</strong>
            <span class="pill {{ $warna }}">{{ $label }}</span>
          </div>
          <strong class="student-last-score">
            {{ $skor !== null ? round($skor, 2) : '—' }}
          </strong>
          @if ($item['terbuka'])
            <a
              class="dash-arrow"
              href="{{ route('latihan.detail', $p) }}"
              aria-label="Buka {{ $p->judul_pertemuan }}"
            >
              <i class="ti ti-chevron-right"></i>
            </a>
          @else
            <i class="ti ti-lock text-muted"></i>
          @endif
        </div>
      @empty
        <div class="dash-empty">
          <i class="ti ti-books"></i>
          <p>Belum ada pertemuan yang diterbitkan.</p>
        </div>
      @endforelse
    </section>

    {{-- Kolom Kanan: Aktivitas Terbaru --}}
    <section class="card dash-panel mb-0">
      <div class="dash-heading">
        <div>
          <h2>Aktivitas terbaru</h2>
        </div>
        <span class="dash-icon dash-tone-1">
          <i class="ti ti-history"></i>
        </span>
      </div>

      @if ($terbaru)
        @php
          [$label, $warna, $rute] = match (true) {
            $terbaru->status_percobaan === 'dikerjakan' => ['Sedang dikerjakan', 'dash-pill-blue', 'latihan.kerjakan'],
            $terbaru->status_percobaan === 'dibatalkan' => ['Dibatalkan', 'pill-muted', null],
            in_array($terbaru->status_hasil, ['sementara', 'belum_dinilai'], true) => ['Hasil sementara', 'student-pill-warning', 'latihan.hasil'],
            default => ['Latihan selesai', 'pill-success', 'latihan.hasil'],
          };
        @endphp
        <div class="student-activity">
          <div class="student-activity-top">
            <div class="student-focus-copy">
              <span class="pill {{ $warna }}">{{ $label }}</span>
              <span class="text-muted small">
                Pertemuan {{ $terbaru->pertemuan?->nomor_pertemuan }}
              </span>
            </div>
            <img class="student-art-small" src="{{ asset('assets/images/dashboard/aktivitas.svg') }}" alt="">
          </div>

          <h3>{{ $terbaru->pertemuan?->judul_pertemuan ?? 'Latihan' }}</h3>

          @if ($terbaru->status_percobaan === 'selesai' && $terbaru->nilai_akhir !== null)
            <div class="student-result">
              <span>{{ $terbaru->status_hasil === 'sementara' ? 'Skor sementara' : 'Skor latihan' }}</span>
              <strong>{{ round($terbaru->nilai_akhir, 2) }}</strong>
            </div>
            <div class="student-result small">
              <span>KKM</span>
              <b>{{ $terbaru->batas_penguasaan_snapshot ?? '—' }}</b>
            </div>
          @endif

          @if ($rute)
            <a class="btn btn-outline-primary" href="{{ route($rute, $terbaru) }}">
              {{ $rute === 'latihan.kerjakan' ? 'Lanjutkan latihan' : 'Lihat hasil latihan' }}
              <i class="ti ti-chevron-right ms-1"></i>
            </a>
          @endif
        </div>
      @else
        <div class="dash-empty">
          <i class="ti ti-history"></i>
          <p>Belum ada aktivitas latihan.</p>
        </div>
      @endif

      @if ($sebelumnya->isNotEmpty())
        <h3 class="student-previous-title">Aktivitas sebelumnya</h3>
        @foreach ($sebelumnya as $a)
          @php
            $jenis = match ($a->jenis_latihan ?? $a->tipe_percobaan) {
              'awal' => 'Latihan utama',
              'remedial' => 'Latihan remedial',
              'penguatan' => 'Latihan penguatan',
              'mandiri' => 'Latihan mandiri',
              default => 'Latihan adaptif',
            };
            $tujuan = match ($a->status_percobaan) {
              'dikerjakan' => 'latihan.kerjakan',
              'selesai' => 'latihan.hasil',
              default => null,
            };
            $labelSkor = $a->status_percobaan === 'dibatalkan'
              ? 'Batal'
              : ($a->status_hasil === 'sementara' ? 'Sementara' : 'Skor');
            $tanggal = ($a->waktu_selesai ?? $a->waktu_mulai)?->format('d/m/Y');
          @endphp
          <div class="student-previous">
            <span class="dash-file">
              <i class="ti ti-{{ $a->tipe_percobaan === 'awal' ? 'clipboard-check' : 'refresh' }}"></i>
            </span>
            <div class="student-meeting-copy">
              <strong>{{ $jenis }}</strong>
              <span class="text-muted small">
                {{ $tanggal }} · Pertemuan {{ $a->pertemuan?->nomor_pertemuan }}
              </span>
            </div>
            <div class="text-end">
              <strong>
                {{ $a->status_percobaan === 'selesai' && $a->nilai_akhir !== null ? round($a->nilai_akhir, 2) : '—' }}
              </strong>
              <div class="text-muted small">{{ $labelSkor }}</div>
            </div>
            @if ($tujuan)
              <a class="dash-arrow" href="{{ route($tujuan, $a) }}" aria-label="Buka {{ $jenis }}">
                <i class="ti ti-chevron-right"></i>
              </a>
            @endif
          </div>
        @endforeach
      @endif

      @if ($adaRiwayat)
        <a class="dash-link student-history" href="{{ route('latihan.riwayat') }}">
          Lihat riwayat latihan <i class="ti ti-chevron-right"></i>
        </a>
      @endif
    </section>
  </div>
</div>
@endsection

@section('ExtraJS')
  <script src="{{ asset('assets/js/dashboard-mahasiswa.js') }}" defer></script>
@endsection