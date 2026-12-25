(() => {
  const root = document.querySelector('[data-bank-nlp]');
  if (!root) return;
  const status = root.querySelector('[data-nlp-status]');
  const buttons = [...root.querySelectorAll('[data-nlp-action]')];
  let busy = false, timer;
  async function run(aksi, faktor = 1) {
    if (busy) return;
    clearTimeout(timer);
    busy = true;
    buttons.forEach(b => b.disabled = true);
    try {
      const response = await fetch(root.dataset.bankNlp, {method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf}, body: JSON.stringify({aksi, faktor})});
      const r = await response.json();
      if (!response.ok) throw new Error(r.message || 'Operasi gagal.');
      if (r.url) { location.replace(r.url); return; }
      const active = ['baru', 'queued', 'processing', 'paused'].includes(r.status);
      const labels = {idle: 'Tidak ada job aktif', queued: 'Dalam antrean', processing: 'Sedang membentuk soal', paused: 'Job dijeda', completed: 'Job selesai', failed: 'Job gagal'};
      status.textContent = `${labels[r.status] || r.status}. Kekurangan minimum: ${r.kurang}; cadangan: ${r.cadangan}.`;
      buttons.forEach(b => {
        const a = b.dataset.nlpAction;
        b.disabled = a === 'ajukan' ? active || (b.dataset.faktor === '2' ? !r.cadangan : !r.kurang) : a === 'lanjut' ? r.status !== 'paused' : a === 'terbit' ? active || r.kurang !== 0 : false;
      });
      if (active && r.status !== 'paused') timer = setTimeout(() => run('pantau'), 10000);
    } catch (e) {
      status.textContent = e.message;
      buttons.find(b => b.dataset.nlpAction === 'pantau').disabled = false;
    } finally { busy = false; }
  }
  buttons.forEach(b => b.addEventListener('click', () => {
    if (b.dataset.nlpAction === 'terbit' && !confirm('Publikasikan materi dan latihan ini?')) return;
    run(b.dataset.nlpAction, Number(b.dataset.faktor || 1));
  }));
  run('pantau');
})();
