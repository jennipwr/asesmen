<div class="modal fade materi-modal" id="arsipMateriModal" tabindex="-1" aria-labelledby="judulArsipMateri" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            @csrf
            @method('PATCH')
            <input type="hidden" name="aksi">
            <div class="modal-body p-4">
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="text-center mb-4">
                    <div class="materi-modal-icon materi-modal-warning" data-icon-arsip>
                        <i class="ti ti-archive" aria-hidden="true"></i>
                    </div>
                    <h2 class="h4 mb-2" id="judulArsipMateri">Arsipkan materi?</h2>
                </div>
                <div class="materi-modal-info fw-semibold mb-3" data-nama-arsip></div>
                <p data-pesan-arsip></p>
                <p class="small text-muted mb-0">PDF, bank soal, pengaturan latihan dan riwayat tetap tersimpan.</p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary flex-fill" data-konfirmasi-arsip>Arsipkan materi</button>
            </div>
        </form>
    </div>
</div>
