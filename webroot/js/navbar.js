(() => {
    const sidebar = document.querySelector('.sidebar');
    const toggles = Array.from(document.querySelectorAll('.js-sidebar-toggle'));
    if (!sidebar || !toggles.length) return;

    let scrim = null;

    const ensureScrim = () => {
        if (scrim) return;
        scrim = document.createElement('button');
        scrim.type = 'button';
        scrim.className = 'sidebar__scrim';
        scrim.setAttribute('aria-hidden', 'true');
        document.body.appendChild(scrim);
        scrim.addEventListener('click', () => setOpen(false));
    };

    const removeScrim = () => {
        if (scrim) { scrim.remove(); scrim = null; }
    };

    const setIcon = (open) => {
        toggles.forEach(btn => {
            btn.setAttribute('aria-expanded', String(open));
            const i = btn.querySelector('i.fa-solid');
            if (!i) return;
            i.classList.toggle('fa-bars', !open);
            i.classList.toggle('fa-xmark', open);
        });
    };

    const setOpen = (open) => {
        sidebar.dataset.open = open ? 'true' : 'false';
        document.body.classList.toggle('sidebar-open', open);
        setIcon(open);
        if (open) ensureScrim(); else removeScrim();
    };

    // Start closed
    setOpen(false);

    // Click toggles
    toggles.forEach(btn => btn.addEventListener('click', () => {
        const isOpen = sidebar.dataset.open === 'true';
        setOpen(!isOpen);
    }));

    // Click-away
    document.addEventListener('click', (e) => {
        const t = e.target;
        if (sidebar.contains(t)) return;
        if (toggles.some(btn => btn.contains(t))) return;
        setOpen(false);
    });

    // ESC closes
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setOpen(false);
    });

    // Keep closed after resizes
    window.addEventListener('resize', () => setOpen(false));
})();
