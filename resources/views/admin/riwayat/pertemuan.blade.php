@extends('layouts.index')

@section('title', 'Detail Riwayat')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-riwayat.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-riwayat-detail.css') }}">
@endsection

@section('content')
    @php
        $format = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';
        $jenis = fn ($p) => match ($p->jenis_latihan ?? $p->tipe_percobaan) {
            'awal' => 'Latihan awal',
            'remedial' => 'Remedial',
            'penguatan' => 'Penguatan',
            'mandiri' => 'Latihan mandiri',
            'adaptif' => !$p->sumber || $p->sumber->hasilTopik->isEmpty() ? 'Adaptif' : ($p->sumber->hasilTopik->contains(fn ($h) => $h->persentase === null || $h->persentase < $p->sumber->batas_penguasaan_snapshot) ? 'Remedial' : 'Penguatan'),
            default => 'Latihan',
        };
        $semuaLatihan = $mahasiswa->percobaan()
            ->where('id_pertemuan', $pertemuan->getKey());
        $total = (clone $semuaLatihan)->count();
        $jumlahSelesai = (clone $semuaLatihan)->where('status_percobaan', 'selesai')->count();
        $topik = $hasil?->hasilTopik ?? collect();
        $jumlahTuntas = $topik->filter(fn ($h) => $hasil->batas_penguasaan_snapshot !== null && $h->persentase !== null && $h->persentase >= $hasil->batas_penguasaan_snapshot)->count();
        $latihanAktif = (clone $semuaLatihan)
            ->with('sumber.hasilTopik')
            ->where('status_percobaan', 'dikerjakan')
            ->orderByDesc('percobaan_ke')
            ->first();

        $labelStatus = $latihanAktif
            ? match ($jenis($latihanAktif)) {
                'Latihan awal' => 'Latihan awal berlangsung',
                'Remedial' => 'Latihan remedial berlangsung',
                'Penguatan' => 'Latihan penguatan berlangsung',
                'Latihan mandiri' => 'Latihan mandiri berlangsung',
                'Adaptif' => 'Latihan adaptif berlangsung',
                default => 'Latihan berlangsung',
            }
            : match ($status[0]) {
                'Perlu remedial' => 'Perlu latihan remedial',
                'Memenuhi ketuntasan' => 'Pertemuan tuntas',
                default => $status[0],
            };
        $warnaStatus = $latihanAktif ? 'progress' : $status[1];

        $statistik = [
            ['label' => 'Total percobaan', 'nilai' => $total, 'icon' => 'files'],
            ['label' => 'Latihan selesai', 'nilai' => $jumlahSelesai, 'icon' => 'check'],
            ['label' => 'Ketuntasan topik', 'nilai' => $topik->isEmpty() ? '—' : $jumlahTuntas . '/' . $topik->count(), 'icon' => 'target'],
        ];
    @endphp

    <div class="rh-page rh-detail-page">
        <header class="rd-heading">
            <a class="rd-back" href="{{ route('riwayat.show', $mahasiswa) }}" aria-label="Kembali ke riwayat hasil">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 6-6 6 6 6" /></svg>
            </a>
            <div class="rd-heading-copy">
                <div class="rd-eyebrow">MONITORING PEMBELAJARAN / PERTEMUAN {{ str_pad($pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }}</div>
                <h1>{{ $pertemuan->judul_pertemuan }}</h1>
                <p class="text-muted mb-0 mt-1">{{ $mahasiswa->user?->nama }} · {{ $mahasiswa->nrp }}</p>
            </div>
            <span class="rh-status rd-heading-status rh-{{ $warnaStatus }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @if ($warnaStatus === 'success')
                        <circle cx="12" cy="12" r="9" />
                        <path d="m8 12 3 3 5-6" />
                    @elseif ($warnaStatus === 'progress')
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l4 3" />
                    @else
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 8v4 M12 16h.01" />
                    @endif
                </svg>
                {{ $labelStatus }}
            </span>
        </header>

        <section class="rd-hero" aria-label="Ringkasan hasil">
            <div class="rd-final">
                <small>Nilai final terakhir</small>
                <strong>{{ $format($hasil?->nilai_akhir) }}</strong>
            </div>
            @foreach ($statistik as $stat)
                <div class="rd-stat">
                    <span class="rd-stat-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            @switch($stat['icon'])
                                @case('files')
                                    <rect x="7" y="3" width="14" height="17" rx="2" />
                                    <path d="M3 7v14h14 M11 8h6 M11 12h6 M11 16h4" />
                                    @break
                                @case('check')
                                    <rect x="4" y="3" width="16" height="18" rx="3" />
                                    <path d="m8 12 3 3 5-6" />
                                    @break
                                @default
                                    <circle cx="12" cy="12" r="9" />
                                    <circle cx="12" cy="12" r="5" />
                                    <circle cx="12" cy="12" r="1.5" />
                            @endswitch
                        </svg>
                    </span>
                    <div><strong>{{ $stat['nilai'] }}</strong><small>{{ $stat['label'] }}</small></div>
                </div>
            @endforeach
            <svg class="rd-art" viewBox="0 0 235 160" aria-hidden="true">
            <g transform="rotate(-8 105 80)">
                <rect x="53" y="21" width="108" height="130" rx="13" fill="#dce5f5" opacity=".4" />
                <rect x="50" y="15" width="108" height="130" rx="13" fill="#ffffff" stroke="#d7e1f0" />
                <rect x="82" y="7" width="44" height="18" rx="5" fill="#6386e6" />
                <path d="M 67 48 L 71 52 L 78 44 M 67 69 L 71 73 L 78 65" fill="none" stroke="#19a88c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M 88 48 H 139 M 88 69 H 139" fill="none" stroke="#d7e1f4" stroke-width="5" stroke-linecap="round" />
                <rect x="68" y="112" width="13" height="17" rx="3" fill="#6386e6" />
                <rect x="87" y="101" width="13" height="28" rx="3" fill="#6386e6" />
                <rect x="106" y="108" width="13" height="21" rx="3" fill="#6386e6" />
                <rect x="125" y="88" width="13" height="41" rx="3" fill="#19a88c" />
            </g>
            <circle cx="160" cy="105" r="30" fill="#ddfaf4" stroke="#ffffff" stroke-width="4" />
            
            <path d="M 150 105 L 157 112 L 170 98" fill="none" stroke="#08705d" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        </section>

        <div class="rd-grid">
            <section class="rh-panel rd-timeline">
                <div class="rh-toolbar rd-toolbar">
                    <div>
                        <h2>Riwayat latihan</h2>
                        <p>{{ $percobaan->count() }} percobaan latihan</p>
                    </div>
                    <form method="GET" class="rh-filters">
                        @include('mahasiswa._riwayat-tanggal')
                        <noscript><button class="btn btn-primary">Terapkan</button></noscript>
                    </form>
                </div>
                @forelse ($percobaan as $p)
                    @php
                        $selesai = $p->status_percobaan === 'selesai';
                        $aktif = $p->status_percobaan === 'dikerjakan';
                        $tuntas = $p->hasilTopik->filter(fn ($h) => $p->batas_penguasaan_snapshot !== null && $h->persentase !== null && $h->persentase >= $p->batas_penguasaan_snapshot)->count();
                        [$label, $warna] = match (true) {
                            $aktif => ['Belum selesai', 'progress'],
                            !$selesai => ['Dibatalkan', 'neutral'],
                            $p->status_hasil !== 'final' => ['Menunggu penilaian', 'progress'],
                            $p->hasilTopik->isEmpty() || $p->batas_penguasaan_snapshot === null => ['Final', 'neutral'],
                            $tuntas < $p->hasilTopik->count() => ['Perlu remedial · KKM belum tercapai', 'remedial'],
                            default => ['KKM seluruh topik tercapai', 'success'],
                        };
                    @endphp
                    <article class="rh-step">
                        <div class="rh-dot rh-{{ $warna }}">{{ $p->percobaan_ke }}</div>
                        <div class="rh-step-info">
                            <small>{{ ($p->waktu_selesai ?? $p->waktu_mulai)?->locale('id')->translatedFormat('d M Y · H.i') ?? '—' }}</small>
                            <h3>{{ $jenis($p) }}</h3>
                            <span class="rh-status rh-{{ $warna }}">{{ $label }}</span>
                        </div>
                        <div class="rh-step-score">
                            <strong>{{ $selesai ? $format($p->nilai_akhir) : '—' }}</strong>
                            @if ($selesai && $p->nilai_akhir !== null)
                                <div class="rh-bar"><span class="rh-{{ $warna }}" style="width: {{ max(0, min(100, $p->nilai_akhir)) }}%"></span></div>
                            @endif
                        </div>
                        <div class="rh-step-action">
                            @if ($selesai)
                                <a class="btn btn-light-primary rh-action" href="{{ route('riwayat.hasil', [$mahasiswa, $p]) }}">Lihat hasil <i class="ti ti-arrow-right"></i></a>
                            @elseif ($aktif)
                                <span class="text-muted small">Sedang dikerjakan</span>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rh-empty">Tidak ada percobaan pada rentang tanggal ini.</div>
                @endforelse
            </section>

            <section class="rh-panel rd-chart-panel">
                <div class="rh-toolbar">
                    <div>
                        <h2>Perkembangan nilai</h2>
                        <p>Hasil setiap percobaan yang telah selesai dinilai.</p>
                    </div>
                </div>
                @if ($grafik->isEmpty())
                    <div class="rh-empty">Belum ada nilai final pada rentang tanggal ini.</div>
                @else
                    <div class="rd-chart" data-rd-chart>
                        <div class="rd-axis" aria-hidden="true">
                            @foreach ([100, 75, 50, 25, 0] as $nilai)
                                <span style="top: {{ 28 + (100 - $nilai) * 1.65 }}px">{{ $nilai }}%</span>
                            @endforeach
                        </div>
                        <div class="rd-scroll" tabindex="0" aria-label="Grafik nilai, geser untuk melihat percobaan lainnya">
                            <div class="rd-plot" style="min-width: {{ $grafik->count() * 100 }}px">
                                <svg class="rd-plot-lines" aria-hidden="true"></svg>
                                @foreach ($grafik as $p)
                                    <div class="rd-point" data-score="{{ max(0, min(100, $p->nilai_akhir)) }}"
                                        data-kkm="{{ $p->batas_penguasaan_snapshot }}">
                                        <span class="rd-point-value" style="top: {{ 28 + (100 - max(0, min(100, $p->nilai_akhir))) * 1.65 }}px">{{ $format($p->nilai_akhir) }}</span>
                                        <span class="rd-point-label">{{ $jenis($p) }}<small>Percobaan {{ $p->percobaan_ke }}</small></span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @php
                        $daftarKkm = $grafik->pluck('batas_penguasaan_snapshot')->filter(fn ($nilai) => is_numeric($nilai) && $nilai >= 0 && $nilai <= 100)->unique()->values();
                    @endphp
                    @if ($daftarKkm->isNotEmpty())
                        <div class="rd-kkm-legend">
                            <span aria-hidden="true"></span>
                            <span>Batas KKM{{ $daftarKkm->count() === 1 ? ' (' . $format($daftarKkm->first()) . ')' : ' (sesuai percobaan)' }}</span>
                        </div>
                    @endif
                @endif
            </section>
        </div>
    </div>
    <script src="{{ asset('assets/js/mahasiswa-riwayat-detail.js') }}" defer></script>
@endsection
