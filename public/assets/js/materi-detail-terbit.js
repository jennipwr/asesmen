(() => {
    const kkmInput = document.getElementById('detail-kkm-input');
    const kkmNumber = document.getElementById('detail-kkm-number');

    if (!kkmInput || !kkmNumber) {
        return;
    }

    const updateKkm = () => {
        const value = Number(kkmInput.value);
        const min = Number(kkmInput.min);
        const max = Number(kkmInput.max);
        const percent = max > min ? (value - min) / (max - min) * 100 : 0;

        kkmInput.style.setProperty('--kkm-fill', `${percent}%`);
        kkmNumber.textContent = `${value}%`;
    };

    kkmInput.addEventListener('input', updateKkm);
    updateKkm();
})();
