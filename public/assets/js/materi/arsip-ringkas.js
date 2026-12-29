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
            if (data.status === 'idle' || data.status === 'completed' || data.status === 'failed') {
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
            label.textContent = data.status === 'paused' ? 'Generasi dijeda' : 'Membentuk bank soal';
            label.style.color = data.status === 'paused' ? '#b47a24' : '#4263cb';
        } catch (_) {
            // Pertahankan tampilan terakhir saat koneksi lokal terganggu.
        }
    }
    if (document.querySelector('[data-ringkas]')) setTimeout(pantauRingkas, 10000);
}
pantauRingkas();
