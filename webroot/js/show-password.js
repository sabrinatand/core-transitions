(() => {
    const LABEL_TEXT = 'Show password';

    const ensureLiveRegion = () => {
        let live = document.getElementById('pw-live-region');
        if (!live) {
            live = document.createElement('div');
            live.id = 'pw-live-region';
            live.className = 'visually-hidden';
            live.setAttribute('aria-live', 'polite');
            live.setAttribute('aria-atomic', 'true');
            document.body.appendChild(live);
        }
        return live;
    };

    const makeId = (el, prefix) => {
        if (el.id) return el.id;
        const id = `${prefix}-${Math.random().toString(36).slice(2,8)}`;
        el.id = id;
        return id;
    };

    const enhance = (input) => {
        if (input.dataset.pwEnhanced === 'true') return; // avoid duplicates
        input.dataset.pwEnhanced = 'true';

        const container = document.createElement('div');
        container.className = 'pw-toggle-row';

        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        const checkboxId = makeId(checkbox, 'showpw');
        checkbox.id = checkboxId;

        const label = document.createElement('label');
        label.setAttribute('for', checkboxId);
        label.textContent = LABEL_TEXT;

        const live = ensureLiveRegion();
        const update = () => {
            const show = checkbox.checked;
            input.type = show ? 'text' : 'password';
            live.textContent = show ? 'Password is shown.' : 'Password is hidden.';
        };
        checkbox.addEventListener('change', update);

        container.appendChild(checkbox);
        container.appendChild(label);

        input.insertAdjacentElement('afterend', container);
    };

    const run = () => {
        document.querySelectorAll('input[type="password"]').forEach(enhance);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run, { once: true });
    } else {
        run();
    }
})();
