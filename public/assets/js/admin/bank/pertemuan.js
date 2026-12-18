document.addEventListener('DOMContentLoaded', function () {
    const pencarian = document.getElementById('cariTopik');
    const hapus = document.getElementById('hapusPencarian');
    const daftarMateri = document.querySelectorAll('#daftarTopik [data-materi-group]');
    const tidakDitemukan = document.getElementById('topikTidakDitemukan');
    const jumlahHasil = document.getElementById('jumlahHasil');

    if (!pencarian) return;

    const totalTopik = document.querySelectorAll('#daftarTopik [data-topik-row]').length;

    function filterTopik() {
        const kataKunci = pencarian.value.trim().toLowerCase();
        let jumlahDitemukan = 0;

        daftarMateri.forEach(function (materi) {
            let topikDitemukan = 0;

            materi.querySelectorAll('[data-topik-row]').forEach(function (topik) {
                const cocok = topik.dataset.search.toLowerCase().includes(kataKunci);
                topik.hidden = !cocok;

                if (cocok) topikDitemukan++;
            });

            materi.hidden = kataKunci !== '' && topikDitemukan === 0;
            jumlahDitemukan += topikDitemukan;
        });

        hapus.hidden = pencarian.value === '';
        tidakDitemukan.hidden = kataKunci === '' || jumlahDitemukan > 0;
        jumlahHasil.hidden = kataKunci === '';
        jumlahHasil.textContent = 'Menampilkan ' + jumlahDitemukan + ' dari ' + totalTopik + ' topik';
    }

    pencarian.addEventListener('input', filterTopik);

    hapus.addEventListener('click', function () {
        pencarian.value = '';
        filterTopik();
        pencarian.focus();
    });

    filterTopik();
});
