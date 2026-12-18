// Ubah koordinat horizontal, bukan meregangkan SVG.
document.querySelectorAll('.student-chart').forEach(svg => {
    const container = svg.parentElement;
    const original = svg.viewBox.baseVal.width;
    const height = svg.viewBox.baseVal.height;
    const minWidth = Number(svg.dataset.minWidth);
    const coordinates = Array.from(svg.querySelectorAll('[x], [x1], [x2], [cx]')).flatMap(el =>
        ['x', 'x1', 'x2', 'cx'].filter(attr => el.hasAttribute(attr)).map(attr => ({ el, attr, value: Number(el.getAttribute(attr)) }))
    );
    const areas = Array.from(svg.querySelectorAll('.student-score-area')).map(el => ({ el, d: el.getAttribute('d') }));
    function resize() {
        if (!container.clientWidth) return;
        const width = Math.max(minWidth, container.clientWidth);
        const scaleX = x => 40 + (x - 40) * (width - 55) / (original - 55);
        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
        svg.style.width = `${width}px`;
        svg.style.height = `${height}px`;
        coordinates.forEach(({ el, attr, value }) => {
            el.setAttribute(attr, value === 30 ? 30 : scaleX(value));
        });
        // Path area dari Blade hanya menggunakan pasangan koordinat M/L dan Z.
        areas.forEach(({ el, d }) => {
            el.setAttribute('d', d.replace(/([ML])\s*(-?[\d.]+)\s+(-?[\d.]+)/g,
                (_, command, x, y) => `${command}${scaleX(Number(x))} ${y}`));
        });
    }
    resize();
    if ('ResizeObserver' in window) new ResizeObserver(resize).observe(container);
    else window.addEventListener('resize', resize);
});
