document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('hapusMateriModal');
    const form = document.getElementById('formHapusMateri');
    const tombol = form.querySelector('button[type="submit"]');
    const nama = document.getElementById('hapusNamaMateri');
    const pertemuan = document.getElementById('hapusNamaPertemuan');

    modal.addEventListener('show.bs.modal', function (event) {
        const pilihan = event.relatedTarget?.dataset;
        if (!pilihan?.url) {
            event.preventDefault();
            return;
        }
        form.action = pilihan.url;
        nama.textContent = pilihan.nama;
        pertemuan.textContent = pilihan.pertemuan;
        tombol.disabled = false;
        tombol.textContent = 'Hapus Materi';
    });

    modal.addEventListener('hidden.bs.modal', function () {
        form.removeAttribute('action');
        tombol.disabled = true;
    });

    form.addEventListener('submit', function (event) {
        if (!form.hasAttribute('action') || tombol.disabled) {
            event.preventDefault();
            return;
        }
        tombol.disabled = true;
        tombol.textContent = 'Menghapus...';
    });

    const error = document.getElementById('errorHapusMateri');
    if (error) bootstrap.Modal.getOrCreateInstance(error).show();

    // Gunakan endpoint progress yang sama dengan halaman detail materi.
    // Muat ulang setelah selesai agar statistik dan filter mengikuti data terbaru.
    let perluMuatUlang = false;
    function muatUlang() {
        if (document.querySelector('.modal.show') || document.activeElement?.matches('.materi-search input')) {
            setTimeout(muatUlang, 1500);
            return;
        }
        location.reload();
    }

    document.querySelectorAll('[data-bank-progress]').forEach(function (baris) {
        const angka = baris.querySelector('[data-bank-persen]');
        const bar = baris.querySelector('[role="progressbar"]');
        const pesan = baris.querySelector('[data-bank-pesan]');
        async function cek() {
            try {
                const response = await fetch(baris.dataset.bankProgress, {
                    headers: { Accept: 'application/json' }, cache: 'no-store'
                });
                if ([401, 403, 404].includes(response.status) || response.redirected) {
                    pesan.textContent = 'Status tidak tersedia. Muat ulang halaman.';
                    return;
                }
                if (!response.ok) throw new Error('Status belum tersedia');
                const { status, persentase } = await response.json();
                const persen = Math.max(0, Math.min(100, Number(persentase) || 0));
                angka.textContent = persen + '%';
                bar.setAttribute('aria-valuenow', persen);
                bar.firstElementChild.style.width = persen + '%';
                pesan.textContent = '';
                if (status === 'berhasil' || status === 'gagal') {
                    pesan.textContent = 'Proses selesai. Memperbarui daftar…';
                    if (!perluMuatUlang) {
                        perluMuatUlang = true;
                        muatUlang();
                    }
                    return;
                }
            } catch (error) {
                pesan.textContent = 'Memeriksa kembali status…';
            }
            setTimeout(cek, 2000);
        }
        setTimeout(cek, 1000);
    });
});
