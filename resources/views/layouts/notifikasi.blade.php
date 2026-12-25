<div class="modal fade" id="modal-notifikasi" tabindex="-1" aria-labelledby="judul-notifikasi" aria-hidden="true"
    data-url="{{ route('notifikasi.index') }}"
    data-baca="{{ route('notifikasi.baca', ['id' => 0]) }}"
    data-semua="{{ route('notifikasi.baca-semua') }}"
    data-csrf="{{ csrf_token() }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <span class="notif-header-icon"><i class="ti ti-bell" aria-hidden="true"></i></span>
                <div class="flex-grow-1">
                    <h5 class="modal-title" id="judul-notifikasi">Notifikasi</h5>
                    <small id="jumlah-notifikasi" aria-live="polite"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="notif-toolbar">
                <span>Semua notifikasi</span>
                <button type="button" id="baca-semua-notifikasi" disabled>
                    <i class="ti ti-checks" aria-hidden="true"></i>
                    Tandai semua dibaca
                </button>
            </div>
            <div class="modal-body" id="scroll-notifikasi">
                <div id="daftar-notifikasi"></div>
                <div id="kosong-notifikasi" class="notif-empty d-none">
                    <span class="notif-empty-icon"><i class="ti ti-bell" aria-hidden="true"></i></span>
                    <strong>Belum ada notifikasi</strong>
                    <p>Pemberitahuan terbaru mengenai aktivitas Anda akan muncul di sini.</p>
                </div>
                <p id="status-notifikasi" class="text-muted text-center mb-0" role="status"></p>
            </div>
        </div>
    </div>
</div>
