<?php
/**
 * Element: Assign Guardian Modal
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
        <header class="modal-header">
            <h2 class="modal-title"><?= __('Assign Guardian') ?></h2>
            <button type="button" class="modal-close" data-close-modal="assignModal">×</button>
        </header>

        <div class="modal-body">
            <form id="assignForm">
                <input type="hidden" name="participant_id" id="am_participant_id">
                <div class="muted" id="am_participant_label" style="margin-bottom:10px;"></div>

                <!-- Searchable combobox with clear (×) -->
                <label class="rf-label" for="gcombo_input"><?= __('Guardian') ?></label>
                <div class="combo" id="gcombo">
                    <input class="rf-input" id="gcombo_input" type="text"
                           placeholder="<?= __('Type a name or email…') ?>" autocomplete="off"
                           role="combobox" aria-autocomplete="list" aria-expanded="false" aria-owns="gcombo_list" />
                    <!-- CLEAR BUTTON -->
                    <button type="button" class="combo-clear" id="gcombo_clear" aria-label="<?= __('Clear selection') ?>" hidden>×</button>
                    <input type="hidden" id="am_account_id" name="account_id" />
                    <ul class="combo-list" id="gcombo_list" role="listbox" hidden></ul>
                    <div class="combo-hint muted" id="gcombo_hint" style="display:none"></div>
                </div>

                <!-- Relationship dropdown (+ Other) -->
                <label class="rf-label" for="am_relationship_select" style="margin-top:12px;"><?= __('Relationship') ?></label>
                <select class="rf-input" id="am_relationship_select" name="relationship">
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
                        pattern="^[^<>]{0,32}$"
                        placeholder="<?= __('Enter relationship') ?>"
                        aria-describedby="am_rel_hint am_rel_error"
                    >
                    <small id="am_rel_hint" class="char-hint"></small>
                    <small id="am_rel_error" class="rf-error" style="display:none;"></small>
                </div>
            </form>
        </div>

        <footer class="modal-footer">
            <button class="btn rf-btn" id="am_submit" type="button" disabled><?= __('Add link') ?></button>
            <button class="btn rf-btn" data-close-modal="assignModal" type="button">
                <?= __('Cancel') ?>
            </button>
        </footer>
    </div>
</div>

<style>
    /* Modal + combobox styling lives with the element */
    .modal-overlay{ position:fixed; inset:0; background:rgba(17,24,39,.45); display:flex; align-items:center; justify-content:center; z-index:1000; }
    .modal-content{ background:#fff; border-radius:14px; width:92%; max-width:640px; box-shadow:0 10px 40px rgba(0,0,0,.15); }
    .modal-header, .modal-footer{ padding:12px 14px; border-bottom:1px solid #eee; }
    .modal-footer{ border-top:1px solid #eee; border-bottom:0; display:flex; gap:8px; justify-content:flex-end; }
    .modal-body{ padding:14px; }
    .modal-close{ background:none; border:0; font-size:1.4rem; cursor:pointer; }

    .rf-input{ width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:8px 36px 8px 10px; }
    .rf-input.has-value{ padding-right:36px; }
    .rf-label{ display:block; font-weight:600; margin:6px 0 6px; }
    .muted{ color:#6b7280; }

    .combo { position: relative; }
    .combo-clear{ position:absolute; right:8px; top:25%; transform:translateY(-50%); width:24px; height:24px; border:0; border-radius:999px; background:transparent; color:#9ca3af; font-size:18px; line-height:1; cursor:pointer; }
    .combo-clear:hover{ color:#6b7280; background:#f3f4f6; }
    .combo-list{ position: absolute; left: 0; right: 0; top: calc(100% + 6px); list-style: none; margin: 0; padding: 6px 0; max-height: 260px; overflow: auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; box-shadow: 0 6px 18px rgba(0,0,0,.06); z-index: 1010; }
    /* item container – no divider */
    .combo-list li{
        padding:10px 12px;
        cursor:pointer;
        display:block;
        border:0 !important;       /* ← kill any external borders */
        font-weight:400;           /* default for all children */
    }

    /* stacked text */
    .combo-list li .opt{
        display:flex;
        flex-direction:column;
        gap:2px;
    }

    /* name: bold */
    .combo-list li .name{
        font-weight:600;
        line-height:1.25;
    }

    /* email: explicitly normal */
    .combo-list li .email{
        font-weight:400 !important; /* ← defeat global bold rules */
        color:#6b7280;
        font-size:.9em;
        line-height:1.25;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
    }
    .combo-list li .id{ margin-left: auto; opacity: .6; font-size: .85em; }
    .combo-list li.is-active, .combo-list li:hover{ background: #f3f4f6; }
    .combo-empty, .combo-loading{ padding: 8px 10px; color: #6b7280; }
    .combo-hint{ margin-top: 6px; font-size: .9em; }
    .combo mark{ background: #ffe08a; border-radius: 3px; padding: 0 2px; }

    /* NEW: small helpers for validation + counters */
    .char-hint{ display:block; margin-top:4px; color:#6b7280; }
    .rf-error{ display:block; margin-top:4px; color:#b91c1c; }
    .rf-input.is-invalid{ border-color:#ef4444; }
</style>

<script>
    // Make the guardian list globally available for any nested modal code
    const ALL_GUARDIANS = <?= json_encode($allGuardians, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    window.ALL_GUARDIANS = Array.isArray(ALL_GUARDIANS) ? ALL_GUARDIANS : [];

    (function(){
        // Prefer server-injected token, fallback to <meta name="csrfToken">
        const CSRF = '<?= h($csrf) ?>' || (document.querySelector('meta[name="csrfToken"]')?.content || '');

        const T_PLEASE_CHOOSE   = <?= json_encode(__('Please choose a guardian from the dropdown.')) ?>;
        const T_COULD_NOT_CREATE= <?= json_encode(__('Could not create link.')) ?>;
        const T_REMOVE_LINK_Q   = <?= json_encode(__('Remove this link?')) ?>;
        const T_FAILED_REMOVE   = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_NONE_YET        = <?= json_encode(__('No guardians yet.')) ?>;
        const T_CONNECT_ANOTHER = <?= json_encode(__('Connect another guardian')) ?>;

        // NEW: Context-aware texts
        const T_HINT_TYPE       = <?= json_encode(__('Type to search. ↑/↓ to navigate, Enter to select.')) ?>;
        const T_HINT_SHOWING    = <?= json_encode(__('Showing all available guardians. Type to filter.')) ?>;
        const T_HINT_NONE_AVAIL = <?= json_encode(__('No available guardians to connect for this participant.')) ?>;

        const T_EMPTY_NO_MATCH  = <?= json_encode(__('No matches. Try another search.')) ?>;
        const T_EMPTY_NONE_AVAIL= <?= json_encode(__('No available guardians to connect.')) ?>;

        const $ = (sel, root=document)=>root.querySelector(sel);
        const $$ = (sel, root=document)=>Array.from(root.querySelectorAll(sel));

        function openModal(id){ const m=$(id); if(m) m.style.display='flex'; }
        function closeModal(id){ const m=$(id); if(m) m.style.display='none'; }
        function escapeHtml(s){return String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
        function parseJsonSafe(txt){try{return JSON.parse(txt);}catch{return {};}}

        // Close Assign Guardian modal when clicking outside the box (backdrop)
        const assignOverlay = document.getElementById('assignModal');
        if (assignOverlay) {
            assignOverlay.addEventListener('mousedown', (e) => {
                // Only when the click is on the overlay itself, not inside the dialog
                if (e.target === assignOverlay) {
                    closeModal('#assignModal');

                    // also hide the typeahead list if it was open
                    const list = document.getElementById('gcombo_list');
                    if (list) list.hidden = true;
                }
            });
        }

        // Esc: close list first; if list already closed, close modal
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;

            const listEl  = document.getElementById('gcombo_list');
            const inputEl = document.getElementById('gcombo_input');
            const isListOpen = listEl && !listEl.hidden;

            if (isListOpen) {
                // close just the dropdown
                listEl.hidden = true;
                inputEl?.setAttribute('aria-expanded', 'false');
                e.stopPropagation(); // don't bubble to modal handler
                return;
            }

            // dropdown already closed -> close the modal
            if (assignOverlay && assignOverlay.style.display !== 'none') {
                closeModal('#assignModal');
            }
        });

        // --- Reusable confirm helper (uses #appConfirmModal if available) ---
        function confirmModal(message){
            return new Promise(resolve => {
                const modal = document.getElementById('appConfirmModal');
                const txt   = document.getElementById('appConfirmText');
                const okBtn = document.getElementById('appConfirmOk');

                // Fallback to native confirm if your modal isn't on the page
                if (!modal || !txt || !okBtn) { resolve(window.confirm(message)); return; }

                if (modal.parentElement !== document.body) document.body.appendChild(modal);

                txt.textContent = message;
                modal.style.display = 'flex';

                const onOk    = () => { cleanup(); resolve(true);  };
                const onClose = () => { cleanup(); resolve(false); };
                const onKey   = (e) => { if (e.key === 'Escape') onClose(); };
                const onBack  = (e) => { if (e.target === modal) onClose(); };

                okBtn.addEventListener('click', onOk, { once:true });
                modal.querySelectorAll('[data-close-modal="appConfirmModal"]')
                    .forEach(btn => btn.addEventListener('click', onClose, { once:true }));
                document.addEventListener('keydown', onKey);
                modal.addEventListener('click', onBack, { once:true });
                setTimeout(()=>okBtn.focus(), 0);

                function cleanup(){
                    modal.style.display = 'none';
                    document.removeEventListener('keydown', onKey);
                    modal.removeEventListener('click', onBack);
                }
            });
        }

        // ------- Relationship dropdown (+ other) -------
        const relSelect     = document.getElementById('am_relationship_select');
        const relOtherWrap  = document.getElementById('am_relationship_other_wrap');
        const relOtherInput = document.getElementById('am_relationship_other');
        const relHint       = document.getElementById('am_rel_hint');
        const relErr        = document.getElementById('am_rel_error');
        const REL_MAX       = 32;
        const REL_ALLOWED   = /^[\p{L}\p{N}\s\.,;&\-()'\/]{0,32}$/u;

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
            if (relOtherWrap) relOtherWrap.style.display = isOther ? 'block' : 'none';
            if (!isOther) {
                // clear errors if any
                relOtherInput?.classList.remove('is-invalid');
                relErr && (relErr.style.display = 'none');
                relOtherInput?.setCustomValidity?.('');
            } else {
                relOtherInput?.focus();
            }
        }

        function validateOther(){
            if (!relOtherInput || relOtherWrap?.style.display === 'none') return true;
            let v = relOtherInput.value || '';
            if (v.length > REL_MAX) v = relOtherInput.value = v.slice(0, REL_MAX);
            if (relHint) relHint.textContent = `${REL_MAX - v.length} <?= __('characters remaining') ?>`;
            let msg = '';
            if (v && !REL_ALLOWED.test(v)) {
                msg = <?= json_encode(__('Use letters, numbers, spaces, and . , ; & - ( ) \' / only.')) ?>;
            }
            relErr && (relErr.textContent = msg, relErr.style.display = msg ? 'block' : 'none');
            relOtherInput.classList.toggle('is-invalid', !!msg);
            relOtherInput.setCustomValidity?.(msg);
            return !msg;
        }

        function getRelationship(){
            if (!relSelect) return '';
            if (relSelect.value === '_other') {
                return (relOtherInput?.value || '').trim();
            }
            return relSelect.value || '';
        }

        relSelect?.addEventListener('change', toggleOther);
        ['input','change','blur','paste'].forEach(ev => relOtherInput?.addEventListener(ev, validateOther));
        resetRelationshipUI();

        // ------- /Relationship field -------

        // ---------- Guardian Combobox (preload + remote bootstrap) ----------
        (function(){
            const input   = $('#gcombo_input');
            const list    = $('#gcombo_list');
            const hidden  = $('#am_account_id');     // guardian account_id
            const submit  = $('#am_submit');
            const clear   = $('#gcombo_clear');
            const hint    = $('#gcombo_hint');

            // Preloaded pool if present; otherwise we can bootstrap remotely
            let preload = window.ALL_GUARDIANS || [];
            let baseItems = [];   // items for current participant (filtered against already-linked)
            let baseCount = 0;    // count of available (unlinked) guardians at bootstrap time
            let items = [];
            let active = -1;
            let lastQuery = '';
            let remoteTimer = null;
            let suppressOutsideCloseOnce = false;

            function hi(text, q){
                if(!q) return escapeHtml(text);
                const re = new RegExp('('+q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','ig');
                return escapeHtml(text).replace(re,'<mark>$1</mark>');
            }

            function openList(){ list.hidden = false; input.setAttribute('aria-expanded','true'); }
            function closeList(){ list.hidden = true; input.setAttribute('aria-expanded','false'); }
            function highlight(){
                $$('#gcombo_list li').forEach((li,i)=>li.classList.toggle('is-active', i===active));
                const el = $('#gcombo_list li.is-active'); el && el.scrollIntoView({block:'nearest'});
            }

            function render(q, { open = false } = {}) {
                list.innerHTML = '';

                if (!items.length) {
                    const isFiltering = (q && q.trim().length > 0);
                    const msg = (baseCount === 0 && !isFiltering) ? T_EMPTY_NONE_AVAIL : T_EMPTY_NO_MATCH;
                    list.innerHTML = `<li class="combo-empty" aria-disabled="true">${escapeHtml(msg)}</li>`;
                    if (open) { list.hidden = false; input.setAttribute('aria-expanded','true'); }
                    else       { list.hidden = true;  input.setAttribute('aria-expanded','false'); }
                    return;
                }

                list.innerHTML = items.map((it,i) => {
                    const rawLabel = String(it.label || '');
                    const rawEmail = String(it.email || '');

                    // If the backend stuffed " — email" into label, strip it off for the name.
                    const labelEmailMatch = rawLabel.match(/—\s*([^\s<>@]+@[^\s<>@]+)/);
                    const email = rawEmail || (labelEmailMatch ? labelEmailMatch[1] : '');

                    // Name is label with the trailing " — email" removed (if present)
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

                if (open) { list.hidden = false; input.setAttribute('aria-expanded','true'); }
                else       { list.hidden = true;  input.setAttribute('aria-expanded','false'); }
            }
            // open full list if empty; otherwise just open current filtered list
            function openFullOrCurrent(){
                const q = (input.value || '').trim();
                if (!q) render('', { open: true }); else openList();
            }

            // Toggle on click
            input.addEventListener('click', (e) => {
                if (list.hidden) { openFullOrCurrent(); }
                else             { closeList(); }
            });


            function linkedIdsFor(pid){
                return $$('#list-' + pid + ' .gp-item').map(li => parseInt(li.dataset.gid, 10));
            }
            function buildGuardianOptions(participantId){
                const linked = linkedIdsFor(participantId);
                const pool = preload && preload.length ? preload : [];
                return pool.filter(g => !linked.includes(g.id));
            }

            async function remoteSearch(q){
                const url = '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'typeaheadGuardians']) ?>' +
                    (q != null ? ('?q=' + encodeURIComponent(q)) : '');
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With':'XMLHttpRequest' } });
                const data = parseJsonSafe(await res.text());
                const arr = Array.isArray(data.items) ? data.items : [];
                return arr.map(x => ({
                    id: Number(x.id||0),
                    label: String(x.label||''),
                    email: String(x.email||'')
                }));
            }

            function setHintForState(){
                if (baseCount === 0) {
                    hint.textContent = T_HINT_NONE_AVAIL;
                } else if ((lastQuery||'').trim().length === 0) {
                    hint.textContent = T_HINT_SHOWING;
                } else {
                    hint.textContent = T_HINT_TYPE;
                }
            }

            function filterLocal(q){
                q = (q||'').trim().toLowerCase();
                items = !q ? baseItems.slice(0,50) : baseItems.filter(g => {
                    const em = (g.email || '').toLowerCase();
                    return g.label.toLowerCase().includes(q) || em.includes(q) || String(g.id).includes(q);
                }).slice(0,50);
                active = items.length ? 0 : -1;
                lastQuery = q;
                setHintForState();
                render(q);
            }

            async function filterRemote(q){
                const pid = String($('#am_participant_id')?.value || '');
                const linked = linkedIdsFor(pid);
                const results = await remoteSearch(q);
                if (!q) {
                    baseCount = results.filter(g => linked.indexOf(g.id) === -1).length;
                }
                items = results.filter(g => linked.indexOf(g.id) === -1).slice(0,50);
                active = items.length ? 0 : -1;
                lastQuery = (q||'').trim().toLowerCase();
                setHintForState();
                render(q);
            }

            async function bootstrapList(pid){
                if (preload && preload.length){
                    baseItems = buildGuardianOptions(pid);
                    items = baseItems.slice(0,50);
                    baseCount = baseItems.length;
                    active = items.length ? 0 : -1;
                    lastQuery = '';
                    setHintForState();
                    render('', { open: false });  // build but do NOT open
                } else {
                    await filterRemote('');       // fills items/baseCount
                    render('', { open: false });  // keep closed
                }
            }

            function showClear(show){
                clear.hidden = !show;
                input.classList.toggle('has-value', !!show);
            }
            function pick(i){
                if (i<0 || !items[i]) return;
                const it = items[i];
                input.value = it.label;            // name only (no id in UI)
                hidden.value = it.id;              // keep id in hidden field for POST
                document.getElementById('am_submit')?.removeAttribute('disabled');
                showClear(true);
                closeList();
            }
            function clearSelection(){
                hidden.value = '';
                input.value = '';
                document.getElementById('am_submit')?.setAttribute('disabled','disabled');
                showClear(false);
                const pid = String($('#am_participant_id')?.value || '');
                bootstrapList(pid);
                input.focus();
            }

            // Public API for the page
            window.GuardianCombo = {
                resetForParticipant(pid){
                    const pidStr = String(pid || '');
                    if (preload && preload.length){
                        baseItems = buildGuardianOptions(pidStr);
                        items = baseItems.slice(0,50);
                        baseCount = baseItems.length;
                    } else {
                        baseItems = [];
                        items = [];
                        baseCount = 0;
                    }
                    active = items.length ? 0 : -1;
                    hidden.value = '';
                    input.value = '';
                    lastQuery = '';
                    setHintForState();
                    document.getElementById('am_submit')?.setAttribute('disabled','disabled');
                    showClear(false);
                },
                openInitialListForParticipant: async (pid)=>{
                    suppressOutsideCloseOnce = true;
                    await bootstrapList(String(pid || ''));
                    setTimeout(()=>{ input.focus(); }, 0);
                }
            };

            // typing behavior (list stays open; empty query shows full list)
            input.addEventListener('input', ()=>{
                if (hidden.value) {
                    hidden.value = '';
                    document.getElementById('am_submit')?.setAttribute('disabled','disabled');
                    showClear(false);
                }
                const q = (input.value || '');
                if (preload && preload.length){
                    filterLocal(q);
                    openList();                  // keep open even when q === ''
                } else {
                    if (remoteTimer) clearTimeout(remoteTimer);
                    remoteTimer = setTimeout(()=>{
                        if (q === input.value) {
                            filterRemote(q).then(()=>{ openList(); }); // always open
                        }
                    }, 150);
                }
            });

            // Arrows/enter
            input.addEventListener('keydown', (e)=>{
                if (list.hidden && (e.key==='ArrowDown' || e.key==='ArrowUp')) { openList(); }
                if (e.key==='ArrowDown'){ e.preventDefault(); if(items.length){ active = Math.min(items.length-1, active+1); highlight(); } }
                if (e.key==='ArrowUp'){ e.preventDefault(); if(items.length){ active = Math.max(0, active-1); highlight(); } }
                if (e.key==='Enter'){ e.preventDefault(); pick(active>=0?active:0); }
                if (e.key === 'Escape') {
                    const isOpen = !list.hidden;
                    if (isOpen) {
                        // Close just the dropdown and stop the Esc here
                        closeList();
                        e.preventDefault();
                        e.stopPropagation();
                    } else {
                        // Let Esc bubble to the document handler to close the modal
                        // (no preventDefault/stopPropagation here)
                    }
                    return;
                }
            });

            // Click away (ignore the click that just opened the modal once)
            document.addEventListener('click', (e)=>{
                if (suppressOutsideCloseOnce) {
                    suppressOutsideCloseOnce = false;
                    return;
                }
                if (!$('#gcombo').contains(e.target)) closeList();
            });

            // Clear button
            clear.addEventListener('click', clearSelection);
        })();
        // ---------- /Guardian Combobox ----------

        // Open modal from any ".js-open-add" button in the list (cards page variant)
        document.addEventListener('click', e=>{
            const btn = e.target.closest('.js-open-add');
            if(!btn) return;
            const pid   = btn.dataset.participantId;
            const pname = btn.dataset.participantName;

            $('#am_participant_id').value = pid;

            // show name only + keep a clean copy for later use in confirm
            const labelEl = $('#am_participant_label');
            labelEl.textContent = '<?= __('Participant:') ?> ' + pname;
            labelEl.dataset.name = pname;

            resetRelationshipUI();
            window.GuardianCombo.resetForParticipant(pid);
            window.GuardianCombo.openInitialListForParticipant(pid);
            openModal('#assignModal');
        });

        // Add Link
        $('#am_submit')?.addEventListener('click', async ()=>{
            const pid = $('#am_participant_id').value;
            const gid = $('#am_account_id').value; // guardian id
            const rel = getRelationship();

            if (relSelect?.value === '_other') {
                if (!validateOther() || !rel) { relOtherInput?.focus(); return; }
            }

            // Names for a human message (never show ids)
            const guardianName    = ($('#gcombo_input')?.value || '').trim();
            const participantName = ($('#am_participant_label')?.dataset?.name || '').trim();

// Optional: include relationship if present
            const relSuffix = rel ? ' ' + <?= json_encode(__('as')) ?> + ' ' + rel : '';

// Friendlier text
            const msg = <?= json_encode(__('Link {0} to {1}{2}?')) ?>
                .replace('{0}', guardianName || <?= json_encode(__('the selected guardian')) ?>)
                .replace('{1}', participantName || <?= json_encode(__('this participant')) ?>)
                .replace('{2}', relSuffix);

            const ok = await confirmModal(msg);
            if (!ok) return;

            const body = new URLSearchParams({account_id:gid,participant_id:pid,relationship:rel});

            let res, raw = '';
            try{
                res = await fetch('<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'addLink']) ?>', {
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

                raw = await res.text();
                let payload = {}; try { payload = JSON.parse(raw); } catch {}

                if (res.ok && payload && payload.ok === true) {
                    const ul = $('#list-' + pid);
                    if (ul) {
                        ul.querySelector('.muted')?.remove();

                        const chosenText = $('#gcombo_input').value;
                        const nameOnly   = chosenText.replace(/\s*\(#\d+\)\s*$/, '');

                        const li = document.createElement('li');
                        li.className = 'gp-item';
                        li.setAttribute('data-gid', gid);

                        if (ul.classList.contains('gp-list')) {
                            li.innerHTML =
                                '<div class="gp-left"><strong>'+escapeHtml(nameOnly)+'</strong>' +
                                (rel ? ' <span class="chip">'+escapeHtml(rel)+'</span>' : '') +
                                '</div>' +
                                '<div class="gp-right">' +
                                '<a class="menu-item" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view']) ?>/'+gid+'"><?= __('View') ?></a>' +
                                '<button class="link danger js-remove" data-account-id="'+gid+'" data-participant-id="'+pid+'" type="button"><?= __('Remove') ?></button>' +
                                '</div>';
                        } else {
                            const gidNum     = Number(gid);
                            const selected   = (window.ALL_GUARDIANS || []).find(x => x.id === gidNum) || { label: nameOnly, email: '' };
                            const displayName= selected.label || selected.email || ('#' + gid);
                            const email      = selected.email || '';

                            li.innerHTML =
                                '<a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view']) ?>/'+gid+'">' +
                                '<span class="pvm-person-name">'+escapeHtml(displayName)+'</span>' +
                                (email ? '<span class="pvm-person-email">'+escapeHtml(email)+'</span>' : '') +
                                '</a>';

                            const field = ul.closest('.pvm-field');
                            field?.querySelector('.pvm-note')?.remove();

                            const btn = field?.querySelector('.pvm-connect-btn');
                            if (btn) {
                                if (ul.nextElementSibling !== btn) {
                                    field.appendChild(ul);
                                    field.appendChild(btn);
                                }
                                btn.textContent = T_CONNECT_ANOTHER;
                                btn.style.marginTop = '8px';
                            }
                        }

                        ul.appendChild(li);
                    }

                    closeModal('#assignModal');
                    return;
                }

                console.error('[addLink] status', res.status, 'response:', raw);
                alert((payload && payload.message) || T_COULD_NOT_CREATE);
            }catch(err){
                console.error('[addLink] fetch error:', err, 'response:', raw);
                alert(T_COULD_NOT_CREATE);
            }
        });

        // Unlink (only used on gp index; participant modal has no remove buttons)
        document.addEventListener('click', async e=>{
            const btn = e.target.closest('.js-remove');
            if(!btn) return;
            if(!confirm(T_REMOVE_LINK_Q)) return;
            const gid=btn.dataset.accountId; const pid=btn.dataset.participantId;
            try{
                const body=new URLSearchParams({account_id:gid,participant_id:pid});
                const res=await fetch('<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'unlink']) ?>', {
                    method:'POST',
                    credentials:'same-origin',
                    headers:{
                        'X-CSRF-Token': CSRF || '',
                        'Content-Type':'application/x-www-form-urlencoded',
                        'Accept':'application/json',
                        'X-Requested-With':'XMLHttpRequest'
                    },
                    body:body.toString()
                });
                const raw = await res.text(); let data={}; try{data=JSON.parse(raw);}catch{}
                if(!res.ok||!data.ok){ console.error('[unlink] status',res.status,'response:',raw); alert(T_FAILED_REMOVE); return; }
                btn.closest('.gp-item')?.remove();
                const ul=$('#list-'+pid);
                if(ul && !ul.querySelector('.gp-item')){
                    const pl=document.createElement('li');pl.className='muted';pl.textContent=T_NONE_YET;ul.appendChild(pl);
                }
            }catch(err){ console.error('[unlink] fetch error:',err); alert(T_FAILED_REMOVE); }
        });

        // Close modal buttons
        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-close-modal]');
            if (btn) {
                const target = btn.getAttribute('data-close-modal');
                closeModal('#' + target);
            }
        });
    })();
</script>
