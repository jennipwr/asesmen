(() => {
    const quiz = document.querySelector('#quiz-aktif');
    if (!quiz) {
        return;
    }

    const find = (selector) => quiz.querySelector(selector);
    const panels = [...quiz.querySelectorAll('[data-question]')];
    const numbers = [...quiz.querySelectorAll('[data-go]')];
    const prev = find('[data-prev]');
    const next = find('[data-next]');
    const finalButton = find('[data-final]');
    let leaving = false;
    let submitting = false;
    const message = find('[data-message]');
    const success = find('[data-report-success]');
    const key = 'latihan-ui:' + quiz.dataset.attempt;
    let current = 0;

    try {
        const saved = JSON.parse(sessionStorage.getItem(key));
        if (Number.isInteger(saved?.current) && panels[saved.current]) current = saved.current;
    } catch {}

    const cancelled = (panel) => panel.hasAttribute('data-cancelled');
    const complete = (panel) => {
        const essay = panel.querySelector('[data-essay]');
        return essay ? essay.value.trim().length > 0 && !melebihiBatas(essay) : Boolean(panel.querySelector('[data-answer]:checked')
            && panel.querySelector('[data-confidence]:checked'));
    };
    // Hitung karakter Unicode, sesuai batas Laravel dan Python.
    function jumlahKarakter(essay) {
        return Array.from(essay.value).length;
    }

    function melebihiBatas(essay) {
        return jumlahKarakter(essay) > Number(essay.dataset.limit);
    }

    function tampilkanJumlahKarakter(essay) {
        const jumlah = jumlahKarakter(essay);
        const batas = Number(essay.dataset.limit);
        const terlaluPanjang = melebihiBatas(essay);
        const panel = essay.closest('[data-question]');
        const counter = panel.querySelector('[data-essay-count]');

        counter.textContent = jumlah.toLocaleString('id-ID') + ' / '
            + batas.toLocaleString('id-ID') + ' karakter'
            + (terlaluPanjang ? ' — Kurangi panjang jawaban.' : '');
        counter.classList.toggle('text-danger', terlaluPanjang);
        essay.classList.toggle('is-invalid', terlaluPanjang);
        essay.setAttribute('aria-invalid', String(terlaluPanjang));
    }

    const required = panels.filter((panel) => !cancelled(panel));
    const pad = (value) => String(value).padStart(2, '0');

    function render() {
        panels.forEach((panel, i) => {
            panel.hidden = i !== current;
        });
        numbers.forEach((button, i) => {
            const answered = complete(panels[i]);
            const label = cancelled(panels[i]) ? 'dibatalkan' : (answered ? 'terjawab' : 'belum lengkap');
            button.classList.toggle('is-answered', answered);
            button.classList.toggle('is-current', i === current);
            button.setAttribute('aria-label', 'Soal ' + (i + 1) + ', ' + label);
            if (i === current) {
                button.setAttribute('aria-current', 'step');
            } else {
                button.removeAttribute('aria-current');
            }
        });
        find('[data-current]').textContent = pad(current + 1);
        find('[data-progress]').value = current + 1;
        prev.disabled = current === 0;
        const last = current === panels.length - 1;
        next.hidden = last;
        finalButton.hidden = !last;
        finalButton.disabled = !required.every(complete) || submitting;
        find('[data-incomplete]').hidden = !last || required.every(complete);
        const reportButton = find('[data-report]');
        const alreadyReported = reported.has(panels[current].dataset.reportUrl);
        reportButton.disabled = cancelled(panels[current]) || alreadyReported;
        reportButton.title = alreadyReported ? 'Soal sudah dilaporkan' : 'Laporkan soal bermasalah';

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
    quiz.addEventListener('input', (event) => {
        if (event.target.matches('[data-essay]')) {
            tampilkanJumlahKarakter(event.target);
            const error = event.target.closest('[data-question]').querySelector('[data-essay-error]');
            if (error) error.hidden = true;
            render();
        }
    });
    quiz.addEventListener('change', () => {
        if (complete(panels[current])) message.hidden = true;
        render();
    });
    const submitModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#quiz-submit-modal'));
    const exitModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#quiz-exit-modal'));
    finalButton.addEventListener('click', () => {
        if (required.every(complete) && !submitting) submitModal.show();
    });
    document.querySelector('[data-exit]').addEventListener('click', (event) => {
        event.preventDefault();
        exitModal.show();
    });
    document.querySelector('[data-discard]').addEventListener('click', () => {
        leaving = true;
        pauseTimer();
        window.location.replace(quiz.dataset.exitUrl);
    });
    // Tangkap tombol kembali selama sesi aktif; refresh/tutup tab memakai proteksi browser.
    history.pushState({ quizGuard: true }, '', location.href);
    window.addEventListener('popstate', () => {
        if (leaving) return;
        history.pushState({ quizGuard: true }, '', location.href);
        exitModal.show();
    });
    window.addEventListener('beforeunload', (event) => {
        if (!leaving) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    quiz.addEventListener('submit', (event) => {
        if (submitting || !event.submitter) {
            event.preventDefault();
            return;
        }
        // Berlaku untuk submit akhir maupun simpan sementara.
        const terlaluPanjang = panels.findIndex((panel) => {
            const essay = panel.querySelector('[data-essay]');
            return essay && melebihiBatas(essay);
        });

        if (terlaluPanjang !== -1) {
            event.preventDefault();
            exitModal.hide();
            submitModal.hide();
            go(terlaluPanjang);
            const essay = panels[terlaluPanjang].querySelector('[data-essay]');
            message.textContent = 'Jawaban soal nomor ' + (terlaluPanjang + 1)
                + ' melebihi ' + Number(essay.dataset.limit).toLocaleString('id-ID')
                + ' karakter. Silakan persingkat jawaban.';
            message.hidden = false;
            essay.focus();
            return;
        }

        if (event.submitter.value !== 'selesai') {
            submitting = true;
            leaving = true;
            return;
        }

        const missing = panels.findIndex((panel) => !cancelled(panel) && !complete(panel));
        if (missing !== -1) {
            event.preventDefault();
            submitModal.hide();
            go(missing);
            message.textContent = panels[missing].querySelector('[data-essay]')
                ? 'Lengkapi jawaban uraian soal ini.'
                : 'Lengkapi jawaban dan tingkat keyakinan soal ini.';
            message.hidden = false;
        } else if (!event.submitter.matches('[data-confirm-submit]')) {
            event.preventDefault();
            submitModal.show();
        } else {
            submitting = true;
            leaving = true;
        }
    });

    const modal = document.querySelector('#modal-laporan-soal');
    const reportForm = document.querySelector('#form-laporan-soal');
    const reportError = modal.querySelector('[data-report-error]');
    const send = modal.querySelector('[data-send-report]');
    let reportUrl = null;
    let reportPanel = null;
    const reported = new Map();
    let sending = false;

    modal.addEventListener('show.bs.modal', (event) => {
        const panel = panels[current];
        if (cancelled(panel) || reported.has(panel.dataset.reportUrl)) {
            event.preventDefault();
            return;
        }

        reportForm.reset();
        reportError.hidden = true;
        reportUrl = panel.dataset.reportUrl;
        reportPanel = panel;

        const isEssay = panel.dataset.reportType === 'uraian';
        reportForm.querySelectorAll('input[name="kategori"]').forEach((input) => {
            const pgOnly = ['kunci_salah', 'opsi_bermasalah'].includes(input.value);
            const unavailable = isEssay && pgOnly;

            input.disabled = unavailable;
            input.closest('.col-12').hidden = unavailable;
        });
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
            if (!response.ok || !hasil.message || !hasil.id_laporan) {
                const errors = Object.values(hasil.errors || {}).flat();
                const fallback = [401, 419].includes(response.status)
                    ? 'Sesi berakhir. Masuk kembali untuk mengirim laporan.'
                    : 'Laporan belum terkirim. Coba lagi.';
                throw new Error(errors[0] || fallback);
            }
            reported.set(reportPanel.dataset.reportUrl, hasil.status_laporan);
            success.textContent = hasil.message;
            success.hidden = false;
            render();
            berhasil = true;
        } catch (error) {
            reportError.textContent = error.message || 'Laporan belum terkirim. Coba lagi.';
            reportError.hidden = false;
        } finally {
            sending = false;
            send.disabled = false;
        }

        if (berhasil) {
            bootstrap.Modal.getOrCreateInstance(modal).hide();
        }
    });

    // Durasi aktif disimpan berkala; waktu di luar halaman tidak dihitung.
    let accumulated = Number(quiz.dataset.elapsed) * 1000;
    let started = document.hidden ? null : performance.now();
    const timerInput = find('[data-timer-value]');
    const csrf = find('input[name="_token"]').value;

    function elapsedSeconds() {
        return Math.floor((accumulated + (started === null ? 0 : performance.now() - started)) / 1000);
    }

    function updateTimer() {
        const elapsed = elapsedSeconds();
        timerInput.value = elapsed;
        const hours = Math.floor(elapsed / 3600);
        const minutes = Math.floor(elapsed / 60) % 60;
        document.querySelector('[data-timer]').textContent = (hours ? pad(hours) + ':' : '')
            + pad(minutes) + ':' + pad(elapsed % 60);
    }

    function persistTimer() {
        updateTimer();
        const body = new URLSearchParams({
            _token: csrf,
            durasi_aktif_detik: timerInput.value,
        });

        fetch(quiz.dataset.timerUrl, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            body,
        }).catch(() => {});
    }

    function pauseTimer() {
        if (started !== null) {
            accumulated += performance.now() - started;
            started = null;
        }
        persistTimer();
    }

    function resumeTimer() {
        if (!leaving && !document.hidden && started === null) {
            started = performance.now();
        }
        updateTimer();
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            pauseTimer();
        } else {
            resumeTimer();
        }
    });
    window.addEventListener('pagehide', pauseTimer);
    window.addEventListener('pageshow', resumeTimer);
    quiz.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) {
            pauseTimer();
            updateTimer();
        }
    });
    setInterval(() => {
        if (started !== null) persistTimer();
    }, 5000);

    quiz.querySelectorAll('[data-essay]').forEach(tampilkanJumlahKarakter);
    const soalError = panels.findIndex((panel) => panel.querySelector('[data-essay-error]'));
    if (soalError !== -1) {
        go(soalError);
    } else {
        render();
    }
    updateTimer();
    setInterval(updateTimer, 1000);
})();
