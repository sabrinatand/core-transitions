<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Guardian[] $guardians
 * @var array<int,array{id:int,label:string}> $allParticipants  // preloaded in controller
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

                <label class="rf-label" for="am_filter"><?= __('Participant') ?></label>
                <input class="rf-input" id="am_filter" type="text" placeholder="<?= __('Type to filter…') ?>" autocomplete="off" />

                <div class="rf-select-wrapper" style="margin-top:6px;">
                    <select class="rf-input" id="am_select" size="6" style="height:auto;"></select>
                </div>

                <input type="hidden" id="am_participant_id" name="participant_id">

                <label class="rf-label" for="am_relationship" style="margin-top:12px;"><?= __('Relationship (optional)') ?></label>
                <input class="rf-input" id="am_relationship" name="relationship" maxlength="32" type="text" placeholder="<?= __('e.g. Dad, Mum, GP') ?>">
            </form>
        </div>

        <footer class="modal-footer">
            <button class="btn rf-btn" id="am_submit" type="button"><?= __('Add link') ?></button>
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

    .rf-input{ width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:8px 10px; }
    .rf-label{ display:block; font-weight:600; margin:6px 0 6px; }
    .chip{ display:inline-flex; align-items:center; padding:2px 8px; border-radius:999px; background:#e5e7eb; font-size:.85rem; }

    /* dropdown options spacing */
    #am_select option { padding:6px 8px; }
    .muted{ color:#6b7280; }
</style>

<script>
    // Preloaded participants (from controller)
    const ALL_PARTICIPANTS = <?= json_encode(
        $allParticipants ?? [],
        JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT
    ) ?>;

    (function(){
        const CSRF = '<?= h($csrf) ?>';
        const T_NO_AVAILABLE      = <?= json_encode(__('No available participants')) ?>;
        const T_PLEASE_CHOOSE     = <?= json_encode(__('Please choose a participant from the dropdown.')) ?>;
        const T_COULD_NOT_CREATE  = <?= json_encode(__('Could not create link.')) ?>;
        const T_REMOVE_LINK_Q     = <?= json_encode(__('Remove this link?')) ?>;
        const T_FAILED_REMOVE     = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_NONE_YET          = <?= json_encode(__('No participants yet.')) ?>;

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

        // Build options excluding already-linked participants
        function buildParticipantOptions(guardianId){
            const assigned = $$('#list-' + guardianId + ' .gp-item').map(li => parseInt(li.dataset.pid, 10));
            return ALL_PARTICIPANTS.filter(p => !assigned.includes(p.id));
        }

        function paintSelect(options){
            const sel = $('#am_select');
            const hidden = $('#am_participant_id');
            if(!sel || !hidden) return;

            hidden.value = '';
            sel.innerHTML = '';

            if (!options.length) {
                sel.disabled = true;
                sel.innerHTML = '<option value="">' + escapeHtml(T_NO_AVAILABLE) + '</option>';
                return;
            }

            sel.disabled = false;
            sel.innerHTML = options
                .map(p => `<option value="${p.id}">${escapeHtml(p.label)} (#${p.id})</option>`)
                .join('');

            sel.selectedIndex = 0;
            hidden.value = sel.value;
        }

        function applyFilter(options, q){
            q = (q || '').trim().toLowerCase();
            if (!q) return options;
            return options.filter(p =>
                p.label.toLowerCase().includes(q) ||
                String(p.id).includes(q)
            );
        }

        // --- open assign modal
        document.addEventListener('click', e=>{
            const btn = e.target.closest('.js-open-add');
            if(!btn) return;

            const gid   = btn.dataset.guardianId;
            const gname = btn.dataset.guardianName;

            const gidInput = $('#am_guardian_id');
            const gLabel   = $('#am_guardian_label');
            const relIn    = $('#am_relationship');
            const filtIn   = $('#am_filter');
            const selectEl = $('#am_select');

            if(!gidInput || !gLabel || !relIn || !filtIn || !selectEl){
                console.error('Assign modal inputs not found');
                return;
            }

            gidInput.value = gid;
            gLabel.textContent = '<?= __('Guardian:') ?> ' + gname + ' (#' + gid + ')';
            relIn.value = '';
            filtIn.value = '';

            // Build base list on open (excludes already-linked)
            let baseOptions = buildParticipantOptions(gid);
            paintSelect(baseOptions);

            // filter as you type
            filtIn.oninput = () => {
                const filtered = applyFilter(baseOptions, filtIn.value);
                paintSelect(filtered);
            };

            // keyboard helpers
            filtIn.onkeydown = (ev) => {
                if (ev.key === 'ArrowDown') { ev.preventDefault(); selectEl.focus(); }
                if (ev.key === 'Enter')     { ev.preventDefault(); $('#am_submit')?.click(); }
            };

            selectEl.onchange = () => {
                const hidden = $('#am_participant_id');
                if (hidden) hidden.value = selectEl.value || '';
            };
            selectEl.onkeydown = (ev) => {
                if (ev.key === 'Enter') { ev.preventDefault(); $('#am_submit')?.click(); }
            };
            selectEl.ondblclick = () => $('#am_submit')?.click();

            openModal('#assignModal');
            setTimeout(()=>filtIn.focus(), 40);
        });

        // --- create link
        const submitBtn = $('#am_submit');
        if (submitBtn) {
            submitBtn.addEventListener('click', async ()=>{
                const gid = $('#am_guardian_id')?.value || '';
                const sel = $('#am_select');
                const hidden = $('#am_participant_id');
                const rel = $('#am_relationship')?.value.trim() || '';

                let pid = (hidden?.value || '') || (sel?.value || '');

                if(!gid || !pid){
                    alert(T_PLEASE_CHOOSE);
                    return;
                }

                try {
                    const body = new URLSearchParams({guardian_id:gid, participant_id:pid, relationship:rel});
                    const url = '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'addLink']) ?>';
                    const res = await fetch(url, {
                        method:'POST',
                        credentials:'same-origin', // ← send session cookie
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

                    // also remove the just-linked participant from the select so it can't be added twice
                    $('#am_select')?.querySelector(`option[value="${data.participant.id}"]`)?.remove();

                    closeModal('#assignModal');
                } catch (err) {
                    console.error('addLink exception', err);
                    alert(T_COULD_NOT_CREATE);
                }
            });
        } else {
            console.error('#am_submit not found at bind time');
        }

        // --- unlink
        document.addEventListener('click', async (e)=>{
            const btn = e.target.closest('.js-remove');
            if(!btn) return;
            if(!confirm(T_REMOVE_LINK_Q)) return;

            const gid = btn.dataset.guardianId;
            const pid = btn.dataset.participantId;

            try{
                const body = new URLSearchParams({guardian_id:gid, participant_id:pid});
                const url = '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'unlink']) ?>';
                const res = await fetch(url, {
                    method:'POST',
                    credentials:'same-origin', // ← send session cookie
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
