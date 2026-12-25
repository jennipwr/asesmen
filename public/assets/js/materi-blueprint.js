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
  async function recommend() {
    const response = await fetch(nlp, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':root.closest('form').querySelector('[name="_token"]').value}, body:JSON.stringify({jumlah:quota()})});
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || 'Rekomendasi gagal.');
    return data.rows;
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
  async function reset() {
    if (nlp) {
      if (busy) return;
      busy=true; validate();
      try { const result=await recommend(); rows.forEach(row=>fill(row,inputs,result)); }
      catch(e) { alert(e.message); }
      finally { busy=false; validate(); }
      return;
    }
    rows.forEach(row => inputs(row).forEach((el,i) => el.value = defaults()[i])); validate(); }
  minimum.addEventListener('change', async () => {
    if (nlp) {
      if (busy) { minimum.value=previous; return; }
      if (!confirm('Ubah kuota dan susun rekomendasi Bloom baru?')) { minimum.value=previous; return; }
      busy=true; minimum.disabled=true;
      try { const result=await recommend(); rows.forEach(row=>fill(row,saved,result)); previous=minimum.value; summary(); }
      catch(e) { minimum.value=previous; alert(e.message); }
      finally { busy=false; minimum.disabled=false; }
      return;
    }
    const next = minimum.value;
    minimum.value = previous;
    const wasCustom = custom();
    minimum.value = next;
    if (wasCustom && !window.confirm('Reset distribusi khusus ke default?')) { minimum.value = previous; return; }
    previous = next;
    rows.forEach(row => saved(row).forEach((el,i) => el.value = defaults()[i]));
    summary();
  });
  modal.addEventListener('show.bs.modal', () => { rows.forEach(row => inputs(row).forEach((el,i) => el.value = saved(row)[i].value)); validate(); });
  modal.addEventListener('input', validate);
  find('[data-bloom-reset]').addEventListener('click', reset);
  apply.addEventListener('click', () => {
    validate(); if (apply.disabled) return;
    rows.forEach(row => saved(row).forEach((el,i) => el.value = inputs(row)[i].value));
    summary(); bootstrap.Modal.getOrCreateInstance(modal).hide();
  });
  root.closest('form').addEventListener('submit', e=>{if(busy)e.preventDefault();});
  summary();
})();
