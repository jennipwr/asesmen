<div id="bank-nlp-materi" data-bank-nlp="{{ route('materi.bank-nlp', $materi) }}" data-csrf="{{ csrf_token() }}">
    <section class="card detail-card mb-3" data-bank-progress hidden>
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="detail-icon"><i class="ti ti-list-details"></i></div>
                <div class="flex-grow-1">
                    <h2 class="h6 fw-semibold mb-1" data-nlp-status role="status">Memeriksa bank soal…</h2>
                    <p class="small text-muted mb-0" data-bank-count>—</p>
                </div>
                <strong class="text-primary fs-5" data-bank-percent>—</strong>
            </div>
            <div class="progress" style="height: 10px" role="progressbar" aria-label="Progres bank soal" aria-valuemin="0" aria-valuemax="100" data-bank-track>
                <div class="progress-bar" data-bank-bar style="width: 0%"></div>
            </div>
            <p class="small text-muted mt-3 mb-0" data-bank-note>Kamu dapat meninggalkan halaman ini. Sistem akan mengirimkan notifikasi ketika bank soal siap.</p>
            <div class="alert alert-warning rounded-3 mt-3 mb-0"
                role="alert"
                data-bank-error
                hidden>
            </div>
        </div>
    </section>

    <p class="small text-danger mb-3" data-bank-request-error role="alert" hidden></p>
    <div class="row g-3 mb-3 align-items-start">
        <div class="col-12 col-lg-4">
            <section class="card detail-card mb-0">
                <div class="card-body p-3 p-lg-4">
                    <div class="detail-section-heading mb-3">
                        <div class="detail-icon"><i class="ti ti-clipboard-list"></i></div>
                        <div><h2 class="h6 fw-semibold mb-1">Ringkasan latihan</h2><p class="small text-muted mb-0">Pengaturan tersimpan.</p></div>
                    </div>
                    <div class="bank-meeting p-3 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1 minw0">
                                <div class="small text-primary fw-semibold">PERTEMUAN {{ $nomor }}</div>
                                <h3 class="h5 mb-0 mt-2">{{ $pertemuan->judul_pertemuan }}</h3>
                            </div>
                            @if ($tipe === 'pdf')
                                <a class="btn btn-outline-primary btn-sm text-nowrap" href="{{ route('materi.berkas', $materi) }}" target="_blank" rel="noopener noreferrer">PDF <i class="ti ti-external-link"></i></a>
                            @endif
                        </div>
                    </div>
                    <div class="bank-summary-line"><span>Jumlah topik</span><strong>{{ $topik->count() }} topik</strong></div>
                    <div class="bank-summary-line"><span>Minimum per topik</span><strong>{{ $topik->first()?->kuota_soal_awal ?? 0 }} soal</strong></div>
                    <div class="bank-summary-line"><span>Batas KKM</span><strong>{{ $kkm }}%</strong></div>
                    <div class="bank-total-strong rounded p-3 mt-3">
                        <div class="bank-total-label">Total soal latihan awal</div>
                        <div class="bank-total-row">
                            <div class="bank-total-value">
                                <strong>{{ $kuota }}</strong>
                                <span>soal</span>
                            </div>
                            <i class="ti ti-clipboard-list bank-total-icon" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <div class="col-12 col-lg-8">
            <section class="card detail-card mb-0">
                <div class="card-body p-3 p-lg-4">
                    <div class="detail-section-heading mb-3">
                        <div class="detail-icon"><i class="ti ti-copy"></i></div>
                        <div><h2 class="h6 fw-semibold mb-1">Pembentukan bank soal</h2><p class="small text-muted mb-0">Siapkan soal latihan beserta stok cadangan.</p></div>
                    </div>
                    <div class="bank-meeting row g-0 p-3 mb-3">
                        <div class="col-4"><div class="small text-muted">Soal tersedia</div><strong class="fs-5" data-bank-available>—</strong> <small>soal</small></div>
                        <div class="col-4"><div class="small text-muted">Kebutuhan minimum</div><strong class="fs-5" data-bank-minimum>{{ $kuota }}</strong> <small>soal</small></div>
                        <div class="col-4"><div class="small text-muted">Target bank soal</div><strong class="fs-5" data-bank-reserve>—</strong> <small>soal</small></div>
                        <div class="col-12 mt-3" data-bank-provisional hidden>
                            <div class="border-top pt-3">
                                <div class="row g-2">
                                    <div class="col-12 col-sm-6">
                                        <div class="d-flex align-items-center gap-2 bg-white border rounded-3 p-2 h-100">
                                            <div class="detail-icon flex-shrink-0" style="background: #e7f6ef; color: #15966b;">
                                                <i class="ti ti-database" aria-hidden="true"></i>
                                            </div>
                                            <div>
                                                <div class="small text-muted">Tersimpan di bank</div>
                                                <strong class="fs-5" data-bank-stored>—</strong> <small>soal</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <div class="d-flex align-items-center gap-2 bg-white border rounded-3 p-2 h-100">
                                            <div class="detail-icon flex-shrink-0">
                                                <i class="ti ti-list-check" aria-hidden="true"></i>
                                            </div>
                                            <div>
                                                <div class="small text-muted">Lolos validasi NLP</div>
                                                <strong class="fs-5" data-bank-pending>—</strong> <small>soal</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <p class="small text-muted d-flex align-items-start gap-2 mt-2 mb-0">
                                    <i class="ti ti-info-circle mt-1" aria-hidden="true"></i>
                                    <span data-bank-import-note>Memeriksa status impor soal.</span>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive bank-topic-table">
                        <table class="table align-middle mb-0">
                            <thead class="table-light"><tr><th>Topik pembelajaran</th><th class="text-end">Tersedia</th><th class="text-end">Minimum</th></tr></thead>
                            <tbody>
                                @foreach ($topik as $t)
                                    @php
                                        $tree = [];
                                        foreach (collect($t->subtopik_json)->filter(fn ($s) => is_string($s)) as $path) {
                                            $branch = &$tree;
                                            foreach (array_filter(array_map('trim', explode(' > ', $path))) as $part) {
                                                $branch[$part] ??= [];
                                                $branch = &$branch[$part];
                                            }
                                            unset($branch);
                                        }
                                    @endphp
                                    <tr data-bank-topic="{{ $t->ref_topik_nlp }}">
                                        <td>
                                            @if ($tree)
                                                <details class="bank-topic-details">
                                                    <summary class="bank-topic-title">
                                                        <i class="ti ti-chevron-right" aria-hidden="true"></i>
                                                        <span>{{ $t->nama_topik }}</span>
                                                    </summary>
                                                    @include('materi._subtopik-tree', ['nodes' => $tree])
                                                </details>
                                            @else
                                                <span class="bank-topic-title">{{ $t->nama_topik }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap" data-topic-available>—</td>
                                        <td class="text-end text-nowrap">{{ $t->kuota_soal_awal }} soal</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-primary w-100 mt-3" data-nlp-action="ajukan" disabled>Bentuk bank soal</button>
                </div>
            </section>
        </div>
    </div>
    <section class="card detail-card mb-3">
        <div class="card-body p-3 d-flex justify-content-between align-items-center gap-2">
            <a href="{{ route('materi.show', ['materi' => $materi, 'tahap' => 2]) }}" class="btn btn-link text-decoration-none"><i class="ti ti-arrow-left me-1"></i>Kembali ke Atur Latihan</a>
            <button type="button" class="btn btn-primary" data-nlp-action="terbit" disabled>Publikasikan materi</button>
        </div>
    </section>
    <div class="modal fade" id="publikasiMateriModal" tabindex="-1" aria-labelledby="publikasiMateriTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-3">
                <div class="modal-header border-0 pb-0 align-items-start">
                    <div class="d-flex align-items-center gap-3">
                        <div class="detail-icon flex-shrink-0">
                            <i class="ti ti-send" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h2 class="modal-title h5 mb-1" id="publikasiMateriTitle">Publikasikan materi?</h2>
                            <p class="small text-muted mb-0">Konfirmasi publikasi materi pembelajaran.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="bank-meeting rounded-3 p-3 mb-3">
                        <div class="small text-primary fw-semibold mb-1">PERTEMUAN {{ $nomor }}</div>
                        <h3 class="h6 mb-3">{{ $pertemuan->judul_pertemuan }}</h3>
                        <div class="row g-2 border-top pt-3">
                            <div class="col-4">
                                <div class="small text-muted">Topik</div>
                                <strong class="fs-5">{{ $topik->count() }}</strong>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">Bank soal</div>
                                <strong class="fs-5" data-publish-stored>—</strong>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted">KKM</div>
                                <strong class="fs-5">{{ $kkm }}%</strong>
                            </div>
                        </div>
                    </div>
                    <p>Materi dan latihan akan tersedia bagi mahasiswa setelah dipublikasikan, sesuai dengan pengaturan akses pertemuan.</p>
                    <p class="small text-success mb-0" data-publish-ready hidden>
                        <i class="ti ti-circle-check me-1" aria-hidden="true"></i>
                        Bank soal telah memenuhi kebutuhan latihan.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" data-publish-confirm disabled>
                        <i class="ti ti-send me-1" aria-hidden="true"></i>
                        Publikasikan materi
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
    <script src="{{ asset('assets/js/materi-bank-nlp.js') }}?v=9"></script>
@endpush
