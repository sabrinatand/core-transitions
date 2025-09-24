<?php
/**
 * Element: Assign Support Worker Modal (guardian-style combobox)
 *
 * Expects:
 * - array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * - string $csrf
 *
 * Include this ONCE on the page that can open the modal (e.g., participants index).
 */
$allSupportWorkers = $allSupportWorkers ?? [];
$csrf = (string)($csrf ?? '');
$todayYmd = (new \DateTimeImmutable('today'))->format('Y-m-d');
?>

<div class="modal-overlay" id="assignSWModal" style="display:none;">
    <div class="modal-content" style="max-width:560px;">
        <header class="modal-header">
            <h2 class="modal-title"><?= __('Assign Support Worker') ?></h2>
            <button type="button" class="modal-close" data-close-modal="assignSWModal" aria-label="<?= h(__('Close')) ?>">×</button>
        </header>

        <div class="modal-body">
            <form id="psw_form">
                <input type="hidden" name="participant_id" id="psw_participant_id">
                <div class="muted" id="psw_participant_label" style="margin-bottom:10px;"></div>

                <!-- Searchable combobox -->
                <label class="rf-label" for="swcombo_input"><?= __('Support Worker') ?></label>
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
                    <div class="combo-hint muted" id="swcombo_hint">
                        <?= __('Type to search. ↑/↓ to navigate, Enter to select.') ?>
                    </div>
                </div>

                <!-- (Keep dates in the form for business rules, but we DO NOT display them in the participant UI) -->
                <div class="grid-2" style="margin-top:12px;">
                    <div>
                        <label class="rf-label" for="psw_start"><?= __('Start date') ?></label>
                        <input class="rf-input" id="psw_start" name="start_date" type="date" value="<?= h($todayYmd) ?>">
                    </div>
                    <div>
                        <label class="rf-label" for="psw_end"><?= __('End date (optional)') ?></label>
                        <input class="rf-input" id="psw_end" name="end_date" type="date">
                    </div>
                </div>
                <div class="muted" style="margin-top:6px;">
                    <?= __('Status is derived from dates server-side; dates are not shown on the participant card.') ?>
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
    .grid-2{ display:grid; grid-template-columns:1fr 1fr; gap:10px; }

    .combo{ position:relative; }
    .combo-clear{ position:absolute; right:8px; top:25%; transform:translateY(-50%); width:24px; height:24px; border:0; border-radius:999px; background:transparent; color:#9ca3af; font-size:18px; line-height:1; cursor:pointer; }
    .combo-clear:hover{ color:#6b7280; background:#f3f4f6; }
    .combo-list{ position:absolute; left:0; right:0; top:calc(100% + 6px); list-style:none; margin:0; padding:6px 0; max-height:260px; overflow:auto; background:#fff; border:1px solid #e5e7eb; border-radius:10px; box-shadow:0 6px 18px rgba(0,0,0,.06); z-index:1010; }
    .combo-list li{ padding:8px 10px; cursor:pointer; display:flex; gap:8px; align-items:center; }
    .combo-list li .id{ margin-left:auto; opacity:.6; font-size:.85em; }
    .combo-list li.is-active, .combo-list li:hover{ background:#f3f4f6; }
    .combo-empty, .combo-loading{ padding:8px 10px; color:#6b7280; }
    .combo-hint{ margin-top:6px; font-size:.9em; }
    .combo mark{ background:#ffe08a; border-radius:3px; padding:0 2px; }
</style>

<script>
    (() => {
        // ----- Server data -----
        const ALL_SW = <?= json_encode($allSupportWorkers, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        window.ALL_SUPPORT_WORKERS = Array.isArray(ALL_SW) ? ALL_SW : [];

        const CSRF  = <?= json_encode($csrf) ?> || (document.querySelector('meta[name="csrfToken"]')?.content || '');
        const TODAY = new Date('<?= h($todayYmd) ?>T00:00:00');

        // Texts
        const T_TYPE       = <?= json_encode(__('Type to search. ↑/↓ to navigate, Enter to select.')) ?>;
        const T_SHOW       = <?= json_encode(__('Showing all available support workers. Type to filter.')) ?>;
        const T_NONE       = <?= json_encode(__('No available support workers to assign.')) ?>;
        const T_NOMATCH    = <?= json_encode(__('No matches. Try another search.')) ?>;
        const T_PLEASE_PICK= <?= json_encode(__('Please choose a support worker from the dropdown.')) ?>;
        const T_FAILED_SAVE= <?= json_encode(__('Could not create link.')) ?>;

        const T_BTN_ANOTHER= <?= json_encode(__('Connect another support worker')) ?>;

        // ----- Small helpers -----
        const $  = (s,r=document)=>r.querySelector(s);
        const $$ = (s,r=document)=>Array.from(r.querySelectorAll(s));
        const escapeHtml = s=>String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

        // ----- Elements -----
        const modal  = $('#assignSWModal');
        const input  = $('#swcombo_input', modal);
        const list   = $('#swcombo_list', modal);
        const hint   = $('#swcombo_hint', modal);
        const clear  = $('#swcombo_clear', modal);
        const hidden = $('#psw_account_id', modal);
        const submit = $('#psw_submit', modal);

        let preload   = window.ALL_SUPPORT_WORKERS || [];
        let baseItems = [];  // available for current participant (excludes already-linked)
        let baseCount = 0;
        let items     = [];
        let active    = -1;
        let lastQuery = '';
        let remoteTimer = null;
        let suppressOutsideCloseOnce = false;

        function hi(text,q){
            if(!q) return escapeHtml(text);
            const re = new RegExp('('+q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','ig');
            return escapeHtml(text).replace(re,'<mark>$1</mark>');
        }
        function openList(){ list.hidden=false; input.setAttribute('aria-expanded','true'); }
        function closeList(){ list.hidden=true;  input.setAttribute('aria-expanded','false'); }
        function highlight(){
            $$('#swcombo_list li', modal).forEach((li,i)=>li.classList.toggle('is-active', i===active));
            const el = $('#swcombo_list li.is-active', modal); el && el.scrollIntoView({block:'nearest'});
        }
        function setHint(){
            if (baseCount === 0 && !(lastQuery||'').trim()) hint.textContent = T_NONE;
            else if (!(lastQuery||'').trim())               hint.textContent = T_SHOW;
            else                                            hint.textContent = T_TYPE;
        }

        function linkedIdsFor(pid){
            // expects <li class="sw-item" data-swid="{account_id}">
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

        function render(q){
            list.innerHTML = '';
            if (!items.length){
                const isFiltering = !!(q && q.trim());
                const msg = (baseCount===0 && !isFiltering) ? T_NONE : T_NOMATCH;
                list.innerHTML = `<li class="combo-empty" aria-disabled="true">${escapeHtml(msg)}</li>`;
                openList();
                return;
            }
            list.innerHTML = items.map((it,i)=>
                `<li role="option" id="swopt_${it.id}" data-i="${i}" class="${i===active?'is-active':''}">
        <span>${hi(it.label, q)}</span><span class="id">#${it.id}</span>
      </li>`
            ).join('');
            $$('#swcombo_list li', modal).forEach(li=>{
                li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i,10); highlight(); });
                li.addEventListener('mousedown', (e)=>{ e.preventDefault(); const i=parseInt(li.dataset.i,10); if(!isNaN(i)) pick(i); });
            });
            openList();
        }

        async function bootstrapList(pid){
            if (preload && preload.length){
                baseItems = buildOptionsFor(pid);
                items     = baseItems.slice(0,50);
                baseCount = baseItems.length;
                active    = items.length ? 0 : -1;
                lastQuery = '';
                setHint(); render('');
            } else {
                // remote initial
                const linked = linkedIdsFor(pid);
                const results = await remoteSearch('');
                baseCount = results.filter(sw => linked.indexOf(sw.id) === -1).length;
                items = results.filter(sw => linked.indexOf(sw.id) === -1).slice(0,50);
                active = items.length ? 0 : -1;
                lastQuery = '';
                setHint(); render('');
            }
        }

        function showClear(show){
            clear.hidden = !show;
            input.classList.toggle('has-value', !!show);
        }
        function pick(i){
            if (i<0 || !items[i]) return;
            const it = items[i];
            input.value  = `${it.label} (#${it.id})`;
            hidden.value = it.id;
            submit?.removeAttribute('disabled');
            showClear(true);
            closeList();
        }
        function clearSelection(){
            hidden.value = '';
            input.value  = '';
            submit?.setAttribute('disabled','disabled');
            showClear(false);
            const pid = String($('#psw_participant_id', modal)?.value || '');
            bootstrapList(pid);
            input.focus();
        }

        // Public API so the opener can prep the list/focus
        window.SWCombo = {
            resetForParticipant(pid){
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
                lastQuery = '';
                setHint();
                submit?.setAttribute('disabled','disabled');
                showClear(false);
            },
            openInitialListForParticipant: async (pid)=>{
                suppressOutsideCloseOnce = true; // consume opening click
                await bootstrapList(String(pid || ''));
                setTimeout(()=> input.focus(), 0);
            }
        };

        // Show suggestions on focus
        input.addEventListener('focus', () => {
            if (list.hidden || !list.children.length) {
                const pid = String($('#psw_participant_id', modal)?.value || '');
                bootstrapList(pid);
            }
        });

        // Typing (local/remote)
        input.addEventListener('input', ()=>{
            if (hidden.value) { hidden.value=''; submit?.setAttribute('disabled','disabled'); showClear(false); }
            const q = input.value || '';
            if (preload && preload.length){
                const qq = (q||'').trim().toLowerCase();
                items = !qq ? baseItems.slice(0,50) : baseItems.filter(sw =>
                    sw.label.toLowerCase().includes(qq) || String(sw.id).includes(qq)
                ).slice(0,50);
                active = items.length ? 0 : -1;
                lastQuery = qq;
                setHint(); render(q);
            } else {
                if (remoteTimer) clearTimeout(remoteTimer);
                remoteTimer = setTimeout(async () => {
                    if (q !== input.value) return;
                    const pid = String($('#psw_participant_id', modal)?.value || '');
                    const linked = linkedIdsFor(pid);
                    const results = await remoteSearch(q);
                    items = results.filter(sw => linked.indexOf(sw.id) === -1).slice(0,50);
                    active = items.length ? 0 : -1;
                    lastQuery = (q||'').trim().toLowerCase();
                    setHint(); render(q);
                }, 150);
            }
            if (list.hidden) openList();
        });

        // Arrows/enter/escape
        input.addEventListener('keydown', (e)=>{
            if (list.hidden && (e.key==='ArrowDown' || e.key==='ArrowUp')) openList();
            if (e.key==='ArrowDown'){ e.preventDefault(); if(items.length){ active=Math.min(items.length-1,active+1); highlight(); } }
            if (e.key==='ArrowUp'){   e.preventDefault(); if(items.length){ active=Math.max(0,active-1);           highlight(); } }
            if (e.key==='Enter'){     e.preventDefault(); pick(active>=0?active:0); }
            if (e.key==='Escape'){    closeList(); }
        });

        // Click-away (ignore the opening click once)
        document.addEventListener('click', (e)=>{
            if (suppressOutsideCloseOnce){ suppressOutsideCloseOnce=false; return; }
            if (!$('#swcombo', modal).contains(e.target)) closeList();
        });

        clear.addEventListener('click', clearSelection);

        // ---- Submit: POST addLink, then update participant modal like Guardians (name/email only) ----
        $('#psw_submit', modal)?.addEventListener('click', async ()=>{
            const pid   = $('#psw_participant_id', modal)?.value || '';
            const aid   = hidden.value;
            let   start = $('#psw_start', modal)?.value || '';
            const end   = $('#psw_end',   modal)?.value || '';

            if (!aid || !pid) { alert(T_PLEASE_PICK); return; }
            if (!start){ start = '<?= h($todayYmd) ?>'; $('#psw_start', modal).value = start; }

            const body = new URLSearchParams({ account_id: aid, participant_id: pid, start_date: start, end_date: end });

            let res, raw=''; try{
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
                raw = await res.text(); let payload={}; try{ payload=JSON.parse(raw);}catch{}
                if (!(res.ok && payload && payload.ok)) {
                    console.error('[SW addLink] status',res.status,'response:',raw);
                    alert((payload && (payload.message || JSON.stringify(payload.errors))) || T_FAILED_SAVE);
                    return;
                }

                // --- UI update in the participant modal ---
                const L  = payload.link || {};
                const ul = document.getElementById('swlist-' + pid);
                if (ul){
                    // Remove empty note
                    const field = ul.closest('.pvm-field');
                    field?.querySelector('.pvm-note')?.remove();

                    // Minimal <li> (name/email only)
                    const fullName = ((L.first_name || '') + ' ' + (L.last_name || '')).trim();
                    const display  = fullName || L.email || ('#' + L.account_id);

                    const li = document.createElement('li');
                    li.className = 'sw-item';
                    li.setAttribute('data-swid', String(L.account_id));
                    li.innerHTML =
                        '<a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view']) ?>/'+L.account_id+'">' +
                        '<span class="pvm-person-name">'+escapeHtml(display)+'</span>' +
                        (L.email ? '<span class="pvm-person-email">'+escapeHtml(L.email)+'</span>' : '') +
                        '</a>';

                    ul.appendChild(li); // list remains ABOVE the button

                    // Ensure button is below list and renamed
                    const btn = field?.querySelector('.pvm-connect-btn.js-open-assign-sw');
                    if (btn) {
                        if (ul.nextElementSibling !== btn) {
                            field.appendChild(ul);
                            field.appendChild(btn);
                        }
                        btn.textContent = T_BTN_ANOTHER;
                        btn.style.marginTop = '8px';
                    }
                }

                // Close
                modal.style.display = 'none';

            }catch(err){
                console.error('[SW addLink] error',err,'resp:',raw);
                alert(<?= json_encode(__('Could not create link.')) ?>);
            }
        });

        // Close modal buttons
        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-close-modal="assignSWModal"]');
            if (btn) modal.style.display = 'none';
        });
    })();
</script>
