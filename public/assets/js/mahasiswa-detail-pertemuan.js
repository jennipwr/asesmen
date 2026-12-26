(() => {
    let active = null;
    function toggle(reader, button) {
        const open = !reader.classList.contains('is-focused');
        reader.classList.toggle('is-focused', open);
        document.body.classList.toggle('detail-reader-open', open);
        button.setAttribute('aria-pressed', String(open));
        button.setAttribute('aria-label', open ? 'Keluar dari mode fokus' : 'Perbesar tampilan');
        button.title = button.getAttribute('aria-label');
        button.innerHTML = open
            ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>'
            : '<i class="ti ti-maximize" aria-hidden="true"></i>';
        active = open ? { reader, button } : null;
        button.focus();
    }
    document.querySelectorAll('[data-reader-focus]').forEach(button => {
        button.addEventListener('click', () => toggle(button.closest('.detail-reader'), button));
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && active) toggle(active.reader, active.button);
    });
})();
