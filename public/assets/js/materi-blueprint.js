(() => {
  const root = document.querySelector('[data-blueprint]');
  if (!root) return;
  const find = s => root.querySelector(s);
  const rows = [...root.querySelectorAll('[data-bloom-row]')];
  const minimum = find('#minimum-bloom');
  const modal = find('#modal-bloom');
  const apply = find('[data-bloom-apply]');
  const inputs = row => [...row.querySelectorAll('[data-bloom-input]')];
  const saved = row => [...row.querySelectorAll('[data-bloom-saved]')];
  const quota = () => Math.max(Number(minimum.value), Math.ceil(20 / rows.length));
  const defaults = () => [1, quota() === 8 ? 2 : 1, quota() >= 7 ? 2 : 1, 1, 1, 1];
  const custom = () => rows.some(row => saved(row).some((el, i) => Number(el.value) !== defaults()[i]));
  const nlp = root.dataset.nlpUrl;
  const caps = row => JSON.parse(row.dataset.capacity || '{}');
  let busy = false;
  let choosing = false;
  const dialog = document.createElement('div');
  dialog.className = 'modal fade';
  dialog.tabIndex = -1;
  dialog.setAttribute('aria-labelledby', 'judul-konfirmasi-blueprint');
  dialog.innerHTML = `
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div class="d-flex align-items-center gap-3">
            <span data-dialog-icon class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:48px;height:48px" aria-hidden="true"></span>
            <h2 class="modal-title fs-5" id="judul-konfirmasi-blueprint"></h2>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body"><p class="mb-0" data-message></p></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal" data-cancel>Batal</button>
          <button type="button" class="btn btn-primary" data-accept>Lanjutkan</button>
        </div>
      </div>
    </div>`;
  document.body.append(dialog);

  function ask(title, message, label, notice = false) {
    return new Promise(resolve => {
      const instance = bootstrap.Modal.getOrCreateInstance(dialog);
      const accept = dialog.querySelector('[data-accept]');
      let accepted = false;
      dialog.querySelector('h2').textContent = title;
      const icon = dialog.querySelector('[data-dialog-icon]');
      const warning = /minimum|belum mencukupi|gagal|kesalahan/i.test(title) || notice;
      icon.style.backgroundColor = warning ? '#fff4df' : '#edf2ff';
      icon.style.color = warning ? '#d97706' : '#4065d3';
      const paths = warning
        ? '<path d="M10.3 3.9 2.5 18a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>'
        : '<path d="M20 7v5h-5M4 17v-5h5"/><path d="M6 7a8 8 0 0 1 13-1l1 6M4 12l1 6a8 8 0 0 0 13-1"/>';
      icon.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${paths}</svg>`;
      dialog.querySelector('[data-message]').textContent = message;
      dialog.querySelector('[data-cancel]').classList.toggle('d-none', notice);
      accept.textContent = label;
      accept.onclick = () => {
        accepted = true;
        instance.hide();
      };
      dialog.addEventListener('hidden.bs.modal', () => {
        accept.onclick = null;
        resolve(accepted);
      }, { once: true });
      instance.show();
    });
  }

  const feedback = document.createElement('div');
  feedback.className = 'small text-primary mt-2 d-none';
  feedback.setAttribute('role', 'status');
  minimum.insertAdjacentElement('afterend', feedback);

  function loading(active) {
    feedback.textContent = 'Sedang menyusun rekomendasi Bloom…';
    feedback.classList.toggle('d-none', !active);
    minimum.disabled = active;
  }
  async function recommend() {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 30000);
    try {
      const response = await fetch(nlp, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': root.closest('form').querySelector('[name="_token"]').value
        },
        body: JSON.stringify({ jumlah: quota() }),
        signal: controller.signal
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.errors?.bloom?.[0] || data.message || 'Rekomendasi gagal.');
      if (!rows.every(row => saved(row).every((el, i) => Number.isInteger(data.rows?.[row.dataset.id]?.['C' + (i + 1)])))) {
        throw new Error('Rekomendasi Bloom tidak lengkap.');
      }
      return data.rows;
    } catch (error) {
      if (error.name === 'AbortError') throw new Error('Waktu permintaan habis. Silakan coba kembali.');
      throw error;
    } finally {
      clearTimeout(timeout);
    }
  }
  function fill(row, fields, result) { fields(row).forEach((el,i)=>el.value=result[row.dataset.id]['C'+(i+1)]); }
  let previous = minimum.value;
  function summary() {
    find('[data-bloom-summary]').textContent = `${rows.length} topik × ${quota()} soal = ${rows.length * quota()} soal.`;
    find('[data-bloom-status]').textContent = nlp ? 'Blueprint berbasis kapasitas NLP' : custom() ? 'Distribusi khusus' : 'Distribusi default C1–C6';
  }
  function validate() {
    let valid = true, pg = 0, essay = 0;
    rows.forEach(row => {
      const values = inputs(row).map(el => Number(el.value));
      const total = values.reduce((a,b) => a+b, 0);
      const ok = total === quota() && values.every((n,i) => Number.isInteger(n) && n >= (nlp ? Math.min(1,caps(row)['C'+(i+1)]) : 1) && n <= (nlp ? caps(row)['C'+(i+1)] : 8)) && (!nlp || values[4]+values[5]===2);
      const cell = row.querySelector('[data-bloom-total]');
      cell.textContent = `${total}/${quota()}`;
      cell.className = `text-nowrap ${ok ? 'text-success' : 'text-danger'}`;
      valid = valid && ok;
      pg += values.slice(0,4).reduce((a,b) => a+b, 0);
      essay += values[4]+values[5];
    });
    find('[data-bloom-count]').textContent = `${pg} pilihan ganda · ${essay} uraian`;
    apply.disabled = !valid || busy;
  }
  const resetError = document.createElement('p');
  resetError.className = 'small text-danger mb-0';
  resetError.setAttribute('data-bloom-error', '');
  resetError.setAttribute('role', 'alert');
  find('[data-bloom-count]').after(resetError);
  async function reset() {
    resetError.textContent = '';
    if (nlp) {
      if (busy) return;
      busy=true; validate();
      try { const result=await recommend(); rows.forEach(row=>fill(row,inputs,result)); }
      catch(e) { modal.querySelector('[data-bloom-error]').textContent = e.message; }
      finally { busy=false; validate(); }
      return;
    }
    rows.forEach(row => inputs(row).forEach((el,i) => el.value = defaults()[i])); validate(); }
  minimum.addEventListener('change', async () => {
    if (busy || choosing) {
      minimum.value = previous;
      return;
    }
    let next = Number(minimum.value);
    minimum.value = previous;
    const oldQuota = quota();
    const wasCustom = custom();
    choosing = true;
    minimum.disabled = true;
    try {
      if (next * rows.length < 20) {
        const required = Math.ceil(20 / rows.length);
        if (!Number.isFinite(required) || required > 8) {
          await ask('Jumlah soal belum mencukupi', 'Latihan memerlukan minimal 20 soal.', 'Mengerti', true);
          return;
        }
        const accepted = await ask(
          'Minimum jumlah soal latihan',
          `${rows.length} topik × ${next} soal hanya menghasilkan ${rows.length * next} soal. Latihan memerlukan minimal 20 soal. Gunakan ${required} soal per topik agar totalnya menjadi ${required * rows.length} soal.`,
          `Gunakan ${required} soal per topik`
        );
        if (!accepted) return;
        next = required;
      }
      if (next !== oldQuota && (nlp || wasCustom)) {
        const accepted = await ask('Susun ulang distribusi Bloom?', 'Perubahan kuota akan menyusun ulang distribusi Taksonomi Bloom. Distribusi sebelumnya akan diganti.', 'Susun ulang');
        if (!accepted) return;
      }
      minimum.value = String(next);
      if (next !== oldQuota) {
        busy = true;
        loading(true);
        if (nlp) {
          const result = await recommend();
          rows.forEach(row => fill(row, saved, result));
        } else {
          rows.forEach(row => saved(row).forEach((el, i) => el.value = defaults()[i]));
        }
      }
      previous = minimum.value;
      summary();
    } catch (error) {
      minimum.value = previous;
      loading(false);
      await ask('Rekomendasi Bloom gagal', error.message, 'Mengerti', true);
    } finally {
      minimum.value = previous;
      busy = false;
      choosing = false;
      loading(false);
      summary();
    }
  });
  modal.addEventListener('show.bs.modal', event => { if (busy || choosing) { event.preventDefault(); return; } resetError.textContent = ''; rows.forEach(row => inputs(row).forEach((el,i) => el.value = saved(row)[i].value)); validate(); });
  modal.addEventListener('input', validate);
  find('[data-bloom-reset]').addEventListener('click', reset);
  apply.addEventListener('click', () => {
    validate(); if (apply.disabled) return;
    rows.forEach(row => saved(row).forEach((el,i) => el.value = inputs(row)[i].value));
    summary(); bootstrap.Modal.getOrCreateInstance(modal).hide();
  });
  root.closest('form').addEventListener('submit', e=>{if(busy || choosing)e.preventDefault();});
  summary();
})();
