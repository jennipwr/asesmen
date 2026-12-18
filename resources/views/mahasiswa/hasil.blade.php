@extends('layouts.index')

@section('title', 'Hasil Asesmen')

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
        $sementara = $percobaan->status_hasil === 'sementara';
        $topikPerId = $hasilTopik->keyBy('id_topik');

        $labelKeyakinan = [1 => 'Tidak yakin', 2 => 'Cukup yakin', 3 => 'Yakin'];
        $labelLaporan = [
            'menunggu' => 'Menunggu pemeriksaan',
            'diproses' => 'Sedang diperiksa',
            'menunggu_admin' => 'Menunggu tinjauan admin',
            'selesai' => 'Selesai diperiksa',
            'gagal' => 'Pemeriksaan belum berhasil',
        ];
        $poinBenar = [1 => 1, 2 => 2, 3 => 3];
        $poinSalah = [1 => 0, 2 => -2, 3 => -6];
        $formatPoin = fn ($poin) => $poin === null ? '—' : ($poin > 0 ? '+' : '') . $poin;
        $formatNilai = fn ($nilai) => rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',') . '%';

        $jawaban = $soal->mapWithKeys(function ($s) use ($poinBenar, $poinSalah) {
            $batal = $s->status_penilaian === 'dibatalkan';
            $dipilih = $s->jawaban?->jawaban_dipilih_snapshot;
            $kunci = $batal ? null : ($s->jawaban_benar_koreksi ?? $s->jawaban_benar_snapshot);
            $benar = $dipilih !== null && $kunci !== null ? $dipilih === $kunci : null;
            $keyakinan = $s->jawaban?->tingkat_keyakinan;
            $poin = $benar === null ? null : (($benar ? $poinBenar : $poinSalah)[$keyakinan] ?? null);

            return [$s->getKey() => compact('batal', 'dipilih', 'kunci', 'benar', 'keyakinan', 'poin')];
        });
        $soalPerTopik = $soal->groupBy('id_topik');
        $cbmTopik = $soalPerTopik->map(fn ($items) => $items
            ->map(fn ($s) => $jawaban->get($s->getKey())['poin'])
            ->filter(fn ($poin) => $poin !== null));
        $kurangYakin = $soalPerTopik->map(fn ($items) => $items->contains(function ($s) use ($jawaban) {
            $j = $jawaban->get($s->getKey());

            return ! $j['batal'] && $j['dipilih'] !== null && in_array($j['keyakinan'], [1, 2], true);
        }));

        $penguatan = $lulus->filter(fn ($h) => $h->persentase < 100 || $kurangYakin->get($h->id_topik));
        $semuaLulus = $hasilTopik->isNotEmpty() && $lulus->count() === $hasilTopik->count();
        $tindakLanjut = $remedial->isNotEmpty() ? 'Remedial' : ($semuaLulus && $penguatan->isNotEmpty() ? 'Latihan penguatan' : null);
        $sasaran = ($tindakLanjut === 'Remedial' ? $remedial : $penguatan)
            ->map(fn ($h) => $h->topik?->nama_topik)->filter()->implode(', ');
        $materiContoh = $sasaran ?: $hasilTopik->first()?->topik?->nama_topik;
        $riwayat = route('latihan.index') . '#riwayat-latihan';
        $poinSemua = $jawaban->pluck('poin')->filter(fn ($poin) => $poin !== null);

        $statistik = [
            [
                'Nilai keseluruhan',
                $percobaan->nilai_akhir === null ? '—' : $formatNilai($percobaan->nilai_akhir),
                $percobaan->jumlah_benar . ' dari ' . ($percobaan->jumlah_benar + $percobaan->jumlah_salah) . ' benar',
            ],
            [
                'Topik memenuhi KKM',
                $lulus->count() . ' dari ' . $hasilTopik->count(),
                'KKM per topik ' . $formatNilai($kkm),
            ],
            [
                'Skor CBM total',
                $formatPoin($poinSemua->isEmpty() ? null : $poinSemua->sum()),
                'Lihat cara hitung CBM di bawah',
            ],
        ];
    @endphp

    <div class="assessment-result">
        <header class="mb-4">
            <h1 class="h3 fw-bold mb-2">Hasil Asesmen · Pertemuan {{ $nomor }}</h1>
            <p class="text-muted mb-2">
                {{ $pertemuan->judul_pertemuan }} · Percobaan {{ $percobaan->percobaan_ke }}
                @if ($sementara)
                    <span class="badge bg-light-warning text-dark ms-1">Hasil sementara</span>
                @endif
            </p>
            <nav class="small text-muted" aria-label="Lokasi halaman">
                <a href="{{ route('mahasiswa.dashboard') }}">Beranda</a>
                <span aria-hidden="true" class="mx-1">/</span>
                <a href="{{ $riwayat }}">Riwayat Hasil</a>
                <span aria-hidden="true" class="mx-1">/</span>
                <span aria-current="page">Pertemuan {{ $nomor }}</span>
            </nav>
        </header>

        <div class="row g-3 mb-3">
            @foreach ($statistik as [$label, $angka, $catatan])
                <div class="col-md-4">
                    <div class="card result-card h-100 mb-0">
                        <div class="card-body p-3 p-xl-4">
                            <p class="text-muted mb-1">{{ $label }}</p>
                            <p class="result-stat fw-bold text-dark lh-sm mb-2">{{ $angka }}</p>
                            <p class="small text-muted mb-0">{{ $catatan }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-3">
            <section class="col-xl-8" aria-labelledby="judul-mastery">
                <div class="card result-card h-100 mb-0">
                    <div class="card-body p-3 p-xl-4">
                        <h2 class="h5 fw-bold mb-1" id="judul-mastery">Mastery &amp; CBM setiap topik</h2>
                        <p class="small text-muted mb-3">
                            Mastery mengukur ketepatan jawaban. CBM memperhitungkan ketepatan dan keyakinan.
                        </p>

                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th scope="col">Topik</th>
                                        <th scope="col">Mastery</th>
                                        <th scope="col">CBM</th>
                                        <th scope="col">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($hasilTopik as $h)
                                        @php
                                            $poin = $cbmTopik->get($h->id_topik, collect());
                                            $keterangan = match (true) {
                                                $h->persentase === null => 'Belum dinilai',
                                                $h->persentase < $kkm => 'Perlu pendalaman',
                                                (bool) $kurangYakin->get($h->id_topik) => 'Perlu cek keyakinan',
                                                $h->persentase < 100 => 'Bisa diperkuat',
                                                default => 'Tuntas',
                                            };
                                        @endphp
                                        <tr>
                                            <th class="fw-semibold text-dark" scope="row">{{ $h->topik?->nama_topik ?? 'Topik' }}</th>
                                            <td class="text-nowrap">
                                                @if ($h->persentase !== null)
                                                    <strong>{{ $formatNilai($h->persentase) }}</strong>
                                                    <small class="text-muted ms-1">{{ $h->jumlah_benar }}/{{ $h->jumlah_benar + $h->jumlah_salah }}</small>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="fw-semibold">{{ $formatPoin($poin->isEmpty() ? null : $poin->sum()) }}</td>
                                            <td>{{ $keterangan }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-muted">Belum ada hasil per topik.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <aside class="col-xl-4" aria-labelledby="judul-cbm">
                <div class="card result-card h-100 mb-0">
                    <div class="card-body p-3 p-xl-4">
                        <h2 class="h5 fw-bold mb-2" id="judul-cbm">Memahami skor CBM</h2>
                        <p class="fw-semibold text-dark mb-1">Skor keyakinan jawaban</p>
                        <p class="text-muted mb-3">
                            Jawaban benar mendapat poin lebih tinggi jika kamu yakin. Jawaban salah dengan
                            keyakinan tinggi mendapat penalti lebih besar.
                        </p>

                        <dl class="bg-light border rounded-3 p-3 mb-3 small">
                            <dt class="text-dark">Benar</dt>
                            <dd class="mb-2">+3 yakin · +2 cukup yakin · +1 tidak yakin</dd>
                            <dt class="text-dark">Salah</dt>
                            <dd class="mb-0">−6 yakin · −2 cukup yakin · 0 tidak yakin</dd>
                        </dl>

                        <p class="fw-semibold text-dark mb-0">CBM bukan batas kelulusan.</p>
                    </div>
                </div>
            </aside>
        </div>

        <section class="card result-card mb-0" aria-label="Tinjauan jawaban dan tindak lanjut">
            <div class="card-body p-3 p-xl-4">
                @if ($pertemuan->tampilkan_tinjauan_jawaban)
                    <details class="result-review">
                        <summary class="d-flex justify-content-between align-items-center gap-3 rounded">
                            <span>
                                <span class="h5 d-block fw-bold mb-1">Tinjauan Jawaban</span>
                                <span class="text-muted">
                                    {{ $soal->count() }} soal · Lihat jawaban, kunci, pembahasan, dan keyakinan.
                                </span>
                            </span>
                            <i class="ti ti-chevron-down fs-5 text-primary review-chevron" aria-hidden="true"></i>
                        </summary>

                        <div class="d-grid gap-3 mt-4">
                            @forelse ($soal as $s)
                                @php
                                    $j = $jawaban->get($s->getKey());
                                    $namaTopik = $topikPerId->get($s->id_topik)?->topik?->nama_topik;
                                    $judulSoal = 'Soal ' . str_pad((string) $s->nomor_urut, 2, '0', STR_PAD_LEFT);
                                    $status = match (true) {
                                        $j['batal'] => ['Dibatalkan', 'bg-light text-dark'],
                                        $j['benar'] === true => ['Benar', 'bg-light-success text-dark'],
                                        $j['benar'] === false => ['Salah', 'bg-light-danger text-dark'],
                                        default => ['Belum dinilai', 'bg-light text-dark'],
                                    };
                                    $laporanSoal = $laporan->get($s->getKey());
                                    $sudahLapor = $laporanSoal !== null;
                                    $kutipan = $s->metadata_soal_snapshot['kutipan_sumber'] ?? null;
                                @endphp

                                <article class="border rounded-3 p-3 p-lg-4" data-review-question>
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
                                                data-report-title="{{ $judulSoal }}{{ $namaTopik ? ' — ' . $namaTopik : '' }}"
                                                @disabled($sudahLapor || $j['batal'])
                                                aria-label="Laporkan {{ strtolower($judulSoal) }}"
                                                title="{{ $sudahLapor ? 'Soal sudah dilaporkan' : ($j['batal'] ? 'Soal dibatalkan' : 'Laporkan soal') }}"
                                            >
                                                <i class="ti ti-flag" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <p class="h5 fw-bold prewrap mb-3" data-review-text>{{ trim($s->pertanyaan_snapshot) }}</p>

                                    <ul class="list-unstyled d-grid gap-2 mb-3">
                                        @foreach ($s->opsi_snapshot as $opsi)
                                            @php
                                                $label = $opsi['label_opsi'];
                                                $pilihanmu = $label === $j['dipilih'];
                                                $benar = $label === $j['kunci'];
                                                $kelas = $benar ? 'review-correct' : ($pilihanmu && $j['kunci'] !== null ? 'review-incorrect' : 'bg-light');
                                            @endphp
                                            <li class="review-option {{ $kelas }} rounded-2 d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2">
                                                <span class="text-break">
                                                    <strong>{{ $label }}.</strong> {{ $opsi['isi_opsi'] ?? '[Opsi gambar]' }}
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

                                    <p class="small fw-semibold text-dark mb-3">
                                        Jawabanmu: {{ $j['dipilih'] ?? '—' }} · Kunci: {{ $j['kunci'] ?? '—' }} ·
                                        Keyakinan: {{ $labelKeyakinan[$j['keyakinan']] ?? '—' }} ·
                                        CBM: {{ $formatPoin($j['poin']) }}
                                    </p>

                                    <div class="bg-light border rounded-3 p-3">
                                        <h4 class="h6 fw-bold mb-2">Pembahasan dan sumber</h4>
                                        <p class="prewrap mb-0">{{ trim($s->penjelasan_snapshot ?? '') ?: 'Pembahasan belum tersedia.' }}</p>
                                        @if ($kutipan)
                                            <p class="small text-muted prewrap mt-2 mb-0">Kutipan sumber: {{ $kutipan }}</p>
                                        @endif
                                    </div>

                                    <p class="small text-success mt-3 mb-0" data-review-report-status role="status" @if (! $sudahLapor) hidden @endif>
                                        @if ($sudahLapor)
                                            Laporan #{{ $laporanSoal->id_laporan }} ·
                                            {{ $labelLaporan[$laporanSoal->status_laporan] ?? 'Laporan tersimpan' }}
                                        @endif
                                    </p>
                                </article>
                            @empty
                                <p class="text-muted mb-0">Tidak ada soal untuk ditinjau.</p>
                            @endforelse
                        </div>
                    </details>
                @else
                    <div class="d-flex align-items-center gap-2 text-muted">
                        <i class="ti ti-lock" aria-hidden="true"></i>
                        <span>Tinjauan jawaban dinonaktifkan untuk pertemuan ini.</span>
                    </div>
                @endif

                <div class="border-top mt-3 pt-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <p class="fw-bold text-dark mb-1">
                            @if ($sementara)
                                Tindak lanjut menunggu hasil final
                            @elseif ($tindakLanjut)
                                Tindak lanjut: {{ $tindakLanjut }}
                            @elseif ($semuaLulus)
                                Seluruh topik tuntas
                            @else
                                Belum ada saran tindak lanjut
                            @endif
                        </p>
                        @if ($tindakLanjut && ! $sementara && $sasaran)
                            <p class="text-muted mb-1">Fokus: {{ $sasaran }}</p>
                        @endif
                        @if ($materiContoh && ! $sementara)
                            <p class="small text-muted mb-0">
                                <span class="badge rounded-pill bg-light-primary text-primary me-1">Contoh</span>
                                Materi terkait: ringkasan dan contoh penerapan {{ $materiContoh }}.
                            </p>
                        @endif
                    </div>

                    @if ($tindakLanjut && ! $sementara)
                        <form method="POST" action="{{ route('latihan.mulai', $pertemuan) }}">
                            @csrf
                            <button class="btn btn-primary px-4" type="submit">
                                {{ $tindakLanjut === 'Remedial' ? 'Mulai remedial' : 'Mulai latihan penguatan' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>
    </div>
    @if ($pertemuan->tampilkan_tinjauan_jawaban)
        @include('mahasiswa._modal-laporan-soal')
    @endif
@endsection

@section('ExtraCSS')
<style>
    .main-area:has(> .assessment-result) { max-width: none; }
    .assessment-result .result-card { border-radius: 1rem; }
    .assessment-result .result-stat { font-size: clamp(1.55rem, 2.5vw, 2rem); }
    .assessment-result .result-review > summary { list-style: none; cursor: pointer; }
    .assessment-result .result-review > summary::-webkit-details-marker { display: none; }
    .assessment-result .result-review[open] .review-chevron { transform: rotate(180deg); }
    .assessment-result :is(summary, .report-button):focus-visible {
        outline: 2px solid var(--bs-primary);
        outline-offset: 3px;
    }
    .assessment-result .review-option { border: 1px solid var(--bs-border-color); }
    .assessment-result .review-correct {
        background: rgba(var(--bs-success-rgb), .12);
        border-color: rgba(var(--bs-success-rgb), .52);
    }
    .assessment-result .review-incorrect {
        background: rgba(var(--bs-danger-rgb), .10);
        border-color: rgba(var(--bs-danger-rgb), .46);
    }
    .assessment-result [hidden] { display: none !important; }
</style>
@endsection

@section('ExtraJS')
    <script>
        (() => {
            const modal = document.querySelector('#modal-laporan-soal');
            if (!modal) return;
            const form = modal.querySelector('form');
            const error = modal.querySelector('[data-report-error]');
            const submit = modal.querySelector('[data-send-report]');
            let trigger = null;
            let sending = false;

            modal.addEventListener('show.bs.modal', (event) => {
                const button = event.relatedTarget;
                if (!button?.dataset.reportUrl || button.disabled) {
                    event.preventDefault();
                    return;
                }

                trigger = button;
                form.reset();
                error.hidden = true;
                modal.querySelector('[data-report-number]').textContent = trigger.dataset.reportTitle;
                modal.querySelector('[data-report-question]').textContent =
                    trigger.closest('[data-review-question]').querySelector('[data-review-text]').textContent.trim();
            });

            modal.addEventListener('hide.bs.modal', (event) => {
                if (sending) event.preventDefault();
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (sending || !trigger) return;

                sending = true;
                submit.disabled = true;
                error.hidden = true;
                let status = null;

                try {
                    const response = await fetch(trigger.dataset.reportUrl, {
                        method: 'POST',
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin',
                        body: new FormData(form),
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok || !result.message) {
                        const errors = Object.values(result.errors || {}).flat();
                        const fallback = [401, 419].includes(response.status)
                            ? 'Sesi berakhir. Masuk kembali untuk mengirim laporan.'
                            : 'Laporan belum terkirim. Coba lagi.';
                        throw new Error(errors[0] || fallback);
                    }

                    status = trigger.closest('[data-review-question]').querySelector('[data-review-report-status]');
                    status.textContent = result.message;
                    status.hidden = false;
                    trigger.disabled = true;
                    trigger.title = 'Soal sudah dilaporkan';
                } catch (failure) {
                    error.textContent = failure.message || 'Laporan belum terkirim. Coba lagi.';
                    error.hidden = false;
                } finally {
                    sending = false;
                    submit.disabled = false;
                }

                if (status) {
                    modal.addEventListener('hidden.bs.modal', () => {
                        status.tabIndex = -1;
                        status.focus({ preventScroll: true });
                    }, { once: true });
                    bootstrap.Modal.getOrCreateInstance(modal).hide();
                }
            });
        })();
    </script>
@endsection
