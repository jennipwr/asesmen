(() => {
    const root = document.querySelector('[data-bank-nlp]');
    if (!root) return;

    const find = (selector) => root.querySelector(selector);
    const generate = find('[data-nlp-action="ajukan"]');
    const publish = find('[data-nlp-action="terbit"]');
    const publishModal = find('#publikasiMateriModal');
    const publishConfirm = find('[data-publish-confirm]');
    const bar = find('[data-bank-bar]');
    const error = find('[data-bank-error]');
    const progress = find('[data-bank-progress]');
    const requestError = find('[data-bank-request-error]');
    let busy = false;
    let timer;
    let lastState = null;
    let nextAction = 'ajukan';

    function render(result) {
        const data = result.ringkasan;
        const waiting = result.status === 'menunggu_tambahan';
        const active = ['baru', 'queued', 'processing', 'paused', 'menunggu_tambahan'].includes(result.status);
        const additional = Number(result.tambahan_ke || 0) > 0;
        progress.hidden = result.status === 'idle';
        find('[data-bank-note]').hidden = !active;
        const paused = result.status === 'paused';
        const automatic = paused && result.retry?.automatic;
        const percent = data.target ? Math.floor(100 * data.terpenuhi / data.target) : 0;
        const shownPercent = active ? Math.min(99, percent) : percent;
        const ready = !active && result.kurang === 0;
        const complete = !active && result.cadangan === 0;
        const labels = {
            idle: 'Bank soal belum dibentuk',
            baru: 'Menyiapkan pekerjaan',
            queued: additional ? 'Pembentukan tambahan dalam antrean' : 'Pembentukan dalam antrean',
            processing: additional ? 'Sedang membentuk soal tambahan' : 'Sedang membentuk bank soal',
            menunggu_tambahan: 'Menunggu pembentukan soal tambahan',
            paused: automatic ? 'Menunggu pemulihan API' : 'Pembentukan memerlukan perhatian',
            completed: complete ? 'Pembentukan bank soal selesai' : 'Pembentukan selesai sebagian',
            failed: 'Pembentukan bank soal gagal',
        };
        find('[data-nlp-status]').textContent = labels[result.status] || 'Status bank soal';
        find('[data-bank-count]').textContent = `${data.terpenuhi} dari ${data.target} kuota target terpenuhi`;
        find('[data-bank-percent]').textContent = `${shownPercent}%`;
        find('[data-bank-percent]').classList.toggle('text-success', complete && percent === 100);
        bar.style.width = `${shownPercent}%`;
        bar.classList.toggle('bg-success', complete && percent === 100);
        bar.classList.toggle('progress-bar-striped', active && !paused && !waiting);
        bar.classList.toggle('progress-bar-animated', active && !paused && !waiting);
        find('[data-bank-track]').setAttribute('aria-valuenow', shownPercent);
        find('[data-bank-available]').textContent = data.tersimpan + data.sementara;
        find('[data-bank-minimum]').textContent = data.minimum;
        find('[data-bank-reserve]').textContent = data.target;
        const provisional = find('[data-bank-provisional]');
        provisional.hidden = result.status === 'idle' && data.totalTersimpan === 0;
        find('[data-bank-stored]').textContent = data.totalTersimpan;
        find('[data-bank-pending]').textContent = data.nlpTersimpan + data.sementara;
        const note = find('[data-bank-import-note]');
        note.textContent = data.sementara > 0
            ? `${data.sementara} soal dalam kuota lolos validasi dan menunggu impor.`
            : result.status === 'completed' || waiting
                ? `${data.nlpTersimpan} soal hasil NLP tersimpan di bank soal.`
                : 'Jumlah soal NLP tersimpan dan hasil sementara dalam kuota.';
        for (const row of root.querySelectorAll('[data-bank-topic]')) {
            const topic = data.rows[row.dataset.bankTopic];
            if (!topic) continue;
            const cell = row.querySelector('[data-topic-available]');
            cell.textContent = `${topic.tersimpan + topic.sementara} soal`;
            cell.classList.toggle('text-success', !active && topic.tersimpan >= topic.minimum);
        }
        nextAction = paused ? 'lanjut' : 'ajukan';
        const buttonLabel = waiting ? 'Soal tambahan dijadwalkan…'
            : automatic ? 'Dilanjutkan otomatis…'
                : paused ? 'Lanjutkan pembentukan'
                    : active ? 'Sedang membentuk bank soal…'
                        : result.cadangan === 0 ? 'Bank soal lengkap'
                            : `Bentuk bank soal · ${result.cadangan} soal`;
        const generateDisabled = (active && (!paused || automatic)) || (!active && result.cadangan === 0);
        if (generate.textContent !== buttonLabel) {
            generate.textContent = buttonLabel;
        }
        generate.disabled = generateDisabled;
        publish.disabled = !ready;
        publishConfirm.disabled = !ready;
        find('[data-publish-stored]').textContent = data.totalTersimpan;
        find('[data-publish-ready]').hidden = !ready;
        lastState = { generateDisabled, publishDisabled: !ready };
        const partial = result.status === 'completed' && !complete;
        if (waiting) {
            const retry = result.tambahan_otomatis;
            const time = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit',
            }).format(new Date(retry.next_at));

            error.hidden = false;
            error.textContent = `${result.cadangan} soal masih dibutuhkan. Soal yang sudah terbentuk telah disimpan. `
                + `Pembentukan tambahan ${retry.tambahan_ke}/${retry.maksimal} `
                + (retry.due ? 'menunggu scheduler. ' : `dijadwalkan sekitar ${time} WIB. `)
                + 'Anda boleh meninggalkan halaman ini.';
        } else if (partial) {
            error.hidden = false;
            error.textContent = `Target belum lengkap: masih kurang ${result.cadangan} soal. `
                + 'Pembentukan otomatis telah berakhir. Anda dapat membentuk soal tambahan secara manual.';
        } else if (paused || result.status === 'failed') {
            error.hidden = false;
            if (automatic) {
                const next = new Date(result.retry.next_at);
                const time = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit',
                }).format(next);
                error.textContent = 'API dijeda sementara. Progres tetap tersimpan. '
                    + (result.retry.due ? 'Menunggu scheduler menjalankan percobaan ulang. ' : `Percobaan berikutnya sekitar ${time} WIB. `)
                    + 'Anda boleh meninggalkan halaman ini.';
            } else {
                error.textContent = result.error?.message || 'Pekerjaan belum selesai. Periksa layanan NLP sebelum mencoba kembali.';
            }
        }
    }

    async function run(action) {
        if (busy) return;
        clearTimeout(timer);
        busy = true;
        if (action !== 'pantau') {
            generate.disabled = true;
            publish.disabled = true;
            error.hidden = true;
            requestError.hidden = true;
        }
        if (action === 'ajukan') progress.hidden = false;
        try {
            const response = await fetch(root.dataset.bankNlp, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': root.dataset.csrf,
                },
                body: JSON.stringify({ aksi: action, faktor: 2 }),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Operasi gagal.');
            if (result.url) {
                location.replace(result.url);
                return;
            }
            render(result);
            requestError.hidden = true;
            if (!['paused', 'failed', 'menunggu_tambahan'].includes(result.status)
                && !(result.status === 'completed' && result.cadangan > 0)) {
                error.hidden = true;
            }
        } catch (exception) {
            const targetError = progress.hidden ? requestError : error;
            targetError.hidden = false;
            targetError.textContent = exception.message;
        } finally {
            if (lastState) {
                generate.disabled = lastState.generateDisabled;
                publish.disabled = lastState.publishDisabled;
            }
            busy = false;
            timer = setTimeout(() => run('pantau'), 5000);
        }
    }

    generate.addEventListener('click', () => run(nextAction));
    publish.addEventListener('click', () => {
        if (busy || publish.disabled) return;
        bootstrap.Modal.getOrCreateInstance(publishModal).show();
    });
    publishConfirm.addEventListener('click', () => {
        if (busy || publish.disabled || publishConfirm.disabled) return;
        publishConfirm.disabled = true;
        bootstrap.Modal.getOrCreateInstance(publishModal).hide();
        run('terbit');
    });
    run('pantau');
})();
