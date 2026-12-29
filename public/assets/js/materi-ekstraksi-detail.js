(() => {
    const root = document.querySelector('[data-extraction-detail]');
    if (!root) return;

    const find = selector => root.querySelector(selector);
    let metadata = {};
    let status = 'queued';

    function formatDurasi(seconds) {
        const value = Math.max(0, Math.floor(seconds));
        return [Math.floor(value / 60), value % 60]
            .map(number => String(number).padStart(2, '0')).join(':');
    }

    function updateTime() {
        const now = Date.now() / 1000;
        if (metadata.started_at) {
            find('[data-ekstraksi-durasi]').textContent = 'Durasi ' +
                formatDurasi((metadata.finished_at || now) - metadata.started_at);
        }
        if (status === 'paused' && metadata.retry_at) {
            find('[data-ekstraksi-detail]').textContent = 'Percobaan berikutnya: ' +
                (metadata.retry_at > now ? formatDurasi(Math.ceil(metadata.retry_at - now)) : 'Menunggu scheduler');
        }
    }

    function render(nextStatus, message, result = {}) {
        status = nextStatus;
        metadata = { ...metadata, ...result };
        root.dataset.state = status;
        const completed = status === 'completed';
        const paused = status === 'paused';
        const error = ['failed', 'attention', 'connection'].includes(status);
        find('[data-fase]').textContent = message;
        find('[data-ekstraksi-persen]').textContent = completed ? '100%' : paused ? 'Jeda sementara' : error ? 'Perlu perhatian' : 'Memproses';
        const progress = find('[data-ekstraksi-progres]');
        if (completed) progress.setAttribute('aria-valuenow', '100');
        else progress.removeAttribute('aria-valuenow');
        const active = { queued: 1, processing: 2, paused: 2, attention: 2, failed: 2, completed: 4 }[status];
        if (active !== undefined) {
            root.querySelectorAll('[data-ekstraksi-step]').forEach((item, index) => {
                const state = index < active ? 'done' : index === active ? (paused || error ? 'paused' : 'active') : 'waiting';
                item.dataset.state = state;
                item.querySelector('i').className = 'ti ti-' + ({ done: 'check', active: 'loader', paused: 'clock', waiting: 'circle' }[state]);
                item.querySelector('.ekstraksi-step-status').textContent = { done: 'Selesai', active: 'Memproses', paused: error ? 'Perlu perhatian' : 'Dijeda', waiting: 'Menunggu' }[state];
            });
        }
        find('[data-ekstraksi-detail]').textContent = completed ? `${result.topik?.length ?? 0} topik teridentifikasi. Hasil ekstraksi tersimpan.` : paused ? 'Menunggu pemulihan layanan API.' : error ? message : 'Persentase internal NLP belum tersedia.';
        find('[data-ekstraksi-info] span').textContent = completed ? 'Materi siap dikonfigurasi.' : error ? 'Periksa kondisi layanan atau hubungi pengelola sistem.' : 'Anda dapat meninggalkan halaman ini. Proses berjalan di latar belakang.';
        find('[data-ekstraksi-selesai]').classList.toggle('d-none', !completed);
        updateTime();
    }

    async function poll() {
        try {
            const data = new FormData();
            data.append('token', root.dataset.token);
            const response = await fetch(root.dataset.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
                body: data,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || 'Status belum dapat diperiksa.');
            const messages = {
                queued: 'Menunggu worker NLP.',
                processing: 'Sedang mengekstrak materi.',
                paused: 'Menunggu percobaan ulang otomatis.',
                attention: 'Ekstraksi memerlukan perhatian pengelola.',
                failed: 'Ekstraksi gagal.',
                completed: 'Dokumen berhasil dianalisis.',
            };
            if (!messages[result.status]) throw new Error('Status job tidak dikenali.');
            render(result.status, messages[result.status], result);
            if (['completed', 'failed', 'attention'].includes(result.status)) return;
        } catch (error) {
            render('connection', error.message);
        }
        window.setTimeout(poll, 10000);
    }

    window.setInterval(updateTime, 1000);
    poll();
})();
