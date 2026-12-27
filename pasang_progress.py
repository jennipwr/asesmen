from pathlib import Path
import re, shutil, datetime
root = Path.cwd()
backup = root / ('backup-progress-' + datetime.datetime.now().strftime('%Y%m%d-%H%M%S'))
changes = {}
def load(name):
    return (root / name).read_text(encoding='utf-8')
def replace(s, old, new):
    if s.count(old) != 1:
        raise RuntimeError('Anchor tidak cocok: ' + old[:90])
    return s.replace(old, new, 1)
for name in ['app/Services/EkstraksiNlp.php', 'app/Console/Commands/ImporEkstraksiNlp.php']:
    s = load(name)
    changes[name] = replace(s, 'finally { fclose($file); }', 'finally {\n            if (is_resource($file)) {\n                fclose($file);\n            }\n        }')
name = 'resources/views/materi/create.blade.php'
s = load(name)
start = s.index('    <div\n        class="position-fixed top-0 start-0 w-100 h-100 d-none')
end = s.index('    <div\n        class="modal fade"', start)
s = s[:start] + s[end:]
card = """    <section class="card mb-4 d-none extraction-inline" data-overlay aria-labelledby="ekstraksi-judul">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></div>
                <div class="flex-grow-1">
                    <h2 class="h5 mb-1" id="ekstraksi-judul">Sedang mengekstrak materi</h2>
                    <div class="text-muted small" data-fase aria-live="polite">Mengunggah berkas…</div>
                </div>
                <strong class="text-primary" data-ekstraksi-persen>0%</strong>
            </div>
            <div class="progress" style="height: 12px" role="progressbar" aria-label="Progres ekstraksi" data-ekstraksi-progres>
                <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%"></div>
            </div>
            <p class="small text-muted mt-3 mb-0">Setelah job diterima, kamu dapat membuka halaman lain dan kembali ke halaman ini untuk memantau hasil.</p>
        </div>
    </section>

"""
s = replace(s, '    </ol>\n', '    </ol>\n\n' + card)
s = re.sub(r'(materi-nlp\.js\x27\) \}\}\?v=)\d+', r'\g<1>12', s)
changes[name] = s
name = 'public/assets/js/materi-nlp.js'
s = load(name)
a = s.index('  function tampilkanOverlay(aktif)'); b = s.index('  function tandaiDraf()', a)
s = s[:a] + """  const draftKey = 'probisa-ekstraksi:' + location.pathname;
  let jobDiterima = false;

  function tampilkanOverlay(aktif) {
    overlay.classList.toggle('d-none', !aktif);
    form.toggleAttribute('inert', aktif);
  }

  function aturProgres(persen, pesan) {
    const progress = find('[data-ekstraksi-progres]');
    const diketahui = Number.isFinite(persen);
    if (diketahui) progress.setAttribute('aria-valuenow', persen);
    else progress.removeAttribute('aria-valuenow');
    progress.firstElementChild.style.width = diketahui ? persen + '%' : '100%';
    find('[data-ekstraksi-persen]').textContent = diketahui ? persen + '%' : 'Memproses';
    find('[data-fase]').textContent = pesan;
  }

  async function pantauEkstraksi() {
    let lanjut = false;
    while (true) {
      const data = new FormData();
      data.append('token', draft.token);
      if (lanjut) data.append('lanjut', '1');
      const hasil = await kirim(root.dataset.pantau, data);
      jobDiterima = true;
      lanjut = false;
      if (hasil.status === 'completed') {
        draft.topik = hasil.topik;
        aturProgres(100, 'Ekstraksi selesai');
        return;
      }
      if (hasil.status === 'failed') throw new Error('Job NLP gagal. Periksa log worker.');
      if (hasil.status === 'paused') {
        if (!window.confirm('NLP dijeda. Lanjutkan job yang sama?')) throw new Error('Job dijeda. Muat ulang halaman untuk melanjutkan.');
        lanjut = true;
      }
      aturProgres(null, hasil.status === 'queued' ? 'Menunggu worker NLP…' : 'NLP sedang memproses materi…');
      await new Promise(resolve => setTimeout(resolve, 10000));
    }
  }

""" + s[b:]
s = replace(s, "      nomor.classList.toggle('bg-primary', saatIni);", "      nomor.classList.remove('bg-primary', 'text-white', 'bg-light', 'text-dark');")
for line in ["      nomor.classList.toggle('text-white', saatIni);\n", "      nomor.classList.toggle('bg-light', !saatIni);\n", "      nomor.classList.toggle('text-dark', !saatIni);\n"]: s=replace(s,line,'')
s = replace(s, "    aturProgres(0, 'Mengunggah berkas…');", "    aturProgres(null, 'Mengunggah berkas…');")
s = replace(s, "      await pantauEkstraksi();", "      sessionStorage.setItem(draftKey, JSON.stringify(draft));\n      await pantauEkstraksi();")
s = replace(s, "    else { draft = null; tampilkanError(pesan); }", "    else { draft = null; tampilkanError(pesan); }")
s = replace(s, "      kotor = false;\n      location.replace(hasil.url);", "      sessionStorage.removeItem(draftKey);\n      kotor = false;\n      location.replace(hasil.url);")
s = replace(s, "    event.preventDefault();\n    if (!ekstraksi && !kirimBank)", "    if (ekstraksi && jobDiterima) return;\n    event.preventDefault();\n    if (!ekstraksi && !kirimBank)")
s = replace(s, "    if (!kotor || !guard || history.state?.materiNlp) return;", "    if (!kotor || !guard || history.state?.materiNlp) return;\n    if (ekstraksi && jobDiterima) { history.back(); return; }")
s = replace(s, "    if (!kotor || !ekstraksi) return;", "    if (!kotor || !ekstraksi || jobDiterima) return;")
s = replace(s, "  window.addEventListener('beforeunload'", """  async function pulihkanDraft() {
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
      tampilkanOverlay(false);
      tampilkanHasil();
    } catch (e) {
      ekstraksi = false;
      tampilkanOverlay(false);
      draft = null;
      tampilkanError(e.message);
    }
  }

  pulihkanDraft();

  window.addEventListener('beforeunload'""")
changes[name] = s
for name, content in changes.items():
    target = backup / name
    target.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(root / name, target)
for name, content in changes.items():
    (root / name).write_text(content, encoding='utf-8')
print('Patch terpasang. Backup:', backup)
