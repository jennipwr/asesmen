(() => {
    const dialog = document.querySelector('#report-dialog');
    // Letakkan dialog di luar wrapper layout admin.
    if (dialog) document.body.appendChild(dialog);
    let opener;
    let busy = false;
    let polling = false;

    function detailUrl() {
        const url = new URL(opener?.href || window.location.href);
        url.searchParams.set('modal', '1');
        return url;
    }

    function replaceDetail(html) {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const next = doc.querySelector('.report-detail');
        if (!next) throw new Error('Respons laporan tidak sesuai.');
        const current = document.querySelector('.report-detail');
        if (current) current.replaceWith(next);
        else document.querySelector('#report-dialog-content').replaceChildren(next);
    }

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.closest('.report-detail') || !form.hasAttribute('action')) return;
        event.preventDefault();
        if (busy) return;
        if (form.hasAttribute('data-report-auto-revision') && !window.confirm('Terapkan usulan revisi pada bank soal? Riwayat asesmen sebelumnya tetap dipertahankan.')) return;
        busy = true;
        const buttons = [...form.closest('.report-detail').querySelectorAll('button[type=submit]')];
        buttons.forEach(button => button.disabled = true);
        const notice = document.createElement('div');
        notice.className = 'alert alert-info m-2';
        notice.setAttribute('role', 'status');
        notice.textContent = 'Mengirim permintaan…';
        form.prepend(notice);
        try {
            const url = new URL(form.action);
            url.searchParams.set('modal', '1');
            const response = await fetch(url, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
            });
            if (!response.ok) throw new Error('Permintaan tidak berhasil (' + response.status + ').');
            replaceDetail(await response.text());
        } catch (error) {
            notice.className = 'alert alert-danger m-2';
            notice.textContent = error.message + ' Periksa status sebelum mencoba kembali.';
        } finally {
            busy = false;
            buttons.forEach(button => button.disabled = false);
        }
    });

    window.setInterval(async () => {
        const detail = document.querySelector('.report-detail');
        if (!detail || busy || polling || (dialog && !dialog.open)) return;
        if (!['menunggu', 'diproses'].includes(detail.dataset.reportStatus)) return;
        polling = true;
        try {
            const response = await fetch(detailUrl(), {credentials: 'same-origin', cache: 'no-store'});
            if (!response.ok || busy || (dialog && !dialog.open)) return;
            const html = await response.text();
            const next = new DOMParser().parseFromString(html, 'text/html').querySelector('.report-detail');
            if (next && next.dataset.reportStatus !== detail.dataset.reportStatus) replaceDetail(html);
        } catch {
            // Pertahankan tampilan terakhir saat koneksi terputus.
        } finally {
            polling = false;
        }
    }, 3000);
    document.addEventListener('click', async event => {
        const link = event.target.closest('[data-report-open]');
        if (link && dialog && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            event.preventDefault();
            opener = link;
            const content = document.querySelector('#report-dialog-content');
            content.innerHTML = `
                <div class="report-loading">
                    <header class="report-modal-head d-flex justify-content-between align-items-center">
                        <h2 id="report-title" class="h4 mb-0">Detail Laporan Soal</h2>
                        <button type="button" class="btn-close" data-report-close aria-label="Tutup"></button>
                    </header>
                    <div class="report-loading-body" role="status">
                        <span class="spinner-border text-primary" aria-hidden="true"></span>
                        <strong>Memuat detail laporan...</strong>
                    </div>
                </div>`;
            dialog.showModal();
            try {
                const url = new URL(link.href);
                url.searchParams.set('modal', '1');
                const response = await fetch(url, {credentials: 'same-origin'});
                if (!response.ok || response.redirected) throw new Error('Gagal memuat laporan');
                const html = await response.text();
                if (!html.includes('class="report-detail"')) throw new Error('Respons tidak sesuai');
                if (dialog.open && opener === link) replaceDetail(html);
            } catch {
                if (!dialog.open || opener !== link) return;
                dialog.close();
                window.location.href = link.href;
            }
            return;
        }
        if (event.target.closest('.report-loading [data-report-close]')) {
            dialog?.close();
            return;
        }
        const detail = event.target.closest('.report-detail');
        if (!detail) return;
        if (event.target.closest('[data-report-close]')) {
            if (dialog?.open) dialog.close();
            else document.querySelector('.report-standalone')?.previousElementSibling?.click();
        }
        const tab = event.target.closest('[data-report-tab]');
        if (tab) {
            detail.querySelectorAll('[data-report-tab]').forEach(el => el.setAttribute('aria-selected', String(el === tab)));
            detail.querySelectorAll('[data-report-panel]').forEach(el => el.hidden = el.dataset.reportPanel !== tab.dataset.reportTab);
            const body = detail.querySelector('.report-body');
            if (body) body.scrollTop = detail.querySelector('.report-tabs').offsetTop - body.offsetTop;
            else detail.querySelector('.report-scroll').scrollTop = 0;
        }
        const action = event.target.closest('[data-report-action]');
        const form = detail.querySelector('[data-report-confirm]');
        if (action && form) {
            form.hidden = false;
            detail.querySelector('[data-report-actions]').classList.add('d-none');
            form.elements.keputusan.value = action.dataset.reportAction;
            form.querySelector('[data-report-label]').textContent = action.dataset.reportLabel || (action.dataset.reportAction === 'disable'
                ? 'Alasan penonaktifan soal'
                : 'Alasan mempertahankan soal');
            form.querySelector('button[type=submit]').className = 'btn ' + (action.dataset.reportAction === 'disable' ? 'btn-danger' : 'btn-primary');
            form.elements.alasan.focus();
        }
        if (event.target.closest('[data-report-cancel]') && form) {
            form.hidden = true;
            detail.querySelector('[data-report-actions]').classList.remove('d-none');
        }
    });
    dialog?.addEventListener('close', () => opener?.focus());

    // Gunakan alur modal yang sama dengan tombol Detail pada tabel.
    const halaman = new URL(window.location.href);
    const idLaporan = halaman.searchParams.get('buka_laporan');
    if (dialog && idLaporan && /^\d+$/.test(idLaporan)) {
        const tujuan = new URL(halaman.pathname.replace(/\/$/, '') + '/' + idLaporan, halaman.origin);
        const link = [...document.querySelectorAll('[data-report-open]')]
            .find((item) => new URL(item.href).pathname === tujuan.pathname);
        if (link) {
            link.click();
        } else {
            const pemicu = document.createElement('a');
            pemicu.href = tujuan.href;
            pemicu.setAttribute('data-report-open', '');
            pemicu.hidden = true;
            document.body.append(pemicu);
            pemicu.click();
            pemicu.remove();
        }
        halaman.searchParams.delete('buka_laporan');
        window.history.replaceState(window.history.state, '', halaman);
    }
})();
