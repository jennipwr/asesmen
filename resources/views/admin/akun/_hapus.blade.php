<div class="modal fade" id="hapusModal" tabindex="-1" aria-labelledby="hapusJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered akun-hapus-dialog">
        <form class="modal-content" method="POST" id="formHapusMahasiswa">
            @csrf
            @method('DELETE')
            <div class="modal-body p-4">
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup">
                    </button>
                </div>
                <div class="text-center mb-4">
                    <div class="hapus-icon">
                        <i class="ti ti-trash"></i>
                    </div>
                    <h2 class="h4 mb-2" id="hapusJudul">Hapus akun mahasiswa?</h2>
                    <p class="text-muted mb-0">
                        Akun mahasiswa berikut akan dihapus secara permanen
                        dari ProBisa.
                    </p>
                </div>

                <!-- Informasi Mahasiswa -->
                <div class="akun-info-box d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-inisial akun-avatar">
                        <i class="ti ti-user"></i>
                    </div>
                    <div class="minw0">
                        <div class="fw-semibold text-break" id="hapusNama"></div>
                        <span class="small text-muted" id="hapusNrp"></span>
                    </div>
                </div>

                <!-- Peringatan -->
                <div class="akun-warning d-flex align-items-start gap-2">
                    <i class="ti ti-alert-triangle fs-5"></i>
                    <span class="small">
                        Tindakan ini tidak dapat dibatalkan.
                        Pastikan akun yang dipilih sudah benar.
                    </span>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-hapus flex-fill" disabled>Hapus Akun</button>
            </div>
        </form>
    </div>
</div>
@once
    @push('scripts')
        <script src="{{ asset('assets/js/admin/akun/hapus.js') }}"></script>
    @endpush
@endonce
