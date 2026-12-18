document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('hapusModal');
    const form = document.getElementById('formHapusMahasiswa');
    if (!modal || !form) {
        return;
    }
    const nama = document.getElementById('hapusNama');
    const nrp = document.getElementById('hapusNrp');
    const tombolHapus = form.querySelector('button[type="submit"]');
    modal.addEventListener('show.bs.modal', function (event) {
        const tombol = event.relatedTarget;
        if (!tombol || !tombol.dataset.url) {
            event.preventDefault();
            return;
        }
        form.action = tombol.dataset.url;
        nama.textContent = tombol.dataset.nama;
        nrp.textContent = tombol.dataset.nrp
            ? 'NRP: ' + tombol.dataset.nrp
            : '';
        tombolHapus.disabled = false;
    });
    modal.addEventListener('hidden.bs.modal', function () {
        form.removeAttribute('action');
        nama.textContent = '';
        nrp.textContent = '';
        tombolHapus.disabled = true;
        tombolHapus.textContent = 'Hapus Akun';
    });
    form.addEventListener('submit', function (event) {
        if (!form.hasAttribute('action') || tombolHapus.disabled) {
            event.preventDefault();
            return;
        }
        tombolHapus.disabled = true;
        tombolHapus.textContent = 'Menghapus...';
    });
});
