@extends('layouts.index')

@section('title', 'Hasil Asesmen')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-hasil.css') }}">
@endsection

@section('content')
@php
    $pertemuan = $percobaan->pertemuan;
    $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
    $soal = $percobaan->soalPercobaan;
    $hasilTopik = $percobaan->hasilTopik;
    $kkm = $percobaan->batas_penguasaan_snapshot;

    $dinilai = $hasilTopik->whereNotNull('persentase');
    $lulus = $dinilai->filter(fn ($h) => $h->persentase >= $kkm);
    $remedial = $dinilai->filter(fn ($h) => $h->persentase < $kkm);
    $sementara = $percobaan->status_hasil !== 'final';
    $topikPerId = $hasilTopik->keyBy('id_topik');

    $labelKeyakinan = [
        1 => 'Tidak yakin',
        2 => 'Cukup yakin',
        3 => 'Yakin',
    ];

    $labelLaporan = [
        'menunggu' => 'Menunggu pemeriksaan',
        'diproses' => 'Sedang diperiksa',
        'menunggu_admin' => 'Menunggu tinjauan admin',
        'selesai' => 'Selesai diperiksa',
        'gagal' => 'Pemeriksaan belum berhasil',
    ];

    $poinBenar = [1 => 1, 2 => 2, 3 => 3];
    $poinSalah = [1 => 0, 2 => -2, 3 => -6];

    $formatPoin = fn ($poin) => $poin === null
        ? '—'
        : ($poin > 0 ? '+' : '') . $poin;

    $formatNilai = fn ($nilai) => rtrim(
        rtrim(number_format((float) $nilai, 2, ',', '.'), '0'),
        ','
    ) . '%';

    $jawaban = $soal->mapWithKeys(function ($s) use ($poinBenar, $poinSalah) {
        $uraian = $s->tipe_soal_snapshot === 'uraian';
        $batal = false;
        $dipilih = $s->jawaban?->jawaban_dipilih_snapshot;
        $kunci = $s->jawaban_benar_snapshot;
        $benar = ! $uraian && $dipilih !== null && $kunci !== null ? $dipilih === $kunci : null;
        $keyakinan = $s->jawaban?->tingkat_keyakinan;
        $poin = $benar === null
            ? null
            : (($benar ? $poinBenar : $poinSalah)[$keyakinan] ?? null);

        return [
            $s->getKey() => compact('uraian', 'batal', 'dipilih', 'kunci', 'benar', 'keyakinan', 'poin'),
        ];
    });

    $soalPerTopik = $soal->groupBy('id_topik');

    $cbmTopik = $soalPerTopik->map(
        fn ($items) => $items
            ->map(fn ($s) => $jawaban->get($s->getKey())['poin'])
            ->filter(fn ($poin) => $poin !== null)
    );

    $kurangYakin = $soalPerTopik->map(
        fn ($items) => $items->contains(function ($s) use ($jawaban) {
            $j = $jawaban->get($s->getKey());

            return ! $j['batal']
                && $j['dipilih'] !== null
                && in_array((int) $j['keyakinan'], [1, 2], true);
        })
    );

    $penguatan = $lulus->filter(
        fn ($h) => $h->persentase < 100 || $kurangYakin->get($h->id_topik)
    );

    $semuaLulus = $hasilTopik->isNotEmpty() && $lulus->count() === $hasilTopik->count();
    $tindakLanjut = $remedial->isNotEmpty()
        ? 'Remedial'
        : ($semuaLulus && $penguatan->isNotEmpty() ? 'Latihan penguatan' : null);

    $sasaran = ($tindakLanjut === 'Remedial' ? $remedial : $penguatan)
        ->map(fn ($h) => $h->topik?->nama_topik)
        ->filter()
        ->implode(', ');

    $materiContoh = $sasaran ?: $hasilTopik->first()?->topik?->nama_topik;
    $riwayat = route('latihan.detail', $pertemuan);

    $kategori = function ($j) {
        if ($j['uraian']) return 'essay';
        if ($j['batal'] || $j['benar'] === null || $j['poin'] === null) {
            return 'unrated';
        }

        return ($j['benar'] ? 'correct' : 'wrong')
            . ((int) $j['keyakinan'] === 3 ? '-sure' : '-unsure');
    };

    $profilLabel = [
        'correct-sure' => 'Benar dan yakin',
        'correct-unsure' => 'Benar tetapi belum sepenuhnya yakin',
        'wrong-sure' => 'Salah tetapi yakin',
        'wrong-unsure' => 'Salah dan belum sepenuhnya yakin',
    ];

    $profil = $soalPerTopik->map(
        fn ($items) => $items->where('tipe_soal_snapshot', '!=', 'uraian')->countBy(fn ($s) => $kategori($jawaban->get($s->getKey())))
    );

    $reviewEnabled = (bool) $pertemuan->tampilkan_tinjauan_jawaban;
    $bolehLatihan = ($bolehMulaiUlang ?? true) && ! $sementara && $tindakLanjut;
    $jumlahDinilai = $percobaan->jumlah_benar + $percobaan->jumlah_salah;
    $jumlahTuntas = $lulus->count() - $penguatan->count();
    $jumlahBelumDinilai = $hasilTopik->count() - $dinilai->count();

    $poinSemua = $jawaban->pluck('poin')->filter(fn ($poin) => $poin !== null);
    $totalCbm = $poinSemua->isEmpty() ? null : $poinSemua->sum();
    $totalCbmClass = $totalCbm === null
        ? ''
        : ($totalCbm < 0 ? 'ar-negative' : ($totalCbm > 0 ? 'ar-positive' : ''));

    $summaryIconClass = $sementara || $tindakLanjut === 'Remedial'
        ? 'ar-warning'
        : ($tindakLanjut ? 'ar-blue' : 'ar-green');

    $summaryTitle = $sementara
        ? 'Hasil asesmen masih sementara'
        : ($tindakLanjut === 'Remedial'
            ? 'Kamu perlu latihan remedial'
            : ($tindakLanjut
                ? 'Tingkatkan penguasaanmu'
                : ($semuaLulus ? 'Seluruh topik telah tuntas!' : 'Hasil asesmen')));

    $summaryDesc = $sementara
        ? 'Tunggu hingga penilaian asesmen selesai sebelum menentukan latihan lanjutan.'
        : ($tindakLanjut === 'Remedial'
            ? 'Pelajari kembali topik yang belum memenuhi KKM.'
            : ($tindakLanjut
                ? 'Seluruh topik memenuhi KKM. Penguatan membantu meningkatkan ketepatan dan keyakinan.'
                : ($semuaLulus
                    ? 'Seluruh topik memenuhi kriteria ketuntasan.'
                    : 'Belum ada saran tindak lanjut.')));

    $segmentCounts = [
        $jumlahTuntas,
        $penguatan->count(),
        $remedial->count(),
        $jumlahBelumDinilai,
    ];

    $topicTotals = [
        'Tuntas' => $jumlahTuntas,
        'Perlu penguatan' => $penguatan->count(),
        'Perlu remedial' => $remedial->count(),
        'Belum dinilai' => $jumlahBelumDinilai,
    ];

    $kkmPercent = max(0, min(100, (float) $kkm));
@endphp

<div class="assessment-result" id="assessment-result">
    {{-- Navigasi Kembali --}}
    <a class="ar-back" href="{{ $riwayat }}">
        <i class="ti ti-arrow-left"></i> Kembali ke detail pertemuan
    </a>

    {{-- Hero Header --}}
    <header class="ar-hero">
        <div class="ar-hero-icon">
            <i class="ti ti-clipboard-check"></i>
        </div>
        <div class="flex-grow-1">
            <div class="ar-eyebrow">EVALUASI / PERTEMUAN {{ $nomor }}</div>
            <h1>Hasil Asesmen</h1>
            <p>{{ $pertemuan->judul_pertemuan }} · Percobaan {{ $percobaan->percobaan_ke }}</p>
        </div>
        <span class="ar-final {{ $sementara ? 'ar-warning' : 'ar-green' }}">
            <i class="ti ti-{{ $sementara ? 'clock' : 'circle-check' }}"></i>
            {{ $sementara ? 'Hasil sementara' : 'Hasil final' }}
        </span>
    </header>

    {{-- Metrik Utama --}}
    <div class="ar-metrics">
        <div class="ar-card ar-metric">
            <span class="ar-icon ar-blue">
                <i class="ti ti-clipboard-check"></i>
            </span>
            <div>
                <small>Nilai keseluruhan</small>
                <strong>{{ $percobaan->nilai_akhir === null ? '—' : $formatNilai($percobaan->nilai_akhir) }}</strong>
                <small>{{ $percobaan->jumlah_benar }} dari {{ $jumlahDinilai }} PG benar · {{ $soal->where('tipe_soal_snapshot', 'uraian')->count() }} uraian</small>
            </div>
        </div>

        <div class="ar-card ar-metric">
            <span class="ar-icon ar-green">
                <i class="ti ti-target"></i>
            </span>
            <div>
                <small>Topik memenuhi KKM</small>
                <strong>{{ $sementara ? '—' : $lulus->count() . ' / ' . $hasilTopik->count() }}</strong>
                <small>KKM per topik: {{ $formatNilai($kkm) }}</small>
            </div>
        </div>

        <div class="ar-card ar-metric">
            <span class="ar-icon ar-purple">
                <i class="ti ti-brain"></i>
            </span>
            <div>
                <small>Skor CBM total</small>
                <strong class="{{ $totalCbmClass }}">{{ $formatPoin($totalCbm) }}</strong>
                <small>Akumulasi poin CBM pilihan ganda</small>
            </div>
        </div>
    </div>

    {{-- Tabs Navigasi --}}
    <nav class="ar-tabs" role="tablist" aria-label="Hasil asesmen">
        <button
            type="button"
            class="active"
            id="ar-tab-summary"
            role="tab"
            aria-selected="true"
            aria-controls="ar-summary"
            data-ar-tab="summary"
        >
            <i class="ti ti-layout-dashboard"></i> Ringkasan
        </button>

        <button
            type="button"
            id="ar-tab-topics"
            role="tab"
            aria-selected="false"
            aria-controls="ar-topics"
            data-ar-tab="topics"
        >
            <i class="ti ti-chart-bar"></i> Penguasaan topik
        </button>

        @if ($reviewEnabled)
            <button
                type="button"
                id="ar-tab-review"
                role="tab"
                aria-selected="false"
                aria-controls="ar-review"
                data-ar-tab="review"
            >
                <i class="ti ti-list-check"></i> Tinjauan jawaban
            </button>
        @endif
    </nav>

    {{-- Tab 1: Ringkasan --}}
    <section id="ar-summary" role="tabpanel" aria-labelledby="ar-tab-summary" data-ar-panel="summary">
        <div class="ar-card ar-section">
            <div class="ar-heading">
                <span class="ar-icon {{ $summaryIconClass }}">
                    <i class="ti ti-book"></i>
                </span>
                <div>
                    <h2>{{ $summaryTitle }}</h2>
                    <p>{{ $summaryDesc }}</p>
                </div>
            </div>

            @if (! $sementara && $hasilTopik->isNotEmpty())
                <div class="ar-rule"></div>
                <div class="ar-between">
                    <span>Ketuntasan topik (memenuhi KKM)</span>
                    <strong>{{ $lulus->count() }} dari {{ $hasilTopik->count() }}</strong>
                </div>

                <div class="ar-segments">
                    @foreach ($segmentCounts as $i => $n)
                        @if ($n > 0)
                            <span class="ar-seg-{{ $i }}" style="flex: {{ $n }}"></span>
                        @endif
                    @endforeach
                </div>

                <div class="ar-topic-totals">
                    @foreach ($topicTotals as $label => $n)
                        <div>
                            <small>{{ $label }}</small>
                            <strong>{{ $n }} topik</strong>
                        </div>
                    @endforeach
                </div>

                <button type="button" class="ar-link" data-ar-go="topics">
                    Lihat penguasaan setiap topik <i class="ti ti-arrow-right"></i>
                </button>
            @endif
        </div>

        @if (! $sementara && $tindakLanjut)
            <div class="ar-card ar-section">
                <h2>Rekomendasi belajar</h2>
                <p class="ar-muted">Fokuskan pembelajaran pada topik berikut.</p>

                @foreach (($tindakLanjut === 'Remedial' ? $remedial : $penguatan) as $h)
                    <div class="ar-recommend">
                        <div class="ar-between">
                            <strong>{{ $h->topik?->nama_topik ?? 'Topik' }}</strong>
                            <strong class="{{ $h->persentase < $kkm ? 'text-warning' : 'text-primary' }}">
                                {{ $formatNilai($h->persentase) }}
                            </strong>
                        </div>
                        <p class="ar-muted mb-2">Pelajari kembali konsep dan contoh penerapan topik ini.</p>
                        <a href="{{ $riwayat }}" class="ar-link">
                            Pelajari materi <i class="ti ti-arrow-right"></i>
                        </a>
                    </div>
                @endforeach

                <small class="ar-muted">
                    Rekomendasi sementara berdasarkan topik; referensi halaman materi dari NLP belum terintegrasi.
                </small>

                @if ($bolehLatihan)
                    <div class="ar-rule"></div>
                    <form class="ar-action" method="POST" action="{{ route('latihan.mulai', $pertemuan) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">
                            {{ $tindakLanjut === 'Remedial' ? 'Mulai remedial' : 'Mulai latihan penguatan' }}
                            <i class="ti ti-arrow-right"></i>
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @unless ($reviewEnabled)
            <p class="ar-muted small">
                <i class="ti ti-lock"></i> Tinjauan jawaban belum dibuka oleh admin.
            </p>
        @endunless
    </section>

    {{-- Tab 2: Penguasaan Topik --}}
    <section id="ar-topics" role="tabpanel" aria-labelledby="ar-tab-topics" data-ar-panel="topics" hidden>
        <div class="ar-card ar-section">
            <div class="ar-between ar-wrap">
                <h2>Penguasaan topik</h2>
                <button
                    class="ar-link"
                    type="button"
                    data-bs-toggle="modal"
                    data-bs-target="#ar-cbm-modal"
                >
                    <i class="ti ti-info-circle"></i> Bagaimana skor CBM dihitung?
                </button>
            </div>
            <p class="ar-muted">Kenali penguasaan materi dan profil keyakinan jawabanmu.</p>

            @forelse ($hasilTopik as $h)
                @php
                    $counts = $profil->get($h->id_topik, collect());
                    $points = $cbmTopik->get($h->id_topik, collect());
                    $n = $points->count();
                    $cbmSum = $n ? $points->sum() : null;

                    $status = $sementara
                        ? 'Sementara'
                        : ($h->persentase === null
                            ? 'Belum dinilai'
                            : ($h->persentase < $kkm
                                ? 'Perlu remedial'
                                : ($penguatan->contains($h) ? 'Perlu penguatan' : 'Tuntas')));

                    $statusClass = $sementara || $h->persentase === null
                        ? 'ar-neutral'
                        : ($h->persentase < $kkm
                            ? 'ar-remedial'
                            : ($penguatan->contains($h) ? 'ar-reinforce' : 'ar-positive'));

                    $scoreClass = $sementara || $h->persentase === null
                        ? 'ar-neutral'
                        : ($h->persentase >= $kkm ? 'ar-positive' : 'ar-remedial');

                    $fillClass = $sementara
                        ? 'ar-fill-neutral'
                        : ($h->persentase >= $kkm ? 'ar-fill-pass' : 'ar-fill-remedial');

                    $cbmClass = $cbmSum === null
                        ? ''
                        : ($cbmSum < 0 ? 'ar-negative' : ($cbmSum > 0 ? 'ar-positive' : ''));

                    $barWidth = max(0, min(100, (float) $h->persentase));
                @endphp

                <div class="ar-topic">
                    <div class="ar-topic-body">
                        <div class="ar-between">
                            <div class="ar-topic-name">
                                <span class="ar-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <strong>{{ $h->topik?->nama_topik ?? 'Topik' }}</strong>
                                    <small class="ar-status {{ $statusClass }}">{{ $status }}</small>
                                </div>
                            </div>
                            <div class="ar-topic-score">
                                <strong class="{{ $scoreClass }}">
                                    {{ $h->persentase === null ? '—' : $formatNilai($h->persentase) }}
                                </strong>
                                <small>Penguasaan</small>
                            </div>
                        </div>

                        <div class="ar-mastery">
                            <div class="ar-mastery-scale" style="--kkm: {{ $kkmPercent }}%">
                                <div
                                    class="ar-progress"
                                    role="img"
                                    aria-label="Penguasaan {{ $h->persentase === null ? 'belum dinilai' : $formatNilai($h->persentase) }}, KKM {{ $formatNilai($kkm) }}"
                                >
                                    @if ($h->persentase !== null)
                                        <span class="{{ $fillClass }}" style="width: {{ $barWidth }}%"></span>
                                    @endif
                                </div>
                                <span class="ar-kkm-marker" aria-hidden="true"></span>
                                <span class="ar-kkm-label">KKM {{ $formatNilai($kkm) }}</span>
                            </div>

                            <div class="ar-mastery-caption">
                                <span>0%</span>
                                <span>
                                    {{ $h->persentase === null
                                        ? 'Belum dinilai'
                                        : $h->jumlah_benar . ' dari ' . ($h->jumlah_benar + $h->jumlah_salah) . ' PG benar · ' . ($soalPerTopik->get($h->id_topik, collect())->where('tipe_soal_snapshot', 'uraian')->count()) . ' uraian' }}
                                </span>
                                <span>100%</span>
                            </div>
                        </div>

                        <div class="ar-profile-divider"></div>

                        <div class="ar-between ar-muted small ar-profile-heading">
                            <strong>Profil jawaban</strong>
                            <span>{{ $n }} soal dinilai CBM</span>
                        </div>

                        <div class="ar-segments ar-profile-bar">
                            @foreach ($profilLabel as $key => $label)
                                @if ($counts->get($key, 0) > 0)
                                    <span
                                        class="ar-profile-{{ $key }}"
                                        style="flex: {{ $counts->get($key) }}"
                                        title="{{ $label }}: {{ $counts->get($key) }}"
                                    >
                                        <b>{{ $counts->get($key) }}</b>
                                    </span>
                                @endif
                            @endforeach
                        </div>

                        @if ($counts->get('unrated', 0))
                            <small class="ar-muted">
                                {{ $counts->get('unrated') }} soal tidak masuk profil CBM.
                            </small>
                        @endif
                    </div>

                    <details class="ar-topic-details">
                        <summary>
                            <span class="ar-cbm-score">
                                Skor CBM <strong class="{{ $cbmClass }}">{{ $formatPoin($cbmSum) }}</strong>
                                <small>poin</small>
                            </span>
                            <span class="ar-link">Rincian jawaban <i class="ti ti-chevron-down"></i></span>
                        </summary>
                        <div class="ar-profile-list">
                            @foreach ($profilLabel as $key => $label)
                                <div class="ar-between">
                                    <span><i class="ar-dot ar-profile-{{ $key }}"></i> {{ $label }}</span>
                                    <strong>{{ $counts->get($key, 0) }} soal</strong>
                                </div>
                            @endforeach
                        </div>
                    </details>
                </div>
            @empty
                <p class="ar-muted">Belum ada hasil per topik.</p>
            @endforelse

            <div class="ar-legend">
                @foreach ($profilLabel as $key => $label)
                    <span><i class="ar-dot ar-profile-{{ $key }}"></i> {{ $label }}</span>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Tab 3: Tinjauan Jawaban --}}
    @if ($reviewEnabled)
        <section id="ar-review" role="tabpanel" aria-labelledby="ar-tab-review" data-ar-panel="review" hidden>
            <div class="ar-review-grid">
                <aside class="ar-card ar-navigation">
                    <h2>Navigasi soal</h2>
                    <p class="ar-muted small">
                        {{ $percobaan->jumlah_benar }} benar · {{ $percobaan->jumlah_salah }} salah (PG) · {{ $soal->where('tipe_soal_snapshot', 'uraian')->count() }} uraian
                    </p>

                    <label for="ar-filter">Filter jawaban</label>
                    <select id="ar-filter" class="form-select form-select-sm">
                        <option value="all">Semua soal</option>
                        <option value="correct">Jawaban benar</option>
                        <option value="wrong">Jawaban salah</option>
                        @foreach ($profilLabel as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                        <option value="essay">Uraian</option>
                        <option value="unrated">Belum dinilai</option>
                    </select>

                    <label for="ar-topic-filter">Topik</label>
                    <select id="ar-topic-filter" class="form-select form-select-sm">
                        <option value="all">Semua topik</option>
                        @foreach ($hasilTopik as $h)
                            <option value="{{ $h->id_topik }}">{{ $h->topik?->nama_topik ?? 'Topik' }}</option>
                        @endforeach
                    </select>

                    <div class="ar-number-grid">
                        @foreach ($soal as $s)
                            @php
                                $j = $jawaban->get($s->getKey());
                                $cat = $kategori($j);
                            @endphp
                            <button
                                type="button"
                                data-ar-question="{{ $s->getKey() }}"
                                data-category="{{ $cat }}"
                                data-topic="{{ $s->id_topik }}"
                                class="ar-nav-{{ $cat }}"
                                aria-label="Soal {{ $s->nomor_urut }}"
                            >
                                {{ $s->nomor_urut }}
                            </button>
                        @endforeach
                    </div>

                    <div class="ar-nav-legend">
                        <span><i class="ar-dot ar-profile-correct-sure"></i> Benar</span>
                        <span><i class="ar-dot" style="background: #d58b80"></i> Salah</span>
                        <span><i class="ar-dot ar-profile-wrong-unsure"></i> Tidak dinilai</span>
                        <span><i class="ar-dot" style="background:#5d87ff"></i> Uraian</span>
                    </div>
                </aside>

                <div class="ar-card ar-review-content">
                    @foreach ($soal as $s)
                        @php
                            $j = $jawaban->get($s->getKey());
                            $namaTopik = $topikPerId->get($s->id_topik)?->topik?->nama_topik;
                            $judulSoal = 'Soal ' . str_pad((string) $s->nomor_urut, 2, '0', STR_PAD_LEFT);
                            $status = match (true) {
                                $j['uraian'] => ['Uraian', 'bg-light-primary text-dark'],
                                $j['benar'] === true => ['Benar', 'bg-light-success text-dark'],
                                $j['benar'] === false => ['Salah', 'bg-light-danger text-dark'],
                                default => ['Belum dinilai', 'bg-light text-dark'],
                            };
                            $laporanSoal = $laporan->get($s->getKey());
                            $sudahLapor = $laporanSoal !== null;
                            $kutipan = $s->metadata_soal_snapshot['kutipan_sumber'] ?? null;
                            $reportTitle = $judulSoal . ($namaTopik ? ' — ' . $namaTopik : '');
                            $reportButtonTitle = $sudahLapor
                                ? 'Soal sudah dilaporkan'
                                : 'Laporkan soal';
                        @endphp

                        <article class="ar-question" data-review-question data-id="{{ $s->getKey() }}" hidden>
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <h3 class="h6 fw-semibold mb-0">
                                    {{ $judulSoal }}@if ($namaTopik) · {{ $namaTopik }}@endif
                                </h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-pill {{ $status[1] }}">{{ $status[0] }}</span>
                                    <button
                                        class="btn btn-sm btn-light border report-button"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modal-laporan-soal"
                                        data-report-url="{{ route('latihan.lapor', $s) }}"
                                        data-report-title="{{ $reportTitle }}"
                                        data-report-type="{{ $s->tipe_soal_snapshot }}"
                                        @disabled($sudahLapor)
                                        aria-label="Laporkan {{ strtolower($judulSoal) }}"
                                        title="{{ $reportButtonTitle }}"
                                    >
                                        <i class="ti ti-flag" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <p class="ar-question-text prewrap mb-3" data-review-text>{{ trim($s->pertanyaan_snapshot) }}</p>

                            @if ($j['uraian'])
                                @include('partials.hasil-uraian', ['itemSoal' => $s])
                            @else
                            <ul class="list-unstyled d-grid gap-2 mb-3">
                                @foreach ($s->opsi_snapshot as $opsi)
                                    @php
                                        $label = $opsi['label_opsi'];
                                        $pilihanmu = $label === $j['dipilih'];
                                        $benar = $label === $j['kunci'];
                                        $kelas = $benar
                                            ? 'review-correct'
                                            : ($pilihanmu && $j['kunci'] !== null ? 'review-incorrect' : 'review-neutral');
                                    @endphp
                                    <li class="review-option {{ $kelas }} rounded-2 d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2">
                                        <span class="text-break">
                                            <strong>{{ $label }}.</strong> {{ $opsi['isi_opsi'] ?? '—' }}
                                        </span>
                                        @if ($benar || $pilihanmu)
                                            <span class="small fw-semibold">
                                                @if ($benar)
                                                    <i class="ti ti-check" aria-hidden="true"></i> Kunci
                                                @endif
                                                @if ($benar && $pilihanmu) · @endif
                                                @if ($pilihanmu) Pilihanmu @endif
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            <div class="ar-answer-meta">
                                <div><small>Jawabanmu</small><strong>{{ $j['dipilih'] ?? '—' }}</strong></div>
                                <div><small>Kunci jawaban</small><strong>{{ $j['kunci'] ?? '—' }}</strong></div>
                                <div><small>Keyakinan</small><strong>{{ $labelKeyakinan[$j['keyakinan']] ?? '—' }}</strong></div>
                                <div><small>Poin CBM</small><strong>{{ $formatPoin($j['poin']) }}</strong></div>
                            </div>
                            @endif

                                <div class="ar-explanation">
                                    <h4><i class="ti ti-bulb"></i> Pembahasan</h4>
                                    <p class="prewrap mb-0">
                                        {{ trim($s->penjelasan_snapshot ?? '') ?: 'Pembahasan belum tersedia.' }}
                                    </p>
                                    @if ($kutipan)
                                        <div class="ar-source">
                                            <small>Kutipan sumber materi</small>
                                            <p class="prewrap mb-0">{{ $kutipan }}</p>
                                        </div>
                                    @endif
                                </div>

                            <p
                                class="small text-success mt-3 mb-0"
                                data-review-report-status
                                role="status"
                                @if (! $sudahLapor) hidden @endif
                            >
                                @if ($sudahLapor)
                                    Laporan #{{ $laporanSoal->id_laporan }} ·
                                    {{ $labelLaporan[$laporanSoal->status_laporan] ?? 'Laporan tersimpan' }}
                                @endif
                            </p>
                        </article>
                    @endforeach

                    <p id="ar-no-question" class="ar-muted p-4 mb-0" hidden>
                        Tidak ada soal yang sesuai dengan filter.
                    </p>

                    <div class="ar-pager" id="ar-pager">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="ar-prev">
                            <i class="ti ti-chevron-left"></i> Sebelumnya
                        </button>
                        <span id="ar-position" class="ar-muted small" aria-live="polite"></span>
                        <button type="button" class="btn btn-primary btn-sm" id="ar-next">
                            Berikutnya <i class="ti ti-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>
    @endif
</div>

{{-- Modal Penjelasan Skor CBM --}}
<div class="modal fade" id="ar-cbm-modal" tabindex="-1" aria-labelledby="ar-cbm-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="ar-cbm-title">Bagaimana skor CBM dihitung?</h5>
                    <small class="text-muted">Confidence-Based Marking</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body ar-cbm-body">
                <p>
                    CBM mempertimbangkan ketepatan jawaban dan tingkat keyakinan. Jawaban benar dengan keyakinan tinggi memperoleh poin lebih besar, sedangkan jawaban salah dengan keyakinan tinggi mendapat penalti lebih besar.
                </p>

                <h6>Aturan pemberian poin</h6>
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Tingkat keyakinan</th>
                            <th class="text-success text-center">Benar</th>
                            <th class="text-danger text-center">Salah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($labelKeyakinan as $level => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="text-center text-success">{{ $formatPoin($poinBenar[$level]) }}</td>
                                <td class="text-center">{{ $formatPoin($poinSalah[$level]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <h6>Contoh perhitungan</h6>
                <p class="small">
                    Soal 1 benar dan yakin (+3), soal 2 benar dan tidak yakin (+1), soal 3 salah dan cukup yakin (−2).
                </p>
                <div class="ar-cbm-example">
                    <small>Skor CBM total</small>
                    <strong>3 + 1 − 2 = +2</strong>
                    <small>Jumlah poin seluruh soal yang dinilai CBM</small>
                </div>

                <p class="mt-3 mb-2">
                    Pada profil jawaban, Tidak yakin dan Cukup yakin dikelompokkan sebagai belum sepenuhnya yakin. Poin CBM tetap menggunakan tiga tingkat asli.
                </p>
                <p class="mb-0">
                    CBM bukan batas kelulusan. Ketuntasan ditentukan oleh penguasaan topik dan KKM.
                </p>
            </div>

            <div class="modal-footer">
                <button class="btn btn-primary w-100" type="button" data-bs-dismiss="modal">Saya mengerti</button>
            </div>
        </div>
    </div>
</div>

@if ($reviewEnabled)
    @include('mahasiswa._modal-laporan-soal')
@endif
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/mahasiswa-hasil.js') }}"></script>
@endsection
