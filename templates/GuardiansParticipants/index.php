<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Guardian[] $guardians
 * @var array<int,array{id:int,label:string}> $allParticipants
 */
$this->assign('title', __('Guardian ⇆ Participant Links'));
$csrf = $this->request->getAttribute('csrfToken');
?>

<section class="container">
    <header class="rf-header" style="margin-bottom:12px;">
        <h1 class="rf-title"><?= __('Guardian ⇆ Participant Links') ?></h1>
    </header>

    <div class="gp-grid">
        <?php foreach ($guardians as $g): ?>
            <article class="card gp-card" data-guardian-id="<?= (int)$g->id ?>">
                <div class="gp-card-head">
                    <div>
                        <h3 class="gp-title"><?= h($g->name) ?></h3>
                        <div class="muted">#<?= (int)$g->id ?></div>
                    </div>

                    <button
                        class="btn rf-btn small js-open-add"
                        data-guardian-id="<?= (int)$g->id ?>"
                        data-guardian-name="<?= h($g->name) ?>"
                        type="button">
                        + <?= __('Add Participant') ?>
                    </button>
                </div>

                <ul class="gp-list" id="list-<?= (int)$g->id ?>">
                    <?php if (empty($g->participants)): ?>
                        <li class="muted"><?= __('No participants yet.') ?></li>
                    <?php else: ?>
                        <?php foreach ($g->participants as $p):
                            $rel = $p->_joinData->relationship ?? null;
                            ?>
                            <li class="gp-item" data-pid="<?= (int)$p->id ?>">
                                <div class="gp-left">
                                    <strong><?= h(trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''))) ?></strong>
                                    <?php if ($rel): ?>
                                        <span class="chip"><?= h($rel) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="gp-right">
                                    <a class="menu-item"
                                       href="<?= $this->Url->build(['controller'=>'Participants','action'=>'view',$p->id]) ?>">
                                        <?= __('View') ?>
                                    </a>
                                    <button class="link danger js-remove"
                                            data-guardian-id="<?= (int)$g->id ?>"
                                            data-participant-id="<?= (int)$p->id ?>"
                                            type="button"><?= __('Remove') ?></button>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- Assign Participant Modal -->
<div class="modal-overlay" id="assignModal" style="display:none;">
    <div class="modal-content" style="max-width:520px;">
        <header class="modal-header">
            <h2 class="modal-title"><?= __('Assign Participant') ?></h2>
            <button type="button" class="modal-close" data-close-modal="assignModal">×</button>
        </header>

        <div class="modal-body">
            <form id="assignForm">
                <input type="hidden" name="guardian_id" id="am_guardian_id">
                <div class="muted" id="am_guardian_label" style="margin-bottom:10px;"></div>

                <!-- Searchable combobox with clear (×) -->
                <label class="rf-label" for="pcombo_input"><?= __('Participant') ?></label>
                <div class="combo" id="pcombo">
                    <input class="rf-input" id="pcombo_input" type="text"
                           placeholder="<?= __('Type a name…') ?>" autocomplete="off"
                           role="combobox" aria-autocomplete="list" aria-expanded="false" aria-owns="pcombo_list" />
                    <!-- CLEAR BUTTON -->
                    <button type="button" class="combo-clear" id="pcombo_clear" aria-label="<?= __('Clear selection') ?>" hidden>×</button>
                    <input type="hidden" id="am_participant_id" name="participant_id" />
                    <ul class="combo-list" id="pcombo_list" role="listbox" hidden></ul>
                    <div class="combo-hint muted" id="pcombo_hint">
                        <?= __('Type to search. ↑/↓ to navigate, Enter to select.') ?>
                    </div>
                </div>

                <label class="rf-label" for="am_relationship" style="margin-top:12px;"><?= __('Relationship (optional)') ?></label>
                <input class="rf-input" id="am_relationship" name="relationship" maxlength="32" type="text" placeholder="<?= __('e.g. Dad, Mum, GP') ?>">
            </form>
        </div>

        <footer class="modal-footer">
            <button class="btn rf-btn" id="am_submit" type="button" disabled><?= __('Add link') ?></button>
            <button class="btn rf-btn" data-close-modal="assignModal" type="button"><?= __('Cancel') ?></button>
        </footer>
    </div>
</div>

<style>
    .gp-grid{ display:grid; gap:14px; grid-template-columns: repeat(auto-fill, minmax(320px,1fr)); }
    .gp-card{ padding:14px; }
    .gp-card-head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
    .gp-title{ margin:0 0 2px; font-size:1.15rem; }
    .gp-list{ list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px; }
    .gp-item{ display:flex; justify-content:space-between; align-items:center; padding:10px 12px; border:1px solid #e5e7eb; border-radius:10px; background:#fff; }
    .gp-left{ display:flex; align-items:center; gap:8px; }
    .gp-right{ display:flex; align-items:center; gap:10px; }
    .link{ background:none; border:0; padding:0; color:#2563eb; cursor:pointer; }
    .link.danger{ color:#b91c1c; }

    /* modal bits */
    .modal-overlay{ position:fixed; inset:0; background:rgba(17,24,39,.45); display:flex; align-items:center; justify-content:center; z-index:50; }
    .modal-content{ background:#fff; border-radius:14px; width:92%; max-width:640px; box-shadow:0 10px 40px rgba(0,0,0,.15); }
    .modal-header, .modal-footer{ padding:12px 14px; border-bottom:1px solid #eee; }
    .modal-footer{ border-top:1px solid #eee; border-bottom:0; display:flex; gap:8px; justify-content:flex-end; }
    .modal-body{ padding:14px; }
    .modal-close{ background:none; border:0; font-size:1.4rem; cursor:pointer; }

    .rf-input{ width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:8px 36px 8px 10px; } /* leave space for clear button */
    .rf-input.has-value{ padding-right:36px; }
    .rf-label{ display:block; font-weight:600; margin:6px 0 6px; }
    .chip{ display:inline-flex; align-items:center; padding:2px 8px; border-radius:999px; background:#e5e7eb; font-size:.85rem; }

    .muted{ color:#6b7280; }

    /* Combobox styles */
    .combo { position: relative; }
    .combo-clear{
        position:absolute; right:8px; top:25%; transform:translateY(-50%);
        width:24px; height:24px; border:0; border-radius:999px; background:transparent;
        color:#9ca3af; font-size:18px; line-height:1; cursor:pointer;
    }
    .combo-clear:hover{ color:#6b7280; background:#f3f4f6; }
    .combo-list {
        position: absolute; left: 0; right: 0; top: calc(100% + 6px);
        list-style: none; margin: 0; padding: 6px 0; max-height: 260px;
        overflow: auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px;
        box-shadow: 0 6px 18px rgba(0,0,0,.06); z-index: 60;
    }
    .combo-list li { padding: 8px 10px; cursor: pointer; display: flex; gap: 8px; align-items: center; }
    .combo-list li .id { margin-left: auto; opacity: .6; font-size: .85em; }
    .combo-list li.is-active, .combo-list li:hover { background: #f3f4f6; }
    .combo-empty, .combo-loading { padding: 8px 10px; color: #6b7280; }
    .combo-hint { margin-top: 6px; font-size: .9em; }
    .combo mark { background: #ffe08a; border-radius: 3px; padding: 0 2px; }
</style>

<script>
    // Preloaded participants (from controller)
    const ALL_PARTICIPANTS = <?= json_encode(
        $allParticipants ?? [],
        JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT
    ) ?>;

    (function(){
        const CSRF = '<?= h($csrf) ?>';
        const T_PLEASE_CHOOSE    = <?= json_encode(__('Please choose a participant from the dropdown.')) ?>;
        const T_COULD_NOT_CREATE = <?= json_encode(__('Could not create link.')) ?>;
        const T_REMOVE_LINK_Q    = <?= json_encode(__('Remove this link?')) ?>;
        const T_FAILED_REMOVE    = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_NONE_YET         = <?= json_encode(__('No participants yet.')) ?>;

        // helpers
        const $  = (sel, root=document) => root.querySelector(sel);
        const $$ = (sel, root=document) => Array.from(root.querySelectorAll(sel));
        function openModal(id){ const m=$(id); if(m) m.style.display='flex'; }
        function closeModal(id){ const m=$(id); if(m) m.style.display='none'; }
        function escapeHtml(s){ return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
        function parseJsonSafe(txt){ try { return JSON.parse(txt); } catch { return {}; } }
        function firstErrorText(errors){
            if (!errors) return '';
            for (const [field, reasons] of Object.entries(errors)) {
                if (Array.isArray(reasons)) {
                    const first = reasons[0];
                    if (typeof first === 'string') return `${field}: ${first}`;
                    if (first && typeof first === 'object') {
                        const inner = Object.values(first)[0];
                        if (typeof inner === 'string') return `${field}: ${inner}`;
                    }
                } else if (typeof reasons === 'object') {
                    const inner = firstErrorText(reasons);
                    if (inner) return `${field}: ${inner}`;
                } else if (typeof reasons === 'string') {
                    return `${field}: ${reasons}`;
                }
            }
            return '';
        }

        // Close handlers (modal X, backdrop)
        document.addEventListener('click', e=>{
            const closeBtn = e.target.closest('[data-close-modal]');
            if(closeBtn){ closeModal('#'+closeBtn.getAttribute('data-close-modal')); }
            if(e.target.classList && e.target.classList.contains('modal-overlay')){ e.target.style.display='none'; }
        });

        // ---------- Participant Combobox (with clear) ----------
        (function(){
            const input   = $('#pcombo_input');
            const list    = $('#pcombo_list');
            const hidden  = $('#am_participant_id');
            const submit  = $('#am_submit');
            const clear   = $('#pcombo_clear');

            let baseItems = []; // available for current guardian
            let items = [];     // filtered visible items
            let active = -1;

            function hi(text, q){
                if(!q) return escapeHtml(text);
                const re = new RegExp('('+q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','ig');
                return escapeHtml(text).replace(re,'<mark>$1</mark>');
            }
            function buildParticipantOptions(guardianId){
                const assigned = $$('#list-' + guardianId + ' .gp-item').map(li => parseInt(li.dataset.pid, 10));
                return (ALL_PARTICIPANTS || []).filter(p => !assigned.includes(p.id));
            }
            function openList(){ list.hidden = false; input.setAttribute('aria-expanded','true'); }
            function closeList(){ list.hidden = true; input.setAttribute('aria-expanded','false'); }
            function highlight(){
                $$('#pcombo_list li').forEach((li,i)=>li.classList.toggle('is-active', i===active));
                const el = $('#pcombo_list li.is-active'); el && el.scrollIntoView({block:'nearest'});
            }
            function render(q){
                list.innerHTML = '';
                if (!items.length) {
                    list.innerHTML = '<li class="combo-empty" aria-disabled="true"><?= __('No matches') ?></li>';
                    return;
                }
                list.innerHTML = items.map((it,i)=>
                    `<li role="option" id="popt_${it.id}" data-i="${i}" class="${i===active?'is-active':''}">
                        <span>${hi(it.label, q)}</span><span class="id">#${it.id}</span>
                    </li>`).join('');
                $$('#pcombo_list li').forEach(li=>{
                    li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i,10); highlight(); });
                    li.addEventListener('mousedown', (e)=>{ e.preventDefault(); pick(parseInt(li.dataset.i,10)); });
                });
            }
            function filter(q){
                q = (q||'').trim().toLowerCase();
                items = !q ? baseItems.slice(0,50) : baseItems.filter(p =>
                    p.label.toLowerCase().includes(q) || String(p.id).includes(q)
                ).slice(0,50);
                active = items.length ? 0 : -1;
                render(q);
                openList();
            }
            function showClear(show){
                clear.hidden = !show;
                input.classList.toggle('has-value', !!show);
            }
            function pick(i){
                if (i<0 || !items[i]) return;
                const it = items[i];
                input.value = `${it.label} (#${it.id})`;
                hidden.value = it.id;
                submit?.removeAttribute('disabled');
                showClear(true);
                closeList();
            }
            function clearSelection(){
                hidden.value = '';
                input.value = '';
                submit?.setAttribute('disabled','disabled');
                showClear(false);
                filter(''); // reopen list to choose again
                input.focus();
            }

            // Public API for modal open
            window.ParticipantCombo = {
                resetForGuardian(gid){
                    baseItems = buildParticipantOptions(gid);
                    items = baseItems.slice(0,50);
                    active = items.length ? 0 : -1;
                    hidden.value = '';
                    input.value = '';
                    submit?.setAttribute('disabled','disabled');
                    showClear(false);
                    render('');
                    closeList();
                    setTimeout(()=>input.focus(), 20);
                }
            };

            // wire input
            input.addEventListener('input', ()=>{
                // typing after selection clears it
                if (hidden.value) {
                    hidden.value = '';
                    submit?.setAttribute('disabled','disabled');
                    showClear(false);
                }
                filter(input.value);
            });
            input.addEventListener('focus', ()=>{ if (input.value==='') { filter(''); } openList(); });
            input.addEventListener('keydown', (e)=>{
                if (list.hidden && (e.key==='ArrowDown' || e.key==='ArrowUp')) { openList(); }
                if (e.key==='ArrowDown'){ e.preventDefault(); if(items.length){ active = Math.min(items.length-1, active+1); highlight(); } }
                if (e.key==='ArrowUp'){ e.preventDefault(); if(items.length){ active = Math.max(0, active-1); highlight(); } }
                if (e.key==='Enter'){ e.preventDefault(); pick(active>=0?active:0); }
                if (e.key==='Escape'){ closeList(); }
            });
            document.addEventListener('click', (e)=>{ if (!$('#pcombo').contains(e.target)) closeList(); });

            // clear button
            clear.addEventListener('click', clearSelection);
        })();
        // ---------- /Participant Combobox ----------

        // Open modal
        document.addEventListener('click', e=>{
            const btn = e.target.closest('.js-open-add');
            if(!btn) return;

            const gid   = btn.dataset.guardianId;
            const gname = btn.dataset.guardianName;

            $('#am_guardian_id').value = gid;
            $('#am_guardian_label').textContent = '<?= __('Guardian:') ?> ' + gname + ' (#' + gid + ')';
            $('#am_relationship').value = '';

            window.ParticipantCombo.resetForGuardian(gid);
            openModal('#assignModal');
        });

        // Create link
        $('#am_submit').addEventListener('click', async ()=>{
            const gid = $('#am_guardian_id').value;
            const pid = $('#am_participant_id').value;
            const rel = $('#am_relationship').value.trim();

            if(!gid || !pid){
                alert(T_PLEASE_CHOOSE);
                return;
            }

            try {
                const body = new URLSearchParams({guardian_id:gid, participant_id:pid, relationship:rel});
                const url  = '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'addLink']) ?>';
                const res  = await fetch(url, {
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

                const raw = await res.text().catch(()=> '');
                const payload = parseJsonSafe(raw);

                if(!res.ok || !payload.ok){
                    const detail =
                        payload.message ||
                        firstErrorText(payload.errors) ||
                        (`${T_COULD_NOT_CREATE} [${res.status}]`);
                    console.error('addLink failed', { status: res.status, body: raw || payload });
                    alert(detail);
                    return;
                }

                const data = payload;

                // inject row into guardian card list
                const ul = $('#list-'+gid);
                if (!ul) { closeModal('#assignModal'); return; }
                ul.querySelector('.muted')?.remove();

                const li = document.createElement('li');
                li.className = 'gp-item';
                li.setAttribute('data-pid', data.participant.id);
                li.innerHTML =
                    '<div class="gp-left"><strong>'+escapeHtml(data.participant.name)+'</strong>' +
                    (data.relationship ? ' <span class="chip">'+escapeHtml(data.relationship)+'</span>' : '') +
                    '</div>' +
                    '<div class="gp-right">' +
                    '  <a class="menu-item" href="<?= $this->Url->build(['controller'=>'Participants','action'=>'view']) ?>/'+data.participant.id+'"><?= __('View') ?></a>' +
                    '  <button class="link danger js-remove" data-guardian-id="'+gid+'" data-participant-id="'+data.participant.id+'" type="button"><?= __('Remove') ?></button>' +
                    '</div>';
                ul.appendChild(li);

                closeModal('#assignModal');
            } catch (err) {
                console.error('addLink exception', err);
                alert(T_COULD_NOT_CREATE);
            }
        });

        // Unlink
        document.addEventListener('click', async (e)=>{
            const btn = e.target.closest('.js-remove');
            if(!btn) return;
            if(!confirm(T_REMOVE_LINK_Q)) return;

            const gid = btn.dataset.guardianId;
            const pid = btn.dataset.participantId;

            try{
                const body = new URLSearchParams({guardian_id:gid, participant_id:pid});
                const url  = '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'unlink']) ?>';
                const res  = await fetch(url, {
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

                if(!res.ok){
                    console.error('unlink failed status', res.status);
                    alert(T_FAILED_REMOVE);
                    return;
                }
                const data = parseJsonSafe(await res.text());
                if(!data.ok){ alert(T_FAILED_REMOVE); return; }

                const li = btn.closest('.gp-item');
                if(li) li.remove();

                const ul = $('#list-'+gid);
                if(ul && ul.children.length === 0){
                    const placeholder = document.createElement('li');
                    placeholder.className = 'muted';
                    placeholder.textContent = T_NONE_YET;
                    ul.appendChild(placeholder);
                }
            } catch (err){
                console.error('unlink exception', err);
                alert(T_FAILED_REMOVE);
            }
        });
    })();
</script>
