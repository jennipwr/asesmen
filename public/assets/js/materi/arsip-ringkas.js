const modalArsip = document.getElementById('arsipMateriModal');
modalArsip?.addEventListener('show.bs.modal', (event) => {
    const tombol = event.relatedTarget;
    const pulihkan = tombol.dataset.aksi === 'pulihkan';
    const judul = pulihkan ? 'Pulihkan materi' : 'Arsipkan materi';
    modalArsip.querySelector('form').action = tombol.dataset.url;
    modalArsip.querySelector('[name="aksi"]').value = tombol.dataset.aksi;
    modalArsip.querySelector('#judulArsipMateri').textContent = `${judul}?`;

    const icon = modalArsip.querySelector('[data-icon-arsip] i');
    icon.classList.toggle('ti-archive', !pulihkan);
    icon.classList.toggle('ti-archive-off', pulihkan);

    modalArsip.querySelector('[data-nama-arsip]').textContent = tombol.dataset.nama;
    modalArsip.querySelector('[data-pesan-arsip]').textContent = pulihkan
        ? 'Materi akan dikembalikan ke status publikasi sebelumnya.'
        : 'Materi akan disembunyikan dari pembelajaran aktif mahasiswa.';
    modalArsip.querySelector('[data-konfirmasi-arsip]').textContent = judul;
});

async function pantauRingkas() {
    for (const item of document.querySelectorAll('[data-ringkas]')) {
        try {
            const response = await fetch(item.dataset.ringkas, { headers: { Accept: 'application/json' } });
            if (!response.ok) continue;
            const data = await response.json();
            if (data.status === 'idle') {
                item.querySelector('[data-ringkas-text]').textContent = 'Status berubah — muat ulang halaman';
                continue;
            }
            if (!data.checkpoint) continue;
            const bar = item.querySelector('[data-ringkas-bar]');
            bar.hidden = false;
            bar.firstElementChild.style.width = `${data.persen}%`;
            bar.firstElementChild.style.backgroundColor = data.status === 'paused' ? '#d9a44b' : '#597cf5';
            item.querySelector('[data-ringkas-text]').textContent = `${data.terpenuhi}/${data.target} soal · ${data.persen}%`;
            const label = item.parentElement.querySelector('.materi-process-label');
            const labels = {
                baru: 'Menyiapkan pekerjaan',
                queued: 'Pembentukan dalam antrean',
                processing: data.tambahan_ke > 0 ? 'Membentuk soal tambahan' : 'Membentuk bank soal',
                paused: 'Generasi dijeda',
                menunggu_tambahan: 'Menunggu soal tambahan',
                completed: 'Bank soal lengkap',
                completed_partial: 'Bank soal selesai sebagian',
                failed: 'Pembentukan gagal',
            };
            label.textContent = labels[data.status] || 'Membentuk bank soal';
            label.style.color = data.status === 'completed' ? '#198754'
                : ['paused', 'completed_partial'].includes(data.status) ? '#b47a24'
                    : data.status === 'failed' ? '#dc3545' : '#4263cb';

            // Tombol arsip/hapus dirender oleh server, muat ulang jika status terminal.
            if (['completed', 'completed_partial', 'failed'].includes(data.status)) {
                const row = item.closest('tr');
                const locked = row?.querySelector('.materi-actions button:disabled');
                if (locked) {
                    item.querySelector('[data-ringkas-text]').textContent += ' · Muat ulang halaman';
                }
            }
        } catch (_) {
            // Pertahankan tampilan terakhir saat koneksi lokal terganggu.
        }
    }
    if (document.querySelector('[data-ringkas]')) setTimeout(pantauRingkas, 10000);
}
pantauRingkas();
