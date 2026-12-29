(() => {
  const root = document.querySelector('#materi-nlp');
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
  const sakelarLatihan = [find('#tinjauan-jawaban')];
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
  const bloomModal = find('#nlp-bloom-modal');
  const bloomOpen = find('[data-nlp-bloom-open]');
  const bloomApply = find('[data-nlp-bloom-apply]');
  const levels = ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'];
  let bloom = [];
  let simpanBloom = false;
  let khusus = false;
  const resetBloom = find('[data-nlp-bloom-reset]');
  function statusBloom() {
    tombolBank.disabled = !draft || !kuotaDisetujui || !!kuotaUsulan || kirimBank || simpanBloom;
    bloomOpen.disabled = !draft || !kuotaDisetujui || !!kuotaUsulan || kirimBank || simpanBloom;
    find('[data-nlp-bloom-status]').textContent = !kuotaDisetujui ? 'Pilih minimum soal terlebih dahulu.' : khusus ? 'Distribusi khusus tersimpan.' : 'Distribusi Bloom tersimpan.';
  }
  async function mintaBlueprint(n, rows = null, reset = false) {
    const data = new FormData();
    data.append('token', draft.token);
    data.append('jumlah', String(n));
    if (reset) data.append('reset', '1');
    if (rows) rows.forEach((row, i) => levels.forEach(level => data.append(`bloom[${draft.topik[i].id_topik}][${level}]`, String(row[level]))));
    const hasil = await kirim(root.dataset.blueprint, data);
    return draft.topik.map(t => hasil.rows.find(r => Number(r.id_topik) === Number(t.id_topik)).blueprint);
  }
  async function ubahKuota(n) {
    if (n === kuotaDisetujui) return true;
    if (simpanBloom || (khusus && !window.confirm('Perubahan kuota akan mereset distribusi khusus. Lanjutkan?'))) return false;
    simpanBloom = true; minimum.disabled = true; statusBloom();
    try {
      bloom = await mintaBlueprint(n);
      kuotaDisetujui = n; khusus = false;
      tampilkanError(''); return true;
    } catch (e) { tampilkanError(e.message); return false; }
    finally { simpanBloom = false; minimum.disabled = false; statusBloom(); }
  }
  function bacaBloom() {
    return Array.from(find('[data-nlp-bloom-rows]').rows, row => Object.fromEntries(levels.map((level, j) => [level, Number(row.querySelectorAll('input')[j].value)])));
  }
  function validasiBloom() {
    const rows = bacaBloom();
    let valid = rows.length === draft.topik.length;
    let pg = 0, uraian = 0;
    rows.forEach((row, i) => {
      const n = Object.values(row).reduce((a,b) => a+b, 0);
      const ok = n === kuotaDisetujui && row.C5 + row.C6 === 2 && levels.every(c => Number.isInteger(row[c]) && row[c] >= Math.min(1, draft.topik[i].kapasitas[c]) && row[c] <= draft.topik[i].kapasitas[c]);
      valid = valid && ok;
      const total = find('[data-nlp-bloom-rows]').rows[i].lastElementChild;
      total.textContent = n + '/' + kuotaDisetujui;
      total.className = ok ? 'text-success text-nowrap' : 'text-danger text-nowrap';
      pg += row.C1 + row.C2 + row.C3 + row.C4;
      uraian += row.C5 + row.C6;
    });
    bloomApply.disabled = !valid || simpanBloom;
    find('[data-nlp-bloom-count]').textContent = pg + ' pilihan ganda · ' + uraian + ' uraian' + (valid ? '' : ' — Periksa kuota setiap topik.');
    return valid;
  }
  function renderBloom(rows) {
    const body = find('[data-nlp-bloom-rows]');
    body.replaceChildren();
    rows.forEach((row, i) => {
      const tr = body.insertRow();
      tr.insertCell().textContent = draft.topik[i].nama;
      levels.forEach(level => {
        const input = document.createElement('input');
        const cap = draft.topik[i].kapasitas[level];
        input.type = 'number'; input.min = String(Math.min(1, cap)); input.max = String(Math.min(cap, kuotaDisetujui)); input.step = '1';
        input.disabled = cap === 0; input.title = 'Kapasitas: ' + cap;
        input.className = 'form-control form-control-sm'; input.style.minWidth = '58px';
        input.value = row[level]; input.setAttribute('aria-label', draft.topik[i].nama + ' ' + level);
        input.addEventListener('input', validasiBloom);
        tr.insertCell().append(input);
      });
      tr.insertCell();
    });
    validasiBloom();
  }
  bloomOpen.addEventListener('click', () => {
    renderBloom(bloom);
    bootstrap.Modal.getOrCreateInstance(bloomModal).show();
  });
  resetBloom.addEventListener('click', async () => {
    if (simpanBloom) return;
    simpanBloom = true; resetBloom.disabled = true; bloomApply.disabled = true;
    try { renderBloom(await mintaBlueprint(kuotaDisetujui, null, true)); }
    catch (e) { window.alert(e.message); }
    finally { simpanBloom = false; resetBloom.disabled = false; validasiBloom(); }
  });
  bloomApply.addEventListener('click', async () => {
    if (simpanBloom || !validasiBloom()) return;
    const rows = bacaBloom();
    simpanBloom = true; resetBloom.disabled = true; bloomApply.disabled = true;
    try {
      bloom = await mintaBlueprint(kuotaDisetujui, rows); khusus = true;
      bootstrap.Modal.getOrCreateInstance(bloomModal).hide();
    } catch (e) { window.alert(e.message); }
    finally { simpanBloom = false; resetBloom.disabled = false; validasiBloom(); statusBloom(); }
  });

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

  const draftKey = 'probisa-ekstraksi:' + location.pathname;
  let jobDiterima = false;

  function tampilkanOverlay(aktif) {
    overlay.classList.toggle('d-none', !aktif);
    form.toggleAttribute('inert', aktif);
    find('[data-informasi]').classList.toggle('d-none', aktif);
  }

  let progresEkstraksi = {};

  function formatDurasi(detik) {
    const nilai = Math.max(0, Math.floor(detik));
    return [Math.floor(nilai / 60), nilai % 60].map(n => String(n).padStart(2, '0')).join(':');
  }

  function perbaruiWaktu() {
    const sekarang = Date.now() / 1000;
    const { started_at, finished_at, retry_at, status } = progresEkstraksi;
    find('[data-ekstraksi-durasi]').textContent = started_at
      ? 'Durasi ' + formatDurasi((finished_at || sekarang) - started_at) : '';
    if (status === 'paused' && retry_at) {
      find('[data-ekstraksi-detail]').textContent = 'Percobaan berikutnya: ' +
        (retry_at > sekarang ? formatDurasi(Math.ceil(retry_at - sekarang)) : 'Menunggu scheduler');
    }
  }

  setInterval(perbaruiWaktu, 1000);

  function aturProgres(persen, pesan, status = 'uploading', metadata = {}) {
    progresEkstraksi = { ...progresEkstraksi, ...metadata, status };
    const progress = find('[data-ekstraksi-progres]');
    const selesai = status === 'completed';
    const jeda = status === 'paused';
    const gagal = ['failed', 'attention', 'connection'].includes(status);
    overlay.dataset.state = status;
    if (selesai) progress.setAttribute('aria-valuenow', '100');
    else progress.removeAttribute('aria-valuenow');
    find('[data-ekstraksi-persen]').textContent = selesai ? '100%' : jeda ? 'Jeda sementara' : gagal ? 'Perlu perhatian' : 'Memproses';
    find('[data-fase]').textContent = pesan;
    find('[data-ekstraksi-file]').textContent = draft?.nama_file || inputFile.files[0]?.name || 'Dokumen PDF';
    find('[data-ekstraksi-pertemuan]').textContent = 'Pertemuan ' + (draft?.nomor || form.elements.nomor_pertemuan.value) + ' · ' + (draft?.judul || form.elements.judul_pertemuan.value);
    const aktif = ({ uploading: 0, queued: 1, processing: 2, paused: 2, attention: 2, completed: 4 })[status];
    if (aktif !== undefined) {
      root.querySelectorAll('[data-ekstraksi-step]').forEach((item, i) => {
        const keadaan = i < aktif ? 'done' : i === aktif ? (jeda || gagal ? 'paused' : 'active') : 'waiting';
        item.dataset.state = keadaan;
        item.querySelector('i').className = 'ti ti-' + (keadaan === 'done' ? 'check' : keadaan === 'active' ? 'loader' : keadaan === 'paused' ? 'clock' : 'circle');
        item.querySelector('.ekstraksi-step-status').textContent = ({ done: 'Selesai', active: 'Memproses', paused: 'Dijeda', waiting: 'Menunggu' })[keadaan];
      });
    }
    find('[data-ekstraksi-detail]').textContent = selesai ? `${draft.topik.length} topik teridentifikasi. Hasil ekstraksi tersimpan.` : jeda ? 'Menunggu pemulihan layanan API.' : gagal ? pesan : 'Persentase internal NLP belum tersedia.';
    find('[data-ekstraksi-info] span').textContent = selesai ? 'Materi siap dikonfigurasi.' : gagal ? 'Periksa kondisi layanan atau hubungi pengelola sistem.' : 'Anda dapat meninggalkan halaman ini setelah dokumen diterima.';
    find('[data-ekstraksi-selesai]').classList.toggle('d-none', !selesai);
    perbaruiWaktu();
  }

  async function pantauEkstraksi() {
    while (true) {
      const data = new FormData();
      data.append('token', draft.token);
      const hasil = await kirim(root.dataset.pantau, data);
      jobDiterima = true;
      if (hasil.status === 'completed') {
        draft.topik = hasil.topik;
        aturProgres(100, 'Dokumen berhasil dianalisis.', 'completed', hasil);
        return;
      }
      const pesan = {
        queued: 'Menunggu worker NLP.',
        processing: 'Sedang mengekstrak materi.',
        paused: 'Menunggu percobaan ulang otomatis.',
        attention: 'Ekstraksi dijeda dan memerlukan perhatian pengelola.',
        failed: 'Ekstraksi gagal.'
      };
      aturProgres(null, pesan[hasil.status] || 'Memeriksa status.', hasil.status, hasil);
      if (['failed', 'attention'].includes(hasil.status)) throw new Error(pesan[hasil.status]);
      await new Promise(resolve => setTimeout(resolve, 10000));
    }
  }

  find('[data-ekstraksi-lanjut]').addEventListener('click', () => {
    if (!draft?.topik) return;
    tampilkanOverlay(false);
    tampilkanHasil();
  });

  function tandaiDraf() {
    kotor = true;
    if (!guard) {
      history.pushState({ materiNlp: true }, '', location.href);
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
      nomor.classList.remove('bg-primary', 'text-white', 'bg-light', 'text-dark');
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
      bloom = []; statusBloom();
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
    kuotaDisetujui = Number(draft.topik[0].kuota);
    bloom = draft.topik.map(t => t.blueprint);
    minimum.value = String(kuotaDisetujui);
    minimum.disabled = false;
    perbaruiKuota();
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
        tampilkanError('Lepas satu berkas PDF saja.');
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

    if (!/\.pdf$/i.test(file.name)) {
      inputFile.value = '';
      tampilkanError('Format berkas harus PDF.');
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
    aturProgres(null, 'Mengunggah berkas…');
    tampilkanOverlay(true);
    let pesan = '';
    try {
      draft = await kirim(root.dataset.ekstraksi, new FormData(form));
      sessionStorage.setItem(draftKey, JSON.stringify(draft));
      jobDiterima = true;
      await pantauEkstraksi();
    } catch (e) {
      pesan = e.message;
    } finally {
      ekstraksi = false;
      tampilkanOverlay(Boolean(draft));
    }

    if (!draft?.topik) {
      if (draft && !['failed', 'attention'].includes(progresEkstraksi.status)) aturProgres(null, pesan, 'connection');
      tampilkanError(pesan);
    }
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
    tombolBank.disabled = !kuotaDisetujui || !!kuotaUsulan || kirimBank || simpanBloom;
    statusBloom();
  }

  minimum.addEventListener('change', async () => {
    const k = draft?.topik.length;
    if (!k || !minimum.value || kirimBank) return;

    const dipilih = Number(minimum.value);
    const total = dipilih * k;
    if (total >= jumlahMinimum) {
      if (!await ubahKuota(dipilih)) minimum.value = kuotaDisetujui || '';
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

  terapkanKuota.addEventListener('click', async () => {
    if (!kuotaUsulan) return;

    await ubahKuota(kuotaUsulan);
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
    statusBloom();
    kkm.disabled = true;
    kkmAngka.disabled = true;
    for (const sakelar of sakelarLatihan) sakelar.disabled = true;
    const data = new FormData();
    data.append('token', draft.token);
    data.append('minimum_per_topik', String(kuotaDisetujui));
    bloom.forEach((row, i) => levels.forEach(level => data.append(`bloom[${i}][${level}]`, String(row[level]))));
    data.append('kkm', kkm.value);
    data.append('tampilkan_tinjauan_jawaban', sakelarLatihan[0].checked ? '1' : '0');

    try {
      const hasil = await kirim(root.dataset.mulai, data);
      sessionStorage.removeItem(draftKey);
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

    if (jobDiterima && !draft?.topik) return;
    event.preventDefault();
    if (!ekstraksi && !kirimBank) konfirmasi(() => location.replace(link.href));
  });

  window.addEventListener('popstate', () => {
    if (!kotor || !guard || history.state?.materiNlp) return;
    if (jobDiterima && !draft?.topik) { history.back(); return; }

    history.pushState({ materiNlp: true }, '', location.href);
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

  async function pulihkanDraft() {
    const tersimpan = sessionStorage.getItem(draftKey);
    if (!tersimpan) return;
    try {
      draft = JSON.parse(tersimpan);
      form.elements.nomor_pertemuan.value = String(draft.nomor);
      form.elements.nomor_pertemuan.dispatchEvent(new Event('change', { bubbles: true }));
      form.elements.judul_pertemuan.value = draft.judul;
      ekstraksi = true;
      jobDiterima = true;
      tandaiDraf();
      tampilkanOverlay(true);
      aturProgres(null, 'Memeriksa job tersimpan…');
      await pantauEkstraksi();
      ekstraksi = false;
      tampilkanOverlay(true);
    } catch (e) {
      ekstraksi = false;
      tampilkanOverlay(Boolean(draft));
      if (draft && !['failed', 'attention'].includes(progresEkstraksi.status)) aturProgres(null, e.message, 'connection');
      tampilkanError(e.message);
    }
  }

  pulihkanDraft();

  window.addEventListener('beforeunload', (event) => {
    if (!kotor || !ekstraksi || jobDiterima) return;

    event.preventDefault();
    event.returnValue = '';
  });
})();
