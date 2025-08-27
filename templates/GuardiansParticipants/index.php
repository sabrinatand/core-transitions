<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Guardian[] $guardians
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

<!-- Add Participant Modal -->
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

                <label class="rf-label" for="am_search"><?= __('Participant') ?></label>
                <div class="typeahead">
                    <input class="rf-input" id="am_search" type="text" placeholder="<?= __('Type a name…') ?>" autocomplete="off">
                    <input type="hidden" id="am_participant_id" name="participant_id">
                    <ul class="ta-box" id="am_results" style="display:none"></ul>
                </div>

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
    /* typeahead */
    .typeahead{ position:relative; }
    .ta-box{ position:absolute; left:0; right:0; top:100%; margin:4px 0 0; padding:0; list-style:none; background:#fff; border:1px solid #e5e7eb; border-radius:10px; max-height:260px; overflow:auto; z-index:30; }
    .ta-box li{ padding:8px 10px; cursor:pointer; }
    .ta-box li:hover, .ta-box li.is-active{ background:#f3f4f6; }
    .ta-empty, .ta-loading{ color:#6b7280; }
    /* modal bits reuse your modal styles (rf modal); minimal fallback: */
    .modal-overlay{ position:fixed; inset:0; background:rgba(17,24,39,.45); display:flex; align-items:center; justify-content:center; z-index:50; }
    .modal-content{ background:#fff; border-radius:14px; width:92%; max-width:640px; box-shadow:0 10px 40px rgba(0,0,0,.15); }
    .modal-header, .modal-footer{ padding:12px 14px; border-bottom:1px solid #eee; }
    .modal-footer{ border-top:1px solid #eee; border-bottom:0; display:flex; gap:8px; justify-content:flex-end; }
    .modal-body{ padding:14px; }
    .modal-close{ background:none; border:0; font-size:1.4rem; cursor:pointer; }
    .rf-input{ width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:8px 10px; }
    .rf-label{ display:block; font-weight:600; margin:6px 0 6px; }
    .chip{ display:inline-flex; align-items:center; padding:2px 8px; border-radius:999px; background:#e5e7eb; font-size:.85rem; }
    .muted{ color:#6b7280; }
</style>

<script>
    (function(){
        const CSRF = '<?= h($csrf) ?>';

        // --- helpers
        const $ = (sel, root=document) => root.querySelector(sel);
        const $$ = (sel, root=document) => Array.from(root.querySelectorAll(sel));

        function openModal(id){ const m=$(id); if(m) m.style.display='flex'; }
        function closeModal(id){ const m=$(id); if(m) m.style.display='none'; }

        document.addEventListener('click', e=>{
            const closeBtn = e.target.closest('[data-close-modal]');
            if(closeBtn){ closeModal('#'+closeBtn.getAttribute('data-close-modal')); }
            if(e.target.classList.contains('modal-overlay')){ e.target.style.display='none'; }
        });

        // --- open assign modal
        document.addEventListener('click', e=>{
            const btn = e.target.closest('.js-open-add');
            if(!btn) return;
            const gid = btn.dataset.guardianId;
            const gname = btn.dataset.guardianName;

            $('#am_guardian_id').value = gid;
            $('#am_guardian_label').textContent = '<?= __('Guardian:') ?> ' + gname + ' (#'+gid+')';
            $('#am_search').value = '';
            $('#am_participant_id').value = '';
            $('#am_results').style.display = 'none';
            $('#am_relationship').value = '';

            openModal('#assignModal');
            setTimeout(()=>$('#am_search').focus(), 50);
        });

        // --- typeahead (participants)
        let taTimer=null, taItems=[];
        const results = $('#am_results');
        $('#am_search').addEventListener('input', ()=>{
            const q = $('#am_search').value.trim();
            $('#am_participant_id').value='';
            if(q.length===0){ results.style.display='none'; results.innerHTML=''; return; }
            clearTimeout(taTimer);
            results.style.display='block';
            results.innerHTML = '<li class="ta-loading"><?= __('Loading…') ?></li>';

            taTimer = setTimeout(async ()=>{
                try{
                    const gid = $('#am_guardian_id').value;
                    const res = await fetch('<?= $this->Url->build(['action'=>'typeaheadParticipants']) ?>?guardian_id='+encodeURIComponent(gid)+'&q='+encodeURIComponent(q), {headers:{'Accept':'application/json'}});
                    const data = await res.json();
                    taItems = data.items || [];
                    if(taItems.length===0){ results.innerHTML = '<li class="ta-empty"><?= __('No results') ?></li>'; return; }
                    results.innerHTML = taItems.map((it,i)=>'<li data-i="'+i+'">'+it.label+' <small>(#'+it.id+')</small></li>').join('');
                }catch(_){ results.innerHTML = '<li class="ta-empty"><?= __('Error') ?></li>'; }
            }, 180);
        });
        results.addEventListener('click', e=>{
            const li = e.target.closest('li[data-i]');
            if(!li) return;
            const i = parseInt(li.dataset.i, 10);
            const it = taItems[i];
            $('#am_search').value = it.label + ' (#'+it.id+')';
            $('#am_participant_id').value = it.id;
            results.style.display='none';
        });

        // --- submit add link
        $('#am_submit').addEventListener('click', async ()=>{
            const gid = $('#am_guardian_id').value;
            const pid = $('#am_participant_id').value;
            const rel = $('#am_relationship').value.trim();
            if(!gid || !pid){ alert('<?= __('Please select a participant from the list.') ?>'); return; }

            const body = new URLSearchParams({guardian_id:gid, participant_id:pid, relationship:rel});
            const res = await fetch('<?= $this->Url->build(['action'=>'addLink']) ?>',{
                method:'POST',
                headers:{'X-CSRF-Token': CSRF, 'Content-Type':'application/x-www-form-urlencoded', 'Accept':'application/json'},
                body: body.toString()
            });

            if(!res.ok){ alert('<?= __('Could not create link.') ?>'); return; }
            const data = await res.json();
            if(!data.ok){ alert('<?= __('Could not create link.') ?>'); return; }

            // inject row into this guardian's list
            const ul = $('#list-'+gid);
            // remove placeholder if present
            const empty = ul.querySelector('.muted');
            if(empty) empty.remove();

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
        });

        // --- unlink button
        document.addEventListener('click', async (e)=>{
            const btn = e.target.closest('.js-remove');
            if(!btn) return;
            if(!confirm('<?= __('Remove this link?') ?>')) return;

            const gid = btn.dataset.guardianId;
            const pid = btn.dataset.participantId;

            const body = new URLSearchParams({guardian_id:gid, participant_id:pid});
            const res = await fetch('<?= $this->Url->build(['action'=>'unlink']) ?>', {
                method:'POST',
                headers:{'X-CSRF-Token': CSRF, 'Content-Type':'application/x-www-form-urlencoded', 'Accept':'application/json'},
                body: body.toString()
            });

            if(!res.ok){ alert('<?= __('Failed to remove link.') ?>'); return; }
            const data = await res.json();
            if(!data.ok){ alert('<?= __('Failed to remove link.') ?>'); return; }

            // remove li
            const li = btn.closest('.gp-item');
            if(li) li.remove();

            // show placeholder if list empty
            const ul = $('#list-'+gid);
            if(ul && ul.children.length === 0){
                const placeholder = document.createElement('li');
                placeholder.className = 'muted';
                placeholder.textContent = '<?= __('No participants yet.') ?>';
                ul.appendChild(placeholder);
            }
        });

        // small escaper
        function escapeHtml(s){ return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
    })();
</script>
