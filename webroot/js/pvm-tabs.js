(function () {
    if (window.__pvmTabsBound) return;       // avoid double-binding
    window.__pvmTabsBound = true;

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.pvm-tab');
        if (!btn) return;

        const shell = btn.closest('.pvm-shell');
        if (!shell) return;

        const key = btn.dataset.tab ||
            (btn.getAttribute('aria-controls') || '').replace(/^pv-/, '');

        // tabs
        shell.querySelectorAll('.pvm-tab').forEach(t => {
            const on = t === btn;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });

        // panels (attribute-only toggle)
        shell.querySelectorAll('.pvm-panel')
            .forEach(p => p.hidden = (p.id !== 'pv-' + key));
    });

    // optional: when the modal opens, ensure Overview is shown
    document.addEventListener('shown.bs.modal', (ev) => {
        const shell = ev.target.querySelector('.pvm-shell');
        if (!shell) return;
        shell.querySelectorAll('.pvm-panel')
            .forEach(p => p.hidden = (p.id !== 'pv-overview'));
    });
})();
