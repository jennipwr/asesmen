document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('konfirmasi-hapus-pertemuan');
    const form = document.getElementById('form-hapus-pertemuan');

    if (modal && form) {
        const tombolHapus = form.querySelector('button[type="submit"]');
        const nama = form.querySelector('[data-pertemuan-dipilih]');
        const nomor = form.querySelector('[data-nomor-dipilih]');

        // Menampilkan informasi pertemuan yang dipilih.
        modal.addEventListener('show.bs.modal', function (event) {
            const pilihan = event.relatedTarget?.dataset;

            if (!pilihan?.hapusUrl) {
                event.preventDefault();
                return;
            }

            form.action = pilihan.hapusUrl;
            nama.textContent = pilihan.namaPertemuan;
            nomor.textContent = pilihan.nomorPertemuan;

            tombolHapus.disabled = false;
            tombolHapus.textContent = 'Hapus Pertemuan';
        });

        modal.addEventListener('hidden.bs.modal', function () {
            form.removeAttribute('action');
            nama.textContent = '';
            nomor.textContent = '';
            tombolHapus.disabled = true;
        });

        // Mencegah pengiriman form berulang.
        form.addEventListener('submit', function (event) {
            if (!form.hasAttribute('action') || tombolHapus.disabled) {
                event.preventDefault();
                return;
            }

            tombolHapus.disabled = true;
            tombolHapus.textContent = 'Menghapus...';
        });
    }

    // Menampilkan pesan jika pertemuan gagal dihapus.
    const modalError = document.getElementById('error-hapus-pertemuan');

    if (modalError) {
        bootstrap.Modal.getOrCreateInstance(modalError).show();
    }
});