<style>
    #modal-laporan-soal :is(button, input, textarea) {
        font-family: inherit;
    }

    #modal-laporan-soal .quiz-choice {
        min-height: 3rem;
        background: var(--bs-light, #f6f9fc);
        border: 1px solid var(--bs-border-color, #dce4ef);
        color: inherit;
        font-family: inherit;
        font-size: 1rem;
        white-space: normal;
    }

    #modal-laporan-soal .quiz-choice:hover {
        border-color: var(--bs-primary);
    }

    #modal-laporan-soal .btn-check:checked + .quiz-choice {
        background: var(--bs-primary-bg-subtle, #dfe7ff);
        border-color: var(--bs-primary);
        color: var(--bs-primary-text-emphasis, #253666);
        font-weight: 600;
    }

    #modal-laporan-soal .btn-check:focus-visible + .quiz-choice {
        outline: 2px solid var(--bs-primary);
        outline-offset: 2px;
    }

    #modal-laporan-soal .quiz-primary {
        --bs-btn-color: #fff;
        --bs-btn-bg: var(--bs-primary);
        --bs-btn-border-color: var(--bs-primary);
        --bs-btn-hover-color: #fff;
        --bs-btn-hover-bg: #4e73dd;
        --bs-btn-hover-border-color: #4e73dd;
        --bs-btn-active-color: #fff;
        --bs-btn-active-bg: #4264cc;
        --bs-btn-active-border-color: #4264cc;
        --bs-btn-disabled-color: #fff;
        --bs-btn-disabled-bg: var(--bs-primary);
        --bs-btn-disabled-border-color: var(--bs-primary);
        --bs-btn-focus-shadow-rgb: var(--bs-primary-rgb);

        background: var(--bs-btn-bg);
        border-color: var(--bs-btn-border-color);
        color: var(--bs-btn-color);
    }

    #modal-laporan-soal .quiz-primary:hover {
        background: var(--bs-btn-hover-bg);
        border-color: var(--bs-btn-hover-border-color);
        color: var(--bs-btn-hover-color);
    }
</style>

<div class="modal fade" id="modal-laporan-soal" tabindex="-1"
     aria-labelledby="judul-modal-laporan" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content rounded-3" id="form-laporan-soal" method="POST">
            @csrf

            <div class="modal-header border-0 pb-2">
                <h2 class="h5 fw-bold mb-0" id="judul-modal-laporan">Laporkan Soal Bermasalah</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body pt-0">
                <p class="text-muted mb-3">Laporan membantu memperbaiki soal untuk latihan berikutnya. Nilai asesmen yang sudah final tidak berubah.</p>
                <div class="rounded-2 border bg-light p-3 mb-3">
                    <p class="small text-uppercase fw-semibold text-muted mb-1" data-report-number></p>
                    <p class="prewrap mb-0" data-report-question></p>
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
                                <input class="btn-check" type="radio" name="kategori"
                                       id="lapor-{{ $kategori }}" value="{{ $kategori }}" required>
                                <label class="quiz-choice btn d-flex align-items-center text-start w-100 px-3"
                                       for="lapor-{{ $kategori }}">
                                    {{ $label }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <label class="form-label fw-semibold" for="alasan-laporan">Alasan pelaporan</label>
                <textarea class="form-control bg-light" id="alasan-laporan" name="alasan_laporan"
                          rows="4" maxlength="5000" required
                          placeholder="Tuliskan alasan mengapa soal tersebut bermasalah..."></textarea>
                <p class="alert alert-danger mt-3 mb-0" data-report-error role="alert" hidden></p>
            </div>

            <div class="modal-footer border-0 pt-1">
                <button class="btn btn-light border" type="button" data-bs-dismiss="modal">Batal</button>
                <button class="btn quiz-primary" type="submit" data-send-report>Kirim Laporan</button>
            </div>
        </form>
    </div>
</div>
