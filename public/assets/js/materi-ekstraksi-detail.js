(() => {
    const root = document.querySelector('[data-extraction-detail]');
    if (!root) return;

    const message = root.querySelector('[data-extraction-message]');
    const label = root.querySelector('[data-extraction-label]');
    const bar = root.querySelector('[data-extraction-bar]');
    const action = root.querySelector('[data-extraction-action]');
    let busy = false;
    let nextAction = null;

    function render(status, text, button = null, callback = null) {
        const active = ['queued', 'processing'].includes(status);
        const color = status === 'completed' ? 'success' : status === 'failed' ? 'danger' : active ? 'primary' : 'warning';
        bar.className = `progress-bar w-100 bg-${color}`;
        if (active) bar.classList.add('progress-bar-striped', 'progress-bar-animated');
        label.className = `fw-bold text-${color}`;
        label.textContent = { queued: 'Menunggu', processing: 'Memproses', paused: 'Terjeda', failed: 'Gagal', completed: '100%', unknown: 'Belum diketahui' }[status];
        message.textContent = text;
        if (status === 'completed') bar.parentElement.setAttribute('aria-valuenow', '100');
        action.classList.toggle('d-none', !button);
        action.textContent = button || '';
        nextAction = callback;
    }

    async function poll(resume = false) {
        if (busy) return;
        busy = true;
        action.disabled = true;
        try {
            const data = new FormData();
            data.append('token', root.dataset.token);
            if (resume) data.append('lanjut', '1');
            const response = await fetch(root.dataset.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
                body: data,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Status belum dapat diperiksa.');
            root.dataset.job = '1';
            switch (result.status) {
                case 'completed':
                    render('completed', 'Ekstraksi selesai. Membuka pengaturan latihan…');
                    window.setTimeout(() => location.reload(), 800);
                    break;
                case 'failed':
                    render('failed', 'Job gagal. Periksa log worker sebelum mengajukan ulang.');
                    break;
                case 'paused':
                    render('paused', 'Job dijeda. Lanjutkan hanya jika layanan NLP siap.', 'Lanjutkan job', () => poll(true));
                    break;
                case 'queued':
                case 'processing':
                    render(result.status, result.status === 'queued' ? 'Menunggu worker NLP…' : 'NLP sedang memproses materi…');
                    window.setTimeout(poll, 10000);
                    break;
                default:
                    throw new Error('Status job tidak dikenali.');
            }
        } catch (error) {
            render('unknown', error.message, 'Periksa kembali', () => poll());
        } finally {
            busy = false;
            action.disabled = false;
        }
    }

    action.addEventListener('click', () => nextAction?.());
    if (root.dataset.job === '1') {
        poll();
    } else {
        render('unknown', 'Referensi job belum tersimpan. Periksa atau ajukan request yang sama.', 'Periksa job', () => poll());
    }
})();
