(() => {
  const root = document.querySelector('#materi-demo');
  if (!root) return;

  const find = (selector) => root.querySelector(selector);
  const form = find('#unggah-materi');
  const inputFile = find('#berkas-materi');
  const statusBerkas = find('[data-berkas-dipilih]');
  const ukuranBerkas = find('[data-ukuran-berkas]');
  const ringkasanBerkas = find('[data-ringkasan-berkas]');
  const labelBerkas = find('[data-label-berkas]');
  const dropzone = find('[data-dropzone]');
  const petunjukDropzone = find('[data-dropzone-petunjuk]');
  const minimum = find('#minimum-topik');
  const kkm = find('#kkm-topik');
  const kkmAngka = find('#kkm-angka');
  const sakelarLatihan = [find('#kunci-lanjutan'), find('#tinjauan-jawaban')];
  const tombolBank = find('[data-bentuk]');
  const overlay = find('[data-overlay]');
  const error = find('[data-error]');
  const backModal = find('#konfirmasi-tinggalkan-materi');
  const kuotaModal = find('#konfirmasi-minimum-soal');
  const terapkanKuota = find('[data-terapkan-kuota]');
  const jumlahMinimum = 20;
  const csrf = form.elements._token.value;
  const riwayatAwal = history.length;
  let draft;
  let kotor = false;
  let ekstraksi = false;
  let kirimBank = false;
  let guard = false;
  let pergi;
  let tingkatSeret = 0;
  let kuotaDisetujui = 0;
  let kuotaUsulan = 0;
  let tahapAktif = 1;
  let previewUrl;
  let ubahMateri = false;

  function tampilkanError(pesan) {
    error.textContent = pesan;
    error.classList.toggle('d-none', !pesan);
    if (pesan) error.scrollIntoView({ block: 'nearest' });
  }

  async function kirim(url, data) {
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
      body: data,
    });

    const hasil = await response.json().catch(() => ({}));
    if (!response.ok) {
      const [pesan] = Object.values(hasil.errors || {}).flat();
      throw new Error(pesan || hasil.message || 'Permintaan gagal. Coba lagi.');
    }
    return hasil;
  }

  function tampilkanOverlay(aktif) {
    overlay.classList.toggle('d-none', !aktif);
    overlay.classList.toggle('d-flex', aktif);
    document.body.classList.toggle('overflow-hidden', aktif);
    document.querySelector('.sidenav')?.toggleAttribute('inert', aktif);
    document.querySelector('.topbar')?.toggleAttribute('inert', aktif);

    for (const elemen of root.children) {
      if (elemen !== overlay) elemen.toggleAttribute('inert', aktif);
    }
    if (aktif) overlay.focus();
  }

  function aturProgres(persen, pesan) {
    const progress = find('[data-ekstraksi-progres]');
    progress.setAttribute('aria-valuenow', persen);
    progress.firstElementChild.style.width = persen + '%';
    find('[data-ekstraksi-persen]').textContent = persen + '%';
    const fase = find('[data-fase]');
    if (fase.textContent !== pesan) fase.textContent = pesan;
  }

  function animasiEkstraksi(durasi) {
    const mulai = performance.now();
    const fase = [
      'Membaca dokumen…',
      'Mengelompokkan topik…',
      'Menyiapkan daftar subtopik…',
      'Menyelesaikan hasil ekstraksi…',
    ];

    return new Promise((resolve) => {
      function frame(waktu) {
        const bagian = Math.min(1, (waktu - mulai) / (durasi * 1000));
        aturProgres(
          Math.max(0, Math.floor(bagian * 100)),
          fase[Math.max(0, Math.min(3, Math.floor(bagian * 4)))],
        );
        if (bagian < 1) requestAnimationFrame(frame);
        else resolve();
      }

      requestAnimationFrame(frame);
    });
  }

  function tandaiDraf() {
    kotor = true;
    if (!guard) {
      history.pushState({ materiDemo: true }, '', location.href);
      guard = true;
    }
  }

  function aturTahap(aktif) {
    tahapAktif = aktif;
    for (const tahap of root.querySelectorAll('[data-tahap]')) {
      const urutan = Number(tahap.dataset.tahap);
      const saatIni = urutan === aktif;
      const selesai = (urutan === 1 && Boolean(draft)) || (urutan === 2 && Boolean(draft) && kuotaDisetujui * draft.topik.length >= jumlahMinimum && !kuotaUsulan && kkmAngka.validity.valid);
      const kartu = tahap.querySelector('[data-tahap-kartu]');
      const nomor = tahap.querySelector('[data-tahap-nomor]');
      if (saatIni) tahap.setAttribute('aria-current', 'step');
      else tahap.removeAttribute('aria-current');
      kartu.classList.toggle('bg-light-primary', saatIni);
      kartu.classList.toggle('border-primary', saatIni);
      kartu.classList.toggle('bg-white', !saatIni && !selesai);
      kartu.classList.toggle('materi-step-done', selesai && !saatIni);
      nomor.classList.toggle('bg-primary', saatIni);
      nomor.classList.toggle('text-white', saatIni);
      nomor.classList.toggle('bg-light', !saatIni);
      nomor.classList.toggle('text-dark', !saatIni);
      nomor.textContent = selesai && !saatIni ? '✓' : urutan;
      kartu.disabled = ekstraksi || kirimBank || urutan === 3 || (urutan === 2 && !draft);
    }
  }

  // Kembali ke tahap 1 hanya meninjau dokumen; ekstraksi tidak diulang.
  function bukaTahap(aktif) {
    if (!draft || ekstraksi || kirimBank || ubahMateri || ![1, 2].includes(aktif)) return;
    const tinjau = aktif === 1;
    find('[data-informasi]').classList.toggle('col-lg-7', !tinjau);
    find('[data-pengaturan]').classList.toggle('d-none', tinjau);
    find('[data-hasil]').classList.toggle('d-none', tinjau);
    find('[data-ubah-materi]').classList.toggle('d-none', !tinjau);
    find('[data-lanjut-latihan]').classList.toggle('d-none', !tinjau);
    aturTahap(aktif);
    if (tinjau) find('[data-lanjut-latihan]').focus();
    else minimum.focus();
  }

  for (const tahap of root.querySelectorAll('[data-tahap]')) {
    tahap.querySelector('[data-tahap-kartu]').addEventListener('click', () => bukaTahap(Number(tahap.dataset.tahap)));
  }
  find('[data-lanjut-latihan]').addEventListener('click', () => bukaTahap(2));
  const ubahModal = find('#konfirmasi-ubah-materi');
  find('[data-ubah-materi]').addEventListener('click', () => bootstrap.Modal.getOrCreateInstance(ubahModal).show());
  find('[data-konfirmasi-ubah]').addEventListener('click', async (event) => {
    if (!draft || kirimBank || ekstraksi) return;
    const tombol = event.currentTarget;
    tombol.disabled = true;
    ubahMateri = true;
    const data = new FormData();
    data.append('token', draft.token);
    try {
      await kirim(root.dataset.buang, data);
      draft = null;
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = null;
      find('[data-preview-pdf]').classList.add('d-none');
      find('[data-preview-pdf]').removeAttribute('href');
      root.classList.remove('materi-hasil-aktif');
      find('[data-informasi]').classList.remove('col-lg-7');
      for (const name of ['pengaturan', 'hasil', 'berkas-siap', 'ubah-materi', 'lanjut-latihan']) find('[data-' + name + ']').classList.add('d-none');
      find('[data-pilih-berkas]').classList.remove('d-none');
      find('[data-topik-baris]').replaceChildren();
      find('[data-jumlah-topik]').textContent = '';
      find('[data-ringkasan]').textContent = 'Pilih minimum soal untuk melihat kuota awal.';
      form.elements.nomor_pertemuan.disabled = false;
      form.elements.judul_pertemuan.readOnly = false;
      inputFile.disabled = false;
      // Berkas tetap dapat dipilih ulang atau langsung diekstrak kembali.
      minimum.value = '';
      kuotaDisetujui = kuotaUsulan = 0;
      kkm.value = kkmAngka.value = '70';
      isiBarKKM();
      for (const sakelar of sakelarLatihan) sakelar.checked = true;
      tombolBank.disabled = true;
      aturTahap(1);
      tampilkanError('');
      bootstrap.Modal.getOrCreateInstance(ubahModal).hide();
    } catch (e) {
      bootstrap.Modal.getOrCreateInstance(ubahModal).hide();
      tampilkanError(e.message);
    } finally {
      tombol.disabled = false;
      ubahMateri = false;
    }
  });

  function tampilkanHasil() {
    root.classList.add('materi-hasil-aktif');
    find('[data-informasi]').classList.add('col-lg-7');
    find('[data-pilih-berkas]').classList.add('d-none');
    find('[data-berkas-siap]').classList.remove('d-none');
    find('[data-nama-berkas]').textContent = draft.nama_file;
    find('[data-jumlah-topik]').textContent = draft.topik.length;
    const file = inputFile.files[0];
    if (file && /\.pdf$/i.test(file.name)) {
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = URL.createObjectURL(new Blob([file], { type: 'application/pdf' }));
      const link = find('[data-preview-pdf]');
      link.href = previewUrl;
      link.classList.remove('d-none');
    }

    for (const topik of draft.topik) {
      const baris = document.createElement('tr');
      for (const isi of [topik.nama, topik.subtopik.join(', '), '0 soal', '—']) {
        const sel = baris.insertCell();
        sel.textContent = isi;
      }
      baris.lastElementChild.dataset.kuota = '';
      baris.lastElementChild.classList.add('fw-semibold');
      find('[data-topik-baris]').append(baris);
    }

    for (const name of ['pengaturan', 'hasil']) {
      find('[data-' + name + ']').classList.remove('d-none');
    }

    aturTahap(2);
    form.elements.nomor_pertemuan.disabled = true;
    form.elements.judul_pertemuan.readOnly = true;
    inputFile.disabled = true;
    if (!backModal.classList.contains('show')) minimum.focus();
  }

  function aturSeret(aktif) {
    dropzone.classList.toggle('materi-dropzone--aktif', aktif);
    petunjukDropzone.textContent = aktif
      ? 'Lepas untuk memilih berkas'
      : 'Seret dan lepas berkas di sini';
  }

  function tampilkanBerkas(file) {
    ringkasanBerkas?.classList.toggle('d-none', !file);
    if (labelBerkas) labelBerkas.textContent = file ? 'Ganti berkas' : 'Pilih berkas';
    if (statusBerkas) statusBerkas.textContent = file?.name ?? '';
    if (!ukuranBerkas) return;

    if (!file) {
      ukuranBerkas.textContent = '';
      return;
    }

    const unit = file.size >= 1024 * 1024 ? 'MB' : 'KB';
    const pembagi = unit === 'MB' ? 1024 * 1024 : 1024;
    const angka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
    ukuranBerkas.textContent = angka.format(file.size / pembagi) + ' ' + unit;
  }

  if (dropzone && petunjukDropzone) {
    const membawaBerkas = (event) => event.dataTransfer?.types.includes('Files');

    dropzone.addEventListener('dragenter', (event) => {
      if (!membawaBerkas(event)) return;

      event.preventDefault();
      tingkatSeret++;
      aturSeret(true);
    });

    dropzone.addEventListener('dragover', (event) => {
      if (!membawaBerkas(event)) return;

      event.preventDefault();
      event.dataTransfer.dropEffect = 'copy';
    });

    dropzone.addEventListener('dragleave', () => {
      tingkatSeret = Math.max(0, tingkatSeret - 1);
      if (!tingkatSeret) aturSeret(false);
    });

    dropzone.addEventListener('drop', (event) => {
      event.preventDefault();
      tingkatSeret = 0;
      aturSeret(false);

      const files = event.dataTransfer?.files;
      if (!files?.length || inputFile.disabled || ekstraksi || draft) return;

      if (files.length !== 1) {
        tampilkanError('Lepas satu berkas PDF atau PPTX saja.');
        return;
      }

      try {
        inputFile.files = files;
      } catch {
        tampilkanError('Berkas tidak bisa diterima dengan seret dan lepas. Gunakan Pilih berkas.');
        return;
      }

      inputFile.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  inputFile.addEventListener('change', () => {
    const file = inputFile.files[0];
    inputFile.setCustomValidity('');
    tampilkanBerkas(null);
    tampilkanError('');
    if (!file) return;

    if (!/\.(pdf|pptx)$/i.test(file.name)) {
      inputFile.value = '';
      tampilkanError('Format berkas harus PDF atau PPTX.');
      return;
    }
    if (file.size > 20 * 1024 * 1024) {
      inputFile.value = '';
      tampilkanError('Ukuran berkas maksimal 20 MB.');
      return;
    }

    tampilkanBerkas(file);
    tandaiDraf();
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (ekstraksi || draft || !form.reportValidity()) return;

    ekstraksi = true;
    tandaiDraf();
    tampilkanError('');
    aturProgres(0, 'Mengunggah berkas…');
    tampilkanOverlay(true);
    let pesan = '';
    try {
      draft = await kirim(root.dataset.ekstraksi, new FormData(form));
      await animasiEkstraksi(draft.durasi);
    } catch (e) {
      pesan = e.message;
    } finally {
      ekstraksi = false;
      tampilkanOverlay(false);
    }

    if (draft) tampilkanHasil();
    else tampilkanError(pesan);
  });

  function perbaruiKuota() {
    const k = draft.topik.length;
    const kuota = kuotaDisetujui;
    for (const sel of root.querySelectorAll('[data-kuota]')) {
      sel.textContent = kuota ? kuota + ' soal' : '—';
    }

    find('[data-ringkasan]').textContent = kuota
      ? k + ' topik × ' + kuota + ' soal = ' + (k * kuota) + ' soal.'
      : 'Pilih minimum soal untuk melihat kuota awal.';
    tombolBank.disabled = kirimBank || Boolean(kuotaUsulan) || k * kuota < jumlahMinimum;
  }

  minimum.addEventListener('change', () => {
    const k = draft?.topik.length;
    if (!k || !minimum.value || kirimBank) return;

    const dipilih = Number(minimum.value);
    const total = dipilih * k;
    if (total >= jumlahMinimum) {
      kuotaDisetujui = dipilih;
      perbaruiKuota();
      return;
    }

    const wajib = Math.ceil(jumlahMinimum / k);
    if (!minimum.querySelector('option[value="' + wajib + '"]')) {
      minimum.value = kuotaDisetujui || '';
      tampilkanError('Jumlah topik belum mencukupi untuk menyiapkan minimal 20 soal.');
      perbaruiKuota();
      return;
    }

    kuotaUsulan = wajib;
    find('[data-pesan-kuota]').textContent =
      k + ' topik × ' + dipilih + ' soal hanya menghasilkan ' + total + ' soal. ' +
      'Latihan memerlukan minimal ' + jumlahMinimum + ' soal. Gunakan ' + wajib +
      ' soal per topik agar totalnya menjadi ' + (wajib * k) + ' soal.';
    terapkanKuota.textContent = 'Gunakan ' + wajib + ' soal per topik';
    perbaruiKuota();
    bootstrap.Modal.getOrCreateInstance(kuotaModal).show();
  });

  terapkanKuota.addEventListener('click', () => {
    if (!kuotaUsulan) return;

    kuotaDisetujui = kuotaUsulan;
    bootstrap.Modal.getOrCreateInstance(kuotaModal).hide();
  });

  kuotaModal.addEventListener('hidden.bs.modal', () => {
    kuotaUsulan = 0;
    minimum.value = kuotaDisetujui || '';
    perbaruiKuota();
    minimum.focus();
  });

  function isiBarKKM() {
    kkm.style.setProperty('--kkm-progress', kkm.value + '%');
  }

  isiBarKKM();

  kkm.addEventListener('input', () => {
    kkmAngka.value = kkm.value;
    isiBarKKM();
  });

  kkmAngka.addEventListener('input', () => {
    if (!kkmAngka.validity.valid) return;

    kkm.value = kkmAngka.value;
    isiBarKKM();
  });

  kkm.addEventListener('keydown', (event) => {
    if (!event.shiftKey) return;

    const naik = ['ArrowRight', 'ArrowUp'].includes(event.key);
    const turun = ['ArrowLeft', 'ArrowDown'].includes(event.key);
    if (!naik && !turun) return;

    event.preventDefault();
    const saatIni = Number(kkm.value);
    const tujuan = naik
      ? (Math.floor(saatIni / 5) + 1) * 5
      : (Math.ceil(saatIni / 5) - 1) * 5;
    kkm.value = Math.min(100, Math.max(0, tujuan));
    kkm.dispatchEvent(new Event('input'));
  });

  tombolBank.addEventListener('click', async () => {
    if (!draft || tahapAktif !== 2 || kuotaUsulan || kirimBank || ubahMateri) return;
    if (kuotaDisetujui * draft.topik.length < jumlahMinimum) return;
    if (!kkmAngka.reportValidity()) return;

    kirimBank = true;
    aturTahap(3);
    tampilkanError('');
    tombolBank.disabled = true;
    tombolBank.textContent = 'Memulai pembentukan…';
    minimum.disabled = true;
    kkm.disabled = true;
    kkmAngka.disabled = true;
    for (const sakelar of sakelarLatihan) sakelar.disabled = true;
    const data = new FormData();
    data.append('token', draft.token);
    data.append('minimum_per_topik', String(kuotaDisetujui));
    data.append('kkm', kkm.value);
    data.append('kunci_pertemuan_berikutnya', sakelarLatihan[0].checked ? '1' : '0');
    data.append('tampilkan_tinjauan_jawaban', sakelarLatihan[1].checked ? '1' : '0');

    try {
      const hasil = await kirim(root.dataset.mulai, data);
      kotor = false;
      location.replace(hasil.url);
    } catch (e) {
      tampilkanError(e.message);
      tombolBank.textContent = 'Bentuk Bank Soal';
      minimum.disabled = false;
      kkm.disabled = false;
      kkmAngka.disabled = false;
      for (const sakelar of sakelarLatihan) sakelar.disabled = false;
      kirimBank = false;
      perbaruiKuota();
      aturTahap(2);
    }
  });

  function konfirmasi(aksi) {
    if (kuotaModal.classList.contains('show')) {
      kuotaModal.addEventListener('hidden.bs.modal', () => konfirmasi(aksi), { once: true });
      bootstrap.Modal.getOrCreateInstance(kuotaModal).hide();
      return;
    }

    pergi = aksi;
    if (ekstraksi) tampilkanOverlay(false);
    bootstrap.Modal.getOrCreateInstance(backModal).show();
  }

  backModal.addEventListener('hidden.bs.modal', () => {
    if (ekstraksi && kotor) tampilkanOverlay(true);
  });

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (
      !kotor || !link || link.hash || link.target || event.defaultPrevented ||
      event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
    ) return;

    event.preventDefault();
    if (!ekstraksi && !kirimBank) konfirmasi(() => location.replace(link.href));
  });

  window.addEventListener('popstate', () => {
    if (!kotor || !guard || history.state?.materiDemo) return;

    history.pushState({ materiDemo: true }, '', location.href);
    if (!kirimBank) {
      konfirmasi(() => {
        if (riwayatAwal > 1) history.go(-2);
        else location.replace(root.dataset.kembali);
      });
    }
  });

  find('[data-tinggalkan]').addEventListener('click', () => {
    if (draft) {
      const data = new FormData();
      data.append('_token', csrf);
      data.append('token', draft.token);
      navigator.sendBeacon(root.dataset.buang, data);
    }
    kotor = false;
    pergi?.();
  });

  window.addEventListener('pageshow', (event) => {
    if (event.persisted && !kotor && draft) location.reload();
  });

  window.addEventListener('beforeunload', (event) => {
    if (!kotor || !ekstraksi) return;

    event.preventDefault();
    event.returnValue = '';
  });
})();
