<?php
/**
 * Element: Assign Support Worker Modal (guardian-style combobox)
 *
 * Expects:
 * - array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * - string $csrf
 *
 * Include this ONCE on a page that can open the modal.
 */
$allSupportWorkers = $allSupportWorkers ?? [];
$csrf = (string)($csrf ?? '');
$todayYmd = (new \DateTimeImmutable('today'))->format('Y-m-d');
?>

<div class="modal-overlay" id="assignSWModal" style="display:none;">
    <div class="modal-content">

    <header class="modal-header">
            <h2 class="modal-title"><?= __('Assign Support Worker') ?></h2>
            <button type="button" class="modal-close" data-close-modal="assignSWModal" aria-label="<?= h(__('Close')) ?>">×</button>
        </header>

        <div class="modal-body">
            <form id="psw_form" novalidate>
                <input type="hidden" name="participant_id" id="psw_participant_id">
                <input type="hidden" id="psw_context" value=""> <!-- 'index' | 'profile' set by opener -->
                <div class="muted" id="psw_participant_label" style="margin-bottom:10px;"></div>

                <!-- Searchable combobox -->
                <label class="rf-label" for="swcombo_input"><?= __('Support Worker*') ?></label>
                <div class="combo" id="swcombo">
                    <input
                        class="rf-input"
                        id="swcombo_input"
                        type="text"
                        placeholder="<?= __('Type a name or email…') ?>"
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-owns="swcombo_list"
                    />
                    <button type="button" class="combo-clear" id="swcombo_clear" aria-label="<?= __('Clear selection') ?>" hidden>×</button>
                    <input type="hidden" id="psw_account_id" name="account_id" />
                    <ul class="combo-list" id="swcombo_list" role="listbox" hidden></ul>
                </div>

                <!-- Dates with inline validation messages -->
                <div class="grid-2" style="margin-top:12px;">
                    <div>
                        <label class="rf-label" for="psw_start"><?= __('Start date*') ?></label>
                        <?php /* Enforce 4-digit year in browsers via max */ ?>
                        <input
                            class="rf-input"
                            id="psw_start"
                            name="start_date"
                            type="date"
                            value="<?= h($todayYmd) ?>"
                            max="9999-12-31"
                        >
                        <small class="field-error" id="psw_start_err" hidden></small>
                    </div>
                    <div>
                        <label class="rf-label rf-label--nowrap" for="psw_end">
                            <?= __('End date') ?>
                            <span class="rf-optional">(<?= __('optional') ?>)</span>
                        </label>
                        <?php /* Enforce 4-digit year in browsers via max */ ?>
                        <input
                            class="rf-input"
                            id="psw_end"
                            name="end_date"
                            type="date"
                            max="9999-12-31"
                        >
                        <small class="field-error" id="psw_end_err" hidden></small>
                    </div>
                </div>
            </form>
        </div>

        <footer class="modal-footer">
            <button class="btn rf-btn" id="psw_submit" type="button" disabled><?= __('Assign') ?></button>
            <button class="btn rf-btn" data-close-modal="assignSWModal" type="button"><?= __('Cancel') ?></button>
        </footer>
    </div>
</div>

<style>
    /* after (scoped to this modal only) */
    #assignSWModal.modal-overlay{
        position:fixed; inset:0; background:rgba(17,24,39,.45);
        display:flex; align-items:center; justify-content:center; z-index:1000;
    }
    /* exact same visual width as Assign Guardian */
    #assignSWModal .modal-content{
        background:#fff; border-radius:14px;
        width:92%;                /* fluid until it hits the cap */
        max-width:520px;          /* match Guardian */
        box-shadow:0 10px 40px rgba(0,0,0,.15);
    }
    .modal-header, .modal-footer{ padding:12px 14px; border-bottom:1px solid #eee; }
    .modal-footer{ border-top:1px solid #eee; border-bottom:0; display:flex; gap:8px; justify-content:flex-end; }
    .modal-body{ padding:14px; }
    .modal-close{ background:none; border:0; font-size:1.4rem; cursor:pointer; }

    .rf-input{ width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:8px 36px 8px 10px; }
    .rf-input.has-value{ padding-right:36px; }
    .rf-label{ display:block; font-weight:600; margin:6px 0 6px; }
    .muted{ color:#6b7280; }
    .grid-2{ display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .combo{ position:relative; }
    .combo-clear{ position:absolute; right:8px; top:25%; transform:translateY(-50%); width:24px; height:24px; border:0; border-radius:999px; background:transparent; color:#9ca3af; font-size:18px; line-height:1; cursor:pointer; }
    .combo-clear:hover{ color:#6b7280; background:#f3f4f6; }
    .combo-list{ position:absolute; left:0; right:0; top:calc(100% + 1px); list-style:none; margin:0; padding:6px 0; max-height:260px; overflow:auto; background:#fff; border:1px solid #e5e7eb; border-radius:10px; box-shadow:0 6px 18px rgba(0,0,0,.06); z-index:1010; }
    /* Match Guardian modal spacing/behavior */
    .combo{ padding-bottom:0 !important; margin-bottom:30px; } /* 30px space before Dates */
    .combo .rf-input{ margin:0 !important; display:block; }
    .combo.is-open .rf-input{
        border-bottom-left-radius:0;
        border-bottom-right-radius:0;
        border-bottom-color:transparent;   /* remove double-border seam */
    }
    .combo.is-open .combo-list{
        border-top-left-radius:0;
        border-top-right-radius:0;
    }
    /* item container – no divider, default normal weight */
    .combo-list li{
        padding:10px 12px;
        cursor:pointer;
        display:block;
        border:0 !important;
        font-weight:400;
    }
    /* stacked text */
    .combo-list li .opt{ display:flex; flex-direction:column; gap:2px; }
    /* name: bold */
    .combo-list li .name{ font-weight:600; line-height:1.25; }

    /* email: smaller + muted, never bold */
    .combo-list li .email{
        font-weight:400 !important;
        color:#6b7280;
        font-size:.9em;
        line-height:1.25;
        overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
    }
    .combo-list li.is-active, .combo-list li:hover{ background:#f3f4f6; }
    .combo-empty, .combo-loading{ padding:8px 10px; color:#6b7280; }
    .combo-hint{ margin-top:6px; font-size:.9em; }
    .combo mark{ background:#ffe08a; border-radius:3px; padding:0 2px; }

    /* --- SW combobox: same caret/spacing as Guardian --- */
    #assignSWModal #swcombo { position: relative; }

    /* solid caret, same size/position as Guardian */
    #assignSWModal #swcombo::after{
        content:"";
        position:absolute;
        right:17px;             /* aligns with Relationship select */
        top:50%;
        margin-top:-4px;        /* centers 8px high triangle */
        width:0; height:0;
        border-left:6px solid transparent;
        border-right:7px solid transparent;
        border-top:8px solid #d1d1d1;
        pointer-events:none;
        z-index:1;
    }

    /* purple caret while focused/open (parity with select) */
    #assignSWModal #swcombo:focus-within::after,
    #assignSWModal #swcombo.is-open::after{
        border-top-color:#7c3aed;
    }

    /* input padding to leave room for caret/× */
    #assignSWModal #swcombo .rf-input{ padding-right:36px; }

    /* when a value is selected, hide caret so the × "replaces" it */
    #assignSWModal #swcombo.has-value::after{ display:none; }

    /* position the × exactly where the caret sits */
    #assignSWModal #swcombo .combo-clear{
        right:17px;            /* same as caret */
        top:50%;
        transform:translateY(-50%);
    }

    /* match Guardian focus ring */
    #assignSWModal #swcombo .rf-input:focus,
    #assignSWModal #swcombo.is-open .rf-input{
        outline:none;
        border-color:#7c3aed;
        box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }

    /* Inline error styling */
    .field-error{ color:#b91c1c; display:block; margin-top:4px; font-size:.85rem; }
    /* keep "(optional)" on the same line */
    .rf-label--nowrap{
        white-space: nowrap;          /* never wrap the end-date label */
        display: block;        /* makes nowrap more predictable in grid cells */
        max-width: 100%;              /* avoid overflowing the grid cell */
        overflow: hidden;             /* if it still can’t fit, clip instead of wrapping */
        text-overflow: ellipsis;      /* show … instead of wrapping */
    }

    .rf-label .rf-optional{
        font-weight: 400;
        white-space: nowrap;          /* ensure the parentheses themselves never break */
    }

    /* Confirm modal must always be on top of nested modals */
    #appConfirmModal.modal-overlay { z-index: 2147483647 !important; }

</style>

<script>
    (() => {
        // ----- Server data -----
        const ALL_SW = <?= json_encode($allSupportWorkers, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        window.ALL_SUPPORT_WORKERS = Array.isArray(ALL_SW) ? ALL_SW : [];

        const CSRF  = <?= json_encode($csrf) ?> || (document.querySelector('meta[name="csrfToken"]')?.content || '');
        const TODAY = new Date('<?= h($todayYmd) ?>T00:00:00');

        // Texts
        const T_TYPE        = <?= json_encode(__('Type to search. ↑/↓ to navigate, Enter to select.')) ?>;
        const T_SHOW        = <?= json_encode(__('Showing all available support workers. Type to filter.')) ?>;
        const T_NONE        = <?= json_encode(__('No available support workers to assign.')) ?>;
        const T_NOMATCH     = <?= json_encode(__('No matches. Try another search.')) ?>;
        const T_PLEASE_PICK = <?= json_encode(__('Please choose a support worker from the dropdown.')) ?>;
        const T_FAILED_SAVE = <?= json_encode(__('Could not create link.')) ?>;

        // Validation texts
        const E_FMT_START = 'Start date must be YYYY-MM-DD with a 4-digit year.';
        const E_FMT_END   = 'End date must be YYYY-MM-DD with a 4-digit year.';
        const E_INV_START = 'Invalid start date.';
        const E_INV_END   = 'Invalid end date.';
        const E_ORDER     = 'End date must be later than start date.';

        // ----- Small helpers -----
        const $  = (s,r=document)=>r.querySelector(s);
        const $$ = (s,r=document)=>Array.from(r.querySelectorAll(s));
        const escapeHtml = s=>String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        // Format "YYYY-MM-DD" -> "DD/MM/YYYY" for display
        const toDMY = (val) => {
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(val || '').trim());
            return m ? `${m[3]}/${m[2]}/${m[1]}` : (val || '');
        };

        // ----- Elements -----
        const modal    = $('#assignSWModal');
        const input    = $('#swcombo_input', modal);
        const list     = $('#swcombo_list', modal);
        const clearBtn = $('#swcombo_clear', modal);
        const hidden   = $('#psw_account_id', modal);
        const submit   = $('#psw_submit', modal);
        const ctxEl    = $('#psw_context', modal);

        const startEl  = $('#psw_start', modal);
        const endEl    = $('#psw_end', modal);
        const startErr = $('#psw_start_err', modal);
        const endErr   = $('#psw_end_err', modal);
        const labelEl  = $('#psw_participant_label', modal);

        // --- Confirm modal: portal to <body> + topmost z-index ---
        function ensureConfirmOnTop(){
            const m = document.getElementById('appConfirmModal');
            if (!m) return;
            if (!m.__portedToBody) {
                document.body.appendChild(m);
                m.__portedToBody = true;
            }
            m.style.position = 'fixed';
            m.style.zIndex = '2147483647';
        }

        // Use confirm_modal if present, otherwise native confirm
        async function confirmViaAppModal(
            message,
            {
                title = <?= json_encode(__('Confirm support worker assignment')) ?>,
                okText = <?= json_encode(__('OK')) ?>,
                cancelText = <?= json_encode(__('Cancel')) ?>
            } = {}
        ){
            const cModal = document.getElementById('appConfirmModal');
            const textEl = document.getElementById('appConfirmText');
            const okBtn  = document.getElementById('appConfirmOk');

            if (!cModal || !textEl || !okBtn) return window.confirm(message);

            // ----- find or create a title element -----
            const titleSelectors = [
                '.modal-header .modal-title',
                '.modal-title',
                '#appConfirmTitle',
                '[data-confirm-title]',
                '.dialog-title',
                '.rf-modal-title',
                'h2', 'h3'
            ];
            let titleEl = null;
            for (const sel of titleSelectors) {
                const el = cModal.querySelector(sel);
                if (el) { titleEl = el; break; }
            }
            if (!titleEl) {
                // Create a header/title if your confirm modal doesn't have one
                const header = cModal.querySelector('.modal-header') || cModal.querySelector('.modal-body') || cModal;
                titleEl = document.createElement('h3');
                titleEl.id = 'appConfirmTitle';
                titleEl.className = 'modal-title';
                header.prepend(titleEl);
            }
            titleEl.textContent = String(title || '');

            // ----- standard setup -----
            textEl.textContent = String(message ?? '');
            okBtn.textContent  = okText;
            cModal.querySelectorAll('[data-close-modal="appConfirmModal"]').forEach(btn => {
                if (btn !== okBtn) btn.textContent = cancelText;
            });

            // make sure confirm sits on top
            (function ensureConfirmOnTop(){
                if (!cModal.__portedToBody) {
                    document.body.appendChild(cModal);
                    cModal.__portedToBody = true;
                }
                cModal.style.position = 'fixed';
                cModal.style.zIndex = '2147483647';
            })();

            const show = () => (window.ModalStack ? window.ModalStack.show(cModal) : (cModal.style.display = 'flex'));
            const hide = () => (window.ModalStack ? window.ModalStack.hide(cModal) : (cModal.style.display = 'none'));

            return new Promise(resolve => {
                const onOk      = () => close(true);
                const onCancel  = () => close(false);
                const onOverlay = e => { if (e.target === cModal) close(false); };
                const onKey     = e => {
                    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(false); }
                    if (e.key === 'Enter')  { e.preventDefault(); close(true); }
                };
                const cleanup = () => {
                    okBtn.removeEventListener('click', onOk);
                    cModal.querySelectorAll('[data-close-modal="appConfirmModal"]').forEach(btn => {
                        if (btn !== okBtn) btn.removeEventListener('click', onCancel);
                    });
                    cModal.removeEventListener('click', onOverlay);
                    document.removeEventListener('keydown', onKey, true);
                };
                const close = ans => { cleanup(); hide(); resolve(!!ans); };

                okBtn.addEventListener('click', onOk, { once:true });
                cModal.querySelectorAll('[data-close-modal="appConfirmModal"]').forEach(btn => {
                    if (btn !== okBtn) btn.addEventListener('click', onCancel, { once:true });
                });
                cModal.addEventListener('click', onOverlay);
                document.addEventListener('keydown', onKey, true);

                show();

                // In case your modal script rewrites the header on show, set once more.
                setTimeout(() => { try { titleEl.textContent = String(title || ''); okBtn.focus(); } catch {} }, 0);
            });
        }


        let preload   = window.ALL_SUPPORT_WORKERS || [];
        let baseItems = [];  // available for current participant (excludes already-linked)
        let baseCount = 0;
        let items     = [];
        let active    = -1;
        let remoteTimer = null;
        let suppressOutsideCloseOnce = false;

        // Combo rendering
        function hi(text,q){
            if(!q) return escapeHtml(text);
            const re = new RegExp('('+q.replace(/[.*+?^${}()|[\\]\\\\]/g,'\\$&')+')','ig');
            return escapeHtml(text).replace(re,'<mark>$1</mark>');
        }
        function highlight(){
            $$('#swcombo_list li', modal).forEach((li,i)=>li.classList.toggle('is-active', i===active));
            const el = $('#swcombo_list li.is-active', modal); el && el.scrollIntoView({block:'nearest'});
        }
        function openList(){
            list.hidden = false;
            input.setAttribute('aria-expanded','true');
            // mark as a popover so ModalStack closes it first on ESC
            list.classList.add('open');
            list.setAttribute('data-popover', '');
        }

        function closeList(){
            // fully close + de-mark as popover
            list.hidden = true;
            input.setAttribute('aria-expanded','false');
            list.classList.remove('open');
            list.removeAttribute('data-popover');
        }

        // If ModalStack removes `.open` on ESC, finish the close (hidden/aria cleanup)
        new MutationObserver(() => {
            if (!list.classList.contains('open') && !list.hidden) {
                // ModalStack took the "popover" away; complete the close
                list.hidden = true;
                input.setAttribute('aria-expanded','false');
                list.removeAttribute('data-popover');
            }
        }).observe(list, { attributes: true, attributeFilter: ['class'] });

        function openFullOrCurrent(){
            const q = (input.value || '').trim();
            if (!q) render('', { open:true }); else openList();
        }

        input.addEventListener('click', () => {
            if (list.hidden) openFullOrCurrent(); else closeList();
        });
        // Close when clicking the backdrop (but not inside the dialog)
        if (modal) {
            modal.addEventListener('mousedown', (e) => {
                if (e.target === modal) {
                    // close the dropdown first if open
                    const listEl  = document.getElementById('swcombo_list');
                    const inputEl = document.getElementById('swcombo_input');
                    if (listEl && !listEl.hidden) {
                        listEl.hidden = true;
                        inputEl?.setAttribute('aria-expanded','false');
                    }
                    // then close the modal via stack
                    msClose(modal);
                }
            });
        }

        // Availability building
        function linkedIdsFor(pid){
            return $$('#swlist-'+pid+' .sw-item').map(li => parseInt(li.dataset.swid, 10));
        }
        function buildOptionsFor(pid){
            const linked = linkedIdsFor(pid);
            const pool   = preload && preload.length ? preload : [];
            return pool.filter(sw => !linked.includes(sw.id));
        }

        async function remoteSearch(q){
            const pid = String($('#psw_participant_id', modal)?.value || '');
            const base = <?= json_encode($this->Url->build(['controller'=>'ParticipantSupportWorkers','action'=>'typeaheadSupportWorkers'])) ?>;
            const url  = base + '?participant_id=' + encodeURIComponent(pid) + (q ? ('&q='+encodeURIComponent(q)) : '');
            const res  = await fetch(url, { headers:{ 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest' }});
            let data={}; try{ data = JSON.parse(await res.text()); }catch{}
            const arr = Array.isArray(data.items) ? data.items : [];
            return arr.map(x => ({ id:Number(x.id||0), label:String(x.label||''), email:String(x.email||'') }));
        }

        // List render
        function render(q, { open = false } = {}) {
            list.innerHTML = '';

            if (!items.length) {
                const isFiltering = (q && q.trim().length > 0);
                const msg = (baseCount === 0 && !isFiltering)
                    ? '<?= __('No available support workers to assign.') ?>'
                    : '<?= __('No matches. Try another search.') ?>';
                list.innerHTML = `<li class="combo-empty" aria-disabled="true">${escapeHtml(msg)}</li>`;
            } else {
                list.innerHTML = items.map((it,i)=>{
                    const rawLabel = String(it.label||'');
                    const rawEmail = String(it.email||'');
                    const mEmail   = rawLabel.match(/—\s*([^\s<>@]+@[^\s<>@]+)/);
                    const email    = rawEmail || (mEmail ? mEmail[1] : '');
                    const name     = rawLabel.replace(/\s*—\s*[^\s<>@]+@[^\s<>@]+.*$/, '').trim();

                    return `
                        <li role="option" id="swopt_${it.id}" data-i="${i}" class="${i===active?'is-active':''}">
                          <div class="opt">
                            <div class="name">${hi(name, q)}</div>
                            ${email ? `<div class="email">${hi(email, q)}</div>` : ``}
                          </div>
                        </li>`;
                }).join('');

                $$('#swcombo_list li', modal).forEach(li=>{
                    li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i,10); highlight(); });
                    li.addEventListener('mousedown', (e)=>{ e.preventDefault(); pick(parseInt(li.dataset.i,10)); });
                });
            }

            if (open) openList(); else closeList();
        }

        async function bootstrapList(pid){
            if (preload && preload.length){
                baseItems = buildOptionsFor(pid);
                items     = baseItems.slice(0,50);
                baseCount = baseItems.length;
                active    = items.length ? 0 : -1;
                render('', { open: false });  // build but DO NOT open
            } else {
                const linked = linkedIdsFor(pid);
                const results = await remoteSearch('');
                baseCount = results.filter(sw => linked.indexOf(sw.id) === -1).length;
                items = results.filter(sw => linked.indexOf(sw.id) === -1).slice(0,50);
                active = items.length ? 0 : -1;
                render('', { open: false });  // keep closed
            }
        }

        function showClear(show){
            clearBtn.hidden = !show;
            input.classList.toggle('has-value', !!show);
            // also toggle on the wrapper so CSS can hide the caret
            document.getElementById('swcombo')?.classList.toggle('has-value', !!show);
        }

        // ---- Date validation helpers ----
        function clampYearTo4(el){
            // Only if value begins with >4 digits: cut it down to 4
            const v = el.value || '';
            // Examples to handle: "12345-01-01", "12345678-12-31"
            if (/^\d{5,}-/.test(v)){
                el.value = v.replace(/^(\d{4})\d+-(\d{2}-\d{2})$/, '$1-$2');
            }
        }
        function parseYMD(val){
            if(!val) return null;
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(val);
            if(!m) return null;
            const y = +m[1], mo=+m[2]-1, d=+m[3];
            const dt = new Date(Date.UTC(y,mo,d));
            if (dt.getUTCFullYear()!==y || dt.getUTCMonth()!==mo || dt.getUTCDate()!==d) return null;
            return {y, mo:mo+1, d, date: dt};
        }
        function showErr(el, msg){
            if (msg){ el.textContent = msg; el.hidden = false; }
            else { el.textContent = ''; el.hidden = true; }
        }
        function validateDates(){
            let ok = true;
            clampYearTo4(startEl); clampYearTo4(endEl);

            const sVal = startEl?.value?.trim() || '';
            const eVal = endEl?.value?.trim() || '';

            if (sVal && !/^(\d{4})-\d{2}-\d{2}$/.test(sVal)){ showErr(startErr, E_FMT_START); ok=false; } else { showErr(startErr, ''); }
            if (eVal && !/^(\d{4})-\d{2}-\d{2}$/.test(eVal)){ showErr(endErr,   E_FMT_END);   ok=false; } else if(!eVal){ showErr(endErr, ''); }

            const sObj = sVal ? parseYMD(sVal) : null;
            const eObj = eVal ? parseYMD(eVal) : null;

            if (sVal && !sObj){ showErr(startErr, E_INV_START); ok=false; }
            if (eVal && !eObj){ showErr(endErr,   E_INV_END);   ok=false; }

            if (sObj && eObj){
                if (eObj.date.getTime() <= sObj.date.getTime()){
                    showErr(endErr, E_ORDER); ok=false;
                } else if (!endErr.hidden && endErr.textContent === E_ORDER) {
                    showErr(endErr, '');
                }
            }
            return ok;
        }
        function updateSubmitState(){
            const hasSelection = !!hidden.value;
            const datesOK = validateDates();
            if (hasSelection && datesOK) submit?.removeAttribute('disabled');
            else submit?.setAttribute('disabled','disabled');
        }

        function pick(i){
            if (i<0 || !items[i]) return;
            const it = items[i];
            input.value  = it.label;   // name only
            hidden.value = it.id;
            showClear(true);
            closeList();
            updateSubmitState();
        }
        function clearSelection(){
            hidden.value = '';
            input.value  = '';
            showClear(false);
            const pid = String($('#psw_participant_id', modal)?.value || '');
            bootstrapList(pid);
            updateSubmitState();
            input.focus();
        }

        // Public API so the opener can prep the list/focus + set context
        window.SWCombo = {
            resetForParticipant(pid, ctx){ // ctx: 'index' | 'profile'
                const pidStr = String(pid || '');
                if (preload && preload.length){
                    baseItems = buildOptionsFor(pidStr);
                    items     = baseItems.slice(0,50);
                    baseCount = baseItems.length;
                } else {
                    baseItems = []; items = []; baseCount = 0;
                }
                active = items.length ? 0 : -1;
                hidden.value = ''; input.value = '';
                showClear(false);

                // ensure no "(#123)" is shown in the modal label
                if (labelEl) {
                    labelEl.textContent = (labelEl.textContent || '').replace(/\s*\(#\d+\)\s*$/, '');
                }

                // context
                if (ctxEl) ctxEl.value = ctx || '';

                // reset dates + errors
                if (startEl) startEl.value = '<?= h($todayYmd) ?>';
                if (endEl)   endEl.value   = '';
                showErr(startErr, ''); showErr(endErr, '');
                updateSubmitState();
            },
            openInitialListForParticipant: async (pid)=>{
                suppressOutsideCloseOnce = true;
                await bootstrapList(String(pid || ''));
                setTimeout(()=> input.focus(), 0);
            }
        };

        input.addEventListener('focus', () => {
            if (!baseItems.length && preload.length) {
                const pid = String($('#psw_participant_id', modal)?.value || '');
                // prepare options quietly
                bootstrapList(pid); // bootstrapList keeps list closed now
            }
        });

        // Typing (local/remote) – keep list OPEN while typing
        input.addEventListener('input', ()=>{
            if (hidden.value) { hidden.value=''; showClear(false); }
            updateSubmitState();

            const q = input.value || '';
            if (preload && preload.length){
                const qq = q.trim().toLowerCase();
                items = !qq ? baseItems.slice(0,50) : baseItems.filter(sw=>{
                    const em=(sw.email||'').toLowerCase();
                    return sw.label.toLowerCase().includes(qq) || em.includes(qq) || String(sw.id).includes(qq);
                }).slice(0,50);
                active = items.length ? 0 : -1;
                render(q, { open:true });
            } else {
                if (remoteTimer) clearTimeout(remoteTimer);
                remoteTimer = setTimeout(async ()=>{
                    if (q !== input.value) return;
                    const pid = String($('#psw_participant_id', modal)?.value || '');
                    const linked = linkedIdsFor(pid);
                    const results = await remoteSearch(q);
                    items = results.filter(sw => linked.indexOf(sw.id) === -1).slice(0,50);
                    active = items.length ? 0 : -1;
                    render(q, { open:true });
                }, 150);
            }
        });

        // Arrows/enter/escape
        input.addEventListener('keydown', (e)=>{
            const hasQuery = (input.value||'').trim().length > 0;

            if ((e.key==='ArrowDown' || e.key==='ArrowUp') && !hasQuery) {
                // Don’t open the list if there’s no query
                e.preventDefault();
                return;
            }

            if (e.key==='ArrowDown'){ e.preventDefault(); if(items.length){ active=Math.min(items.length-1,active+1); highlight(); if (list.hidden && hasQuery) render(input.value, {open:true}); } }
            if (e.key==='ArrowUp'){   e.preventDefault(); if(items.length){ active=Math.max(0,active-1);           highlight(); if (list.hidden && hasQuery) render(input.value, {open:true}); } }
            if (e.key==='Enter'){     e.preventDefault(); pick(active>=0?active:0); }
        });


        // Click-away
        document.addEventListener('click', (e)=>{
            if (suppressOutsideCloseOnce){ suppressOutsideCloseOnce=false; return; }
            if (!$('#swcombo', modal).contains(e.target)) closeList();
        });

        clearBtn.addEventListener('click', clearSelection);

        // Live validation on date changes (and clamp year)
        [startEl, endEl].forEach(el=>{
            el?.addEventListener('input', ()=>{ clampYearTo4(el); updateSubmitState(); });
            el?.addEventListener('change', ()=>{ clampYearTo4(el); updateSubmitState(); });
        });

        // ---- Submit: POST addLink, after validation ----
        $('#psw_submit', modal)?.addEventListener('click', async ()=>{
            if (!hidden.value) { alert(T_PLEASE_PICK); return; }
            if (!validateDates()){ updateSubmitState(); return; }

            const pid   = $('#psw_participant_id', modal)?.value || '';
            const aid   = hidden.value;
            let   start = startEl?.value || '';
            const end   = endEl?.value   || '';
            const ctx   = (ctxEl?.value || '').toLowerCase(); // 'index' | 'profile'

            if (!aid || !pid) { alert(T_PLEASE_PICK); return; }
            if (!start){ start = '<?= h($todayYmd) ?>'; if (startEl) startEl.value = start; }

            // --- Confirm before assigning (format "Name (email)") ---
            const aidStr = String(aid);

            // Build display as "Name (email)" using known pools first; fall back to parsing input label
            let swDisplay = '';
            try {
                const pools = [items, baseItems, preload].filter(Boolean);
                for (const pool of pools) {
                    const f = pool.find(x => String(x.id) === aidStr);
                    if (f) {
                        const rawLabel = String(f.label || '');
                        const parsedEmail = (rawLabel.match(/—\s*([^\s<>@]+@[^\s<>@]+)/) || [])[1] || '';
                        const email = String(f.email || parsedEmail || '');
                        const name  = rawLabel.replace(/\s*—\s*[^\s<>@]+@[^\s<>@]+.*$/, '').trim() || rawLabel.trim();
                        swDisplay = email ? `${name} (${email})` : name;
                        break;
                    }
                }
            } catch {}

            // Fallback: parse the input field value "Name — email ..."
            if (!swDisplay) {
                const raw = (input?.value || '').trim();
                const email = (raw.match(/—\s*([^\s<>@]+@[^\s<>@]+)/) || [])[1] || '';
                const name  = raw.replace(/\s*—\s*[^\s<>@]+@[^\s<>@]+.*$/, '').trim() || raw;
                swDisplay   = email ? `${name} (${email})` : name;
            }

            // Participant label (strip leading "Participant:")
            const partLabel = (labelEl?.textContent || '').trim().replace(/^<?= preg_quote(__('Participant:'), '/') ?>\s*/i, '');
            const startDMY = toDMY(start);
            const endDMY   = toDMY(end);

            const datePart = end
                ? ' <?= __('from') ?> ' + startDMY + ' <?= __('to') ?> ' + endDMY
                : ' <?= __('starting') ?> ' + startDMY;

            const msg = <?= json_encode(__('Assign {0} to {1}{2}?')) ?>
                .replace('{0}', swDisplay || <?= json_encode(__('the selected support worker')) ?>)
                .replace('{1}', partLabel || <?= json_encode(__('this participant')) ?>)
                .replace('{2}', datePart);


            const ok = await confirmViaAppModal(msg, {
                title: <?= json_encode(__('Confirm assignment')) ?>,
                okText: <?= json_encode(__('Assign')) ?>,
                cancelText: <?= json_encode(__('Cancel')) ?>
            });
            if (!ok) return;

            const body = new URLSearchParams({ account_id: aid, participant_id: pid, start_date: start, end_date: end });

            let res, raw='';
            try{
                res = await fetch(<?= json_encode($this->Url->build(['controller'=>'ParticipantSupportWorkers','action'=>'addLink'])) ?>, {
                    method:'POST', credentials:'same-origin',
                    headers:{
                        'X-CSRF-Token': CSRF,
                        'Content-Type':'application/x-www-form-urlencoded',
                        'Accept':'application/json',
                        'X-Requested-With':'XMLHttpRequest'
                    },
                    body: body.toString()
                });
                raw = await res.text();
            }catch(err){
                console.error('[SW addLink] network error', err);
                alert('Network error talking to server. Please check your localhost/server and try again.');
                return;
            }

            let payload={}; try{ payload=JSON.parse(raw);}catch{}
            if (!(res.ok && payload && payload.ok)) {
                let messages = [];
                if (payload && payload.errors){
                    const errs = payload.errors;
                    if (errs.start_date?.length){ showErr(startErr, errs.start_date[0]); messages.push('Start date: ' + errs.start_date[0]); }
                    if (errs.end_date?.length){   showErr(endErr,   errs.end_date[0]);   messages.push('End date: '   + errs.end_date[0]); }
                    if (errs.account_id?.length){ messages.push('Support worker: ' + errs.account_id[0]); }
                    if (errs.participant_id?.length){ messages.push('Participant: ' + errs.participant_id[0]); }
                }
                if (!messages.length && payload && payload.message) messages.push(String(payload.message));
                if (!messages.length) messages.push(`Server error (HTTP ${res.status})`);
                alert(messages.join('\n'));
                updateSubmitState();
                return;
            }

            // --- UI update in the calling page ---
            const L  = payload.link || {};
            const ul = document.getElementById('swlist-' + pid);
            if (ul){
                ul.querySelector('.pvm-note, .psv-note')?.remove();

                const fullName = ((L.first_name || '') + ' ' + (L.last_name || '')).trim();
                const display  = fullName || L.email || ('#' + L.account_id);

                const li = document.createElement('li');
                li.className = 'sw-item';
                li.setAttribute('data-swid', String(L.account_id));
                li.setAttribute('data-link-id', String(L.link_id || ''));

                const profileMarkup =
                    '<a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view']) ?>/'+L.account_id+'">' +
                    '<span class="pvm-person-name">'+escapeHtml(display)+'</span>' +
                    (L.email ? '<span class="pvm-person-email">'+escapeHtml(L.email)+'</span>' : '') +
                    '</a>';

                let indexRight = '';
                if (ctx === 'index') {
                    let isActive = true;
                    try {
                        if (L.end_date) {
                            const e = new Date(L.end_date + 'T00:00:00Z');
                            const todayUTC = new Date(Date.UTC(TODAY.getUTCFullYear(), TODAY.getUTCMonth(), TODAY.getUTCDate()));
                            isActive = e >= todayUTC;
                        }
                    } catch {}
                    const statusClass = isActive ? 'chip chip-green' : 'chip chip-grey';
                    const startDisp = L.start_date ? new Date(L.start_date).toLocaleDateString(undefined, {month:'short', day:'numeric', year:'2-digit'}) : '—';
                    const endDisp   = L.end_date   ? new Date(L.end_date).toLocaleDateString(undefined, {month:'short', day:'numeric', year:'2-digit'})   : '—';

                    indexRight =
                        `<div class="sw-right">
              <span class="chip"><?= __('Start:') ?> ${escapeHtml(startDisp)}</span>
              <span class="chip"><?= __('End:') ?> ${escapeHtml(endDisp)}</span>
              <span class="${statusClass}">${isActive ? <?= json_encode(__('Active')) ?> : <?= json_encode(__('Ended')) ?>}</span>
              <button class="link danger js-psw-remove" type="button" data-link-id="${String(L.link_id||'')}"><?= __('Remove') ?></button>
            </div>`;
                }

                li.innerHTML = (ctx === 'index')
                    ? (`<div class="sw-left">${profileMarkup}</div>${indexRight}`)
                    : (profileMarkup);

                ul.appendChild(li);

                const card = ul.closest('.gp-card') || ul.closest('.pvm-field');
                const hdrBtn = card?.querySelector('.psv-connect-btn, .pvm-connect-btn.js-open-assign-sw');
                if (hdrBtn) { hdrBtn.textContent = <?= json_encode(__('Connect another support worker')) ?>; hdrBtn.style.marginTop = '8px'; }
            }

            msClose(modal);
        });

        // Close modal buttons (use stack)
        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-close-modal="assignSWModal"]');
            if (btn) msClose(modal);
        });
    })();
</script>
