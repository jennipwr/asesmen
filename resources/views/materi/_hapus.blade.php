<div class="modal fade materi-modal" id="hapusMateriModal" tabindex="-1" aria-labelledby="judulHapusMateri" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="formHapusMateri" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-body p-4">
                <div class="d-flex justify-content-end"><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="text-center mb-4">
                    <div class="materi-modal-icon"><i class="ti ti-trash" aria-hidden="true"></i></div>
                    <h2 class="h4 mb-2" id="judulHapusMateri">Hapus materi?</h2>
                    <p class="text-muted mb-0">Dokumen, topik, dan seluruh soal milik materi ini akan dihapus permanen.</p>
                </div>
                <div class="materi-modal-info d-flex align-items-center gap-3 mb-3">
                    <div class="materi-file-icon"><i class="ti ti-file-text" aria-hidden="true"></i></div>
                    <div class="minw0">
                        <div class="fw-semibold text-break" id="hapusNamaMateri"></div>
                        <div class="small text-muted text-break mt-1" id="hapusNamaPertemuan"></div>
                    </div>
                </div>
                <div class="materi-warning d-flex gap-2 align-items-start">
                    <i class="ti ti-alert-triangle fs-5" aria-hidden="true"></i>
                    <span class="small">Jika ini materi terakhir, pertemuan juga dihapus dan nomornya dapat digunakan kembali. Tindakan ini tidak dapat dibatalkan.</span>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn materi-delete-button flex-fill" disabled>Hapus Materi</button>
            </div>
        </form>
    </div>
</div>

@if (session('hapus_materi_error'))
    <div class="modal fade materi-modal" id="errorHapusMateri" tabindex="-1" aria-labelledby="judulErrorHapusMateri" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body p-4 text-center">
                    <div class="d-flex justify-content-end"><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="materi-modal-icon materi-modal-warning"><i class="ti ti-alert-triangle" aria-hidden="true"></i></div>
                    <h2 class="h4 mb-2" id="judulErrorHapusMateri">Informasi penghapusan</h2>
                    <p class="text-muted mb-0">{{ session('hapus_materi_error') }}</p>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0"><button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Mengerti</button></div>
            </div>
        </div>
    </div>
@endif

<div class="modal fade materi-modal" id="hapusMateriTerlarangModal" tabindex="-1"
    aria-labelledby="judulHapusMateriTerlarang" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body p-4 text-center">
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="materi-modal-icon materi-modal-warning">
                    <i class="ti ti-alert-triangle" aria-hidden="true"></i>
                </div>
                <h2 class="h4 mb-2" id="judulHapusMateriTerlarang">Materi tidak dapat dihapus</h2>
                <p class="text-muted mb-0">
                    Materi ini memiliki riwayat asesmen atau progres mahasiswa.
                    Materi hanya dapat diarsipkan agar riwayat pembelajaran tetap tersimpan.
                </p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>
