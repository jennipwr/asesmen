(() => {
    const shell = document.getElementById('student-shell');
    if (!shell) return;
    const key = 'probisa.student.sidebar.collapsed';
    const mobile = window.matchMedia('(max-width: 767.98px)');
    let saved = false;
    try { saved = localStorage.getItem(key) === '1'; } catch (_) {}
    shell.classList.toggle('sidebar-collapsed', mobile.matches || saved);
    document.addEventListener('DOMContentLoaded', () => {
        const toggle = shell.querySelector('.student-sidebar-toggle');
        const links = shell.querySelectorAll('.sidenav .nav-link');
        function update() {
            const collapsed = shell.classList.contains('sidebar-collapsed');
            const label = collapsed ? 'Buka sidebar' : 'Tutup sidebar';
            toggle.setAttribute('aria-expanded', String(!collapsed));
            toggle.setAttribute('aria-label', label);
            toggle.title = label;
            links.forEach(link => {
                if (collapsed && !mobile.matches) link.title = link.getAttribute('aria-label');
                else link.removeAttribute('title');
            });
        }
        toggle.addEventListener('click', () => {
            const collapsed = shell.classList.toggle('sidebar-collapsed');
            if (!mobile.matches) {
                saved = collapsed;
                try { localStorage.setItem(key, collapsed ? '1' : '0'); } catch (_) {}
            }
            update();
        });
        mobile.addEventListener('change', () => {
            shell.classList.toggle('sidebar-collapsed', mobile.matches || saved);
            update();
        });
        update();
    });
})();
