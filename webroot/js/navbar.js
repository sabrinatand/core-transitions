(() => {
    const toggleBtn = document.querySelector('.sidebar__toggle');
    const sidebar = document.querySelector('.sidebar');
    if (!toggleBtn || !sidebar) return;

    const setOpen = (open) => {
        sidebar.dataset.open = open ? 'true' : 'false';
        toggleBtn.setAttribute('aria-expanded', String(open));
    };

    toggleBtn.addEventListener('click', () => {
        const isOpen = sidebar.dataset.open === 'true';
        setOpen(!isOpen);
    });

    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && e.target !== toggleBtn) {
                setOpen(false);
            }
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setOpen(false);
    });
})();
