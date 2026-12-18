(() => {
    const quiz = document.querySelector('#quiz-aktif');
    if (!quiz) return;

    const find = (selector) => quiz.querySelector(selector);
    const panels = [...quiz.querySelectorAll('[data-question]')];
    const numbers = [...quiz.querySelectorAll('[data-go]')];
    const prev = find('[data-prev]');
    const next = find('[data-next]');
    const message = find('[data-message]');
    const success = find('[data-report-success]');
    const key = 'latihan-ui:' + quiz.dataset.attempt;
    let current = 0;

    try {
        const saved = JSON.parse(sessionStorage.getItem(key));
        if (Number.isInteger(saved?.current) && panels[saved.current]) current = saved.current;
    } catch {}

    const cancelled = (panel) => panel.hasAttribute('data-cancelled');
    const complete = (panel) => Boolean(panel.querySelector('[data-answer]:checked')
        && panel.querySelector('[data-confidence]:checked'));
    const required = panels.filter((panel) => !cancelled(panel));
    const pad = (value) => String(value).padStart(2, '0');

    function render() {
        panels.forEach((panel, i) => { panel.hidden = i !== current; });
        numbers.forEach((button, i) => {
            const answered = complete(panels[i]);
            const label = cancelled(panels[i]) ? 'dibatalkan' : (answered ? 'terjawab' : 'belum lengkap');
            button.classList.toggle('is-answered', answered);
            button.classList.toggle('is-current', i === current);
            button.setAttribute('aria-label', 'Soal ' + (i + 1) + ', ' + label);
            if (i === current) button.setAttribute('aria-current', 'step');
            else button.removeAttribute('aria-current');
        });
        find('[data-current]').textContent = pad(current + 1);
        find('[data-progress]').value = current + 1;
        prev.disabled = current === 0;
        next.disabled = current === panels.length - 1;
        find('[data-report]').disabled = cancelled(panels[current]);
        const answered = required.filter(complete).length;
        find('[data-summary]').textContent = answered + ' terjawab · '
            + (required.length - answered) + ' tersisa';
    }

    function go(index) {
        if (!panels[index]) return;
        current = index;
        message.hidden = true;
        success.hidden = true;
        try {
            sessionStorage.setItem(key, JSON.stringify({ current }));
        } catch {}
        render();
        panels[current].querySelector('legend').focus();
    }

    prev.addEventListener('click', () => go(current - 1));
    next.addEventListener('click', () => go(current + 1));
    numbers.forEach((button, i) => button.addEventListener('click', () => go(i)));
    quiz.addEventListener('change', () => {
        if (complete(panels[current])) message.hidden = true;
        render();
    });
    quiz.addEventListener('submit', (event) => {
        if (event.submitter?.value !== 'selesai') return;

        const missing = panels.findIndex((panel) => !cancelled(panel) && !complete(panel));
        if (missing !== -1) {
            event.preventDefault();
            go(missing);
            message.textContent = 'Lengkapi jawaban dan tingkat keyakinan soal ini.';
            message.hidden = false;
        } else if (!window.confirm('Kirim dan nilai latihan ini?')) {
            event.preventDefault();
        }
    });

    const modal = document.querySelector('#modal-laporan-soal');
    const reportForm = document.querySelector('#form-laporan-soal');
    const reportError = modal.querySelector('[data-report-error]');
    const send = modal.querySelector('[data-send-report]');
    let reportUrl = null;
    let sending = false;

    modal.addEventListener('show.bs.modal', (event) => {
        const panel = panels[current];
        if (cancelled(panel)) {
            event.preventDefault();
            return;
        }

        reportForm.reset();
        reportError.hidden = true;
        reportUrl = panel.dataset.reportUrl;
        modal.querySelector('[data-report-number]').textContent =
            'Soal ' + pad(current + 1) + (panel.dataset.topic ? ' — ' + panel.dataset.topic : '');
        modal.querySelector('[data-report-question]').textContent =
            panel.querySelector('[data-question-text]').textContent.trim();
    });

    modal.addEventListener('hide.bs.modal', (event) => {
        if (sending) event.preventDefault();
    });

    reportForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || !reportUrl) return;

        sending = true;
        send.disabled = true;
        reportError.hidden = true;
        let berhasil = false;

        try {
            const response = await fetch(reportUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                body: new FormData(reportForm),
            });
            const hasil = await response.json().catch(() => ({}));
            if (!response.ok || !hasil.message) {
                const errors = Object.values(hasil.errors || {}).flat();
                const fallback = [401, 419].includes(response.status)
                    ? 'Sesi berakhir. Masuk kembali untuk mengirim laporan.'
                    : 'Laporan belum terkirim. Coba lagi.';
                throw new Error(errors[0] || fallback);
            }
            success.textContent = hasil.message;
            success.hidden = false;
            berhasil = true;
        } catch (error) {
            reportError.textContent = error.message || 'Laporan belum terkirim. Coba lagi.';
            reportError.hidden = false;
        } finally {
            sending = false;
            send.disabled = false;
        }

        if (berhasil) bootstrap.Modal.getOrCreateInstance(modal).hide();
    });

    const started = Date.now();
    function updateTimer() {
        const elapsed = Number(quiz.dataset.elapsed) + Math.floor((Date.now() - started) / 1000);
        find('[data-timer]').textContent = pad(Math.floor(elapsed / 60)) + ':' + pad(elapsed % 60);
    }

    render();
    updateTimer();
    setInterval(updateTimer, 1000);
})();
