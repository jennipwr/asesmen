(() => {
    const page = document.getElementById('penilaian-menunggu');

    if (!page) return;

    const live = document.getElementById('pm-live');
    let stopped = false;

    async function poll() {
        if (stopped) return;

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);

        try {
            const response = await fetch(page.dataset.url, {
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
                headers: { Accept: 'text/html' },
            });

            if (!response.ok) throw new Error('Status tidak tersedia');

            if (response.redirected) {
                stopped = true;
                window.location.assign(response.url);
                return;
            }

            const html = new DOMParser().parseFromString(await response.text(), 'text/html');

            // Route yang sama menampilkan hasil akhir ketika status sudah final.
            if (!html.getElementById('penilaian-menunggu')) {
                stopped = true;
                window.location.reload();
                return;
            }

            for (const id of ['pm-status', 'pm-title', 'pm-description', 'pm-percent', 'pm-count', 'pm-time']) {
                const current = document.getElementById(id);
                const next = html.getElementById(id);
                current.textContent = next.textContent;
                current.className = next.className;
            }

            const meter = document.getElementById('pm-meter');
            const nextMeter = html.getElementById('pm-meter');
            meter.max = nextMeter.max;
            meter.value = nextMeter.value;
            live.textContent = 'Diperbarui otomatis';
            live.classList.remove('pm-offline');
        } catch (error) {
            live.textContent = 'Koneksi terganggu · mencoba kembali';
            live.classList.add('pm-offline');
        } finally {
            clearTimeout(timeout);
            if (!stopped) setTimeout(poll, 3000);
        }
    }

    setTimeout(poll, 3000);
})();
