(() => {
    const root = document.querySelector('#assessment-result');
    if (!root) return;

    const tabs = [...root.querySelectorAll('[data-ar-tab]')];
    const panels = [...root.querySelectorAll('[data-ar-panel]')];

    function activate(name) {
        tabs.forEach((t) => {
            const active = t.dataset.arTab === name;
            t.classList.toggle('active', active);
            t.setAttribute('aria-selected', String(active));
            t.tabIndex = active ? 0 : -1;
        });

        panels.forEach((p) => {
            p.hidden = p.dataset.arPanel !== name;
        });
    }

    tabs.forEach((t, i) => {
        t.addEventListener('click', () => activate(t.dataset.arTab));

        t.addEventListener('keydown', (e) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
            e.preventDefault();

            let nextIndex;
            if (e.key === 'Home') {
                nextIndex = 0;
            } else if (e.key === 'End') {
                nextIndex = tabs.length - 1;
            } else {
                const step = e.key === 'ArrowRight' ? 1 : -1;
                nextIndex = (i + step + tabs.length) % tabs.length;
            }

            const nextTab = tabs[nextIndex];
            activate(nextTab.dataset.arTab);
            nextTab.focus();
        });
    });

    root.querySelectorAll('[data-ar-go]').forEach((b) => {
        b.addEventListener('click', () => {
            const target = b.dataset.arGo;
            activate(target);
            tabs.find((t) => t.dataset.arTab === target)?.focus();
        });
    });

    activate('summary');

    const filter = root.querySelector('#ar-filter');
    if (!filter) return;

    const topic = root.querySelector('#ar-topic-filter');
    const buttons = [...root.querySelectorAll('[data-ar-question]')];
    const cards = [...root.querySelectorAll('[data-review-question]')];
    const prev = root.querySelector('#ar-prev');
    const next = root.querySelector('#ar-next');
    const noQuestion = root.querySelector('#ar-no-question');
    const pager = root.querySelector('#ar-pager');
    const position = root.querySelector('#ar-position');

    let visible = [];
    let index = 0;

    function show(i) {
        index = i;
        const id = visible[i]?.dataset.arQuestion;

        cards.forEach((c) => {
            c.hidden = c.dataset.id !== id;
        });

        buttons.forEach((b) => {
            const active = b.dataset.arQuestion === id;
            b.classList.toggle('active', active);
            b.setAttribute('aria-pressed', String(active));
        });

        noQuestion.hidden = !!id;
        pager.hidden = !id;
        position.textContent = id ? `${i + 1} / ${visible.length}` : '';
        prev.disabled = i <= 0;
        next.disabled = i >= visible.length - 1;
    }

    function apply() {
        const f = filter.value;
        const t = topic.value;

        visible = buttons.filter((b) => {
            const c = b.dataset.category;
            const matchCategory = f === 'all' || c === f || c.startsWith(`${f}-`);
            const matchTopic = t === 'all' || b.dataset.topic === t;
            const match = matchCategory && matchTopic;

            b.hidden = !match;
            return match;
        });

        show(0);
    }

    buttons.forEach((b) => {
        b.addEventListener('click', () => show(visible.indexOf(b)));
    });

    filter.addEventListener('change', apply);
    topic.addEventListener('change', apply);
    prev.addEventListener('click', () => show(index - 1));
    next.addEventListener('click', () => show(index + 1));

    apply();

    // Buka laporan dari notifikasi, tanpa melewati pengaturan akses tinjauan.
    const url = new URL(window.location.href);
    const idLaporanSoal = url.searchParams.get('buka_laporan');
    if (idLaporanSoal && /^\d+$/.test(idLaporanSoal)) {
        const target = buttons.find((button) => button.dataset.arQuestion === idLaporanSoal);
        const detail = document.getElementById(`ar-report-${idLaporanSoal}`);
        if (target && detail && tabs.some((tab) => tab.dataset.arTab === 'review')) {
            activate('review');
            filter.value = 'all';
            topic.value = 'all';
            apply();
            target.click();
            const buka = root.querySelector(`[data-bs-target="#ar-report-${idLaporanSoal}"]`);
            if (buka) {
                buka.click();
                url.searchParams.delete('buka_laporan');
                window.history.replaceState(window.history.state, '', url);
            }
        }
    }
})();

(() => {
    const modal = document.querySelector('#modal-laporan-soal');
    if (!modal) return;

    const form = modal.querySelector('form');
    const error = modal.querySelector('[data-report-error]');
    const submit = modal.querySelector('[data-send-report]');
    let trigger = null;
    let sending = false;

    modal.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        if (!button?.dataset.reportUrl || button.disabled) {
            event.preventDefault();
            return;
        }

        trigger = button;
        form.reset();
        error.hidden = true;

        const isEssay = trigger.dataset.reportType === 'uraian';

        form.querySelectorAll('input[name="kategori"]').forEach((input) => {
            const pgOnly = ['kunci_salah', 'opsi_bermasalah'].includes(input.value);
            const unavailable = isEssay && pgOnly;

            input.disabled = unavailable;
            input.closest('.col-12').hidden = unavailable;
        });

        const questionText = trigger
            .closest('[data-review-question]')
            .querySelector('[data-review-text]')
            .textContent.trim();

        modal.querySelector('[data-report-number]').textContent = trigger.dataset.reportTitle;
        modal.querySelector('[data-report-question]').textContent = questionText;
    });

    modal.addEventListener('hide.bs.modal', (event) => {
        if (sending) event.preventDefault();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending || !trigger) return;

        sending = true;
        submit.disabled = true;
        error.hidden = true;
        let status = null;

        try {
            const response = await fetch(trigger.dataset.reportUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                body: new FormData(form),
            });

            const result = await response.json().catch(() => ({}));

            if (!response.ok || !result.id_laporan || !result.message) {
                const errors = Object.values(result.errors || {}).flat();
                const fallback = [401, 419].includes(response.status)
                    ? 'Sesi berakhir. Masuk kembali untuk mengirim laporan.'
                    : 'Laporan belum terkirim. Coba lagi.';
                throw new Error(errors[0] || fallback);
            }

            status = trigger
                .closest('[data-review-question]')
                .querySelector('[data-review-report-status]');

            status.textContent = result.message;
            const question = trigger.closest('[data-review-question]');
            const nav = Array.from(document.querySelectorAll('[data-ar-question]'))
                .find((button) => button.dataset.arQuestion === question.dataset.id);
            if (nav) {
                nav.classList.add('ar-reported');
                nav.setAttribute('aria-label', `${nav.getAttribute('aria-label')} — sudah dilaporkan`);
            }
            const refresh = document.createElement('button');
            refresh.type = 'button';
            refresh.className = 'btn btn-sm ar-report-detail';
            refresh.textContent = 'Muat ulang untuk lihat laporan';
            refresh.addEventListener('click', () => window.location.reload());
            status.append(refresh);
            status.hidden = false;
            trigger.disabled = true;
            trigger.title = 'Soal sudah dilaporkan';
            trigger.querySelector('span').textContent = 'Sudah dilaporkan';
        } catch (failure) {
            error.textContent = failure.message || 'Laporan belum terkirim. Coba lagi.';
            error.hidden = false;
        } finally {
            sending = false;
            submit.disabled = false;
        }

        if (status) {
            modal.addEventListener(
                'hidden.bs.modal',
                () => {
                    status.tabIndex = -1;
                    status.focus({ preventScroll: true });
                },
                { once: true }
            );
            bootstrap.Modal.getOrCreateInstance(modal).hide();
        }
    });
})();

// Tabs evaluasi hanya memengaruhi soal uraian yang sedang dibuka.
document.querySelectorAll('.ar-essay-evaluation').forEach((evaluation) => {
    const tabs = evaluation.querySelectorAll('[data-essay-tab]');
    const panels = evaluation.querySelectorAll('[data-essay-panel]');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((item) => {
                item.setAttribute('aria-pressed', String(item === tab));
            });

            panels.forEach((panel) => {
                panel.hidden = panel.dataset.essayPanel !== tab.dataset.essayTab;
            });
        });
    });
});
