(() => {
    const sidebar = document.querySelector('.sidebar');
    const toggles = Array.from(document.querySelectorAll('.js-sidebar-toggle'));
    if (!sidebar || !toggles.length) return;

    // viewport helper
    const mq = window.matchMedia('(max-width: 768px)');

    let scrim = null;
    const ensureScrim = () => {
        if (scrim || !mq.matches) return;           // scrim only on mobile
        scrim = document.createElement('button');
        scrim.type = 'button';
        scrim.className = 'sidebar__scrim';
        scrim.setAttribute('aria-hidden', 'true');
        document.body.appendChild(scrim);
        scrim.addEventListener('click', () => setOpen(false));
    };
    const removeScrim = () => { if (scrim) { scrim.remove(); scrim = null; } };

    const setIcons = (openOrExpanded) => {
        toggles.forEach(btn => {
            btn.setAttribute('aria-expanded', String(openOrExpanded));
            const i = btn.querySelector('i.fa-solid');
            if (!i) return;
            i.classList.toggle('fa-bars', !openOrExpanded);
            i.classList.toggle('fa-xmark', openOrExpanded);
        });
    };

    // Desktop = collapsed/expanded; Mobile = closed/open
    const setOpen = (on) => {
        if (mq.matches) {
            // mobile: off-canvas
            sidebar.dataset.open = on ? 'true' : 'false';
            document.body.classList.toggle('sidebar-open', on);
            setIcons(on);
            if (on) ensureScrim(); else removeScrim();
        } else {
            // desktop: switch body class between mini and expanded
            document.body.classList.toggle('sidebar-expanded', on);
            document.body.classList.toggle('sidebar-collapsed', !on);
            setIcons(on);
            // keep scrim off on desktop
            removeScrim();
            sidebar.dataset.open = 'false'; // not used on desktop
        }
    };

    // initial state
    const init = () => {
        if (mq.matches) {
            // mobile: closed
            document.body.classList.remove('sidebar-expanded', 'sidebar-collapsed');
            setOpen(false);
        } else {
            // desktop: mini rail by default
            document.body.classList.add('sidebar-collapsed');
            document.body.classList.remove('sidebar-expanded');
            setIcons(false);
        }
    };

    init();

    // toggle click
    toggles.forEach(btn => btn.addEventListener('click', () => {
        if (mq.matches) {
            const isOpen = sidebar.dataset.open === 'true';
            setOpen(!isOpen);
        } else {
            const isExpanded = document.body.classList.contains('sidebar-expanded');
            setOpen(!isExpanded);
        }
    }));

    // click-away closes on mobile
    document.addEventListener('click', (e) => {
        if (!mq.matches) return;
        const t = e.target;
        if (sidebar.contains(t)) return;
        if (toggles.some(btn => btn.contains(t))) return;
        setOpen(false);
    });

    // ESC closes (mobile) or collapses (desktop)
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (mq.matches) setOpen(false);
        else setOpen(false); // collapse to mini
    });

    // re-init on resize breakpoint changes
    mq.addEventListener('change', init);
})();
