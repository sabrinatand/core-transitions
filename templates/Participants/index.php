<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Participant> $participants
 */
$this->assign('title', __('Participants'));

$identity = $this->request->getAttribute('identity');
$role     = strtolower((string)($identity?->get('role') ?? ''));
$isAdmin  = ($role === 'admin');

$fullName = fn($p) => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
?>
<section class="pl-shell container">
    <header class="pl-head">
        <h1 class="pl-title"><?= __('Participants') ?></h1>

        <div class="pl-tools">
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'search-bar-wrapper']) ?>
            <?= $this->Form->hidden('goal_filter', ['value' => $this->request->getQuery('goal_filter')]) ?>
            <?= $this->Form->hidden('sort',        ['value' => $this->request->getQuery('sort')]) ?>

            <div class="search-group w-100">
                <label for="plSearchInput" class="visually-hidden"><?= __('Search') ?></label>
                <div class="input-group">
                    <?= $this->Form->text('q', [
                        'label' => false,
                        'value' => $this->request->getQuery('q'),
                        'placeholder' => __('Search participants'),
                        'class' => 'form-control border-end-0',
                        'id' => 'plSearchInput',
                        'autocomplete' => 'off'
                    ]) ?>
                    <button type="submit" class="btn btn-outline-secondary search-btn" aria-label="Search">
                        <img src="<?= $this->Url->image('search.png') ?>" class="search-icon" alt="">
                    </button>
                </div>
            </div>
            <?= $this->Form->end() ?>
        </div>

        <div class="filter-bar">
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'filter-form']) ?>
            <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

            <div class="filter-grid">
                <div class="form-group">
                    <?= $this->Form->control('goal_filter', [
                        'label'   => __('Status'),
                        'options' => [
                            'all'       => __('All'),
                            'has-goals' => __('With goals'),
                            'no-goals'  => __('Without goals'),
                        ],
                        'default' => $this->request->getQuery('goal_filter', 'all'),
                        'class'   => 'form-select'
                    ]) ?>
                </div>

                <div class="form-group">
                    <?= $this->Form->control('sort', [
                        'label'   => __('Sort By'),
                        'options' => [
                            ''          => __('Default'),
                            'name_asc'  => __('Name A-Z'),
                            'name_desc' => __('Name Z-A'),
                            'newest'    => __('Newest'),
                            'oldest'    => __('Oldest'),
                        ],
                        'default' => $this->request->getQuery('sort', ''),
                        'class'   => 'form-select'
                    ]) ?>
                </div>
            </div>

            <div class="filter-actions">
                <?= $this->Form->button(__('Apply Filter'), [
                    'class' => 'btn rf-btn primary',
                    'type'  => 'submit'
                ]) ?>

                <a href="<?= $this->Url->build(['action' => 'index']) ?>"
                   class="btn rf-btn" role="button">
                    <?= __('Clear Filter') ?>
                </a>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </header>

    <?php if (empty($participants)): ?>
        <div class="card empty"><?= __('No participants yet.') ?></div>
    <?php else: ?>
        <ul class="pl-list" id="plList">
            <?php if ($isAdmin): // show Add only to admins ?>
                <li class="pl-item card">
                    <a class="pl-link pl-link--add"
                       href="<?= $this->Url->build(['controller'=>'Participants','action'=>'add']) ?>">
                        <span class="goal-add__icon" aria-hidden="true">
                          <?= $this->Html->image('plus.png', ['alt' => '', 'class' => 'goal-add__img']) ?>
                        </span>
                        <span class="goal-add__text"><?= __('Add participant') ?></span>
                    </a>
                </li>
            <?php endif; ?>

            <?php foreach ($participants as $p): ?>
                <?php
                $name   = $fullName($p);
                $goalsN = isset($p->ndis_goals) ? count($p->ndis_goals) : (int)($p->goals_count ?? 0);
                $tag    = $goalsN > 0 ? 'has-goals' : 'no-goals';
                ?>
                <li class="pl-item card" data-name="<?= h(mb_strtolower($name)) ?>" data-tag="<?= h($tag) ?>">
                    <a
                        class="pl-link js-open-pv"
                        href="<?= $this->Url->build(['action' => 'view', $p->id]) ?>"
                        data-pv-url="<?= $this->Url->build(['action' => 'view', $p->id, '?' => ['modal' => 1]]) ?>"
                    >
                        <div class="pl-avatar" aria-hidden="true"><?= strtoupper(mb_substr($p->first_name ?? $name, 0, 1)) ?></div>
                        <div class="pl-main">
                            <div class="pl-name"><?= h($name ?: __('(No name)')) ?></div>
                            <div class="pl-sub muted">
                                <?= $p->hasValue('account') ? h($p->account->email) : '—' ?>
                            </div>
                            <div class="pl-chips">
                                <span class="chip"><?= __('Goals: {0}', $goalsN) ?></span>
                                <?php if (!empty($p->date_of_birth)): ?>
                                    <span class="chip chip-grey">
                                        <?= $this->Time->i18nFormat($p->date_of_birth, 'dd/MM/yyyy') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php
    $this->Paginator->options([
        'url' => [
            'action' => 'index',
            '?'      => $this->request->getQueryParams(),
        ],
    ]);
    ?>
    <div class="paginator" style="margin-top:12px;">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
    </div>
</section>

<!-- Participant View Modal (content loaded via AJAX) -->
<div id="pvModal" class="modal-overlay" style="display:none;">
    <div class="modal-content modal-xl">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Participant Detail') ?></h2>

            <button
                type="button"
                class="modal-close ico-btn"
                data-close-modal="pvModal"
                aria-label="<?= h(__('Close')) ?>"
                title="<?= h(__('Close')) ?>"
            >
                <?= $this->Html->image('close.png', ['alt' => '']) ?>
            </button>
        </header>
        <div id="pvModalBody" class="modal-body is-pv"></div>
    </div>
</div>

<script>
    // === CSRF token available to all modal/ajax code ===
    const CSRF = '<?= h($this->request->getAttribute('csrfToken')) ?>';

    (function(){
        // inline search fade
        const input = document.getElementById('plSearchInput');
        const list  = document.getElementById('plList');
        if (input && list){
            input.addEventListener('input', () => {
                const term = input.value.trim().toLowerCase();
                list.querySelectorAll('.pl-item').forEach(li => {
                    const name = (li.dataset.name || '').toLowerCase();
                    li.style.opacity = (!term || name.includes(term)) ? '1' : '0.35';
                });
            });
        }

        // modal helpers
        function show(id){ const el=document.getElementById(id); if(el) el.style.display='flex'; }
        function hide(id){ const el=document.getElementById(id); if(el) el.style.display='none'; }

        // open participant modal
        document.addEventListener('click', function(e){
            const a = e.target.closest('.js-open-pv');
            if(!a) return;

            e.preventDefault();
            const url  = a.getAttribute('data-pv-url') || (a.href + (a.href.includes('?')?'&':'?') + 'modal=1');
            const body = document.getElementById('pvModalBody');

            body.innerHTML = '<div class="pv-loading" style="padding:16px;">Loading…</div>';
            show('pvModal');

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.text())
                .then(html => { body.innerHTML = html;  window.initPV && window.initPV();})
                .catch(() => {
                    body.innerHTML = '<div class="pv-error" style="padding:16px;">' +
                        '<?= h(__('Couldn’t load.')) ?> ' +
                        '<a href="'+ a.href +'"><?= h(__('Open full page')) ?></a></div>';
                });
        });

        // close modal
        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal]');
            if(closeBtn){ hide(closeBtn.getAttribute('data-close-modal')); }
            if(e.target.classList && e.target.classList.contains('modal-overlay')){ hide(e.target.id); }
        });
        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape'){ hide('pvModal'); }
        });
    })();

    // Generic AJAX combobox (used inside the participant modal)
    function createAjaxCombo({ root, inputSel, listSel, hiddenSel, clearSel, url, min = 1, onPick }) {
        const input  = root.querySelector(inputSel);
        const list   = root.querySelector(listSel);
        const hidden = root.querySelector(hiddenSel);
        const clear  = root.querySelector(clearSel);

        let items = [], active = -1, t = null;
        const T_LOADING   = '<?= h(__('Loading…')) ?>';
        const T_NOMATCH   = '<?= h(__('No matches')) ?>';
        const T_ERROR     = '<?= h(__('Error')) ?>';

        const esc = s => String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        const hi  = (text,q) => !q ? esc(text)
            : esc(text).replace(new RegExp('('+q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')+')','ig'), '<mark>$1</mark>');

        const open  = () => { list.hidden = false; input.setAttribute('aria-expanded','true'); };
        const close = () => { list.hidden = true;  input.setAttribute('aria-expanded','false'); };
        const showClear = v => { if (clear) { clear.hidden = !v; input.classList.toggle('has-value', !!v); } };
        const highlight = () => {
            list.querySelectorAll('li[role="option"]')
                .forEach((li,i)=>li.classList.toggle('is-active', i===active));
            list.querySelector('.is-active')?.scrollIntoView({block:'nearest'});
        };
        const render = q => {
            list.innerHTML = items.length
                ? items.map((it,i)=>`<li role="option" data-i="${i}" class="${i===active?'is-active':''}">
            <span>${hi(it.label,q)}</span><span class="id">#${it.id}</span>
         </li>`).join('')
                : `<li class="combo-empty" aria-disabled="true">${T_NOMATCH}</li>`;
            list.querySelectorAll('li[role="option"]').forEach(li=>{
                li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i,10); highlight(); });
                li.addEventListener('mousedown', e => { e.preventDefault(); pick(parseInt(li.dataset.i,10)); });
            });
        };
        const pick = i => {
            if (!items[i]) return;
            const it = items[i];
            input.value  = `${it.label} (#${it.id})`;
            hidden.value = it.id;
            showClear(true); close();
            onPick && onPick(it);
        };
        const fetchItems = q => {
            list.innerHTML = `<li class="combo-loading">${T_LOADING}</li>`; open();
            clearTimeout(t);
            t = setTimeout(async ()=>{
                try {
                    const res  = await fetch(url + encodeURIComponent(q), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await res.json();
                    items  = (data.items || []).slice(0, 50);
                    active = items.length ? 0 : -1;
                    render(q);
                } catch {
                    list.innerHTML = `<li class="combo-empty">${T_ERROR}</li>`;
                }
            }, 180);
        };

        input.addEventListener('input', ()=>{
            hidden.value = '';
            showClear(false);
            const q = input.value.trim();
            if (q.length < min) { list.innerHTML = ''; close(); return; }
            fetchItems(q);
        });
        input.addEventListener('focus', ()=>{
            if (min === 0 && list.innerHTML === '') { fetchItems(''); }
            open();
        });
        input.addEventListener('keydown', (e)=>{
            if (e.key === 'ArrowDown'){ e.preventDefault(); if(items.length){ active = Math.min(items.length-1, active+1); highlight(); open(); } }
            if (e.key === 'ArrowUp')  { e.preventDefault(); if(items.length){ active = Math.max(0, active-1); highlight(); } }
            if (e.key === 'Enter')    { if (!list.hidden){ e.preventDefault(); pick(active>=0 ? active : 0); } }
            if (e.key === 'Escape')   { close(); }
        });
        document.addEventListener('click', e => { if (!root.querySelector('#gpGCombo').contains(e.target)) close(); });
        clear?.addEventListener('click', ()=>{ hidden.value=''; input.value=''; showClear(false); input.focus(); });
    }

    function initPV(){
        const bodyEl = document.getElementById('pvModalBody');

        // open the quick-connect modal
        const openBtn = bodyEl.querySelector('.js-open-gp[data-open-modal="gpQuickModal"]');
        if (openBtn){
            openBtn.addEventListener('click', function(e){
                e.preventDefault();

                const pid = this.dataset.participant || '';
                bodyEl.querySelector('#gpParticipantId').value = pid;
                bodyEl.querySelector('#gpQuickMsg').style.display = 'none';

                // reset combobox fields
                const gInput  = bodyEl.querySelector('#gpGInput');
                const gHidden = bodyEl.querySelector('#gpGuardianId');
                const gList   = bodyEl.querySelector('#gpGList');

                gInput.value = '';
                gHidden.value = '';

                // clear any cached results so the next focus/input forces a fresh fetch
                if (gList) gList.innerHTML = '';

                // show modal
                document.getElementById('gpQuickModal').style.display = 'flex';

                // (optional but nice) prefetch updated list immediately (min=0 allows empty query)
                setTimeout(() => {
                    gInput.focus();
                    gInput.dispatchEvent(new Event('input', { bubbles: true }));
                }, 50);
            });
        }


        // guardian typeahead
        // Include the participant_id so already-linked guardians are excluded
        const _pidForFilter = bodyEl.querySelector('#gpParticipantId')?.value || '';
        createAjaxCombo({
            root: bodyEl,
            inputSel:  '#gpGInput',
            listSel:   '#gpGList',
            hiddenSel: '#gpGuardianId',
            clearSel:  '#gpGClear',
            url: '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'typeaheadGuardians']) ?>'
                + '?participant_id=' + encodeURIComponent(_pidForFilter) + '&q=',
            min: 0
        });


        // submit quick connect
        const form = bodyEl.querySelector('#gpQuickForm');
        if (form){
            form.addEventListener('submit', async function(e){
                e.preventDefault();

                const gHidden = bodyEl.querySelector('#gpGuardianId');
                const gInput  = bodyEl.querySelector('#gpGInput');
                const guardianId    = (gHidden.value || '').trim();
                const participantId = (bodyEl.querySelector('#gpParticipantId').value || '').trim();
                const relationship  = (bodyEl.querySelector('#gpRelationship').value || '').trim();

                if (!guardianId) { gInput.focus(); return; }

                const url = '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'addLink']) ?>';
                const headers = {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': CSRF || (document.cookie.match(/(?:^|;)\s*csrfToken=([^;]+)/)?.[1] ? decodeURIComponent(document.cookie.match(/(?:^|;)\s*csrfToken=([^;]+)/)[1]) : '')
                };

                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers,
                    body: new URLSearchParams({ guardian_id: guardianId, participant_id: participantId, relationship }).toString()
                });

                const raw = await res.text().catch(()=> '');
                let payload = {};
                try { payload = JSON.parse(raw); } catch {}

                if (res.ok && payload.ok) {
                    // close modal
                    document.getElementById('gpQuickModal').style.display = 'none';

                    // invalidate combobox state so next open re-fetches
                    const gList = bodyEl.querySelector('#gpGList');
                    if (gList) gList.innerHTML = '';
                    gInput.value = '';
                    gHidden.value = '';

                    // update the callout
                    const callout = bodyEl.querySelector('.pvm-callout');
                    if (callout){
                        callout.textContent = '<?= h(__('Guardian connected.')) ?>';
                        callout.classList.remove('pvm-callout--warn');
                    }
                } else {
                    const msg = bodyEl.querySelector('#gpQuickMsg');
                    msg.textContent = (payload && payload.message) ? payload.message : '<?= h(__('Could not connect. Please try again.')) ?>';
                    msg.style.display = 'block';
                }
            });
        }
    }

    // make it callable after we inject modal HTML
    window.initPV = initPV;
</script>
