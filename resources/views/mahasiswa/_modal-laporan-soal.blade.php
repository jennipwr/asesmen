<style>
    #modal-laporan-soal {
        --report-primary: var(--app-primary-strong, #416be0);
    }

    #modal-laporan-soal .modal-dialog {
        max-width: 640px;
    }

    #modal-laporan-soal .modal-content {
        border: 0;
        border-radius: 14px;
    }

    #modal-laporan-soal .modal-header,
    #modal-laporan-soal .modal-body,
    #modal-laporan-soal .modal-footer {
        padding: 20px 24px;
    }

    #modal-laporan-soal .modal-header {
        align-items: flex-start;
        gap: 12px;
        border-bottom: 1px solid #e5e9ef;
    }

    #modal-laporan-soal .report-icon {
        display: grid;
        place-items: center;
        flex: 0 0 44px;
        height: 44px;
        border-radius: 9px;
        background: #fff0ef;
        color: #c24141;
    }

    #modal-laporan-soal .report-preview {
        padding: 16px;
        background: #f5f7fa;
        border: 1px solid #e3e8ef;
        border-radius: 8px;
    }

    #modal-laporan-soal [data-report-question] {
        max-height: 120px;
        overflow-y: auto;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        line-height: 1.6;
        font-weight: 400;
    }

    #modal-laporan-soal .report-category {
        display: flex;
        align-items: center;
        gap: 10px;
        height: 100%;
        min-height: 48px;
        padding: 10px 12px;
        border: 1px solid #dce2eb;
        border-radius: 7px;
        background: #fff;
        font-size: .95rem;
        font-weight: 400;
        cursor: pointer;
    }

    #modal-laporan-soal .report-category:hover {
        border-color: var(--report-primary);
    }

    #modal-laporan-soal .report-category:has(input:checked) {
        background: #eef3ff;
        border-color: var(--report-primary);
        color: var(--report-primary);
    }

    #modal-laporan-soal .report-category input {
        flex-shrink: 0;
        width: 16px;
        height: 16px;
        margin: 0;
        accent-color: var(--report-primary);
    }

    #modal-laporan-soal [hidden] {
        display: none !important;
    }

    #modal-laporan-soal textarea {
        background: #fff;
        border-color: #cfd8e5;
        line-height: 1.6;
        resize: vertical;
    }

    #modal-laporan-soal .report-note {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        color: var(--app-muted, #64748b);
        font-size: .85rem;
        line-height: 1.5;
    }

    #modal-laporan-soal .report-note svg {
        flex-shrink: 0;
        margin-top: 2px;
    }

    #modal-laporan-soal .modal-footer {
        border-top: 1px solid #e5e9ef;
    }

    #modal-laporan-soal .modal-footer .btn {
        min-height: 40px;
        padding: 9px 18px;
    }

    #modal-laporan-soal .quiz-primary {
        --bs-btn-color: #fff;
        --bs-btn-bg: var(--report-primary);
        --bs-btn-border-color: var(--report-primary);
        --bs-btn-hover-color: #fff;
        --bs-btn-hover-bg: #3259c4;
        --bs-btn-hover-border-color: #3259c4;
        --bs-btn-disabled-color: #fff;
        --bs-btn-disabled-bg: var(--report-primary);
        --bs-btn-disabled-border-color: var(--report-primary);
        background: var(--bs-btn-bg);
        color: var(--bs-btn-color);
        border-color: var(--bs-btn-border-color);
    }

    #modal-laporan-soal .quiz-primary:hover:not(:disabled) {
        background: #3259c4;
        border-color: #3259c4;
    }

    @media (max-width: 575.98px) {
        #modal-laporan-soal .modal-header,
        #modal-laporan-soal .modal-body,
        #modal-laporan-soal .modal-footer {
            padding: 16px;
        }
    }
</style>

<div class="modal fade" id="modal-laporan-soal" tabindex="-1"
     aria-labelledby="judul-modal-laporan" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content rounded-3" id="form-laporan-soal" method="POST">
            @csrf

            <div class="modal-header">
                <span class="report-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 22V3m0 1c6-5 10 5 16 0v11c-6 5-10-5-16 0"/>
                    </svg>
                </span>
                <div class="flex-grow-1">
                    <h2 class="h5 fw-semibold mb-1" id="judul-modal-laporan">Laporkan soal bermasalah</h2>
                    <p class="small text-muted mb-0">Bantu kami meningkatkan kualitas soal latihan.</p>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <div class="report-preview mb-4">
                    <p class="small fw-semibold text-muted mb-2" data-report-number></p>
                    <p class="mb-0" data-report-question tabindex="0" aria-label="Teks soal lengkap"></p>
                </div>

                <fieldset class="mb-3">
                    <legend class="h6 fw-bold mb-2">Kategori masalah</legend>
                    <div class="row g-2">
                        @foreach ([
                            'kunci_salah' => 'Kunci jawaban salah',
                            'soal_ambigu' => 'Soal ambigu',
                            'opsi_bermasalah' => 'Pilihan jawaban bermasalah',
                            'tidak_sesuai_materi' => 'Tidak sesuai materi',
                            'lainnya' => 'Lainnya',
                        ] as $kategori => $label)
                            <div class="col-12 col-sm-6">
                                <label class="report-category" for="lapor-{{ $kategori }}">
                                    <input
                                        type="radio"
                                        name="kategori"
                                        id="lapor-{{ $kategori }}"
                                        value="{{ $kategori }}"
                                        required
                                    >
                                    <span>{{ $label }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <label class="form-label fw-semibold" for="alasan-laporan">Alasan pelaporan</label>
                <textarea class="form-control" id="alasan-laporan" name="alasan_laporan"
                          rows="4" maxlength="5000" required
                          placeholder="Jelaskan bagian soal yang menurut kamu bermasalah..."></textarea>
                <div class="report-note mt-3">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5m0-8h.01"/>
                    </svg>
                    <span>Perbaikan soal berlaku untuk latihan berikutnya dan tidak mengubah nilai asesmen yang sudah final.</span>
                </div>
                <p class="alert alert-danger mt-3 mb-0" data-report-error role="alert" hidden></p>
            </div>

            <div class="modal-footer">
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                <button class="btn quiz-primary" type="submit" data-send-report>Kirim laporan</button>
            </div>
        </form>
    </div>
</div>
