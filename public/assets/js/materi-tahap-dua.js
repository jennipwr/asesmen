(() => {
    const root = document.querySelector('#stage2-materi');
    if (!root) return;

    const range = root.querySelector('#stage2-kkm');
    const updateKkm = () => {
        root.querySelector('[data-kkm-value]').textContent = `${range.value}%`;
        range.style.setProperty('--kkm', `${range.value}%`);
    };
    range.addEventListener('input', updateKkm);
    updateKkm();

    const minimum = root.querySelector('#minimum-bloom');
    const quotas = [...root.querySelectorAll('[data-stage2-quota]')];
    const summary = root.querySelector('[data-bloom-summary]');
    if (minimum && summary) {
        const updateQuota = () => {
            const quota = Math.max(Number(minimum.value), Math.ceil(20 / quotas.length));
            root.querySelector('[data-stage2-total]').textContent = quota * quotas.length;
            quotas.forEach(cell => { cell.textContent = `${quota} soal`; });
        };
        new MutationObserver(updateQuota).observe(summary, { childList: true, characterData: true, subtree: true });
        updateQuota();
    }

})();
