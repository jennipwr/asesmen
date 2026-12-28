(() => {
    const modal = document.getElementById('modal-notifikasi');
    if (!modal) return;

    const badge = document.getElementById('badge-notifikasi');
    const jumlah = document.getElementById('jumlah-notifikasi');
    const daftar = document.getElementById('daftar-notifikasi');
    const status = document.getElementById('status-notifikasi');
    const scroll = document.getElementById('scroll-notifikasi');
    const semua = document.getElementById('baca-semua-notifikasi');
    const kosong = document.getElementById('kosong-notifikasi');
    let cursor = null;
    let sibuk = false;

    async function request(url, method = 'GET') {
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': modal.dataset.csrf,
            },
        });
        if (!response.ok) throw new Error('Permintaan notifikasi gagal.');
        return response.json();
    }

    function tampilJumlah(total) {
        badge.textContent = total > 99 ? '99+' : String(total);
        badge.classList.toggle('d-none', total === 0);
        jumlah.textContent = total === 0 ? 'Semua notifikasi sudah dibaca' : `${total} notifikasi belum dibaca`;
        semua.disabled = total === 0;
    }

    // Data lama hanya memiliki pesan, sehingga jenis ditentukan untuk tampilan saja.
    function jenisNotifikasi(pesan, jenis) {
        const kategori = {
            laporan: ['Laporan soal', 'flag', 'is-warning'],
            bank: ['Bank soal', 'database', 'is-success'],
            perhatian: ['Perlu perhatian', 'alert-circle', 'is-warning'],
            hasil: ['Penilaian latihan', 'clipboard-check', 'is-success'],
            materi: ['Materi pembelajaran', 'book', ''],
        };

        if (jenis && Object.hasOwn(kategori, jenis)) {
            return kategori[jenis];
        }

        const teks = pesan.toLowerCase();
        if (/gagal|belum lengkap|kekurangan|tertunda|dijeda/.test(teks)) {
            return ['Perlu perhatian', 'alert-circle', 'is-warning'];
        }
        if (/laporan/.test(teks)) {
            return ['Laporan soal', 'flag', 'is-warning'];
        }
        if (/bank soal|stok/.test(teks)) {
            return ['Bank soal', 'database', 'is-success'];
        }
        if (/penilaian|uraian/.test(teks)) {
            return ['Penilaian latihan', 'clipboard-check', 'is-success'];
        }
        if (/materi|pertemuan/.test(teks)) {
            return ['Materi pembelajaran', 'book', ''];
        }
        return ['Pemberitahuan', 'bell', ''];
    }

    function elemen(tag, kelas, teks = '') {
        const node = document.createElement(tag);
        node.className = kelas;
        node.textContent = teks;
        return node;
    }

    function tambahItem(item) {
        const [judul, ikon, warna] = jenisNotifikasi(item.pesan, item.jenis);
        const tombol = elemen('button', 'notif-item');
        tombol.type = 'button';
        tombol.classList.toggle('is-unread', !item.dibaca);

        const simbol = elemen('span', `notif-item-icon ${warna}`);
        simbol.append(elemen('i', `ti ti-${ikon}`));
        simbol.setAttribute('aria-hidden', 'true');

        const isi = elemen('span', 'notif-item-content');
        const nama = elemen('span', 'notif-item-title', judul);
        const pesan = elemen('span', 'notif-item-description', item.pesan);
        const waktu = elemen('span', 'notif-item-time');
        waktu.append(elemen('i', 'ti ti-clock'), document.createTextNode(item.waktu || ''));
        isi.append(nama, pesan, waktu);

        const titik = elemen('span', 'notif-unread-dot');
        titik.setAttribute('aria-hidden', 'true');
        const aksesori = elemen('span', 'notif-item-accessory');
        aksesori.append(titik);
        if (item.ada_detail) {
            const panah = elemen('span', 'notif-item-chevron');
            panah.append(elemen('i', 'ti ti-chevron-right'));
            panah.setAttribute('aria-hidden', 'true');
            aksesori.append(panah);
        }
        tombol.append(simbol, isi, aksesori);
        tombol.setAttribute('aria-label', `${item.dibaca ? 'Sudah dibaca' : 'Belum dibaca'}: ${item.pesan}`);

        tombol.addEventListener('click', async () => {
            if (tombol.disabled) return;
            tombol.disabled = true;
            try {
                const hasil = await request(modal.dataset.baca.replace(/\/0\/baca$/, `/${item.id}/baca`), 'POST');
                item.dibaca = true;
                tombol.classList.remove('is-unread');
                tombol.setAttribute('aria-label', `Sudah dibaca: ${item.pesan}`);
                if (hasil.url && hasil.url.startsWith('/') && !hasil.url.startsWith('//')) {
                    window.location.assign(hasil.url);
                    return;
                }
                const detailLama = isi.querySelector('.notif-detail');
                if (detailLama) detailLama.remove();
                if (hasil.detail) {
                    isi.append(elemen('span', 'notif-item-description notif-detail mt-2', hasil.detail));
                }
                await perbaruiBadge();
            } catch (error) {
                status.textContent = error.message;
            } finally {
                tombol.disabled = false;
            }
        });
        daftar.append(tombol);
    }

    async function muat(ulang = false) {
        if (sibuk || (!ulang && !cursor)) return;
        sibuk = true;
        kosong.classList.add('d-none');
        status.textContent = 'Memuat notifikasi...';
        try {
            const url = new URL(modal.dataset.url, location.origin);
            if (!ulang) url.searchParams.set('cursor', cursor);
            const hasil = await request(url);
            if (ulang) daftar.replaceChildren();
            hasil.data.forEach(tambahItem);
            cursor = hasil.cursor;
            tampilJumlah(hasil.belum_dibaca);
            status.textContent = '';
            kosong.classList.toggle('d-none', daftar.children.length > 0);
        } catch (error) {
            status.textContent = error.message;
        } finally {
            sibuk = false;
        }
    }

    async function perbaruiBadge() {
        try {
            const hasil = await request(modal.dataset.url);
            tampilJumlah(hasil.belum_dibaca);
        } catch (error) {
            // Badge lama dipertahankan saat koneksi gagal.
        }
    }

    modal.addEventListener('shown.bs.modal', () => muat(true));
    scroll.addEventListener('scroll', () => {
        if (scroll.scrollTop + scroll.clientHeight >= scroll.scrollHeight - 40) muat();
    });
    semua.addEventListener('click', async () => {
        if (sibuk) return;
        semua.disabled = true;
        try {
            await request(modal.dataset.semua, 'POST');
            await muat(true);
        } catch (error) {
            status.textContent = error.message;
            semua.disabled = false;
        }
    });
    perbaruiBadge();
    setInterval(() => {
        if (!document.hidden) perbaruiBadge();
    }, 30000);
})();
