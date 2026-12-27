<div class="modal fade materi-modal" id="arsipMateriModal" tabindex="-1" aria-labelledby="judulArsipMateri" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            @csrf
            @method('PATCH')
            <input type="hidden" name="aksi">
            <div class="modal-header border-0">
                <h2 class="h5 mb-0" id="judulArsipMateri">Arsipkan materi?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="bg-light rounded p-3 fw-semibold mb-3" data-nama-arsip></div>
                <p data-pesan-arsip></p>
                <p class="small text-muted mb-0">PDF, bank soal, pengaturan latihan dan riwayat tetap tersimpan.</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" data-konfirmasi-arsip>Arsipkan materi</button>
            </div>
        </form>
    </div>
</div>
