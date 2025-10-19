<?php
/**
 * Element: Assign Guardian Modal (stack-aware)
 *
 * Expects:
 * - array<int,array{id:int,label:string, email?:string}> $allGuardians
 * - string $csrf
 *
 * Include this ONCE on the host page (participants index or gp index).
 */
$allGuardians = $allGuardians ?? [];
$csrf = $csrf ?? '';
?>
<!-- Assign Guardian Modal -->
<div class="modal-overlay" id="assignModal" style="display:none;">
    <div class="modal-content" style="max-width:520px;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Connect Guardian') ?></h2>
            <button
                type="button"
                class="modal-close ico-btn"
                data-close-modal="assignModal"
                aria-label="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
            </button>
        </header>


        <div class="modal-body">
            <form id="assignForm">
                <input type="hidden" name="participant_id" id="am_participant_id">
                <div class="muted" id="am_participant_label" style="margin-bottom:10px;"></div>

                <!-- Searchable combobox with clear (×) -->
                <label class="rf-label" for="gcombo_input"><?= __('Guardian*') ?></label>
                <div class="combo" id="gcombo">
                    <input class="form-select gcombo-input" id="gcombo_input" type="text"
                           placeholder="<?= __('Type a name or email…') ?>" autocomplete="off"
                           role="combobox" aria-autocomplete="list" aria-expanded="false" aria-owns="gcombo_list" />
                    <!-- CLEAR BUTTON -->
                    <button type="button" class="combo-clear" id="gcombo_clear" aria-label="<?= __('Clear selection') ?>" hidden>×</button>
                    <input type="hidden" id="am_account_id" name="account_id" />
                    <ul class="combo-list" id="gcombo_list" role="listbox" hidden></ul>
                    <div class="combo-hint muted" id="gcombo_hint" style="display:none"></div>
                </div>

                <!-- Relationship dropdown (+ Other) -->
                <label class="rf-label" for="am_relationship_select" style="margin-top:30px;"><?= __('Relationship*') ?></label>
                <select class="form-select" id="am_relationship_select" name="relationship" required aria-required="true">
                <option value=""><?= __('Select…') ?></option>
                    <option value="Dad"><?= __('Dad') ?></option>
                    <option value="Mum"><?= __('Mum') ?></option>
                    <option value="Parent"><?= __('Parent') ?></option>
                    <option value="Guardian"><?= __('Guardian') ?></option>
                    <option value="Grandparent"><?= __('Grandparent') ?></option>
                    <option value="Sibling"><?= __('Sibling') ?></option>
                    <option value="Relative"><?= __('Relative') ?></option>
                    <option value="Support Coordinator"><?= __('Support Coordinator') ?></option>
                    <option value="GP"><?= __('GP') ?></option>
                    <option value="_other"><?= __('Other…') ?></option>
                </select>

                <!-- Shown only when “Other…” is selected -->
                <div class="rf-field" id="am_relationship_other_wrap" style="display:none; margin-top:8px;">
                    <input
                        class="rf-input"
                        id="am_relationship_other"
                        type="text"
                        maxlength="32"
                        inputmode="text"
                        pattern="^[^<>]{3,32}$"
                        placeholder="<?= __('Enter relationship') ?>"
                        aria-describedby="am_rel_hint am_rel_error"
                        required aria-required="true"
                    >
                    <small id="am_rel_hint" class="char-hint"></small>
                    <small id="am_rel_error" class="rf-error" style="display:none;"></small>
                </div>
            </form>
        </div>

        <footer class="modal-footer">
            <button class="btn rf-btn" data-close-modal="assignModal" type="button">
                <?= __('Cancel') ?>
            </button>
            <button class="btn rf-btn" id="am_submit" type="button" disabled><?= __('Add link') ?></button>
        </footer>
    </div>
</div>

<style>
    #assignModal.modal-overlay{
        position:fixed; inset:0; background:rgba(17,24,39,.45);
        display:flex; align-items:center; justify-content:center;
    }
    #assignModal .modal-header{
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px 20px;
        border-bottom: 1px solid #eee;
    }
    #assignModal .modal-title{
        margin: 0;
        text-align: center;
        font-weight: 800;
        font-size: clamp(18px, 1.6vw, 22px);
        color: #2b2f33;
        width: 100%;
        pointer-events: none;
    }

    #assignModal .modal-content{
        background:#fff; border-radius:14px; width:92%; max-width:640px;
        box-shadow:0 10px 40px rgba(0,0,0,.15);
    }
    #assignModal .modal-header, #assignModal .modal-footer{
        padding:12px 14px; border-bottom:1px solid #eee;
    }
    #assignModal .modal-footer{
        border-top:1px solid #eee; border-bottom:0; display:flex; gap:8px; justify-content:flex-end;
    }
    #assignModal .modal-body{ padding:14px; }
    #assignModal .modal-close{
        position: absolute;
        top: 10px;
        right: 12px;
        width: 40px;
        height: 40px;
        padding: 8px;
        border: 0;
        background: transparent;
        border-radius: 999px;
        cursor: pointer;
    }
    #assignModal .modal-close .modal-x{
        display: block;
        width: 18px;
        height: 18px;
        object-fit: contain;
    }
    #assignModal .modal-close:hover,
    #assignModal .modal-close:focus-visible{
        background: #f3f4f6;       /* subtle hover like the participant modal */
        outline: none;
    }
    .rf-input{ width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:8px 36px 8px 10px; }
    .rf-input.has-value{ padding-right:36px; }
    .rf-label{ display:block; font-weight:600; margin:6px 0 6px; }
    .muted{ color:#6b7280; }

    .combo { position: relative; }
    .combo-clear{ position:absolute; right:36px; top:25%; transform:translateY(-50%); width:24px; height:24px; border:0; border-radius:999px; background:transparent; color:#9ca3af; font-size:18px; line-height:1; cursor:pointer; }
    .combo-clear:hover{ color:#6b7280; background:#f3f4f6; }
    /* Make the guardian input look like the same "select" used elsewhere */
    #assignModal .combo .rf-input{
        width:100%;
        border:1px solid #e5e7eb;
        border-radius:10px;
        min-height:38px;

        /* match .form-select chevrons */
        appearance:none; -webkit-appearance:none; -moz-appearance:none;
        background:#fff;

        /* base padding leaves room for chevrons; clear button will expand it */
        padding:8px 36px 8px 10px;
    }
    /* When a value is chosen and the clear (×) shows, add more right padding */
    #assignModal .combo .rf-input.has-value{
        padding-right:68px; /* chevrons + clear */
    }
    /* Keep the clear button to the left of the chevrons */
    #assignModal .combo .combo-clear{
        right:36px; /* leaves the last ~28px for the chevrons area */
    }
    /* Focus ring parity with form-select */
    #assignModal .combo .rf-input:focus{
        outline:none;
        border-color:#cbd5e1;
    }
    #assignModal .modal-header.center-title .modal-close.ico-btn{
        position: absolute;
        right: 12px;
        top: 4px;
    }
    /* Open-state seam fix: same as before (hides the bottom border so list connects) */
    .combo.is-open .rf-input{
        border-bottom-left-radius:0;
        border-bottom-right-radius:0;
        border-bottom-color:transparent;
    }
    .combo.is-open .combo-list{
        border-top-left-radius:0;
        border-top-right-radius:0;
    }
    /* Make the text input visually consistent with selects (height/shape) */
    #assignModal .combo .rf-input{ border-radius:10px; min-height:38px; }
    .combo-list{ position: absolute; left: 0; right: 0; top: calc(100% + 1px); list-style: none; margin: 0; padding: 6px 0; max-height: 260px; overflow: auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; box-shadow: 0 6px 18px rgba(0,0,0,.06); z-index: 1010; }
    /* Kill margins/padding that can create a visual gap */
    .combo{ position:relative; padding-bottom:0 !important; }
    .combo .rf-input{ margin:0 !important; display:block; }
    .combo-list li{ padding:10px 12px; cursor:pointer; display:block; border:0 !important; font-weight:400; }
    .combo-list li .opt{ display:flex; flex-direction:column; gap:2px; }
    .combo-list li .name{ font-weight:600; line-height:1.25; }
    .combo-list li .email{ font-weight:400 !important; color:#6b7280; font-size:.9em; line-height:1.25; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .combo-list li .id{ margin-left: auto; opacity: .6; font-size: .85em; }
    .combo-list li.is-active, .combo-list li:hover{ background: #f3f4f6; }
    .combo-empty, .combo-loading{ padding: 8px 10px; color: #6b7280; }
    .combo-hint{ margin-top: 6px; font-size: .9em; }
    .combo mark{ background: #ffe08a; border-radius: 3px; padding: 0 2px; }
    /* Kill margins/padding that can create a visual gap */
    .combo{ position:relative; padding-bottom:0 !important; }
    .combo .rf-input{ margin:0 !important; display:block; }

    /* When the list is open, hide the double-border seam and square shared corners */
    .combo.is-open .rf-input{
        border-bottom-left-radius: 0;
        border-bottom-right-radius: 0;
        border-bottom-color: transparent;
    }
    .combo.is-open .combo-list{
        border-top-left-radius: 0;
        border-top-right-radius: 0;
    }
    .char-hint{ display:block; margin-top:4px; color:#6b7280; }
    .rf-error{ display:block; margin-top:4px; color:#b91c1c; }
    .rf-input.is-invalid{ border-color:#ef4444; }

    /* Guardian input should look exactly like a select */
    #assignModal .combo .gcombo-input{
        display:block;
        width:100%;
        min-height:38px;
        border-radius:10px;
        border:1px solid #d1d1d1;
        background:#fff;

        appearance:none; -webkit-appearance:none; -moz-appearance:none;
        background-image:none !important;   /* remove hollow chevron */

        padding:8px 36px 8px 10px;          /* keep space for caret */
        font:inherit;
        color:inherit;
    }

    /* Purple focus ring (same as Relationship select) */
    #assignModal .combo .gcombo-input:focus,
    #assignModal .combo.is-open .gcombo-input{
        outline:none;
        border-color:#7c3aed;
        box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }

    /* Seamless corners when open */
    #assignModal .combo.is-open .gcombo-input{
        border-bottom-left-radius:0;
        border-bottom-right-radius:0;
        border-bottom-color:transparent;
    }
    #assignModal .combo.is-open .combo-list{
        border-top-left-radius:0;
        border-top-right-radius:0;
    }
    /* Solid down-arrow caret for Guardian input */
    #assignModal #gcombo{ position:relative; }

    #assignModal #gcombo::after{
        content:"";
        position:absolute;
        right:17px;              /* was 12px */
        top:50%;
        margin-top:-4px;         /* centers an 8px tall triangle */
        width:0; height:0;
        border-left:6px solid transparent;
        border-right:7px solid transparent;
        border-top:8px solid #d1d1d1;
        pointer-events:none;
        z-index:1;
    }

    /* Purple caret while focused/open (parity with select) */
    #assignModal #gcombo:focus-within::after,
    #assignModal #gcombo.is-open::after{
        border-top-color:#7c3aed;
    }

    /* Clear button stays left of caret */
    #assignModal .combo .combo-clear{ right:36px; }

    /* When there is a value, keep extra room for the clear button */
    #assignModal .combo .gcombo-input.has-value{ padding-right:68px; }


    /* Put × in the exact caret position */
    #assignModal .combo .combo-clear{
        right:12px;                 /* same as caret */
        top:50%;
        transform:translateY(-50%);
    }

    /* Default padding for caret */
    #assignModal .combo .gcombo-input{ padding-right:36px; }

    /* When there is a value, keep extra room for the clear button */
    #assignModal .combo .gcombo-input.has-value { padding-right:68px; }

    /* Purple focus ring — match Relationship select focus */
    #assignModal .combo .gcombo-input:focus,
    #assignModal .combo.is-open .gcombo-input {
        outline: none;
        border-color: #7c3aed;                         /* purple border */
        box-shadow: 0 0 0 3px rgba(124, 58, 237, .15); /* same glow */
    }

    /* Seamless connection to dropdown when open */
    #assignModal .combo.is-open .gcombo-input {
        border-bottom-left-radius: 0;
        border-bottom-right-radius: 0;
        border-bottom-color: transparent;
    }
    #assignModal .combo.is-open .combo-list {
        border-top-left-radius: 0;
        border-top-right-radius: 0;
    }

    /* Keep your existing combo-list visuals */
    /* Hide the caret when a value is selected so we never show two icons */
    #assignModal #gcombo.has-value::after{ display:none; }

</style>

<script>
    // Expose guardian pool globally
    const ALL_GUARDIANS = <?= json_encode($allGuardians, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    window.ALL_GUARDIANS = Array.isArray(ALL_GUARDIANS) ? ALL_GUARDIANS : [];

    (function(){
        const CSRF = '<?= h($csrf) ?>' || (document.querySelector('meta[name="csrfToken"]')?.content || '');

        const T_PLEASE_CHOOSE   = <?= json_encode(__('Please choose a guardian from the dropdown.')) ?>;
        const T_COULD_NOT_CREATE= <?= json_encode(__('Could not create link.')) ?>;
        const T_REMOVE_LINK_Q   = <?= json_encode(__('Remove this link?')) ?>;
        const T_FAILED_REMOVE   = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_NONE_YET        = <?= json_encode(__('No guardians yet.')) ?>;
        const T_CONNECT_ANOTHER = <?= json_encode(__('Connect another guardian')) ?>;


        const T_EMPTY_NO_MATCH  = <?= json_encode(__('No matches. Try another search.')) ?>;
        const T_EMPTY_NONE_AVAIL= <?= json_encode(__('No available guardians to connect.')) ?>;

        const $ = (sel, root=document)=>root.querySelector(sel);
        const $$= (sel, root=document)=>Array.from(root.querySelectorAll(sel));

        function escapeHtml(s){return String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
        function parseJsonSafe(txt){try{return JSON.parse(txt);}catch{return {};}}

        // Force confirm modal to the very top (out of any parent stacking contexts)
        function ensureConfirmOnTop(){
            const m = document.getElementById('appConfirmModal');
            if (!m) return;
            // Move it to <body> once so it can always sit above nested modals
            if (!m.__portedToBody) {
                document.body.appendChild(m);
                m.__portedToBody = true;
            }
            // Make absolutely sure it wins the stacking order
            m.style.position = 'fixed';
            m.style.zIndex = '2147483647'; // max-ish
        }

        // Helper: always mount title INSIDE the dialog content (not the overlay)
        function __getConfirmContainers(modal){
            const content = modal.querySelector('.modal-content') || modal;       // dialog box
            let header = content.querySelector('.modal-header');
            if (!header) {
                header = document.createElement('header');
                header.className = 'modal-header';
                content.prepend(header);
            }
            let titleEl = header.querySelector('.modal-title');
            if (!titleEl) {
                titleEl = document.createElement('h3');
                titleEl.className = 'modal-title';
                header.prepend(titleEl);
            }
            return { content, header, titleEl };
        }

// Use confirm_modal if present, otherwise native confirm (supports title)
        // Use confirm_modal if present; otherwise native confirm
        async function confirmViaAppModal(
            message,
            {
                title      = <?= json_encode(__('Confirm assignment')) ?>,
                okText     = <?= json_encode(__('Assign')) ?>,
                cancelText = <?= json_encode(__('Cancel')) ?>,
                icon       = 'connect'   // default art for guardians
            } = {}
        ){
            const cModal = document.getElementById('appConfirmModal');
            const textEl = document.getElementById('appConfirmText');
            const okBtn  = document.getElementById('appConfirmOk');

            if (!cModal || !textEl || !okBtn) return window.confirm(message);

            // ----- Work inside the dialog content -----
            const content = cModal.querySelector('.modal-content') || cModal;
            const body    = content.querySelector('.modal-body')    || content;

            // 1) Hide built-in header so legacy heading/icon don’t show
            const topHeader = content.querySelector('.modal-header');
            if (topHeader) topHeader.style.display = 'none';

            // 2) Remove any existing body illustrations
            body.querySelectorAll('.modal-illustration, img.illustration, img[data-illustration], .dialog-illustration, img')
                .forEach(el => el.remove());

            // 3) Illustration FIRST
            const illoWrap = document.createElement('div');
            illoWrap.className = 'modal-illustration';
            illoWrap.style.cssText = 'display:flex;justify-content:center;margin:8px 0 2px;';
            const illoImg = document.createElement('img');
            illoImg.className = 'illustration';
            illoImg.style.cssText = 'max-width:96px;height:auto;';
            const ICONS = {
                connect: '<?= $this->Url->image("icons/connect.png") ?>',
                assign:  '<?= $this->Url->image("icons/assign.png") ?>',
                link:    '<?= $this->Url->image("icons/link.png") ?>',
                person:  '<?= $this->Url->image("icons/person-add.png") ?>'
            };
            illoImg.src = ICONS[icon] || ICONS.connect;
            illoImg.alt = icon || 'connect';
            illoWrap.appendChild(illoImg);
            body.prepend(illoWrap); // icon at the top

            // 4) Title (AFTER the icon)
            let bodyTitle = body.querySelector('.dialog-title, .modal-title, h2, h3');
            if (!bodyTitle) {
                bodyTitle = document.createElement('h2');
                bodyTitle.className = 'dialog-title';
            } else {
                bodyTitle.remove();
            }
            bodyTitle.textContent = String(title || '');
            illoWrap.insertAdjacentElement('afterend', bodyTitle);

            // 5) Message + buttons
            textEl.textContent = String(message ?? '');
            okBtn.textContent  = okText;
            okBtn.classList.remove('danger','btn-danger');
            okBtn.classList.add('primary');
            cModal.querySelectorAll('[data-close-modal="appConfirmModal"]').forEach(btn=>{
                if (btn !== okBtn) btn.textContent = cancelText;
                btn.classList.remove('danger','btn-danger');
            });

            // 6) Keep it above everything
            if (!cModal.__portedToBody) { document.body.appendChild(cModal); cModal.__portedToBody = true; }
            cModal.style.position = 'fixed';
            cModal.style.zIndex   = '2147483647';

            const show = () => (window.ModalStack ? window.ModalStack.show(cModal) : (cModal.style.display='flex'));
            const hide = () => (window.ModalStack ? window.ModalStack.hide(cModal) : (cModal.style.display='none'));

            return new Promise(resolve=>{
                const close     = ans => { cleanup(); hide(); resolve(!!ans); };
                const onOk      = () => close(true);
                const onCancel  = () => close(false);
                const onOverlay = e => { if (e.target === cModal) close(false); };
                const onKey     = e => { if (e.key==='Escape'){ e.preventDefault(); close(false); } if (e.key==='Enter'){ e.preventDefault(); close(true); } };
                function cleanup(){
                    okBtn.removeEventListener('click', onOk);
                    cModal.querySelectorAll('[data-close-modal="appConfirmModal"]').forEach(b=>{
                        if (b !== okBtn) b.removeEventListener('click', onCancel);
                    });
                    cModal.removeEventListener('click', onOverlay);
                    document.removeEventListener('keydown', onKey, true);
                }
                okBtn.addEventListener('click', onOk, { once:true });
                cModal.querySelectorAll('[data-close-modal="appConfirmModal"]').forEach(b=>{
                    if (b !== okBtn) b.addEventListener('click', onCancel, { once:true });
                });
                cModal.addEventListener('click', onOverlay);
                document.addEventListener('keydown', onKey, true);

                show();
                setTimeout(()=>{ try{ okBtn.focus(); }catch{} }, 0);
            });
        }


        // Use the global confirm modal if ui-confirm.js didn't already expose one.
// (No changes to confirm_modal.php needed.)
        if (!window.appConfirm) {
            (function () {
                const modal  = document.getElementById('appConfirmModal');
                const textEl = document.getElementById('appConfirmText');
                const okBtn  = document.getElementById('appConfirmOk');
                if (!modal || !textEl || !okBtn) return; // fallback: native confirm will be used

                window.appConfirm = function (message, opts = {}) {
                    const okText     = opts.okText     ?? <?= json_encode(__('OK')) ?>;
                    const cancelText = opts.cancelText ?? <?= json_encode(__('Cancel')) ?>;

                    textEl.textContent = String(message ?? '');
                    okBtn.textContent  = okText;
                    modal.querySelectorAll('[data-close-modal="appConfirmModal"]:not(#appConfirmOk)')
                        .forEach(btn => btn.textContent = cancelText);

                    try { window.ModalStack ? window.ModalStack.show(modal) : (modal.style.display = 'flex'); }
                    catch { modal.style.display = 'flex'; }

                    return new Promise((resolve) => {
                        const onOverlay = (e) => { if (e.target === modal) close(false); };
                        const onKey = (e) => {
                            if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(false); }
                            if (e.key === 'Enter')  { e.preventDefault(); close(true); }
                        };
                        const cleanup = () => {
                            document.removeEventListener('keydown', onKey, true);
                            modal.removeEventListener('click', onOverlay);
                        };
                        const close = (ans) => {
                            cleanup();
                            try { window.ModalStack ? window.ModalStack.hide(modal) : (modal.style.display = 'none'); }
                            catch { modal.style.display = 'none'; }
                            resolve(!!ans);
                        };

                        modal.addEventListener('click', onOverlay);
                        document.addEventListener('keydown', onKey, true);
                        okBtn.addEventListener('click', () => close(true), { once: true });
                        modal.querySelectorAll('[data-close-modal="appConfirmModal"]:not(#appConfirmOk)')
                            .forEach(btn => btn.addEventListener('click', () => close(false), { once: true }));

                        setTimeout(() => { try { okBtn.focus(); } catch {} }, 0);
                    });
                };
            })();
        }

        // ------- Relationship dropdown (+ Other) -------
        const relSelect     = $('#am_relationship_select');
        const relOtherWrap  = $('#am_relationship_other_wrap');
        const relOtherInput = $('#am_relationship_other');
        const relHint       = $('#am_rel_hint');
        const relErr        = $('#am_rel_error');
        const REL_MAX     = 32;
        const REL_MIN     = 3;
        // allow letters/digits/space and mild punctuation; we’ll also enforce “>=2 letters” later
        const REL_ALLOWED = /^[\p{L}\p{N}\s\.,;&\-()'\/]{0,32}$/u;

        // exact menu options (must match your <select> except "_other")
        const REL_ENUM = new Set([
            'Dad','Mum','Parent','Guardian','Grandparent','Sibling','Relative','Support Coordinator','GP'
        ]);

        // obvious junk to reject when Other is used
        const REL_BANNED = new Set(['n/a','na','none','nil','unknown','test','asdf','qwerty','???','???','zzz']);

        // helper: compact spaces, trim, and light title-case (keeps “GP” uppercased)
        function sanitiseRelationshipRaw(v){
            if (!v) return '';
            // normalise whitespace
            v = v.replace(/\s+/gu,' ').trim();

            // trim leading/trailing mild punctuation
            v = v.replace(/^[\s\.,;&\-()'\/]+|[\s\.,;&\-()'\/]+$/gu, '');

            // quick title-case that’s friendly to Unicode (words split on space or hyphen or slash)
            const ACRONYMS = new Set(['GP','NDIS']);
            const SMALL = new Set(['of','and','the','for','to','a','an','in','on','at','by','or']);
            v = v.split(/([\/\-]|\s)/u).map((tok, i) => {
                if (/^[\/\-]|\s$/u.test(tok)) return tok;               // keep delimiters
                const upper = tok.toUpperCase();
                if (ACRONYMS.has(upper)) return upper;                  // GP, NDIS
                // basic title case per token
                const lower = tok.toLowerCase();
                if (i > 0 && SMALL.has(lower)) return lower;
                // keep first char upper, rest lower
                return lower.charAt(0).toUpperCase() + lower.slice(1);
            }).join('');

            return v;
        }

        // run full sanitisation and optionally write back into the field
        function sanitiseOther(writeBack = false){
            if (!relOtherInput) return '';
            let v = sanitiseRelationshipRaw(relOtherInput.value || '');

            // collapse runs of the same char (e.g., “aaaaa”) down to max 3
            v = v.replace(/(.)\1{3,}/gu, '$1$1$1');

            if (writeBack && relOtherInput.value !== v) relOtherInput.value = v;
            return v;
        }


        function canSubmit(){
            const hasGuardian = !!document.querySelector('#am_account_id')?.value;
            let rel = '';
            if (relSelect?.value === '_other') {
                rel = (relOtherInput?.value || '').trim();
                if (!validateOther()) return false;
            } else {
                rel = relSelect?.value || '';
            }
            return hasGuardian && !!rel;
        }
        function updateSubmitBtn(){
            const btn = document.querySelector('#am_submit');
            if (!btn) return;
            if (canSubmit()) btn.removeAttribute('disabled');
            else btn.setAttribute('disabled','disabled');
        }

        function resetRelationshipUI(){
            if (relSelect) relSelect.value = '';
            if (relOtherInput) relOtherInput.value = '';
            if (relOtherWrap) relOtherWrap.style.display = 'none';
            if (relErr) { relErr.textContent = ''; relErr.style.display = 'none'; }
            if (relHint) relHint.textContent = `${REL_MAX} <?= __('characters remaining') ?>`;
            relOtherInput?.classList.remove('is-invalid');
            relOtherInput?.setCustomValidity?.('');
        }
        function toggleOther(){
            if (!relSelect) return;
            const isOther = relSelect.value === '_other';
            relOtherWrap && (relOtherWrap.style.display = isOther ? 'block' : 'none');
            if (!isOther) {
                relOtherInput?.classList.remove('is-invalid');
                relErr && (relErr.style.display = 'none');
                relOtherInput?.setCustomValidity?.('');
            } else {
                relOtherInput?.focus();
            }
        }
        function validateOther(){
            if (!relOtherInput || relOtherWrap?.style.display === 'none') return true;

            // sanitise & count
            let v = sanitiseOther(true);
            if (v.length > REL_MAX) {
                v = v.slice(0, REL_MAX);
                relOtherInput.value = v;
            }
            if (relHint) relHint.textContent = `${Math.max(0, REL_MAX - v.length)} <?= __('characters remaining') ?>`;

            // rules
            let msg = '';
            const vLower = v.toLowerCase();

            // min length
            if (v.length < REL_MIN) {
                <?= json_encode(__('Please enter at least {0} characters.'), JSON_UNESCAPED_UNICODE) ?>.replace('{0}', String(REL_MIN));
            }

            // allowed characters
            if (!msg && v && !REL_ALLOWED.test(v)) {
                msg = <?= json_encode(__('Use letters, numbers, spaces, and . , ; & - ( ) \' / only.')) ?>;
            }

            // at least two letters
            if (!msg) {
                const letters = (v.match(/\p{L}/gu) || []).length;
                if (letters < 2) {
                    msg = <?= json_encode(__('Include at least two letters.')) ?>;
                }
            }

            // not numeric-only
            if (!msg && /^\d+$/u.test(v)) {
                msg = <?= json_encode(__('Relationship cannot be numbers only.')) ?>;
            }

            // not in banned junk list
            if (!msg && REL_BANNED.has(vLower)) {
                msg = <?= json_encode(__('Please enter a clearer relationship.')) ?>;
            }

            // no leading/trailing punctuation after sanitise
            if (!msg && /^[\.,;&\-()'\/]|[\.,;&\-()'\/]$/u.test(v)) {
                msg = <?= json_encode(__('Remove leading or trailing punctuation.')) ?>;
            }

            // surface
            if (relErr) { relErr.textContent = msg; relErr.style.display = msg ? 'block' : 'none'; }
            relOtherInput.classList.toggle('is-invalid', !!msg);
            relOtherInput.setCustomValidity?.(msg);

            return !msg;
        }
        function getRelationship(){
            if (!relSelect) return '';
            if (relSelect.value === '_other') {
                // return sanitised, title-cased value
                return sanitiseOther(false);
            }
            return relSelect.value || '';
        }
        relSelect?.addEventListener('change', () => { toggleOther(); updateSubmitBtn(); });
        ['input','change','blur','paste'].forEach(ev => {
            relOtherInput?.addEventListener(ev, () => { validateOther(); updateSubmitBtn(); });
        });
        resetRelationshipUI();
        // ------- /Relationship -------

        // ---------- Guardian Combobox ----------
        (function(){
            const input   = $('#gcombo_input');
            const list    = $('#gcombo_list');
            const hidden  = $('#am_account_id');
            const submit  = $('#am_submit');
            const clear   = $('#gcombo_clear');
            const hint    = $('#gcombo_hint');

            let preload = window.ALL_GUARDIANS || [];
            let baseItems = [];
            let baseCount = 0;
            let items = [];
            let active = -1;
            let lastQuery = '';
            let remoteTimer = null;
            let suppressOutsideCloseOnce = false;

            function hi(text, q){
                if(!q) return escapeHtml(text);
                const re = new RegExp('('+q.replace(/[.*+?^${}()|[\\]\\\\]/g,'\\$&')+')','ig');
                return escapeHtml(text).replace(re,'<mark>$1</mark>');
            }
            const wrapper = document.getElementById('gcombo');
            function openList(){
                list.hidden = false;
                input.setAttribute('aria-expanded','true');
                wrapper?.classList.add('is-open');
            }
            function closeList(){
                list.hidden = true;
                input.setAttribute('aria-expanded','false');
                wrapper?.classList.remove('is-open');
            }
            function highlight(){
                $$('#gcombo_list li').forEach((li,i)=>li.classList.toggle('is-active', i===active));
                $('#gcombo_list li.is-active')?.scrollIntoView({block:'nearest'});
            }

            function linkedIdsFor(pid){
                return $$('#list-' + pid + ' .gp-item').map(li => parseInt(li.dataset.gid, 10));
            }
            function buildGuardianOptions(participantId){
                const linked = linkedIdsFor(participantId);
                const pool = preload && preload.length ? preload : [];
                return pool.filter(g => !linked.includes(g.id));
            }

            async function remoteSearch(q){
                const url = '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'typeaheadGuardians']) ?>'
                    + (q != null ? ('?q=' + encodeURIComponent(q)) : '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With':'XMLHttpRequest' } });
                const data = parseJsonSafe(await res.text());
                const arr = Array.isArray(data.items) ? data.items : [];
                return arr.map(x => ({ id: Number(x.id||0), label: String(x.label||''), email: String(x.email||'') }));
            }



            function render(q, { open = false } = {}){
                list.innerHTML = '';
                if (!items.length) {
                    const isFiltering = (q && q.trim().length > 0);
                    const msg = (baseCount === 0 && !isFiltering) ? T_EMPTY_NONE_AVAIL : T_EMPTY_NO_MATCH;
                    list.innerHTML = `<li class="combo-empty" aria-disabled="true">${escapeHtml(msg)}</li>`;
                    if (open) openList(); else closeList();
                    return;
                }
                list.innerHTML = items.map((it,i) => {
                    const rawLabel = String(it.label || '');
                    const rawEmail = String(it.email || '');
                    const labelEmailMatch = rawLabel.match(/—\s*([^\s<>@]+@[^\s<>@]+)/);
                    const email = rawEmail || (labelEmailMatch ? labelEmailMatch[1] : '');
                    const name  = rawLabel.replace(/\s*—\s*[^\s<>@]+@[^\s<>@]+.*$/, '').trim();
                    return `
<li role="option" id="gopt_${it.id}" data-i="${i}" class="${i===active?'is-active':''}">
  <div class="opt">
    <div class="name">${hi(name, q)}</div>
    ${email ? `<div class="email">${hi(email, q)}</div>` : ``}
  </div>
</li>`;
                }).join('');
                $$('#gcombo_list li').forEach(li=>{
                    li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i,10); highlight(); });
                    li.addEventListener('mousedown', (e)=>{ e.preventDefault(); pick(parseInt(li.dataset.i,10)); });
                });
                if (open) openList(); else closeList();
            }

            async function bootstrapList(pid){
                if (preload && preload.length){
                    baseItems = buildGuardianOptions(pid);
                    items = baseItems.slice(0,50);
                    baseCount = baseItems.length;
                    active = items.length ? 0 : -1;
                    lastQuery = '';
                    render('', { open: false });
                } else {
                    const linked = linkedIdsFor(pid);
                    const results = await remoteSearch('');
                    baseCount = results.filter(g => linked.indexOf(g.id) === -1).length;
                    items = results.filter(g => linked.indexOf(g.id) === -1).slice(0,50);
                    active = items.length ? 0 : -1;
                    lastQuery = '';
                    render('', { open: false });
                }
            }
            function openFullOrCurrent(){
                const q = (input.value || '').trim();
                if (!q) render('', { open: true }); else openList();
            }
            function showClear(show){
                clear.hidden = !show;
                input.classList.toggle('has-value', !!show);
                // toggle on the wrapper so CSS can hide the caret
                document.getElementById('gcombo')?.classList.toggle('has-value', !!show);
            }

            function pick(i){
                if (i<0 || !items[i]) return;
                const it = items[i];
                input.value = it.label;
                hidden.value = it.id;
                updateSubmitBtn();
                showClear(true);
                closeList();
            }
            function clearSelection(){
                hidden.value = '';
                input.value  = '';
                updateSubmitBtn();
                showClear(false);
                const pid = String($('#am_participant_id')?.value || '');
                bootstrapList(pid);
                input.focus();
                updateSubmitBtn();
            }
            window.GuardianCombo = {
                resetForParticipant(pid){
                    const pidStr = String(pid || '');
                    if (preload && preload.length){
                        baseItems = buildGuardianOptions(pidStr);
                        items = baseItems.slice(0,50);
                        baseCount = baseItems.length;
                    } else {
                        baseItems = []; items = []; baseCount = 0;
                    }
                    active = items.length ? 0 : -1;
                    hidden.value = '';
                    input.value  = '';
                    lastQuery = '';
                    $('#am_submit')?.setAttribute('disabled','disabled');
                    showClear(false);
                },
                openInitialListForParticipant: async (pid)=>{
                    suppressOutsideCloseOnce = true;
                    await bootstrapList(String(pid || ''));
                    setTimeout(()=>{ input.focus(); }, 0);
                }
            };
            // Click to toggle like a native select
            input.addEventListener('click', (e) => {
                e.stopPropagation();
                if (list.hidden) openFullOrCurrent(); else closeList();
            });


            input.addEventListener('input', () => {
                if (hidden.value) {
                    hidden.value = '';
                    $('#am_submit')?.setAttribute('disabled','disabled');
                    showClear(false);
                }
                const q = (input.value || '');
                if (preload && preload.length){
                    const ql = q.trim().toLowerCase();
                    items = !ql ? baseItems.slice(0,50) : baseItems.filter(g => {
                        const em = (g.email || '').toLowerCase();
                        return g.label.toLowerCase().includes(ql) || em.includes(ql) || String(g.id).includes(ql);
                    }).slice(0,50);
                    active = items.length ? 0 : -1;
                    lastQuery = ql;
                    render(q);
                    openList();
                } else {
                    if (remoteTimer) clearTimeout(remoteTimer);
                    remoteTimer = setTimeout(async () => {
                        if (q !== input.value) return;
                        const pid = String($('#am_participant_id')?.value || '');
                        const linked = linkedIdsFor(pid);
                        const results = await remoteSearch(q);
                        items = results.filter(g => linked.indexOf(g.id) === -1).slice(0,50);
                        active = items.length ? 0 : -1;
                        lastQuery = (q||'').trim().toLowerCase();
                        render(q);
                        openList();
                    }, 150);
                }
            });

            // Arrow nav / Enter select / Escape close dropdown (not the modal)
            input.addEventListener('keydown', (e) => {
                if (list.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) openList();
                if (e.key === 'ArrowDown'){ e.preventDefault(); if(items.length){ active = Math.min(items.length-1, active+1); highlight(); } }
                if (e.key === 'ArrowUp'){   e.preventDefault(); if(items.length){ active = Math.max(0, active-1); highlight(); } }
                if (e.key === 'Enter'){     e.preventDefault(); pick(active>=0?active:0); }
                if (e.key === 'Escape'){
                    const isOpen = !list.hidden;
                    if (isOpen) {
                        closeList();
                        e.preventDefault();
                        e.stopPropagation(); // do NOT bubble to ModalStack; ESC here only closes dropdown
                    }
                }
            });
            // Global ESC guards for the guardian combobox (capture + keydown & keyup)
            (function(){
                function isAssignOpen() {
                    const m = document.getElementById('assignModal');
                    if (!m) return false;
                    // visible?
                    const shown = m.style.display !== 'none';
                    if (!shown) return false;

                    // If your ModalStack exposes a "top" or "isTop" check, prefer it:
                    try {
                        if (window.ModalStack?.isTop && !window.ModalStack.isTop(m)) return false;
                        if (window.ModalStack?.top && window.ModalStack.top() && window.ModalStack.top() !== m) return false;
                    } catch (_) {}
                    return true;
                }

                function closeComboIfOpenAndSwallow(e){
                    if (e.key !== 'Escape') return;
                    if (!isAssignOpen()) return;

                    const listEl  = document.getElementById('gcombo_list');
                    const inputEl = document.getElementById('gcombo_input');

                    if (listEl && !listEl.hidden) {
                        // Close only the dropdown
                        listEl.hidden = true;
                        inputEl?.setAttribute('aria-expanded', 'false');

                        // Swallow this Esc completely so ModalStack never sees it
                        e.preventDefault();
                        e.stopPropagation();
                        if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
                    }
                }

                // Use capture so we beat any bubbling/capture listeners from ModalStack
                document.addEventListener('keydown', closeComboIfOpenAndSwallow, true);
                document.addEventListener('keyup',   closeComboIfOpenAndSwallow, true);
            })();


            // Click away (ignore first click that opened modal)
            document.addEventListener('click', (e) => {
                if (suppressOutsideCloseOnce) { suppressOutsideCloseOnce = false; return; }
                if (!$('#gcombo').contains(e.target)) closeList();
            });

            clear.addEventListener('click', clearSelection);
        })();
        // ---------- /Guardian Combobox ----------

        // Open from triggers on page
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-open-add, .js-open-assign-guardian');
            if (!btn) return;

            const pid   = btn.getAttribute('data-participant-id') || '';
            const pname = btn.getAttribute('data-participant-name') || '';

            $('#am_participant_id').value = pid;
            const labelEl = $('#am_participant_label');
            labelEl.textContent = '<?= __('Participant:') ?> ' + pname;
            labelEl.dataset.name = pname;

            resetRelationshipUI();
            window.GuardianCombo.resetForParticipant(pid);
            window.GuardianCombo.openInitialListForParticipant(pid);

            // Use the ModalStack to show
            const el = document.getElementById('assignModal');
            if (el) window.ModalStack.show(el);
        });

        // Add Link
        $('#am_submit')?.addEventListener('click', async () => {
            const pid = $('#am_participant_id').value;
            const gid = $('#am_account_id').value;
            const rel = getRelationship();
            if (!rel) { relSelect?.focus(); return; }

            if (relSelect?.value === '_other') {
                if (!validateOther() || !rel) { relOtherInput?.focus(); return; }
            }

            // Build "Name (email)" like the Support Worker confirm
            const gidStr = String(gid);
            let gDisplay = '';
            try {
                const pool = (window.ALL_GUARDIANS || []);
                const f = pool.find(x => String(x.id) === gidStr);
                if (f) {
                    const rawLabel = String(f.label || '');
                    const parsedEmail = (rawLabel.match(/—\s*([^\s<>@]+@[^\s<>@]+)/) || [])[1] || '';
                    const email = String(f.email || parsedEmail || '');
                    const name  = rawLabel.replace(/\s*—\s*[^\s<>@]+@[^\s<>@]+.*$/, '').trim() || rawLabel.trim();
                    gDisplay = email ? `${name} (${email})` : name;
                }
            } catch {}

            // Fallback: parse from input text
            if (!gDisplay) {
                const raw = ($('#gcombo_input')?.value || '').trim();
                const email = (raw.match(/—\s*([^\s<>@]+@[^\s<>@]+)/) || [])[1] || '';
                const name  = raw.replace(/\s*—\s*[^\s<>@]+@[^\s<>@]+.*$/, '').trim() || raw;
                gDisplay   = email ? `${name} (${email})` : name;
            }

            const participantName = ($('#am_participant_label')?.dataset?.name || '').trim();
            const relSuffix = rel ? ' ' + <?= json_encode(__('as')) ?> + ' ' + rel : '';

            const msg = <?= json_encode(__('Assign {0} to {1}{2}?')) ?>
                .replace('{0}', gDisplay || <?= json_encode(__('the selected guardian')) ?>)
                .replace('{1}', participantName || <?= json_encode(__('this participant')) ?>)
                .replace('{2}', relSuffix);

            // Use the same heading/OK text as Support Worker
            const ok = await confirmViaAppModal(msg, {
                title:      <?= json_encode(__('Confirm assignment')) ?>,
                okText:     <?= json_encode(__('Assign')) ?>,
                cancelText: <?= json_encode(__('Cancel')) ?>,
                icon:       'assign'   // <- ensure we use connect.png here
            });

            if (!ok) return;

            const body = new URLSearchParams({account_id:gid,participant_id:pid,relationship:rel});

            try{
                const res = await fetch('<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'addLink']) ?>', {
                    method:'POST',
                    credentials:'same-origin',
                    headers:{
                        'X-CSRF-Token': CSRF || '',
                        'Content-Type':'application/x-www-form-urlencoded',
                        'Accept':'application/json',
                        'X-Requested-With':'XMLHttpRequest'
                    },
                    body: body.toString()
                });

                const raw = await res.text();
                let payload = {}; try { payload = JSON.parse(raw); } catch {}

                if (res.ok && payload && payload.ok === true) {
                    // PSW-style: add a one-time flash flag and reload.
                    const next = new URL(window.location.href);
                    next.searchParams.set('flash', 'gp-assigned');
                    window.location.assign(next.toString());
                    return;
                }


                console.error('[addLink] status', res.status, 'response:', raw);
                alert((payload && payload.message) || T_COULD_NOT_CREATE);
            } catch(err) {
                console.error('[addLink] fetch error:', err);
                alert(T_COULD_NOT_CREATE);
            }
        });

        // Unlink buttons (gp index variant) — capture phase + swallow other handlers
        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.js-remove');
            if (!btn) return;

            // Run first and block any other unlink listeners
            e.preventDefault();
            e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();

            const okRm = await confirmViaAppModal(T_REMOVE_LINK_Q, {
                title: <?= json_encode(__('Confirm removal')) ?>,
                okText: <?= json_encode(__('Remove')) ?>,
                cancelText: <?= json_encode(__('Cancel')) ?>
            });
            if (!okRm) return;

            const gid = btn.dataset.accountId;
            const pid = btn.dataset.participantId;

            try {
                const body = new URLSearchParams({ account_id: gid, participant_id: pid });
                const res = await fetch('<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'unlink']) ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': CSRF || '',
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body.toString()
                });

                const raw = await res.text();
                let data = {}; try { data = JSON.parse(raw); } catch {}

                if (!res.ok || !data.ok) {
                    console.error('[unlink] status', res.status, 'response:', raw);
                    alert(T_FAILED_REMOVE);
                    return;
                }

                // One-time flash + refresh (Activities/PSW style)
                const next = new URL(window.location.href);
                next.searchParams.set('flash', 'gp-removed');
                // replace() avoids creating a back-button step with the flash URL
                window.location.replace(next.toString());
                return;

            } catch (err) {
                console.error('[unlink] fetch error:', err);
                alert(T_FAILED_REMOVE);
            }
        }, true); // <-- capture phase

        // NOTE: No global ESC here — ModalStack handles modal ESC.
        // Our combobox ESC explicitly stops propagation so it only closes the dropdown.
    })();
</script>
