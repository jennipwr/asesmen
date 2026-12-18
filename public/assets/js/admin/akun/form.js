document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formMahasiswa');

    if (!form) {
        return;
    }

    const edit = form.dataset.edit === '1';
    const idMahasiswa = form.dataset.id || null;
    const urlCek = form.dataset.cekUrl;
    const csrf = form.querySelector('[name="_token"]').value;
    const inputs = Array.from(form.querySelectorAll('[data-cek]'));
    const tombolSimpan = document.getElementById('simpanMahasiswa');

    const password = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const iconEye = document.getElementById('iconEye');
    const iconEyeOff = document.getElementById('iconEyeOff');

    const timer = {};
    const versi = {};
    let sedangSimpan = false;

    // Menampilkan dan menyembunyikan password.
    togglePassword.addEventListener('click', function () {
        const tampil = password.type === 'password';

        password.type = tampil ? 'text' : 'password';
        iconEye.classList.toggle('d-none', tampil);
        iconEyeOff.classList.toggle('d-none', !tampil);

        togglePassword.setAttribute('aria-pressed', String(tampil));
        togglePassword.setAttribute(
            'aria-label',
            tampil ? 'Sembunyikan password' : 'Tampilkan password'
        );
    });

    // Menampilkan hasil validasi input.
    function tampilkanValidasi(input, pesan = '') {
        const feedback = input.parentElement.querySelector('.invalid-feedback');

        input.classList.toggle('is-invalid', Boolean(pesan));
        input.classList.toggle('is-valid', !pesan && input.value.trim() !== '');

        feedback.textContent = pesan;

        return !pesan;
    }

    // Validasi password tanpa mengirimkannya ke server.
    function cekPassword(input) {
        const panjang = [...input.value].length;

        if (!input.value.trim() && (!edit || panjang > 0)) {
            return tampilkanValidasi(input, 'Password wajib diisi.');
        }

        if (panjang > 0 && panjang < 8) {
            return tampilkanValidasi(input, 'Password minimal 8 karakter.');
        }

        if (panjang > 72) {
            return tampilkanValidasi(input, 'Password maksimal 72 karakter.');
        }

        return tampilkanValidasi(input);
    }

    // Memeriksa data melalui endpoint Laravel.
    async function cekInput(input) {
        if (input.name === 'password') {
            return cekPassword(input);
        }

        const nama = input.name;
        const nilai = input.value.trim();

        versi[nama] = (versi[nama] || 0) + 1;
        const versiSekarang = versi[nama];

        try {
            const response = await fetch(urlCek, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    kolom: nama,
                    nilai: nilai,
                    id: idMahasiswa
                })
            });

            if (versiSekarang !== versi[nama] || input.value.trim() !== nilai) {
                return false;
            }

            // Backend tetap melakukan validasi ketika form disimpan.
            if (!response.ok) {
                return true;
            }

            const hasil = await response.json();

            if (versiSekarang !== versi[nama] || input.value.trim() !== nilai) {
                return false;
            }

            return tampilkanValidasi(input, hasil.pesan || '');

        } catch (error) {
            return versiSekarang === versi[nama] && input.value.trim() === nilai;
        }
    }

    // Validasi realtime setelah pengguna berhenti mengetik.
    inputs.forEach(function (input) {
        input.addEventListener('input', function () {
            clearTimeout(timer[input.name]);

            versi[input.name] = (versi[input.name] || 0) + 1;
            input.classList.remove('is-valid', 'is-invalid');
            input.parentElement.querySelector('.invalid-feedback').textContent = '';

            timer[input.name] = setTimeout(function () {
                cekInput(input);
            }, 400);
        });
    });

    // Memeriksa data awal yang tersedia pada halaman edit.
    inputs.forEach(function (input) {
        if (
            input.name !== 'password' &&
            input.value &&
            !input.classList.contains('is-invalid')
        ) {
            cekInput(input);
        }
    });

    // Pemeriksaan terakhir sebelum form disimpan.
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (sedangSimpan) {
            return;
        }

        sedangSimpan = true;
        tombolSimpan.disabled = true;

        inputs.forEach(function (input) {
            clearTimeout(timer[input.name]);
        });

        const nilaiAwal = inputs.map(function (input) {
            return input.value;
        });

        const hasil = await Promise.all(
            inputs.map(function (input) {
                return cekInput(input);
            })
        );

        const dataTidakBerubah = inputs.every(function (input, index) {
            return input.value === nilaiAwal[index];
        });

        if (hasil.every(Boolean) && dataTidakBerubah) {
            HTMLFormElement.prototype.submit.call(form);
            return;
        }

        sedangSimpan = false;
        tombolSimpan.disabled = false;

        const inputSalah = form.querySelector('.is-invalid');

        if (inputSalah) {
            inputSalah.focus();
        }
    });
});