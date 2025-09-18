(function () {
    const modal = document.getElementById('appConfirmModal') || document.getElementById('confirmModal');
    if (!modal) return;

    const textEl = document.getElementById('appConfirmText') || document.getElementById('confirmText');
    const okBtn  = document.getElementById('appConfirmOk')   || document.getElementById('confirmCreateBtn');

    let resolver = null;
    function open(msg){
        if (textEl) textEl.textContent = msg || '';
        modal.style.display = 'flex';
        return new Promise(res => { resolver = res; });
    }
    function close(){ modal.style.display = 'none'; }

    // close handlers
    document.addEventListener('click', (e)=>{
        if (e.target.closest('[data-close-modal="appConfirmModal"],[data-close-modal="confirmModal"]')) {
            e.preventDefault(); close(); resolver && resolver(false);
        }
        if (e.target === modal) { close(); resolver && resolver(false); }
    });
    document.addEventListener('keydown', (e)=>{ if (e.key === 'Escape' && modal.style.display !== 'none') { close(); resolver && resolver(false); }});
    okBtn?.addEventListener('click', ()=>{ close(); resolver && resolver(true); });

    // ---------- CORE: catch both data-confirm* and inline confirm(...) ----------
    const origConfirm = window.confirm.bind(window);
    let forceNextConfirm = false;       // when true, inline confirm(...) returns true once
    let reentryGuard = false;           // avoid infinite loop on re-click

    window.confirm = function (msg) {
        // Only allow auto-true when we just approved via modal
        if (forceNextConfirm) { forceNextConfirm = false; return true; }
        // Fallback for unexpected calls (you can switch to return true to kill all native dialogs)
        return origConfirm(msg);
    };

    // Helpers
    function hasInlineConfirm(el) {
        // Works for elements with inline "onclick='return confirm(...)'"
        const attr = el.getAttribute && el.getAttribute('onclick');
        return attr && /confirm\s*\(/i.test(attr);
    }
    function getConfirmMessage(el) {
        // Support Cake's attributes + our own
        return (
            el.getAttribute?.('data-confirm') ||
            el.getAttribute?.('data-confirm-message') ||
            el.dataset?.confirm ||
            el.dataset?.confirmMessage ||
            null
        );
    }
    function nearestActionEl(start) {
        return start.closest?.('a, button, input[type="submit"]') || start;
    }
    function findPostLinkForm(el) {
        // Cake postLink often injects a form.postLink next to the link
        // but some versions create it on click; re-click path will trigger it.
        const form = el.closest('form.postLink');
        if (form) return form;
        const sibForm = el.nextElementSibling;
        if (sibForm && sibForm.tagName === 'FORM' && sibForm.classList.contains('postLink')) return sibForm;
        return null;
    }

    // CAPTURE phase to beat inline onclick
    document.addEventListener('click', async (evt) => {
        if (reentryGuard) return; // let the synthetic click pass through
        const target = nearestActionEl(evt.target);
        if (!target) return;

        const msgAttr = getConfirmMessage(target);
        const inline = hasInlineConfirm(target);

        if (!msgAttr && !inline) return; // nothing to intercept

        evt.preventDefault();
        evt.stopPropagation();
        evt.stopImmediatePropagation();

        const message =
            msgAttr ||
            // best-effort: try to extract string literal from onclick
            (inline ? (target.getAttribute('onclick').match(/confirm\s*\(\s*['"]([^'"]*)['"]\s*\)/i)?.[1] || '') : '');

        const ok = await open(message || 'Are you sure?');
        if (!ok) return;

        // Allow the next inline confirm(...) to auto-approve
        forceNextConfirm = true;

        // Trigger the original action:
        reentryGuard = true;
        try {
            // postLink form? submit it; else click the element again
            const plForm = findPostLinkForm(target);
            if (plForm) {
                plForm.submit();
            } else if (target.tagName === 'A' && target.href) {
                // re-click preserves default behavior (incl. inline onclick chain)
                target.click();
            } else if (target.type === 'submit') {
                target.closest('form')?.submit();
            } else {
                target.click();
            }
        } finally {
            // tiny delay to clear guard after event loop ensures the re-click went through
            setTimeout(() => { reentryGuard = false; }, 0);
        }
    }, true); // capture!
})();
