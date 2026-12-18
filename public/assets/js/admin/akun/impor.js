document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('imporMahasiswaModal');
    if (!modal) {
        return;
    }
    const kolom = JSON.parse(modal.dataset.kolom);
    const urlCek = modal.dataset.urlCek;
    const urlImpor = modal.dataset.urlImpor;
    const csrf = modal.dataset.token;
    const berkas = document.getElementById('berkas');
    const password = document.getElementById('imporPassword');
    const passwordError = document.getElementById('imporPasswordError');
    const togglePassword = document.getElementById('toggleImporPassword');
    const contoh = document.getElementById('imporContoh');
    const panelPassword = document.getElementById('imporPasswordPanel');
    const langkah = document.getElementById('imporLangkah');
    const preview = document.getElementById('imporPratinjau');
    const tbody = preview.querySelector('tbody');
    const jumlah = document.getElementById('imporJumlah');
    const informasi = document.getElementById('imporInfo');
    const tombolImpor = document.getElementById('imporKirim');
    let timer;
    let versi = 0;
    let dataValid = false;
    let sedangImpor = false;

    // Menampilkan informasi proses impor.
    function info(pesan, jenis) {
        informasi.textContent = pesan;
        informasi.className = 'alert py-2 px-3 mb-2 alert-' + jenis;
    }

    // Menentukan apakah tombol impor dapat digunakan.
    function perbaruiTombol() {
        const panjangPassword = [...password.value].length;
        const passwordValid = password.value.trim() !== ''
            && panjangPassword >= 8
            && panjangPassword <= 72
            && !password.classList.contains('is-invalid');
        tombolImpor.disabled = !dataValid
            || !passwordValid
            || sedangImpor;
    }

    // Validasi password awal.
    password.addEventListener('input', function () {
        const panjang = [...password.value].length;
        let pesan = '';
        if (!password.value.trim()) {
            pesan = 'Password wajib diisi.';
        } else if (panjang < 8) {
            pesan = 'Password minimal 8 karakter.';
        } else if (panjang > 72) {
            pesan = 'Password maksimal 72 karakter.';
        }
        password.classList.toggle('is-invalid', Boolean(pesan));
        passwordError.textContent = pesan;
        perbaruiTombol();
    });

    // Menampilkan atau menyembunyikan password.
    togglePassword.addEventListener('click', function () {
        const tampil = password.type === 'password';
        password.type = tampil ? 'text' : 'password';
        const icon = togglePassword.querySelector('i');
        icon.className = tampil
            ? 'ti ti-eye-off'
            : 'ti ti-eye';
        togglePassword.setAttribute('aria-pressed', String(tampil));
        togglePassword.setAttribute(
            'aria-label',
            tampil ? 'Sembunyikan password' : 'Tampilkan password'
        );
    });

    // Membaca isi CSV menjadi kumpulan baris.
    function bacaCSV(teks) {
        teks = teks.replace(/^\uFEFF/, '');
        const judul = teks.split(/\r?\n/)[0];
        const pemisah = judul.split(';').length > judul.split(',').length
            ? ';'
            : ',';
        const hasil = [];
        let baris = [];
        let sel = '';
        let dalamKutip = false;
        for (let i = 0; i < teks.length; i++) {
            const karakter = teks[i];
            if (dalamKutip) {
                if (karakter === '"' && teks[i + 1] === '"') {
                    sel += '"';
                    i++;
                } else if (karakter === '"') {
                    dalamKutip = false;
                } else {
                    sel += karakter;
                }
            } else if (karakter === '"' && sel === '') {
                dalamKutip = true;
            } else if (karakter === pemisah) {
                baris.push(sel);
                sel = '';
            } else if (karakter === '\n') {
                baris.push(sel);
                hasil.push(baris);
                baris = [];
                sel = '';
            } else if (karakter !== '\r') {
                sel += karakter;
            }
        }
        if (dalamKutip) {
            throw new Error('Format tanda kutip pada CSV tidak valid.');
        }
        if (sel !== '' || baris.length > 0) {
            baris.push(sel);
            hasil.push(baris);
        }
        return hasil.filter(function (baris) {
            return baris.some(function (nilai) {
                return nilai.trim() !== '';
            });
        });
    }

    // Mengambil data yang sedang ditampilkan pada tabel.
    function ambilData() {
        const hasil = [];
        for (const baris of tbody.rows) {
            const data = {};
            baris.querySelectorAll('input').forEach(function (input) {
                data[input.name] = input.value;
            });
            hasil.push(data);
        }
        return hasil;
    }

    // Mengirim data ke Laravel.
    async function kirim(url, sertakanPassword = false) {
        const payload = {
            baris: ambilData()
        };
        if (sertakanPassword) {
            payload.password = password.value;
        }
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(payload)
        });
        const hasil = await response.json();
        if (!response.ok && response.status !== 422) {
            throw new Error('Permintaan ke server gagal.');
        }
        return hasil;
    }

    // Menampilkan kesalahan pada masing-masing kolom.
    function tandaiKesalahan(error) {
        Array.from(tbody.rows).forEach(function (baris, index) {
            const inputs = baris.querySelectorAll('input');
            inputs.forEach(function (input) {
                const pesan = error[index]?.[input.name] || '';
                input.classList.toggle('is-invalid', Boolean(pesan));
                input.nextElementSibling.textContent = pesan;
            });
        });
        const jumlahSalah = Object.keys(error).length;
        const total = tbody.rows.length;
        dataValid = total > 0 && jumlahSalah === 0;
        jumlah.textContent = total + ' mahasiswa';
        if (jumlahSalah > 0) {
            info(
                `${jumlahSalah} dari ${total} baris perlu diperbaiki.`,
                'warning'
            );
        } else {
            info(
                `${total} data mahasiswa valid dan siap diimpor.`,
                'success'
            );
        }
        perbaruiTombol();
    }

    // Melakukan validasi data secara otomatis.
    function periksa(jeda = 500) {
        const versiSekarang = ++versi;
        dataValid = false;
        clearTimeout(timer);
        perbaruiTombol();
        jumlah.textContent = tbody.rows.length + ' mahasiswa';
        if (!tbody.rows.length) {
            info('Tidak ada data untuk diimpor.', 'warning');
            return;
        }
        info('Sedang memeriksa data mahasiswa...', 'info');
        timer = setTimeout(async function () {
            try {
                const hasil = await kirim(urlCek);
                if (versiSekarang !== versi) {
                    return;
                }
                if (!hasil.error) {
                    throw new Error('Respons validasi tidak tersedia.');
                }
                tandaiKesalahan(hasil.error);
            } catch (error) {
                if (versiSekarang === versi) {
                    info(
                        'Pemeriksaan gagal. Silakan coba kembali.',
                        'danger'
                    );
                }
            }
        }, jeda);
    }

    // Menambahkan satu baris pada tabel pratinjau.
    function tambahBaris(nilai) {
        const baris = tbody.insertRow();
        kolom.forEach(function (namaKolom, index) {
            const input = document.createElement('input');
            input.type = 'text';
            input.className = 'form-control';
            input.name = namaKolom;
            input.value = (nilai[index] ?? '').trim();
            input.setAttribute('aria-label', namaKolom);
            const pesan = document.createElement('div');
            pesan.className = 'invalid-feedback';
            const sel = baris.insertCell();
            sel.append(input, pesan);
        });
        const hapus = document.createElement('button');
        hapus.type = 'button';
        hapus.className = 'akun-action action-delete';
        hapus.title = 'Keluarkan mahasiswa dari daftar impor';
        hapus.setAttribute('aria-label', 'Buang baris');
        hapus.innerHTML = '<i class="ti ti-trash"></i>';
        hapus.addEventListener('click', function () {
            baris.remove();
            periksa(0);
        });
        baris.insertCell().append(hapus);
    }

    // Membaca berkas yang dipilih pengguna.
    berkas.addEventListener('change', async function () {
        const versiSekarang = ++versi;
        clearTimeout(timer);
        tbody.replaceChildren();
        dataValid = false;
        preview.classList.add('d-none');
        panelPassword.classList.add('d-none');
        tombolImpor.classList.add('d-none');
        langkah.textContent = 'Unggah berkas CSV mahasiswa.';
        contoh.classList.remove('d-none');
        informasi.classList.add('d-none');
        perbaruiTombol();
        const file = berkas.files[0];
        if (!file) {
            return;
        }
        if (!file.name.toLowerCase().endsWith('.csv')) {
            info('Berkas harus memiliki format CSV.', 'danger');
            return;
        }
        if (file.size > 1024 * 1024) {
            info('Ukuran berkas melebihi 1 MB.', 'danger');
            return;
        }
        try {
            const teks = await file.text();
            if (versiSekarang !== versi) {
                return;
            }
            const [judul = [], ...isi] = bacaCSV(teks);
            const judulCSV = judul.map(function (nilai) {
                return nilai.trim();
            });
            if (judulCSV.join(',') !== kolom.join(',')) {
                info('Judul kolom tidak sesuai dengan contoh CSV.', 'danger');
                return;
            }
            if (!isi.length) {
                info('Berkas tidak memiliki data mahasiswa.', 'warning');
                return;
            }
            if (isi.length > 500) {
                info('Maksimal 500 akun dalam satu kali impor.', 'danger');
                return;
            }
            const barisSalah = isi.findIndex(function (baris) {
                return baris.length !== kolom.length;
            });
            if (barisSalah !== -1) {
                info(
                    `Jumlah kolom pada baris data ${barisSalah + 1} tidak sesuai.`,
                    'danger'
                );
                return;
            }
            isi.forEach(tambahBaris);
            contoh.classList.add('d-none');
            preview.classList.remove('d-none');
            panelPassword.classList.remove('d-none');
            tombolImpor.classList.remove('d-none');
            langkah.textContent = 'Tinjau data dan tentukan password awal.';
            periksa(0);
        } catch (error) {
            if (versiSekarang === versi) {
                info('Berkas CSV tidak dapat dibaca.', 'danger');
            }
        }
    });

    // Periksa kembali ketika data pada tabel diedit.
    tbody.addEventListener('input', function () {
        periksa();
    });

    // Mengunci input selama proses impor berlangsung.
    function kunciInput(kunci) {
        berkas.disabled = kunci;
        password.disabled = kunci;
        togglePassword.disabled = kunci;
        tbody.querySelectorAll('input, button').forEach(function (elemen) {
            elemen.disabled = kunci;
        });
    }

    // Mencegah modal ditutup ketika impor berlangsung.
    modal.addEventListener('hide.bs.modal', function (event) {
        if (sedangImpor) {
            event.preventDefault();
        }
    });
    modal.addEventListener('hidden.bs.modal', function () {
        ++versi;
        clearTimeout(timer);
        berkas.value = '';
        tbody.replaceChildren();
        dataValid = false;
        preview.classList.add('d-none');
        panelPassword.classList.add('d-none');
        tombolImpor.classList.add('d-none');
        contoh.classList.remove('d-none');
        informasi.classList.add('d-none');
        langkah.textContent = 'Unggah berkas CSV mahasiswa.';
        password.value = password.defaultValue;
        password.type = 'password';
        password.classList.remove('is-invalid');
        passwordError.textContent = '';
        togglePassword.querySelector('i').className = 'ti ti-eye';
        togglePassword.setAttribute('aria-pressed', 'false');
        togglePassword.setAttribute('aria-label', 'Tampilkan password');
        perbaruiTombol();
    });

    // Menyimpan seluruh data mahasiswa.
    tombolImpor.addEventListener('click', async function () {
        if (tombolImpor.disabled || sedangImpor) {
            return;
        }
        sedangImpor = true;
        perbaruiTombol();
        kunciInput(true);
        tombolImpor.textContent = 'Mengimpor...';
        try {
            const hasil = await kirim(urlImpor, true);
            if (hasil.ok) {
                window.location.reload();
                return;
            }
            if (hasil.error) {
                tandaiKesalahan(hasil.error);
            } else if (hasil.errors?.password) {
                password.classList.add('is-invalid');
                passwordError.textContent = hasil.errors.password[0];
            } else {
                dataValid = false;
                info(
                    'Data gagal diimpor. Periksa kembali data mahasiswa.',
                    'danger'
                );
            }
        } catch (error) {
            dataValid = false;
            info(
                'Impor gagal. Muat ulang halaman dan periksa daftar mahasiswa.',
                'danger'
            );
        } finally {
            sedangImpor = false;
            kunciInput(false);
            perbaruiTombol();
            tombolImpor.innerHTML = `
                <i class="ti ti-upload me-1"></i>
                Impor Mahasiswa
            `;
        }
    });
});
