document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formAksesGlobal');
    const toggle = document.getElementById('kunci-global');
    const nilai = document.getElementById('nilaiAksesGlobal');
    const elemenModal = document.getElementById('aksesGlobalModal');
    const judul = document.getElementById('judulKonfirmasiAkses');
    const pesan = document.getElementById('pesanKonfirmasiAkses');
    const ikon = document.getElementById('ikonKonfirmasiAkses');
    const simpan = document.getElementById('simpanAksesGlobal');
    const modal = bootstrap.Modal.getOrCreateInstance(elemenModal);
    const statusAwal = nilai.value === '1';
    let statusUsulan = statusAwal;
    let dikonfirmasi = false;

    toggle.addEventListener('change', function () {
        statusUsulan = toggle.checked;
        toggle.checked = statusAwal;

        judul.textContent = statusUsulan
            ? 'Aktifkan penguncian akses?'
            : 'Nonaktifkan penguncian akses?';
        pesan.textContent = statusUsulan
            ? 'Akses pertemuan berikutnya kembali mengikuti ketuntasan materi. Akses yang telah diperoleh sebelumnya tetap dipertahankan.'
            : 'Seluruh pertemuan yang sudah dipublikasikan dapat diakses tanpa harus menuntaskan pertemuan sebelumnya.';
        ikon.className = statusUsulan ? 'ti ti-lock' : 'ti ti-lock-open';
        modal.show();
    });

    elemenModal.addEventListener('hidden.bs.modal', function () {
        if (!dikonfirmasi) {
            toggle.checked = statusAwal;
            statusUsulan = statusAwal;
        }
    });

    form.addEventListener('submit', function (event) {
        if (!dikonfirmasi) {
            event.preventDefault();
        }
    });

    simpan.addEventListener('click', function () {
        if (dikonfirmasi) {
            return;
        }

        dikonfirmasi = true;
        nilai.value = statusUsulan ? '1' : '0';
        simpan.disabled = true;
        simpan.textContent = 'Menyimpan...';
        form.requestSubmit();
    });
});
