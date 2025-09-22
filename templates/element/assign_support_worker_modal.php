<?php
/**
 * Element: Assign Support Worker Modal (fixed & resilient)
 *
 * Expects:
 * - array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * - string $csrf
 */
$allSupportWorkers = $allSupportWorkers ?? [];
$csrf = $csrf ?? '';
$todayYmd = (new \DateTimeImmutable('today'))->format('Y-m-d');
?>
<div class="modal-overlay" id="assignSWModal" style="display:none;">
    <div class="modal-content" style="max-width:560px;">
        <header class="modal-header">
            <h2 class="modal-title"><?= __('Assign Support Worker') ?></h2>
            <button type="button" class="modal-close" data-close-modal="assignSWModal">×</button>
        </header>

        <div class="modal-body">
            <form id="psw_form">
                <input type="hidden" name="participant_id" id="psw_participant_id">
                <div class="muted" id="psw_participant_label" style="margin-bottom:10px;"></div>

                <label class="rf-label" for="swcombo_input"><?= __('Support Worker') ?></label>
                <div class="combo" id="swcombo">
                    <input class="rf-input" id="swcombo_input" type="text"
                           placeholder="<?= __('Type a name or email…') ?>" autocomplete="off"
                           role="combobox" aria-autocomplete="list" aria-expanded="false" aria-owns="swcombo_list"/>
                    <button type="button" class="combo-clear" id="swcombo_clear"
                            aria-label="<?= __('Clear selection') ?>" hidden>×
                    </button>
                    <input type="hidden" id="psw_account_id" name="account_id"/>
                    <ul class="combo-list" id="swcombo_list" role="listbox" hidden></ul>
                    <div class="combo-hint muted" id="swcombo_hint">
                        <?= __('Type to search. ↑/↓ to navigate, Enter to select.') ?>
                    </div>
                </div>

                <div class="grid-2" style="margin-top:12px;">
                    <div>
                        <label class="rf-label" for="psw_start"><?= __('Start date') ?></label>
                        <input class="rf-input" id="psw_start" name="start_date" type="date"
                               value="<?= h($todayYmd) ?>">
                    </div>
                    <div>
                        <label class="rf-label" for="psw_end"><?= __('End date (optional)') ?></label>
                        <input class="rf-input" id="psw_end" name="end_date" type="date">
                    </div>
                </div>
                <div class="muted" style="margin-top:6px;">
                    <?= __('Status is derived from dates: Active if no end date or end date ≥ today; else Ended.') ?>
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
    /* z-index bumped to avoid being trapped under other stacking contexts */
    .modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(17, 24, 39, .45);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 4000;
    }

    .modal-content {
        background: #fff;
        border-radius: 14px;
        width: 92%;
        max-width: 640px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, .15);
    }

    .modal-header, .modal-footer {
        padding: 12px 14px;
        border-bottom: 1px solid #eee;
    }

    .modal-footer {
        border-top: 1px solid #eee;
        border-bottom: 0;
        display: flex;
        gap: 8px;
        justify-content: flex-end;
    }

    .modal-body {
        padding: 14px;
    }

    .modal-close {
        background: none;
        border: 0;
        font-size: 1.4rem;
        cursor: pointer;
    }

    .rf-input {
        width: 100%;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 8px 36px 8px 10px;
    }

    .rf-input.has-value {
        padding-right: 36px;
    }

    .rf-label {
        display: block;
        font-weight: 600;
        margin: 6px 0 6px;
    }

    .muted {
        color: #6b7280;
    }

    .combo {
        position: relative;
    }

    .combo-clear {
        position: absolute;
        right: 8px;
        top: 25%;
        transform: translateY(-50%);
        width: 24px;
        height: 24px;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: #9ca3af;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
    }

    .combo-clear:hover {
        color: #6b7280;
        background: #f3f4f6;
    }

    .combo-list {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        list-style: none;
        margin: 0;
        padding: 6px 0;
        max-height: 260px;
        overflow: auto;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, .06);
        z-index: 4010;
    }

    .combo-list li {
        padding: 8px 10px;
        cursor: pointer;
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .combo-list li .id {
        margin-left: auto;
        opacity: .6;
        font-size: .85em;
    }

    .combo-list li.is-active, .combo-list li:hover {
        background: #f3f4f6;
    }

    .combo-empty, .combo-loading {
        padding: 8px 10px;
        color: #6b7280;
    }

    .combo-hint {
        margin-top: 6px;
        font-size: .9em;
    }

    .combo mark {
        background: #ffe08a;
        border-radius: 3px;
        padding: 0 2px;
    }

    .grid-2 {
        display: grid;
        grid-template-columns:1fr 1fr;
        gap: 10px;
    }

    .chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: .9rem;
        background: #f3f4f6;
        color: #111827;
    }

    .chip-green {
        background: #dcfce7;
    }

    .chip-grey {
        background: #e5e7eb;
    }
</style>

<script>
    try {
        (() => {
            if (!window.SWCombo) window.SWCombo = { resetForParticipant:()=>{}, openInitialListForParticipant:async()=>{} };
            if (window.__SW_MODAL_WIRED_SW__) return; window.__SW_MODAL_WIRED_SW__ = true;

            const DEBUG_SW = true;

            const swModal = document.getElementById('assignSWModal');
            if (!swModal) { console.error('[SW] modal element not found'); return; }

            const input  = swModal.querySelector('#swcombo_input');
            const list   = swModal.querySelector('#swcombo_list');
            const hidden = swModal.querySelector('#psw_account_id');
            const clear  = swModal.querySelector('#swcombo_clear');
            const submit = swModal.querySelector('#psw_submit');

            const TODAY = new Date('<?= h($todayYmd) ?>T00:00:00');
            const CSRF  = <?= json_encode($csrf ?? '') ?> || (document.querySelector('meta[name="csrfToken"]')?.content || '');
            const PRELOAD = <?= json_encode($allSupportWorkers ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

            if (DEBUG_SW) console.info('[SW] modal wired', {hasInput:!!input, hasList:!!list, preloadCount:Array.isArray(PRELOAD)?PRELOAD.length:0});

            let baseItems = [];
            let items = [];
            let active = -1;
            let lastQuery = '';
            let remoteTimer = null;
            let suppressOutsideCloseOnce = false;

            const $  = (s,r=document)=>r.querySelector(s);
            const $$ = (s,r=document)=>Array.from(r.querySelectorAll(s));
            const escapeHtml = s=>String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
            const hi = (t,q)=>!q?escapeHtml(t):escapeHtml(t).replace(new RegExp('('+q.replace(/[.*+?^${}()|[\\]\\\\]/g,'\\$&')+')','ig'),'<mark>$1</mark>');

            function openList(){ list.hidden=false; input.setAttribute('aria-expanded','true'); }
            function closeList(){ list.hidden=true;  input.setAttribute('aria-expanded','false'); }
            function highlight(){
                $$('#swcombo_list li', swModal).forEach((li,i)=>li.classList.toggle('is-active', i===active));
                const el = $('#swcombo_list li.is-active', swModal); el && el.scrollIntoView({block:'nearest'});
            }
            function render(q){
                if (DEBUG_SW) console.log('[SW] render()', {q, count: items.length});
                if (!items.length){
                    list.innerHTML = '<li class="combo-empty" aria-disabled="true"><?= __('No matches') ?></li>';
                    openList();
                    return;
                }
                list.innerHTML = items.map((it,i)=>`
          <li role="option" id="swopt_${it.id}" data-i="${i}" class="${i===active?'is-active':''}">
            <span>${hi(it.label, q)}</span><span class="id">#${it.id}</span>
          </li>`).join('');
                $$('#swcombo_list li', swModal).forEach(li=>{
                    li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i||'-1',10); highlight(); });
                    li.addEventListener('mousedown', (e)=>{ e.preventDefault(); const i = parseInt(li.dataset.i||'-1',10); if(!isNaN(i)) pick(i); });
                });
                openList();
            }

            function linkedIdsFor(pid){
                const ul = document.getElementById('swlist-'+pid);
                const ids = ul ? $$('#swlist-'+pid+' .sw-item').map(li=>parseInt(li.dataset.swid,10)) : [];
                if (DEBUG_SW) console.log('[SW] linkedIdsFor', {pid, ids});
                return ids;
            }

            function buildPreloadedOptions(pid){
                const linked = linkedIdsFor(pid);
                const pool = Array.isArray(PRELOAD) ? PRELOAD : [];
                const out = pool.filter(sw => !linked.includes(Number(sw.id||0)));
                if (DEBUG_SW) console.log('[SW] buildPreloadedOptions', {pool:pool.length, linked:linked.length, out:out.length});
                return out;
            }

            async function remoteSearch(q){
                const pid = String($('#psw_participant_id', swModal)?.value || '');
                const base = '<?= $this->Url->build(['controller'=>'ParticipantSupportWorkers','action'=>'typeaheadSupportWorkers']) ?>';
                const url  = base + '?participant_id=' + encodeURIComponent(pid) + (q ? ('&q='+encodeURIComponent(q)) : '');
                if (DEBUG_SW) console.log('[SW] remoteSearch', {url});
                try{
                    const res = await fetch(url, { headers:{ 'Accept':'application/json','X-Requested-With':'XMLHttpRequest' }});
                    const text = await res.text();
                    if (DEBUG_SW) console.log('[SW] remote status', res.status, 'len', text.length, 'ctype', res.headers.get('content-type'));
                    let data={}; try{ data = JSON.parse(text); }catch{ if (DEBUG_SW) console.warn('[SW] JSON parse failed, response snippet:', text.slice(0,120)); }
                    const arr = Array.isArray(data.items) ? data.items : [];
                    const mapped = arr.map(x=>({ id:Number(x.id||0), label:String(x.label||''), email:String(x.email||'') }));
                    if (DEBUG_SW) console.log('[SW] remote results', mapped.length);
                    return mapped;
                }catch(e){ console.error('[SW] typeahead failed',e); return []; }
            }

            function filterLocal(q){
                q = (q||'').trim().toLowerCase();
                items = !q ? baseItems.slice(0,50) : baseItems.filter(sw =>
                    sw.label.toLowerCase().includes(q) || String(sw.id).includes(q)
                ).slice(0,50);
                active = items.length ? 0 : -1;
                render(q);
            }

            async function filterRemote(q){
                const pid = String($('#psw_participant_id', swModal)?.value || '');
                const linked = linkedIdsFor(pid);
                const results = await remoteSearch(q);
                items = results.filter(sw => !linked.includes(sw.id)).slice(0,50);
                active = items.length ? 0 : -1;
                render(q);
            }

            async function bootstrapList(){
                const pid = String($('#psw_participant_id', swModal)?.value || '');
                if (DEBUG_SW) console.group('[SW] bootstrapList'); if (DEBUG_SW) console.log('pid from hidden', pid);

                if (!pid) {
                    await new Promise(r=>setTimeout(r, 30));
                }

                if (Array.isArray(PRELOAD) && PRELOAD.length){
                    baseItems = buildPreloadedOptions(pid);
                    items = baseItems.slice(0,50);
                    active = items.length ? 0 : -1;
                    render('');
                    if (DEBUG_SW) console.groupEnd();
                    return;
                }
                await filterRemote('');
                if (DEBUG_SW) console.groupEnd();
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
                hidden.value=''; input.value='';
                submit?.setAttribute('disabled','disabled'); showClear(false);
                bootstrapList(); input.focus();
            }

            // public API used by opener
            window.SWCombo.resetForParticipant = (pid)=>{
                const pidStr = String(pid ?? $('#psw_participant_id', swModal)?.value || '');
                if (DEBUG_SW) console.log('[SW] resetForParticipant', {pidStr});
                if (Array.isArray(PRELOAD) && PRELOAD.length){
                    baseItems = buildPreloadedOptions(pidStr);
                    items = baseItems.slice(0,50);
                    active = items.length ? 0 : -1;
                    render('');
                } else {
                    items = []; active = -1; render('');
                }
                hidden.value=''; input.value='';
                submit?.setAttribute('disabled','disabled'); showClear(false);
            };
            window.SWCombo.openInitialListForParticipant = async ()=>{
                suppressOutsideCloseOnce = true;
                await bootstrapList();
                setTimeout(()=>input.focus(), 0);
            };

            // typing
            input.addEventListener('input', ()=>{
                if (hidden.value) { hidden.value=''; submit?.setAttribute('disabled','disabled'); showClear(false); }
                const q = input.value || '';
                lastQuery = q;
                if (Array.isArray(PRELOAD) && PRELOAD.length){
                    filterLocal(q);
                } else {
                    if (remoteTimer) clearTimeout(remoteTimer);
                    remoteTimer = setTimeout(()=>{ if (q===lastQuery) filterRemote(q); }, 150);
                }
            });

            // keys
            input.addEventListener('keydown', (e)=>{
                if (list.hidden && (e.key==='ArrowDown' || e.key==='ArrowUp')) openList();
                if (e.key==='ArrowDown'){ e.preventDefault(); if(items.length){ active=Math.min(items.length-1,active+1); highlight(); } }
                if (e.key==='ArrowUp'){   e.preventDefault(); if(items.length){ active=Math.max(0,active-1);           highlight(); } }
                if (e.key==='Enter'){     e.preventDefault(); pick(active>=0?active:0); }
                if (e.key==='Escape'){    closeList(); }
            });

            // click-away
            document.addEventListener('click', (e)=>{
                if (suppressOutsideCloseOnce){ suppressOutsideCloseOnce=false; return; }
                const root = $('#swcombo', swModal);
                if (root && !root.contains(e.target)) closeList();
            });

            clear.addEventListener('click', clearSelection);

            // submit (same logic as before)
            $('#psw_submit', swModal)?.addEventListener('click', async ()=>{
                const pid = $('#psw_participant_id', swModal)?.value || '';
                const aid = hidden.value;
                let   start = $('#psw_start', swModal).value;
                const end   = $('#psw_end',   swModal).value;

                const T_PLEASE_PICK = <?= json_encode(__('Please choose a support worker from the dropdown.')) ?>;
                const T_FAILED_SAVE = <?= json_encode(__('Could not create link.')) ?>;

                if (!aid || !pid) { alert(T_PLEASE_PICK); return; }
                if (!start){ start = '<?= h($todayYmd) ?>'; $('#psw_start', swModal).value = start; }
                const body = new URLSearchParams({ account_id: aid, participant_id: pid, start_date: start, end_date: end });

                let res, raw=''; try{
                    res = await fetch('<?= $this->Url->build(['controller'=>'ParticipantSupportWorkers','action'=>'addLink']) ?>', {
                        method:'POST', credentials:'same-origin',
                        headers:{ 'X-CSRF-Token': CSRF, 'Content-Type':'application/x-www-form-urlencoded', 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest' },
                        body: body.toString()
                    });
                    raw = await res.text(); let payload={}; try{ payload=JSON.parse(raw);}catch{}
                    if (!(res.ok && payload && payload.ok)) { console.error('[SW addLink] status',res.status,'response:',raw); alert((payload&&(payload.message||JSON.stringify(payload.errors)))||T_FAILED_SAVE); return; }

                    const ul = document.getElementById('swlist-' + pid);
                    if (ul){
                        ul.parentElement?.querySelector('.psv-note')?.remove();
                        const L = payload.link;
                        const name = (L.first_name||'')+' '+(L.last_name||'');
                        const displayName = name.trim() || (L.email || ('#'+L.account_id));
                        const startText = L.start_date ? new Date(L.start_date+'T00:00:00').toLocaleDateString(undefined,{month:'short',day:'numeric',year:'2-digit'}) : '—';
                        const endDate   = L.end_date ? new Date(L.end_date+'T00:00:00') : null;
                        const endText   = endDate ? endDate.toLocaleDateString(undefined,{month:'short',day:'numeric',year:'2-digit'}) : '—';
                        const isActive  = !endDate || endDate >= TODAY;
                        const statusClass = isActive ? 'chip chip-green' : 'chip chip-grey';

                        const li = document.createElement('li');
                        li.className = 'sw-item';
                        li.setAttribute('data-link-id', String(L.id));
                        li.setAttribute('data-swid', String(L.account_id));
                        li.innerHTML =
                            '<div class="sw-left">' +
                            '<a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view']) ?>/'+L.account_id+'">' +
                            '<span class="pvm-person-name">'+escapeHtml(displayName)+'</span>' +
                            (L.email ? '<span class="pvm-person-email">'+escapeHtml(L.email)+'</span>' : '') +
                            '</a>' +
                            '</div>' +
                            '<div class="sw-right">' +
                            '<span class="chip"><?= __('Start:') ?> '+escapeHtml(startText)+'</span>' +
                            '<span class="chip"><?= __('End:') ?> '+escapeHtml(endText)+'</span>' +
                            '<span class="'+statusClass+'">'+(isActive ? '<?= __('Active') ?>' : '<?= __('Ended') ?>')+'</span>' +
                            '<button class="link danger js-psw-remove" type="button" data-link-id="'+L.id+'"><?= __('Remove') ?></button>' +
                            '</div>';
                        ul.appendChild(li);

                        const card = ul.closest('.gp-card');
                        const btn  = card?.querySelector('.psv-connect-btn');
                        if (btn) btn.textContent = <?= json_encode(__('Assign another support worker')) ?>;
                    }
                    swModal.style.display = 'none';
                }catch(err){ console.error('[SW addLink] error',err,'resp:',raw); alert(<?= json_encode(__('Could not create link.')) ?>); }
            });
        })();
    } catch (e) {
        console.error('[SW modal script crashed]', e);
    }
</script>
