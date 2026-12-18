(() => {
  for (const bagian of document.querySelectorAll('[data-bank-progress]')) {
    const angka = bagian.querySelector('[data-bank-persen]');
    const bar = bagian.querySelector('[role="progressbar"]');
    const pesan = bagian.querySelector('[data-bank-pesan]');
    const label = bagian.querySelector('[data-bank-label]');
    const publikasi = bagian.querySelector('[data-bank-publikasi]');

    async function cek() {
      try {
        const response = await fetch(bagian.dataset.bankProgress, {
          headers: { Accept: 'application/json' },
          cache: 'no-store',
        });

        if ([401, 403, 404].includes(response.status) || response.redirected) {
          if (pesan) pesan.textContent = 'Status tidak tersedia. Muat ulang halaman untuk memeriksa.';
          return;
        }
        if (!response.ok) throw new Error('Status belum tersedia');

        const { status, persentase } = await response.json();
        angka.textContent = persentase + '%';
        if (bar) {
          bar.setAttribute('aria-valuenow', persentase);
          bar.firstElementChild.style.width = persentase + '%';
        }

        if (status === 'berhasil' || status === 'gagal') {
          if (bagian.hasAttribute('data-bank-detail')) {
            location.reload();
          } else {
            angka.remove();
            label.textContent = status === 'berhasil' ? 'Berhasil' : 'Pembentukan gagal';
            label.className = 'badge ' + (status === 'berhasil' ? 'bg-success' : 'bg-danger');
            if (status === 'berhasil') publikasi.textContent = 'Terbit';
          }
          return;
        }

        if (pesan) {
          pesan.textContent = persentase >= 99
            ? 'Menunggu proses latar belakang menyimpan bank soal.'
            : 'Proses tersimpan. Kamu boleh pindah halaman dan kembali nanti.';
        }
      } catch {
        if (pesan) pesan.textContent = 'Koneksi terputus. Memeriksa kembali secara otomatis…';
      }

      setTimeout(cek, 2000);
    }

    setTimeout(cek, 1000);
  }
})();
