
// webroot/js/ui-confirm.js
(function () {
    // ---- openConfirm helper (personalises title/message/buttons) ----
    // webroot/js/ui-confirm.js (inside your IIFE)
    window.openConfirm = function ({
                                       title,
                                       message,
                                       okLabel = 'OK',
                                       okClass = 'btn-danger',     // e.g. 'btn-danger' | 'btn-primary'
                                       cancelLabel = 'Cancel',
                                       cancelClass = 'btn-outline',
                                       icon,                       // optional icon URL
                                       onConfirm = null
                                   } = {}) {
        const modal    = document.getElementById('appConfirmModal');
        if (!modal) return;

        const titleEl  = modal.querySelector('#confirmTitle');
        const msgEl    = modal.querySelector('#appConfirmText');
        const iconEl   = modal.querySelector('.confirm-icon');
        const okBtn    = document.getElementById('appConfirmOk');
        const cancelBtn= document.getElementById('appConfirmCancel');

        if (title)   titleEl.textContent = title;
        if (message) msgEl.textContent   = message;
        if (icon)    iconEl.src          = icon;

        okBtn.textContent = okLabel;
        okBtn.className   = 'btn pill ' + okClass;

        if (cancelBtn){
            cancelBtn.textContent = cancelLabel;
            cancelBtn.className   = 'btn pill ' + cancelClass;
        }

        // reset old OK listeners
        okBtn.replaceWith(okBtn.cloneNode(true));
        const freshOk = document.getElementById('appConfirmOk');

        if (typeof onConfirm === 'function') {
            freshOk.addEventListener('click', () => {
                onConfirm();
                ModalStack?.hide?.(modal) || (modal.style.display = 'none');
            }, { once: true });
        } else {
            freshOk.addEventListener('click', () => {
                ModalStack?.hide?.(modal) || (modal.style.display = 'none');
            }, { once: true });
        }

        ModalStack?.show?.(modal) || (modal.style.display = 'flex');
        freshOk.focus();
    };

// delegated [data-confirm] handler — add cancelLabel + icon support
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-confirm]');
        if (!el) return;

        e.preventDefault();

        const href   = el.getAttribute('href') || el.dataset.follow || '#';
        const method = (el.dataset.method || '').toLowerCase();

        openConfirm({
            title:        el.dataset.title        || 'Please confirm',
            message:      el.dataset.message      || '',
            okLabel:      el.dataset.okLabel      || 'OK',
            okClass:      el.dataset.okClass      || 'btn-danger',
            cancelLabel:  el.dataset.cancelLabel  || 'Cancel',
            cancelClass:  el.dataset.cancelClass  || 'btn-outline',
            icon:         el.dataset.icon         || el.dataset.iconSrc,
            onConfirm: () => {
                if (method === 'post') {
                    const token = document.querySelector('meta[name="csrfToken"]')?.content || '';
                    const form  = document.createElement('form');
                    form.method = 'POST'; form.action = href;
                    const csrf  = document.createElement('input');
                    csrf.type='hidden'; csrf.name='_csrfToken'; csrf.value=token;
                    form.appendChild(csrf); document.body.appendChild(form); form.submit();
                } else {
                    window.location.href = href;
                }
            }
        });
    });


    // ---- small util to POST (for logout etc.) with Cake's CSRF ----
    function postTo(url) {
        const token = document.querySelector('meta[name="csrfToken"]')?.content || '';
        const form  = document.createElement('form');
        form.method = 'POST';
        form.action = url;

        const csrf = document.createElement('input');
        csrf.type  = 'hidden';
        csrf.name  = '_csrfToken';
        csrf.value = token;
        form.appendChild(csrf);

        document.body.appendChild(form);
        form.submit();
    }

    // ---- delegated handler for any element with data-confirm ----
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-confirm]');
        if (!el) return;

        e.preventDefault();

        const href   = el.getAttribute('href') || el.dataset.follow || '#';
        const method = (el.dataset.method || '').toLowerCase();

        openConfirm({
            title:   el.dataset.title   || 'Please confirm',
            message: el.dataset.message || '',
            okLabel: el.dataset.okLabel || 'OK',
            okClass: el.dataset.okClass || 'btn-danger',
            icon:    el.dataset.icon    || el.dataset.iconSrc, // optional
            onConfirm: () => {
                if (method === 'post') postTo(href);
                else window.location.href = href;
            }
        });
    });
})();


