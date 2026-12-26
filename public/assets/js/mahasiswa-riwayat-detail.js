(() => {
    const chart = document.querySelector('[data-rd-chart]');
    if (!chart) return;

    const scroll = chart.querySelector('.rd-scroll');
    const plot = chart.querySelector('.rd-plot');
    const svg = chart.querySelector('svg');
    const points = [...chart.querySelectorAll('.rd-point')];
    const hint = chart.parentElement.querySelector('.rd-scroll-hint');
    const ns = 'http://www.w3.org/2000/svg';

    function element(name, attributes) {
        const node = document.createElementNS(ns, name);
        Object.entries(attributes).forEach(([key, value]) => node.setAttribute(key, value));
        return node;
    }

    function render() {
        const width = plot.clientWidth;
        if (!width) return;
        svg.setAttribute('viewBox', `0 0 ${width} 250`);
        svg.replaceChildren();
        const coordinates = points.map(point => [
            point.offsetLeft + point.offsetWidth / 2,
            28 + (100 - Number(point.dataset.score)) * 1.65,
        ]);
        [28, 69.25, 110.5, 151.75, 193].forEach(y => {
            svg.append(element('line', { x1: 0, x2: width, y1: y, y2: y, stroke: '#e2e7ee', 'stroke-dasharray': '4 4' }));
        });
        if (coordinates.length > 1) {
            const line = coordinates.map(pair => pair.join(',')).join(' ');
            svg.append(element('polygon', { points: `${coordinates[0][0]},193 ${line} ${coordinates.at(-1)[0]},193`, fill: '#eaf0fc' }));

        }
        // Gunakan KKM snapshot masing-masing percobaan, tanpa nilai default.
        points.forEach(point => {
            const raw = point.dataset.kkm;
            const kkm = Number(raw);

            if (!raw || !Number.isFinite(kkm) || kkm < 0 || kkm > 100) return;

            const y = 28 + (100 - kkm) * 1.65;
            svg.append(element('line', {
                x1: point.offsetLeft,
                x2: point.offsetLeft + point.offsetWidth,
                y1: y,
                y2: y,
                stroke: '#32947c',
                'stroke-width': 1.7,
                'stroke-dasharray': '7 5',
            }));
        });

        if (coordinates.length > 1) {
            svg.append(element('polyline', {
                points: coordinates.map(pair => pair.join(',')).join(' '),
                fill: 'none',
                stroke: '#416be0',
                'stroke-width': 2.5,
                'stroke-linejoin': 'round',
            }));
        }

        coordinates.forEach(([x, y]) => {
            svg.append(element('circle', { cx: x, cy: y, r: 4.5, fill: '#416be0', stroke: '#fff', 'stroke-width': 1.5 }));
        });
        hint.hidden = scroll.scrollWidth <= scroll.clientWidth + 1;
    }

    render();
    scroll.scrollLeft = scroll.scrollWidth;
    if ('ResizeObserver' in window) {
        new ResizeObserver(render).observe(plot);
        new ResizeObserver(render).observe(scroll);
    } else {
        window.addEventListener('resize', render);
    }
})();
