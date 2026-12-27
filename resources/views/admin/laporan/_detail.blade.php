@php
    $snapshot = $laporan->soalPercobaan;
    $p = $laporan->pemeriksaan->first();
    $soal = $snapshot->soal;
    $meta = $snapshot->metadata_soal_snapshot ?? [];

    $evidence = collect($meta['private_item']['evidence'] ?? [])
        ->flatten(1)
        ->filter(fn ($e) => is_array($e));

    $rekomendasi = [
        'keep' => 'Pertahankan soal',
        'disable' => 'Nonaktifkan soal',
        'revise' => 'Perlu perbaikan',
        'needs_review' => 'Perlu pemeriksaan lanjut',
    ];

    $status = [
        'menunggu_admin' => 'Menunggu keputusan',
        'menunggu' => 'Dalam antrean',
        'diproses' => 'Sedang diperiksa',
        'gagal' => 'Pemeriksaan gagal',
        'selesai' => 'Selesai',
    ];

    $statusPermintaan = [
        'pending' => 'Menunggu scheduler',
        'queued' => 'Job generasi terdaftar',
        'done' => 'Selesai',
        'needs_attention' => 'Perlu perhatian',
    ];

    $tabs = [
        'review' => 'Hasil Pemeriksaan',
        'question' => 'Detail Soal',
        'source' => 'Materi Sumber',
    ];

    $bisaPutus = $laporan->status_laporan === 'menunggu_admin'
        && $p?->status_pemeriksaan === 'berhasil'
        && in_array($p->keputusan_akhir, [null, 'revise'], true);
    $menungguRevisi = $bisaPutus && $p->keputusan_akhir === 'revise';
    $manualGagal = $laporan->status_laporan === 'gagal' && $p?->status_pemeriksaan === 'gagal';

    $versiSama = $soal && (int) $soal->versi === (int) $snapshot->versi_soal_snapshot;
    $sudahNonaktif = $soal && ! $soal->is_aktif;
    $bolehDisable = $versiSama || $sudahNonaktif;
    $isPreview = $preview ?? false;
    $pratinjauRevisi = $pratinjauRevisi ?? null;
    $errorRevisi = $errorRevisi ?? null;
    $revisiTerstruktur = $p?->rekomendasi_ai === 'revise'
        && ($p->usulan_revisi['versi_skema'] ?? null) === 1;
    $bolehTerapkan = ! $isPreview && $bisaPutus && $pratinjauRevisi !== null;
    $tipeSoalLabel = $snapshot->tipe_soal_snapshot === 'uraian' ? 'Uraian' : 'Pilihan ganda';
    $statusLabel = $status[$laporan->status_laporan] ?? ucfirst(str_replace('_', ' ', $laporan->status_laporan));
    $kategoriLabel = ucfirst(str_replace('_', ' ', $laporan->kategori));
@endphp

<div class="report-detail" data-report-status="{{ $laporan->status_laporan }}">
    {{-- Header Modal --}}
    <header class="report-modal-head">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h4 mb-0" id="report-title"><i class="ti ti-flag me-2 text-primary"></i>Detail Laporan Soal</h2>
            <button type="button" class="btn-close" data-report-close aria-label="Tutup"></button>
        </div>
        <div class="d-flex justify-content-between mt-2">
            <small>#{{ $laporan->getKey() }} · {{ $laporan->created_at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y · H.i') }} WIB</small>
            <strong class="report-state report-tone-{{ $laporan->status_laporan }}"><i class="report-dot"></i>{{ $menungguRevisi ? 'Menunggu perbaikan' : $statusLabel }}</strong>
        </div>
    </header>

    <div class="report-body">
    @if (in_array($laporan->status_laporan, ['menunggu', 'diproses'], true))
        <div class="alert alert-info m-3 mb-0" role="status"><i class="ti ti-clock me-2"></i>{{ $statusLabel }} · Status diperbarui otomatis.</div>
    @endif
    @if (! $isPreview && $versiSama && $soal->dikarantina)
        <div class="alert alert-warning m-3 mb-0"><i class="ti ti-shield-lock me-2"></i>Soal dikarantina untuk latihan baru.</div>
    @endif
    {{-- Informasi Pelapor & Ringkasan Laporan --}}
    <div class="report-intro">
        <div class="report-person">
            <span class="report-avatar">{{ mb_strtoupper(mb_substr($laporan->pelapor->user->nama, 0, 1)) }}</span>
            <div>
                <div class="small text-muted">Pelapor</div>
                <div class="fw-semibold">
                    {{ $laporan->pelapor->user->nama }}
                    <span class="text-muted fw-normal small">· {{ $laporan->nrp_pelapor }}</span>
                </div>
                <div class="small text-muted">
                    {{ $snapshot->percobaan->pertemuan->judul_pertemuan }}
                    · {{ $meta['level_kognitif'] ?? '—' }}
                    · {{ $tipeSoalLabel }}
                </div>
            </div>
        </div>
        <div class="laporan-soft report-complaint">
            <div class="small text-muted mb-1">Alasan pelaporan</div>
            <strong class="report-category">{{ $kategoriLabel }}</strong>
            <div class="laporan-text">{{ $laporan->alasan_laporan }}</div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mx-3">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mx-3">{{ $errors->first() }}</div>
    @endif

    {{-- Tab Navigasi --}}
    <div class="report-tabs" role="tablist" aria-label="Informasi laporan">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                role="tab"
                id="report-tab-{{ $key }}"
                aria-controls="report-panel-{{ $key }}"
                aria-selected="{{ $key === 'review' ? 'true' : 'false' }}"
                data-report-tab="{{ $key }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Isi Tab --}}
    <div class="report-scroll">
        {{-- Tab 1: Hasil Pemeriksaan --}}
        <section
            role="tabpanel"
            id="report-panel-review"
            aria-labelledby="report-tab-review"
            data-report-panel="review"
        >
            @if ($p)
                <article class="report-review-card">
                    <header class="report-section-head report-nlp-head">
                        <span class="report-section-icon"><i class="ti ti-robot"></i></span>
                        <div>
                            <h3>Hasil Pemeriksaan AI</h3>
                            <small>Analisis otomatis berdasarkan materi sumber</small>
                        </div>
                    </header>
                    <div class="report-section-body">
                        <div class="report-verdict verdict-{{ $p->rekomendasi_ai ?? 'pending' }}">
                            <i class="ti ti-info-circle"></i>
                            <div>
                                <small>REKOMENDASI NLP</small>
                                <strong>{{ $rekomendasi[$p->rekomendasi_ai] ?? 'Belum tersedia' }}</strong>
                            </div>
                        </div>
                        <h4 class="h6 mt-3 mb-2">Dasar pemeriksaan</h4>
                        <p class="laporan-text">{{ $p->hasil_pemeriksaan ?? 'Hasil belum tersedia. Status: ' . $p->status_pemeriksaan }}</p>
                        @if ($p->status_pemeriksaan === 'gagal')
                            <div class="alert alert-danger">{{ $p->pesan_error ?? 'Pemeriksaan gagal. Periksa log Laravel.' }}</div>
                        @endif
                        @if ($p->usulan_revisi)
                            <div class="report-suggestion">
                                <strong>Saran perbaikan</strong>
                                <div class="laporan-text mt-1">{{ $p->usulan_revisi['catatan'] ?? json_encode($p->usulan_revisi, JSON_UNESCAPED_UNICODE) }}</div>
                            </div>
                        @endif
                        @if ($p->confidence_ai !== null)
                            <div class="report-confidence">
                                <span>Keyakinan model</span>
                                <progress max="100" value="{{ max(0, min(100, $p->confidence_ai * 100)) }}"></progress>
                                <strong>{{ number_format($p->confidence_ai * 100, 0) }}%</strong>
                                <small>Bukan jaminan kebenaran</small>
                            </div>
                        @endif
                    </div>
                </article>
            @else
                <div class="report-empty"><i class="ti ti-clipboard-list"></i><strong>Belum ada hasil pemeriksaan</strong></div>
            @endif

            @if ($bisaPutus)
                @if ($revisiTerstruktur && $pratinjauRevisi)
                    @include('admin.laporan._pratinjau-revisi', ['beda' => $pratinjauRevisi['beda']])
                @elseif ($revisiTerstruktur && $errorRevisi)
                    <div class="alert alert-warning">
                        {{ $errorRevisi }}
                        @if ($snapshot->tipe_soal_snapshot === 'pilihan_ganda' && $versiSama && $soal->is_aktif)
                            Admin masih dapat memilih perbaikan manual jika diperlukan.
                        @endif
                    </div>
                @elseif ($p?->rekomendasi_ai === 'revise')
                    <p class="small text-muted">
                        Usulan lama hanya berupa catatan. Perbaikan manual tetap tersedia untuk pilihan ganda.
                    </p>
                @elseif ($p?->rekomendasi_ai === 'needs_review')
                    <div class="alert alert-warning">
                        NLP memerlukan pemeriksaan lanjut. Tidak ada perubahan yang diterapkan otomatis.
                    </div>
                @endif
                @if ($sudahNonaktif)
                    <p class="text-muted small">
                        Soal sudah tidak aktif. Laporan dapat diselesaikan tanpa perubahan stok atau versi.
                    </p>
                @elseif (! $versiSama)
                    <p class="text-danger small">
                        Versi soal telah berubah. Penonaktifan versi terbaru tidak diizinkan.
                    </p>
                @endif

                @if ($stok && $versiSama && $soal->is_aktif)
                    <div class="laporan-soft mb-3">
                        <h3 class="h6">Dampak penonaktifan terhadap stok</h3>
                        <div class="row g-2 laporan-info">
                            <div class="col-4">
                                <dt>Stok aktif</dt>
                                <dd class="fs-5">{{ $stok['tersedia'] }}</dd>
                            </div>
                            <div class="col-4">
                                <dt>Stok setelah keputusan</dt>
                                <dd class="fs-5">{{ $stok['tersedia'] }}</dd>
                            </div>
                            <div class="col-4">
                                <dt>Minimum</dt>
                                <dd class="fs-5">{{ $stok['minimum'] }}</dd>
                            </div>
                        </div>
                        <p class="small text-muted mb-0">
                            Soal dalam karantina sudah dikecualikan dari stok siap pakai.
                        </p>
                    </div>
                @else
                    <p class="small text-muted">Estimasi stok tidak tersedia untuk soal ini.</p>
                @endif
            @endif

            <article class="report-review-card">
                <header class="report-section-head report-decision-head">
                    <span class="report-section-icon"><i class="ti ti-shield-check"></i></span>
                    <div>
                        <h3>Keputusan Akhir</h3>
                        <small>Keputusan penanganan soal</small>
                    </div>
                </header>
                <div class="report-section-body">
                    @if ($p?->keputusan_akhir)
                        <div class="report-verdict verdict-{{ $p->keputusan_akhir }}">
                            <i class="ti ti-clipboard-check"></i>
                            <strong>{{ $p->keputusan_akhir === 'revise' && $laporan->status_laporan === 'selesai'
                                ? 'Perbaikan telah diterapkan'
                                : ($menungguRevisi ? 'Menunggu perbaikan' : ($rekomendasi[$p->keputusan_akhir] ?? $p->keputusan_akhir)) }}</strong>
                            <span class="report-decision-source">{{ ucfirst($p->sumber_keputusan ?? '—') }}</span>
                        </div>
                        <h4 class="h6 mt-3 mb-2">Catatan keputusan</h4>
                        <div class="laporan-soft laporan-text">{{ $p->alasan_keputusan ?? '—' }}</div>
                    @else
                        <div class="report-verdict verdict-pending">
                            <i class="ti ti-clock"></i>
                            <strong>Belum ada keputusan</strong>
                        </div>
                    @endif
                </div>
            </article>

            @if ($permintaan)
                <div class="laporan-soft mt-3">
                    <strong>Pengisian stok otomatis</strong>
                    <p class="mb-1">{{ $statusPermintaan[$permintaan->status] ?? $permintaan->status }}</p>
                    <div class="small laporan-text">{{ $permintaan->catatan }}</div>
                </div>
            @endif

            @if ($laporan->pemeriksaan->isNotEmpty())
                <details class="report-history mt-3">
                    <summary>Riwayat pemeriksaan dan perubahan</summary>
                    @foreach ($laporan->pemeriksaan as $history)
                        <div class="border-top mt-2 pt-2 small">
                            <strong>Pemeriksaan {{ $history->pemeriksaan_ke }}</strong>
                            · {{ $history->status_pemeriksaan }}
                            <p class="laporan-text mb-1">{{ $history->hasil_pemeriksaan }}</p>
                            @if ($history->status_pemeriksaan === 'gagal')
                                <p class="text-danger">{{ $history->pesan_error }}</p>
                            @endif
                            @foreach ($history->perubahan as $ubah)
                                <p class="mb-1">
                                    Versi {{ $ubah->versi_sebelum }} → {{ $ubah->versi_sesudah }}: {{ $ubah->alasan }}
                                </p>
                            @endforeach
                        </div>
                    @endforeach
                </details>
            @endif
        </section>

        {{-- Tab 2: Detail Soal --}}
        <section
            role="tabpanel"
            id="report-panel-question"
            aria-labelledby="report-tab-question"
            data-report-panel="question"
            hidden
        >
            <p class="text-muted small mb-2">
                {{ $snapshot->percobaan->pertemuan->judul_pertemuan }} · {{ $snapshot->topik->nama_topik }}
            </p>

            <div class="d-flex gap-2 mb-3">
                <span class="badge bg-light text-dark">{{ $meta['level_kognitif'] ?? 'Bloom tidak tersedia' }}</span>
                <span class="badge bg-light text-dark">{{ $tipeSoalLabel }}</span>
            </div>

            <p class="report-question laporan-text">{{ $snapshot->pertanyaan_snapshot }}</p>

            @if ($snapshot->tipe_soal_snapshot === 'uraian')
                <details class="laporan-soft mb-2">
                    <summary>Jawaban acuan dan alternatif</summary>
                    <div class="laporan-text mt-2">{{ $snapshot->jawaban_acuan_snapshot }}</div>
                    <div class="laporan-text mt-2">{{ $snapshot->alternatif_jawaban_snapshot }}</div>
                </details>

                <details class="laporan-soft mb-2">
                    <summary>Rubrik penilaian</summary>
                    @foreach ($snapshot->rubrik_snapshot ?? [] as $key => $criterion)
                        <div class="border-top pt-2 mt-2">
                            @if (is_array($criterion))
                                @foreach ($criterion as $field => $value)
                                    <div class="small laporan-text">
                                        <strong>{{ ucfirst(str_replace('_', ' ', $field)) }}:</strong>
                                        {{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}
                                    </div>
                                @endforeach
                            @else
                                {{ $criterion }}
                            @endif
                        </div>
                    @endforeach
                </details>
            @else
                @foreach ($snapshot->opsi_snapshot ?? [] as $key => $opsi)
                    @php
                        $label = is_array($opsi) ? ($opsi['label_opsi'] ?? $opsi['label'] ?? $key) : $key;
                        $isiOpsi = is_array($opsi) ? ($opsi['isi_opsi'] ?? $opsi['isi'] ?? '—') : $opsi;
                        $isKunci = $label === $snapshot->jawaban_benar_snapshot;
                    @endphp
                    <div class="laporan-option {{ $isKunci ? 'laporan-correct' : '' }}">
                        <strong>{{ $label }}.</strong>
                        <span>{{ $isiOpsi }}</span>
                        @if ($isKunci)
                            <small class="ms-auto">Kunci saat latihan</small>
                        @endif
                    </div>
                @endforeach
            @endif

            @if ($snapshot->penjelasan_snapshot)
                <details class="laporan-soft mt-3">
                    <summary>Penjelasan jawaban</summary>
                    <p class="laporan-text mt-2 mb-0">{{ $snapshot->penjelasan_snapshot }}</p>
                </details>
            @endif
        </section>

        {{-- Tab 3: Materi Sumber --}}
        <section
            role="tabpanel"
            id="report-panel-source"
            aria-labelledby="report-tab-source"
            data-report-panel="source"
            hidden
        >
            <h3 class="h6">Kutipan materi pendukung</h3>

            @forelse ($evidence as $e)
                <div class="border-top mt-2 pt-2">
                    <div class="small text-muted">Chunk {{ $e['chunk_id'] ?? '—' }}</div>
                    <div class="laporan-text">{{ $e['quote'] ?? $e['text'] ?? json_encode($e, JSON_UNESCAPED_UNICODE) }}</div>
                </div>
            @empty
                <p class="laporan-text mt-2 mb-0">{{ $meta['kutipan_sumber'] ?? 'Kutipan snapshot tidak tersedia.' }}</p>
            @endforelse
        </section>
    </div>

    </div>

    {{-- Footer Aksi Keputusan --}}
    <footer class="report-footer">
        @if ($menungguRevisi && $versiSama && ! $isPreview)
            <div class="alert alert-warning mb-2">
                Soal tetap dikarantina sampai perbaikan disimpan.
                <a href="{{ route('bank.edit', $soal) }}" class="fw-semibold">Buka Edit Soal</a>
            </div>
        @endif
        @if ($bisaPutus || $manualGagal)
            <p class="small text-muted mb-2">Hasil asesmen sebelumnya tidak akan berubah.</p>

            <div class="d-flex flex-wrap justify-content-end gap-2" data-report-actions>
                @if ($bolehTerapkan)
                    <form method="POST" data-report-auto-revision action="{{ route('laporan.terapkan-revisi', $laporan) }}">
                        @csrf
                        <input type="hidden" name="id_pemeriksaan" value="{{ $p->getKey() }}">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-wand me-1"></i> Terapkan revisi otomatis
                        </button>
                    </form>
                @endif
                <button type="button" class="btn btn-outline-primary" data-report-action="keep">
                    Pertahankan
                </button>
                @if ($bisaPutus && ! $menungguRevisi && (! $revisiTerstruktur || $errorRevisi) && $versiSama && $soal->is_aktif && $snapshot->tipe_soal_snapshot === 'pilihan_ganda')
                    <button type="button" class="btn btn-warning" data-report-action="revise"
                        data-report-label="Alasan perbaikan soal">
                        Perbaiki manual
                    </button>
                @endif
                <button type="button" class="btn btn-danger" data-report-action="disable"
                    data-report-label="{{ $sudahNonaktif ? 'Alasan penyelesaian laporan' : 'Alasan penonaktifan soal' }}"
                    @disabled(! $bolehDisable)>
                    {{ $sudahNonaktif ? 'Selesaikan (Sudah Nonaktif)' : 'Nonaktifkan Soal' }}
                </button>
            </div>

            <form
                data-report-confirm
                hidden
                @if (! $isPreview)
                    method="POST"
                    action="{{ route('laporan.putuskan', $laporan) }}"
                @endif
            >
                @csrf
                <input type="hidden" name="keputusan">
                <label class="form-label fw-semibold" for="report-alasan" data-report-label>
                    Catatan keputusan
                </label>
                <textarea
                    id="report-alasan"
                    name="alasan"
                    class="form-control mb-2"
                    rows="2"
                    required
                    maxlength="2000"
                >{{ old('alasan') }}</textarea>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-report-cancel>
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" @disabled($isPreview)>
                        {{ $isPreview ? 'Preview saja' : 'Konfirmasi' }}
                    </button>
                </div>
            </form>
        @endif
        @if (! $isPreview && (
            $laporan->status_laporan === 'gagal'
            || (in_array($laporan->status_laporan, ['menunggu', 'diproses'], true)
                && $laporan->updated_at->lte(now()->subMinutes(5)))
        ))
            <form method="POST" class="mt-2 text-end" action="{{ route('laporan.ulang', $laporan) }}">
                @csrf
                <button type="submit" class="btn btn-primary">Kirim ulang pemeriksaan</button>
            </form>
        @elseif (! $bisaPutus && ! $manualGagal)
            <div class="d-flex align-items-center justify-content-between gap-2">
                <small class="text-muted">{{ $laporan->status_laporan === 'selesai' ? 'Laporan telah selesai ditangani.' : $statusLabel }}</small>
                <button type="button" class="btn btn-outline-secondary" data-report-close>Tutup</button>
            </div>
        @endif
    </footer>
</div>