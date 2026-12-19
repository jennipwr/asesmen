(() => {
    let active = null;
    function toggle(reader, button) {
        const open = !reader.classList.contains('is-focused');
        reader.classList.toggle('is-focused', open);
        document.body.classList.toggle('detail-reader-open', open);
        button.setAttribute('aria-pressed', String(open));
        button.setAttribute('aria-label', open ? 'Keluar dari mode fokus' : 'Perbesar tampilan');
        button.title = button.getAttribute('aria-label');
        button.querySelector('i').className = open ? 'ti ti-minimize' : 'ti ti-maximize';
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
