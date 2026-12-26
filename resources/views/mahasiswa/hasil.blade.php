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
    $chunkSumber = \App\Models\ChunkMateri::whereIn('id_topik', $topikPerId->keys())->where('status_chunk', 'aktif')->get()->groupBy('id_topik');
    $pdfSumberValid = [];
    foreach ($hasilTopik as $h) {
        $m = $h->topik?->materi;
        if (! $m || isset($pdfSumberValid[$m->getKey()])) continue;
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $pdfSumberValid[$m->getKey()] = strtolower((string) $m->tipe_file) === 'pdf' && $m->path_file && $m->source_sha256 && $disk->exists($m->path_file) && hash_file('sha256', $disk->path($m->path_file)) === strtolower($m->source_sha256);
    }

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
    $riwayat = route('latihan.riwayat.detail', $pertemuan);
    $namaBersih = fn ($nama) => trim(preg_replace('/^\s*\d+(?:\.\d+)*[.)]?\s+/', '', $nama ?? 'Topik'));
    $jenisLatihan = $percobaan->jenis_latihan ?? $percobaan->tipe_percobaan;
    if ($jenisLatihan === 'adaptif' && $percobaan->sumber && $percobaan->sumber->hasilTopik->isNotEmpty()) {
        $jenisLatihan = $percobaan->sumber->hasilTopik->contains(fn ($h) => $h->persentase === null || $h->persentase < $percobaan->sumber->batas_penguasaan_snapshot) ? 'remedial' : 'penguatan';
    }
    $kategoriNavigasi = function ($s) use ($jawaban) {
        $j = $jawaban->get($s->getKey());
        if ($j['uraian']) {
            $skor = $s->jawaban?->skor_normalisasi;
            if ($s->jawaban?->status_penilaian !== 'final' || $skor === null) return 'unrated';
            return $skor >= 1 ? 'correct' : ($skor > 0 ? 'partial' : 'wrong');
        }
        return $j['benar'] === null ? 'unrated' : ($j['benar'] ? 'correct' : 'wrong');
    };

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
            ? $remedial->count() . ' topik belum memenuhi KKM ' . $formatNilai($kkm) . '. Ketuntasan ditentukan per topik, bukan nilai keseluruhan.'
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
        ...($jumlahBelumDinilai ? ['Belum dinilai' => $jumlahBelumDinilai] : []),
    ];

    $kkmPercent = max(0, min(100, (float) $kkm));
@endphp

<div class="assessment-result" id="assessment-result">
    {{-- Navigasi Kembali --}}
    <div class="ar-titlebar">
        <a class="ar-back" aria-label="Kembali ke detail riwayat" href="{{ $riwayat }}">
            <i class="ti ti-chevron-left" aria-hidden="true"></i>
        </a>

        {{-- Hero Header --}}
        <header class="ar-title-copy">
            <div class="flex-grow-1">
                <div class="ar-eyebrow">EVALUASI / PERTEMUAN {{ $nomor }}</div>
                <h1>Hasil Asesmen</h1>
                <p>{{ $pertemuan->judul_pertemuan }} · Percobaan {{ $percobaan->percobaan_ke }} · {{ match ($jenisLatihan) { 'awal' => 'Latihan awal', 'remedial' => 'Latihan remedial', 'penguatan' => 'Latihan penguatan', 'mandiri' => 'Latihan mandiri', default => 'Latihan adaptif' } }}</p>
            </div>
            <span class="ar-final {{ $sementara ? 'ar-warning' : 'ar-green' }}">
                <i class="ti ti-{{ $sementara ? 'clock' : 'circle-check' }}"></i>
                {{ $sementara ? 'Hasil sementara' : 'Hasil final' }}
            </span>
        </header>
    </div>

    {{-- Metrik Utama --}}
    <div class="ar-metrics ar-hero-metrics">
        <div class="ar-metric">
            <div>
                <small>Nilai keseluruhan</small>
                <strong>{{ $percobaan->nilai_akhir === null ? '—' : $formatNilai($percobaan->nilai_akhir) }}</strong>
                <small>{{ $percobaan->jumlah_benar }} dari {{ $jumlahDinilai }} PG benar · {{ $soal->where('tipe_soal_snapshot', 'uraian')->count() }} uraian</small>
            </div>
        </div>

        <div class="ar-metric">
            <span class="ar-icon ar-green">
                <i class="ti ti-target"></i>
            </span>
            <div>
                <small>Topik memenuhi KKM</small>
                <strong>{{ $sementara ? '—' : $lulus->count() . ' / ' . $hasilTopik->count() }}</strong>
                <small>KKM per topik: {{ $formatNilai($kkm) }}</small>
            </div>
        </div>

        <div class="ar-metric">
            <span class="ar-icon ar-purple">
                <i class="ti ti-brain"></i>
            </span>
            <div>
                <small>Skor CBM total</small>
                <strong class="{{ $totalCbmClass }}">{{ $formatPoin($totalCbm) }}</strong>
                <small>Akumulasi poin CBM pilihan ganda</small>
            </div>
        </div>
        <svg class="ar-art" viewBox="0 0 235 160" aria-hidden="true">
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
            <i class="ti ti-layout-dashboard"></i> Hasil &amp; penguasaan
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
        <div class="ar-card ar-section ar-next-action">
                    <div class="ar-heading">
                        <span class="ar-icon {{ $summaryIconClass }}">
                            <i class="ti ti-book"></i>
                        </span>
                        <div>
                            <h2>{{ $summaryTitle }}</h2>
                            <p>{{ $summaryDesc }}</p>
                        </div>
                    </div>

                        @if ($bolehLatihan)
                            <form class="ar-action" method="POST" action="{{ route('latihan.mulai', $pertemuan) }}">
                                @csrf
                                <button class="btn btn-primary" type="submit">
                                    {{ $tindakLanjut === 'Remedial' ? 'Mulai remedial' : 'Mulai latihan penguatan' }}
                                    <i class="ti ti-arrow-right"></i>
                                </button>
                            </form>
                        @endif
        </div>
        <div class="ar-overview-grid">
            <div class="ar-overview-topics">
                <div class="ar-card ar-section">
                    <div class="ar-between ar-wrap">
                        <h2>Penguasaan topik</h2>
                        <button
                            class="ar-link"
                            type="button"
                            data-bs-toggle="modal"
                            data-bs-target="#ar-cbm-modal"
                        >
                            <i class="ti ti-info-circle"></i> Tentang CBM
                        </button>
                    </div>
                    <p class="ar-muted">Kenali penguasaan materi dan profil keyakinan jawabanmu.</p>

                    @forelse ($hasilTopik->sortBy(fn ($h) => $remedial->contains($h) ? 0 : ($penguatan->contains($h) ? 1 : 2)) as $h)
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
                                : ($h->persentase >= $kkm ? ($penguatan->contains($h) ? 'ar-reinforce' : 'ar-positive') : 'ar-remedial');

                            $fillClass = $sementara
                                ? 'ar-fill-neutral'
                                : ($h->persentase >= $kkm ? ($penguatan->contains($h) ? 'ar-fill-reinforce' : 'ar-fill-pass') : 'ar-fill-remedial');

                            $cbmClass = $cbmSum === null
                                ? ''
                                : ($cbmSum < 0 ? 'ar-negative' : ($cbmSum > 0 ? 'ar-positive' : ''));

                            $barWidth = max(0, min(100, (float) $h->persentase));
                        @endphp

                        <div class="ar-topic">
                            <div class="ar-topic-body">
                                <div class="ar-between">
                                    <div class="ar-topic-name">
                                        <div>
                                            <strong><span class="ar-muted fw-normal">Topik:</span> {{ $namaBersih($h->topik?->nama_topik) }}</strong>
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
                </div>
            </div>
            <div class="ar-overview-summary">
                <div class="ar-card ar-section">
                    <h2 class="ar-summary-heading">Ringkasan ketuntasan</h2>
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
                    @endif
                </div>

                @if (! $sementara && $tindakLanjut)
                    <div class="ar-card ar-section">
                        <h2>Rekomendasi belajar</h2>
                        @include('mahasiswa.partials.rekomendasi-evidence')


                    </div>
                @endif

                @unless ($reviewEnabled)
                    <p class="ar-muted small">
                        <i class="ti ti-lock"></i> Tinjauan jawaban belum dibuka oleh admin.
                    </p>
                @endunless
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
                        <option value="partial">Skor sebagian</option>
                        @if ($soal->contains(fn ($s) => $kategoriNavigasi($s) === 'unrated'))
                            <option value="unrated">Belum dinilai</option>
                        @endif
                    </select>

                    <label for="ar-topic-filter">Topik</label>
                    <select id="ar-topic-filter" class="form-select form-select-sm">
                        <option value="all">Semua topik</option>
                        @foreach ($hasilTopik as $h)
                            <option value="{{ $h->id_topik }}">{{ $namaBersih($h->topik?->nama_topik) }}</option>
                        @endforeach
                    </select>

                    <div class="ar-number-grid">
                        @foreach ($soal as $s)
                            @php
                                $j = $jawaban->get($s->getKey());
                                $cat = $kategoriNavigasi($s);
                            @endphp
                            <button
                                type="button"
                                data-ar-question="{{ $s->getKey() }}"
                                data-category="{{ $cat }}"
                                data-topic="{{ $s->id_topik }}"
                                class="ar-nav-{{ $cat }} {{ $laporan->get($s->getKey()) ? 'ar-reported' : '' }}"
                                aria-label="Soal {{ $s->nomor_urut }}{{ $laporan->get($s->getKey()) ? ' — sudah dilaporkan' : '' }}"
                            >
                                {{ $s->nomor_urut }}
                            </button>
                        @endforeach
                    </div>

                    <div class="ar-nav-legend">
                        <span><i class="ar-dot ar-profile-correct-sure"></i> Benar / skor penuh</span>
                        <span><i class="ar-dot" style="background:#b7791f"></i> Skor sebagian</span>
                        <span><i class="ar-dot" style="background:#c34e4e"></i> Salah / skor nol</span>
                        <span><i class="ti ti-flag ar-report-legend"></i> Sudah dilaporkan</span>
                        @if ($soal->contains(fn ($s) => $kategoriNavigasi($s) === 'unrated'))
                            <span><i class="ar-dot ar-profile-wrong-unsure"></i> Belum dinilai</span>
                        @endif
                    </div>
                </aside>

                <div class="ar-card ar-review-content">
                    @foreach ($soal as $s)
                        @php
                            $j = $jawaban->get($s->getKey());
                            $namaTopik = $namaBersih($topikPerId->get($s->id_topik)?->topik?->nama_topik);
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
                            $sumberUrl = null;
                            $materiSumber = $topikPerId->get($s->id_topik)?->topik?->materi;
                            $item = $s->metadata_soal_snapshot['private_item'] ?? [];
                            if ($kutipan && $materiSumber && $materiSumber->status_materi === 'published') {
                                foreach ($item['assessed_target_ids'] ?? [] as $target) {
                                    foreach ($item['evidence'][$target] ?? [] as $ref) {
                                        if (! is_array($ref) || trim($ref['quote'] ?? '') !== trim($kutipan)) continue;
                                        $chunk = $chunkSumber->get($s->id_topik, collect())->where('ref_chunk_nlp', $ref['chunk_id'] ?? null);
                                        if ($chunk->count() !== 1) continue;
                                        $c = $chunk->first();
                                        $pages = \App\Services\RekomendasiMateriEvidence::halamanValid($ref, $c->isi_teks, $c->halaman_json ?? []);
                                        if ($pages && ($pdfSumberValid[$materiSumber->getKey()] ?? false)) {
                                            $sumberUrl = route('latihan.pratinjau', ['materi' => $materiSumber, 'highlight' => 1, 'percobaan' => $percobaan->getKey(), 'soal' => $s->getKey()]) . '#page=' . $pages[0];
                                            break 2;
                                        }
                                    }
                                }
                            }
                            $reportTitle = $judulSoal . ($namaTopik ? ' — ' . $namaTopik : '');
                            $reportButtonTitle = $sudahLapor
                                ? 'Soal sudah dilaporkan'
                                : 'Laporkan soal';
                        @endphp

                        <article class="ar-question" data-review-question data-id="{{ $s->getKey() }}" hidden>
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <div>
                                    <div class="ar-eyebrow">{{ $judulSoal }} dari {{ $soal->count() }}</div>
                                    <h3 class="h6 fw-semibold mb-0"><span class="ar-muted fw-normal">Topik:</span> {{ $namaTopik }}</h3>
                                </div>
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
                                        <i class="ti ti-flag" aria-hidden="true"></i> <span>{{ $sudahLapor ? 'Sudah dilaporkan' : 'Laporkan soal' }}</span>
                                    </button>
                                </div>
                            </div>

                            <div
                                class="ar-report-status"
                                data-review-report-status
                                role="status"
                                @if (! $sudahLapor) hidden @endif
                            >
                                @if ($sudahLapor)
                                    <span data-report-message>Laporan #{{ $laporanSoal->id_laporan }} ·
                                    {{ $labelLaporan[$laporanSoal->status_laporan] ?? 'Laporan tersimpan' }}</span>
                                    <button type="button" class="btn btn-sm ar-report-detail" data-bs-toggle="modal" data-bs-target="#ar-report-{{ $s->getKey() }}">Lihat laporan <i class="ti ti-chevron-right"></i></button>
                                @endif
                            </div>
                            <p class="ar-question-text prewrap mb-3" data-review-text>{{ trim($s->pertanyaan_snapshot) }}</p>

                            @if ($j['uraian'])
                                @include('mahasiswa.partials.hasil-uraian', ['itemSoal' => $s, 'kutipan' => $kutipan])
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

                            @unless ($j['uraian'])
                                <details class="ar-explanation" open>
                                    <summary class="fw-semibold">Pembahasan soal</summary>
                                    <p class="prewrap mb-0">{{ trim($s->penjelasan_snapshot ?? '') ?: 'Pembahasan belum tersedia.' }}</p>
                                    @if ($kutipan)
                                        <div class="ar-source">
                                            <div class="ar-source-heading">
                        <small>Kutipan sumber materi</small>
                        @if ($sumberUrl)
                            <a class="ar-link" href="{{ $sumberUrl }}" target="_blank" rel="noopener noreferrer">Lihat sumber PDF <i class="ti ti-external-link"></i></a>
                        @endif
                    </div>
                                            <p class="prewrap mb-0">{{ $kutipan }}</p>
                                        </div>
                                    @endif
                                </details>

                            @endunless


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
                <span class="ar-icon ar-blue"><i class="ti ti-chart-bar"></i></span>
                <div class="flex-grow-1">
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
    @foreach ($soal as $s)
        @php
            $report = $laporan->get($s->getKey());
            $decision = $report?->pemeriksaan->first();
        @endphp
        @if ($report)
            @php
                $reportTone = match ($report->status_laporan) {
                    'selesai' => 'success',
                    'diproses' => 'processing',
                    'gagal' => 'error',
                    'menunggu', 'menunggu_admin' => 'waiting',
                    default => 'neutral',
                };
                $reportDescription = match ($report->status_laporan) {
                    'selesai' => 'Laporan telah ditinjau dan pemeriksaan telah selesai.',
                    'diproses' => 'Laporan kamu sedang dalam proses pemeriksaan.',
                    'menunggu_admin' => 'Laporan menunggu tinjauan lebih lanjut oleh admin.',
                    'menunggu' => 'Laporan telah diterima dan menunggu pemeriksaan.',
                    'gagal' => 'Pemeriksaan belum berhasil. Keputusan akhir belum tersedia.',
                    default => 'Laporan kamu telah tersimpan.',
                };
            @endphp
            <div
                class="modal fade ar-report-modal"
                id="ar-report-{{ $s->getKey() }}"
                tabindex="-1"
                aria-labelledby="ar-report-title-{{ $s->getKey() }}"
                aria-hidden="true"
            >
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div class="ar-report-modal-heading">
                                <span class="ar-report-modal-icon" aria-hidden="true">
                                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="5" y="4" width="14" height="18" rx="2" />
                                        <rect x="9" y="2" width="6" height="4" rx="1" fill="#eaf0fc" />
                                        <path d="m8 12 3 3 5-6M8 18h8" />
                                    </svg>
                                </span>
                                <div>
                                    <h5 class="modal-title" id="ar-report-title-{{ $s->getKey() }}">Detail laporan soal</h5>
                                    <p class="ar-report-modal-meta">Laporan #{{ $report->getKey() }} · Soal {{ $s->nomor_urut }}</p>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="ar-report-modal-status ar-report-tone-{{ $reportTone }}">
                                <div class="ar-report-modal-status-title">
                                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9" />
                                        @if ($reportTone === 'success')
                                            <path d="m8 12 3 3 5-6" />
                                        @elseif ($reportTone === 'error')
                                            <path d="M12 7v6m0 4h.01" />
                                        @else
                                            <path d="M12 7v5l3 2" />
                                        @endif
                                    </svg>
                                    <strong>{{ $labelLaporan[$report->status_laporan] ?? 'Laporan tersimpan' }}</strong>
                                </div>
                                <p>{{ $reportDescription }}</p>
                            </div>
                            <div class="ar-report-modal-date">
                                <span>Tanggal pelaporan</span>
                                <strong>{{ $report->created_at?->locale('id')->translatedFormat('d F Y, H.i') ?? '—' }}</strong>
                            </div>
                            <section class="ar-report-modal-section">
                                <h6>Alasan laporan kamu</h6>
                                <p class="ar-report-modal-reason">{{ $report->alasan_laporan ?: '—' }}</p>
                            </section>
                            <section class="ar-report-modal-section">
                                <h6>Hasil pemeriksaan</h6>
                                <p>{{ $report->status_laporan === 'selesai' ? match ($decision?->keputusan_akhir) {
                                    'keep' => 'Soal dipertahankan setelah pemeriksaan.',
                                    'disable' => 'Soal dinonaktifkan untuk latihan berikutnya.',
                                    'revise' => 'Perbaikan soal diterapkan untuk latihan berikutnya.',
                                    default => 'Laporan telah ditutup.',
                                } : 'Keputusan akhir belum tersedia.' }}</p>
                            </section>
                            <div class="ar-report-modal-info">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 11v5m0-9h.01" />
                                </svg>
                                <span>Nilai dan jawaban pada riwayat latihan tidak berubah karena laporan ini.</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-primary" type="button" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
@endif
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/mahasiswa-hasil.js') }}"></script>
@endsection
