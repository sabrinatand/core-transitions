<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal[]|\Cake\Datasource\ResultSetInterface $ndisGoals
 * @var \App\Model\Entity\Account[]|array $participants
 * @var string $role
 */
$this->assign('title', __('NDIS Goals'));

$chipForStatus = fn (?string $s) => match ($s) {
    'planned'     => 'planned',
    'in_progress' => 'in_progress',
    'on_hold'     => 'on_hold',
    'completed'   => 'completed',
    default       => 'in_progress',
};

$short = function (?string $t, int $limit = 140): string {
    $t = trim((string)$t);
    if ($t === '') return '';
    return mb_strwidth($t) > $limit ? rtrim(mb_strimwidth($t, 0, $limit, '…')) : $t;
};

$inArchived  = ($this->request->getParam('action') === 'archived');
$qVal        = trim((string)($this->request->getQuery('q') ?? ''));
$goalsCount  = is_array($ndisGoals) ? count($ndisGoals) : (method_exists($ndisGoals, 'count') ? $ndisGoals->count() : 0);
$noGoals     = ($goalsCount === 0);
?>

<?= $this->Html->css('rf-form', ['block' => true]) ?>
<?= $this->Html->script('goal-edit-form', ['block' => true]) ?>

<head>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
    <meta name="baseUrl" content="<?= $this->Url->build('/') ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="goals-shell container">
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;">
            <h1 class="goals-title" style="margin:0;"><?= __('NDIS Goals') ?></h1>
            <span class="muted" style="font-size:1.1rem;" data-goals-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </div>

        <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
            <?= $this->Form->create(null, [
                'type' => 'get',
                'class' => 'search-form',
                'role' => 'search',
                'id' => 'goals-search-form',
                'autocomplete' => 'off'
            ]) ?>
            <?= $this->Form->hidden('participant_id', ['value' => $this->request->getQuery('participant_id')]) ?>
            <?= $this->Form->hidden('status',        ['value' => $this->request->getQuery('status')]) ?>
            <?= $this->Form->hidden('difficulty',    ['value' => $this->request->getQuery('difficulty')]) ?>

            <div class="search">
                <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                <input
                    class="search-input"
                    type="search"
                    name="q"
                    id="goalsSearchInput"
                    value="<?= h($this->request->getQuery('q') ?? '') ?>"
                    placeholder="<?= __('Search by goal title or participant') ?>"
                    aria-label="<?= __('Search goals by title or participant') ?>"
                    autocomplete="off"
                    style="min-width:260px;"
                />
            </div>
            <?= $this->Form->end() ?>

            <div class="filters-wrap" style="position:relative;">
                <button id="goalsFiltersBtn" class="btn rf-btn" type="button"><?= __('Filters') ?></button>

                <div id="goalsFilterPopover" class="filter-popover" aria-hidden="true">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'class' => 'filter-form',
                        'id'   => 'goals-filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                    <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr;gap:12px;">
                        <div class="form-group">
                            <label class="rf-label" for="gf_status"><?= __('Status') ?></label>
                            <select id="gf_status" name="status" class="form-select">
                                <?php $curStatus = (string)($this->request->getQuery('status') ?? ''); ?>
                                <option value=""><?= __('All') ?></option>
                                <option value="planned"     <?= $curStatus==='planned'?'selected':'' ?>><?= __('Not Started') ?></option>
                                <option value="in_progress" <?= $curStatus==='in_progress'?'selected':'' ?>><?= __('In Progress') ?></option>
                                <option value="on_hold"     <?= $curStatus==='on_hold'?'selected':'' ?>><?= __('On Hold') ?></option>
                                <option value="completed"   <?= $curStatus==='completed'?'selected':'' ?>><?= __('Completed') ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="rf-label" for="gf_difficulty"><?= __('Difficulty') ?></label>
                            <select id="gf_difficulty" name="difficulty" class="form-select">
                                <?php $curDiff = (string)($this->request->getQuery('difficulty') ?? ''); ?>
                                <option value=""><?= __('All') ?></option>
                                <option value="easy"   <?= $curDiff==='easy'?'selected':'' ?>><?= __('Easy') ?></option>
                                <option value="medium" <?= $curDiff==='medium'?'selected':'' ?>><?= __('Medium') ?></option>
                                <option value="hard"   <?= $curDiff==='hard'?'selected':'' ?>><?= __('Hard') ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="filter-pop-actions" style="margin-top:10px;display:flex;gap:8px;justify-content:flex-end;">
                        <button class="btn rf-btn primary" type="submit" id="goalsFilterApply"><?= __('Apply') ?></button>
                        <button class="btn rf-btn" type="button" id="goalsFilterClear"><?= __('Clear') ?></button>
                    </div>
                    <?= $this->Form->end() ?>
                </div>
            </div>

            <?php if (in_array($role, ['admin','supportworker'], true)): ?>
                <?= $this->Html->link(
                    __('New goal'),
                    ['action' => 'add', '?' => ['modal' => 1]], // used only as a source URL; we intercept click
                    ['class' => 'btn rf-btn primary js-open-goal-add']
                ) ?>
            <?php endif; ?>
        </div>
    </header>

    <nav class="tabs-nav" role="tablist" aria-label="<?= __('Goal filters') ?>">
        <?php $isActiveTab = !$inArchived; ?>
        <?= $this->Html->link(
            __('Active Goals'),
            ['action' => 'index', '?' => array_merge($this->request->getQueryParams(), ['page'=>1])],
            ['class' => 'tab-link' . ($isActiveTab ? ' is-active' : ''), 'role'=>'tab', 'aria-current'=>$isActiveTab?'page':null]
        ) ?>
        <?php if (in_array($role, ['admin', 'supportworker'], true)): ?>
            <?= $this->Html->link(
                __('Archived Goals'),
                ['action' => 'archived', '?' => array_merge($this->request->getQueryParams(), ['page'=>1])],
                ['class' => 'tab-link' . ($inArchived ? ' is-active' : ''), 'role'=>'tab', 'aria-current'=>$inArchived?'page':null]
            ) ?>
        <?php endif; ?>
    </nav>

    <?php if ($noGoals): ?>
        <div class="pl-empty" style="--empty-img: url('<?= $this->Url->image('empty-search.png') ?>');">
            <div class="empty-illustration" aria-hidden="true"></div>
            <h3 class="empty-title">
                <?= $qVal !== '' ? __('No matching search results :(') : ($inArchived ? __('No archived goals.') : __('No active goals found.')) ?>
            </h3>
            <img src="<?= $this->Url->image('empty-search.png') ?>" alt="" class="empty-img-fallback">
        </div>
    <?php else: ?>
        <div class="goals-grid">
            <?php foreach ($ndisGoals as $g): ?>
                <?php
                $p       = $g->participant ?? null;
                $pName   = trim((($p->first_name ?? '') . ' ' . ($p->last_name ?? ''))) ?: __('Participant');
                $initials = mb_strtoupper(mb_substr($p->first_name ?? '',0,1) . mb_substr($p->last_name ?? '',0,1)) ?: 'P';

                // Prefer live activities; fall back to precomputed counts
                $acts   = is_iterable($g->activities ?? null) ? $g->activities : [];
                $totalA = 0; $doneA = 0;
                foreach ($acts as $a) { $totalA++; if (($a->status ?? null) === 'done') $doneA++; }
                if ($totalA > 0) {
                    $pct = (int)round($doneA * 100 / $totalA);
                    $doneActs = $doneA; $totalActs = $totalA;
                } else {
                    $totalActs = (int)($g->total_activities ?? ($g->total_milestones ?? 0));
                    $doneActs  = (int)($g->completed_activities ?? ($g->completed_milestones ?? 0));
                    $pct = ($totalActs > 0) ? max(0,min(100,(int)round($doneActs*100/$totalActs))) : (($g->status==='completed')?100:0);
                }

                $descSrc = (string)($g->descriptor ?? $g->description ?? '');
                $desc    = trim(preg_replace('/\s+/u', ' ', $descSrc));
                if ($desc !== '') $desc = mb_strwidth($desc) > 110 ? rtrim(mb_strimwidth($desc, 0, 110, '…')) : $desc;

                $status  = $chipForStatus((string)$g->status);
                $actsUrl = $this->Url->build(['controller'=>'Activities','action'=>'listForGoal',$g->id,'?' => ['limit'=>20]]);
                ?>
                <article class="goal-card" data-goal-id="<?= (int)$g->id ?>" data-activities-url="<?= h($actsUrl) ?>">
                    <div class="goal-main">
                        <div class="goal-head">
                            <h3 class="goal-title"><?= h($g->title) ?></h3>

                            <div class="head-right">
                                <span class="pill <?= h($status) ?>">
                                    <?= h(match($status){
                                        'planned'     => __('Not Started'),
                                        'in_progress' => __('In Progress'),
                                        'on_hold'     => __('On Hold'),
                                        'completed'   => __('Completed'),
                                        default       => ucfirst($status)
                                    }) ?>
                                </span>

                                <div class="menu">
                                    <button class="menu-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">•••</button>
                                    <div class="menu-pop" role="menu" tabindex="-1">
                                        <div class="menu-list">
                                            <?= $this->Html->link(__('Open'), ['action'=>'view',$g->id], ['class'=>'menu-item','role'=>'menuitem']) ?>
                                            <?php if (!empty($g->can_edit)): ?>
                                                <?= $this->Html->link(
                                                    __('Edit'),
                                                    ['action' => 'edit', $g->id, '?' => ['modal' => 1]],
                                                    [
                                                        'class' => 'menu-item js-goal-edit',
                                                        'role'  => 'menuitem',
                                                        'data-edit-url' => $this->Url->build(['action' => 'edit', $g->id, '?' => ['modal' => 1]])
                                                    ]
                                                ) ?>
                                                <?= $this->Html->link(__('Add Activity'), ['controller'=>'Activities','action'=>'add','?'=>['goal_id'=>$g->id]], ['class'=>'menu-item','role'=>'menuitem']) ?>
                                                <?php if (!$inArchived && in_array($role, ['admin','supportworker'], true)): ?>
                                                    <?= $this->Form->postLink(__('Archive'), ['action'=>'archive',$g->id], ['class'=>'menu-item','role'=>'menuitem','confirm'=>__('Archive this goal?')]) ?>
                                                <?php elseif ($inArchived): ?>
                                                    <?= $this->Form->postLink(__('Unarchive'), ['action'=>'unarchive',$g->id], ['class'=>'menu-item','role'=>'menuitem','confirm'=>__('Restore this goal?')]) ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if ($role === 'admin'): ?>
                                                <?= $this->Form->postLink(__('Delete'), ['action'=>'delete',$g->id], ['class'=>'menu-item danger','role'=>'menuitem','confirm'=>__('Delete goal "{0}"?', (string)$g->title)]) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($desc !== ''): ?>
                            <p class="goal-desc"><?= h($desc) ?></p>
                        <?php endif; ?>

                        <div class="meta-row">
                            <div class="meta-left">
                                <span class="avatar" aria-hidden="true"><?= h($initials) ?></span>
                                <?= $this->Html->link($pName, ['controller'=>'Participants','action'=>'view', $g->participant_id]) ?>
                            </div>
                            <div class="meta-right">
                                <?php if (
                                    !$inArchived
                                    && in_array($role, ['supportworker','admin'], true)
                                    && in_array((string)$g->status, ['planned','in_progress','completed'], true)
                                ): ?>
                                    <label class="pd-toggle">
                                        <input type="checkbox"
                                               class="toggle-dashboard"
                                               data-url="<?= $this->Url->build(['action'=>'toggleDashboard',$g->id]) ?>"
                                            <?= $g->show_on_dashboard ? 'checked' : '' ?>>
                                        <?= __('Show on participant dashboard') ?>
                                    </label>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="progress" aria-label="<?= __('Progress') ?>">
                            <span style="width:<?= (int)$pct ?>%"></span>
                            <?php if (isset($totalActs)): ?>
                                <div class="progress-label"><?= h("{$doneActs}/{$totalActs} ".__('activities')) ?></div>
                            <?php else: ?>
                                <div class="progress-label"><?= (int)$pct ?>%</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-foot">
                        <button class="expander" type="button" aria-expanded="false" aria-controls="details-<?= (int)$g->id ?>"></button>
                    </div>

                    <section id="details-<?= (int)$g->id ?>" class="details" aria-hidden="true">
                        <div class="details-body" data-activities></div>
                    </section>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php
    $this->Paginator->options([
        'url' => ['action' => $inArchived ? 'archived' : 'index', '?' => $this->request->getQueryParams()],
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

    <!-- Modal (from ui_v2) -->
    <div id="goalEditModal" class="rf-modal" aria-hidden="true">
        <div class="rf-modal__backdrop" data-close-modal="goalEditModal"></div>
        <div class="rf-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="goalEditModalTitle">
            <div class="rf-modal__head">
                <h3 id="goalEditModalTitle" class="rf-modal__title"><?= h(__('Edit Goal')) ?></h3>
                <button type="button" class="rf-modal__close" title="<?= h(__('Close')) ?>" data-close-modal="goalEditModal">×</button>
            </div>
            <div class="rf-modal__body" id="goalEditModalBody"></div>
        </div>
    </div>
</section>

<script>
    (() => {
        const searchForm  = document.getElementById('goals-search-form');
        const searchInput = document.getElementById('goalsSearchInput');
        const filtersBtn  = document.getElementById('goalsFiltersBtn');
        const popover     = document.getElementById('goalsFilterPopover');
        const filterForm  = document.getElementById('goals-filter-form');
        const clearBtn    = document.getElementById('goalsFilterClear');

        function ensureHidden(name){
            if (!searchForm) return null;
            let el = searchForm.querySelector(`[name="${name}"]`);
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                searchForm.appendChild(el);
            }
            return el;
        }
        ['participant_id','status','difficulty','q'].forEach(ensureHidden);

        // Debounced search + xhr replace (ui_v2 with history.update)
        let debounceTimer = null, composing = false, inFlight = null;
        function queueSearch(delay){
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, delay);
        }
        function runSearch(){
            if (!searchForm) return;
            const params = new URLSearchParams(window.location.search);
            const fd = new FormData(searchForm);
            for (const [k, v] of fd.entries()) params.set(k, v);
            params.set('page', '1');

            const base = searchForm.getAttribute('action') || window.location.pathname;
            const url  = base + (base.includes('?') ? '&' : '?') + params.toString();

            if (inFlight) inFlight.abort();
            inFlight = new AbortController();

            fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'}, signal:inFlight.signal })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newGrid = doc.querySelector('.goals-grid') || doc.querySelector('.pl-empty');
                    const curGrid = document.querySelector('.goals-grid') || document.querySelector('.pl-empty');
                    if (newGrid && curGrid) curGrid.replaceWith(newGrid);

                    const newPager = doc.querySelector('.paginator');
                    const curPager = document.querySelector('.paginator');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    const newCounter = doc.querySelector('[data-goals-counter]');
                    const curCounter = document.querySelector('[data-goals-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    history.replaceState(null, '', url);
                })
                .catch(err => { if (err.name !== 'AbortError') searchForm.submit(); });
        }
        if (searchInput) {
            searchInput.addEventListener('compositionstart', () => { composing = true; });
            searchInput.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });
            searchInput.addEventListener('input', () => { if (!composing) queueSearch(200); });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { searchInput.value = ''; queueSearch(100); }
            });
        }

        // Popover open/close
        function openPopover(){
            if (!popover) return;
            popover.style.display = 'block';
            filtersBtn?.setAttribute('aria-expanded', 'true');
            (popover.querySelector('input, select, button') || popover).focus();
        }
        function closePopover(){ if (!popover) return; popover.style.display = 'none'; filtersBtn?.setAttribute('aria-expanded', 'false'); }
        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            const open = popover && popover.style.display !== 'none';
            if (open) closePopover(); else openPopover();
        });
        document.addEventListener('click', (e) => {
            if (!popover || popover.style.display === 'none') return;
            if (e.target.closest('#goalsFilterPopover') || e.target.closest('#goalsFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        // Apply/Clear (from MAIN)
        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const pid = filterForm.querySelector('[name="participant_id"]')?.value ?? '';
            const st  = filterForm.querySelector('[name="status"]')?.value ?? '';
            const df  = filterForm.querySelector('[name="difficulty"]')?.value ?? '';
            ensureHidden('participant_id').value = pid;
            ensureHidden('status').value         = st;
            ensureHidden('difficulty').value     = df;
            openPopover();
            queueSearch(0);
        });
        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            ['participant_id','status','difficulty'].forEach(n => {
                const el = filterForm.querySelector(`[name="${n}"]`);
                if (el) el.value = '';
                ensureHidden(n).value = '';
            });
            // reset combobox UI
            const pfInput = document.getElementById('pfcombo_input');
            const pfClear = document.getElementById('pfcombo_clear');
            const list = document.getElementById('pfcombo_list');
            if (pfInput){ pfInput.value = ''; pfInput.classList.remove('has-value'); }
            if (pfClear){ pfClear.hidden = true; }
            if (list){ list.innerHTML = ''; list.hidden = true; }
            openPopover();
            queueSearch(0);
        });

        //// Participant combobox (MAIN implementation)
        //const PF_PARTICIPANTS = <?php
        //    $opts = [];
        //    foreach ($participants ?? [] as $p) {
        //        $name = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
        //        $label = $name !== '' ? $name : (string)($p->email ?? ('#' . (int)$p->id));
        //        $opts[] = ['id' => (int)$p->id, 'label' => $label, 'email' => (string)($p->email ?? '')];
        //    }
        //    echo json_encode($opts, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
        //    ?>//;
        //(function(){
        //    const wrap   = document.getElementById('pfcombo');
        //    if (!wrap) return;
        //
        //    const input  = document.getElementById('pfcombo_input');
        //    const clear  = document.getElementById('pfcombo_clear');
        //    const list   = document.getElementById('pfcombo_list');
        //    const hidden = document.getElementById('gf_participant_id');
        //
        //    let items = PF_PARTICIPANTS.slice(0, 4000);
        //    let view  = items.slice(0, 80);
        //    let active = -1;
        //
        //    function esc(s){return String(s).replace(/[&<>"']/g, m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
        //    function hi(text, q){
        //        if(!q) return esc(text);
        //        const re = new RegExp('('+q.replace(/[.*+?^${}()|[\\]\\\\]/g,'\\$&')+')','ig');
        //        return esc(text).replace(re,'<mark>$1</mark>');
        //    }
        //    function openList(){ list.hidden = false; input.setAttribute('aria-expanded','true'); }
        //    function closeList(){ list.hidden = true; input.setAttribute('aria-expanded','false'); }
        //    function highlight(){
        //        [...list.querySelectorAll('li')].forEach((li,i)=>li.classList.toggle('is-active', i===active));
        //        list.querySelector('.is-active')?.scrollIntoView({ block:'nearest' });
        //    }
        //    function render(q){
        //        if (!view.length){
        //            list.innerHTML = `<li class="combo-empty" aria-disabled="true"><?php //= h(__('No matches')) ?>//</li>`;
        //            list.hidden = false;
        //            return;
        //        }
        //        list.innerHTML = view.map((it,i)=>
        //            `<li role="option" data-i="${i}" class="${i===active?'is-active':''}">
        //            <span>${hi(it.label,q)}</span>
        //            <span class="id">#${it.id}</span>
        //         </li>`).join('');
        //        [...list.querySelectorAll('li')].forEach(li=>{
        //            li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i,10); highlight(); });
        //            li.addEventListener('mousedown', (e)=>{ e.preventDefault(); pick(parseInt(li.dataset.i,10)); });
        //        });
        //    }
        //    function filter(q){
        //        const qq = (q||'').trim().toLowerCase();
        //        if (!qq) view = items.slice(0, 80);
        //        else {
        //            view = items.filter(it =>
        //                it.label.toLowerCase().includes(qq) ||
        //                (it.email && it.email.toLowerCase().includes(qq)) ||
        //                String(it.id).includes(qq)
        //            ).slice(0, 120);
        //        }
        //        active = view.length ? 0 : -1;
        //        render(qq);
        //    }
        //    function showClear(show){
        //        clear.hidden = !show;
        //        input.classList.toggle('has-value', !!show);
        //    }
        //    function pick(i){
        //        if (i<0 || !view[i]) return;
        //        const it = view[i];
        //        input.value = `${it.label} (#${it.id})`;
        //        hidden.value = String(it.id);
        //        showClear(true);
        //        closeList();
        //    }
        //    function clearSel(){
        //        input.value = '';
        //        hidden.value = '';
        //        showClear(false);
        //        filter('');
        //        input.focus();
        //    }
        //
        //    input.addEventListener('focus', ()=>{ filter(input.value); openList(); });
        //    input.addEventListener('input', ()=>{ hidden.value=''; showClear(false); filter(input.value); openList(); });
        //    input.addEventListener('keydown', (e)=>{
        //        if (list.hidden && (e.key==='ArrowDown' || e.key==='ArrowUp')) openList();
        //        if (e.key==='ArrowDown'){ e.preventDefault(); if(view.length){ active=Math.min(view.length-1, active+1); highlight(); } }
        //        if (e.key==='ArrowUp'){   e.preventDefault(); if(view.length){ active=Math.max(0, active-1); highlight(); } }
        //        if (e.key==='Enter'){     e.preventDefault(); pick(active>=0?active:0); }
        //        if (e.key==='Escape'){    closeList(); }
        //    });
        //    clear.addEventListener('click', clearSel);
        //    document.addEventListener('click', (e)=>{ if(!wrap.contains(e.target)) closeList(); });
        //
        //    // Reflect current selection
        //    const currentPid = hidden.value || (new URLSearchParams(window.location.search)).get('participant_id') || '';
        //    if (currentPid) {
        //        const found = items.find(x => String(x.id) === String(currentPid));
        //        if (found) {
        //            input.value = `${found.label} (#${found.id})`;
        //            showClear(true);
        //        }
        //    }
        //    filter('');
        //    closeList();
        //})();

        // Kebab menu open/close (ui_v2)
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.menu-btn');
            const openMenus = document.querySelectorAll('.menu-pop.open');
            if (!btn){
                if (!e.target.closest('.menu-pop')) openMenus.forEach(m=>m.classList.remove('open'));
                return;
            }
            e.stopPropagation();
            openMenus.forEach(m=>m.classList.remove('open'));
            btn.nextElementSibling?.classList.add('open');
        });
        document.addEventListener('keydown', e => {
            if (e.key==='Escape') document.querySelectorAll('.menu-pop.open').forEach(m=>m.classList.remove('open'));
        });

        // Expander + lazy-load activities (ui_v2)
        const baseUrl = (document.querySelector('meta[name="baseUrl"]')?.content || '/');
        document.querySelectorAll('.goal-card').forEach(card => {
            const expander = card.querySelector('.expander');
            const details  = card.querySelector('.details');
            const body     = card.querySelector('[data-activities]');
            let loaded = !!body?.children?.length;

            expander?.addEventListener('click', () => {
                const open = expander.getAttribute('aria-expanded') === 'true';
                expander.setAttribute('aria-expanded', String(!open));
                details.classList.toggle('open', !open);
                details.setAttribute('aria-hidden', String(open));
                if (!loaded && body){
                    const raw = card.dataset.activitiesUrl || '';
                    const url = new URL(raw, baseUrl).toString();
                    fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'} })
                        .then(r=>r.text())
                        .then(html => { body.innerHTML = html; loaded = true; })
                        .catch(()=>{ body.innerHTML = '<?= h(__('Could not load activities.')) ?>'; loaded = true; });
                }
            });
        });

        // Dashboard toggle with CSRF (from MAIN)
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('toggle-dashboard') && !e.target.disabled) {
                const url = e.target.dataset.url;
                const checked = e.target.checked;
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrfToken"]').content
                    },
                    body: JSON.stringify({ checked })
                })
                    .then(r => r.json())
                    .then(data => {
                        if (!data.success) {
                            alert('Update failed');
                            e.target.checked = !checked;
                        }
                    })
                    .catch(() => {
                        alert('Server error');
                        e.target.checked = !checked;
                    });
            }
        });
    })(); // end IIFE

    // Modal helpers (ui_v2)
    function openGoalEditModal(){ document.getElementById('goalEditModal')?.classList.add('open'); }
    function closeGoalEditModal(){
        const m = document.getElementById('goalEditModal');
        if (!m) return;
        m.classList.remove('open');
        const body = document.getElementById('goalEditModalBody');
        if (body) body.innerHTML = '';
    }
    window.closeGoalEditModal = closeGoalEditModal;

    function refreshGoalsList(){
        const form = document.getElementById('goals-search-form');
        if (form) {
            const params = new URLSearchParams(window.location.search);
            const fd = new FormData(form);
            for (const [k, v] of fd.entries()) params.set(k, v);
            params.set('page', '1');
            const base = form.getAttribute('action') || window.location.pathname;
            const url  = base + (base.includes('?') ? '&' : '?') + params.toString();

            fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'} })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newGrid = doc.querySelector('.goals-grid') || doc.querySelector('.pl-empty');
                    const curGrid = document.querySelector('.goals-grid') || document.querySelector('.pl-empty');
                    if (newGrid && curGrid) curGrid.replaceWith(newGrid);

                    const newPager = doc.querySelector('.paginator');
                    const curPager = document.querySelector('.paginator');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    const newCounter = doc.querySelector('[data-goals-counter]');
                    const curCounter = document.querySelector('[data-goals-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);
                }).catch(()=>location.reload());
        } else {
            location.reload();
        }
    }

    // Load edit form into modal (ui_v2)
    document.addEventListener('click', async (e) => {
        const a = e.target.closest('.js-goal-edit');
        if (!a) return;
        e.preventDefault();

        const url = a.getAttribute('data-edit-url') || a.getAttribute('href');
        if (!url) return;

        const body = document.getElementById('goalEditModalBody');
        if (!body) return;
        body.innerHTML = '<div style="padding:10px"><?= h(__('Loading…')) ?></div>';
        openGoalEditModal();

        try {
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const html = await res.text();
            body.innerHTML = html;
            if (window.initGoalEditForm) window.initGoalEditForm(body);
        } catch {
            body.innerHTML = '<div style="color:#b91c1c;padding:10px"><?= h(__('Could not load the form.')) ?></div>';
        }
    });

    // Close modal
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-close-modal="goalEditModal"]');
        if (btn) closeGoalEditModal();
    });
</script>
<script>
    (() => {
        // Open Add Goal modal (no participant prefill)
        function openGoalAdd() {
            // Remove any previous instance to avoid duplicates
            const existing = document.getElementById('goalCreateModal');
            if (existing) existing.remove();

            const url = '<?= $this->Url->build(['controller' => 'NdisGoals', 'action' => 'add']) ?>?modal=1';

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.text())
                .then(html => {
                    const tmp = document.createElement('div');
                    tmp.innerHTML = html.trim();
                    const modal = tmp.querySelector('#goalCreateModal') || tmp.firstElementChild;
                    if (!modal) return;
                    document.body.appendChild(modal);
                    modal.style.display = 'flex';
                })
                .catch(() => console.error('Failed to load Add Goal modal.'));
        }

        // Intercept clicks on the New goal button
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-open-goal-add');
            if (!btn) return;
            e.preventDefault();
            openGoalAdd();
        });

        // Close button inside injected modal
        document.addEventListener('click', (e) => {
            const closeBtn = e.target.closest('[data-close-modal="goalCreateModal"]');
            if (!closeBtn) return;
            const el = document.getElementById('goalCreateModal');
            if (el) el.remove();
        });

        // Click on overlay closes too
        document.addEventListener('click', (e) => {
            const overlay = e.target.closest('#goalCreateModal.modal-overlay');
            if (!overlay) return;
            if (e.target === overlay) overlay.remove();
        });
    })();
</script>


<style>
    .goal-card.row-link { cursor:pointer; transition: box-shadow .15s ease, transform .05s ease; }
    .goal-card.row-link:hover { box-shadow: 0 6px 18px rgba(0,0,0,.06); }
    .goal-card.row-link:active{ transform: translateY(1px); }

    .menu-pop{position:absolute;top:36px;display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;min-width:140px;box-shadow:0 8px 24px rgba(0,0,0,.07);z-index:10}
    .menu-pop.open{display:block}
    .menu-list{display:flex;flex-direction:column;padding:6px}

    .goal-dashboard-toggle { font-size:0.9rem; color:#333; }
    .goal-dashboard-toggle input { margin-right:6px; }

    /* Modal (ui_v2) */
    .rf-modal{position:fixed; inset:0; display:none; z-index:1000;}
    .rf-modal.open{display:block;}
    .rf-modal__backdrop{position:absolute; inset:0; background:rgba(0,0,0,.35);}
    .rf-modal__dialog{
        max-height: 92vh; display:flex; flex-direction:column;
        position:relative; margin:2vh auto; max-width:680px; width:92%;
        background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,.2); overflow:hidden;
    }
    .rf-modal__head{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid #eee6d9;}
    .rf-modal__title{ font-size:1.6rem; line-height:1.25; margin:0; }
    .rf-modal__close{
        appearance:none; border:0; background:transparent; color:#374151;
        font-size:22px; line-height:1; width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center;
        border-radius:8px; cursor:pointer;
    }
    .rf-modal__close:hover{ color:#111827; }
    .rf-modal__close:active{ transform: translateY(0.5px); }
    .rf-modal__close:focus-visible{ outline:2px solid rgba(17,24,39,.35); outline-offset:2px; }
    .rf-modal__body{ overflow:auto; padding-right:12px; }

    /* Combobox styling (MAIN) */
    .combo { position: relative; }
    .combo-list{
        position:absolute; left:0; right:0; top:calc(100% + 6px);
        list-style:none; margin:0; padding:6px 0;
        max-height:360px; overflow:auto; background:#fff; border:1px solid #e5e7eb; border-radius:10px;
        box-shadow:0 10px 28px rgba(0,0,0,.10); z-index:1010;
    }
    .combo-list li{ padding:8px 10px; cursor:pointer; display:flex; gap:8px; align-items:center; }
    .combo-list li .id{ margin-left:auto; opacity:.6; font-size:.85em; }
    .combo-list li.is-active, .combo-list li:hover{ background:#f3f4f6; }
    .combo-empty{ padding:8px 10px; color:#6b7280; }
    .combo-clear{
        position:absolute; right:8px; top:50%; transform:translateY(-50%);
        width:24px; height:24px; border:0; border-radius:999px; background:transparent; color:#9ca3af;
        font-size:18px; line-height:1; cursor:pointer;
    }
    .rf-input.has-value{ padding-right:36px; }
</style>
<script>
    (() => {
        // Tiny toast at top-right
        function toast(msg, t=2200){
            let el = document.getElementById('goalToast');
            if (!el) {
                el = document.createElement('div');
                el.id = 'goalToast';
                document.body.appendChild(el);
            }
            el.textContent = msg || '';
            el.classList.add('open');
            setTimeout(()=> el.classList.remove('open'), t);
        }

        document.addEventListener('goal:add:success', (e) => {
            toast('<?= h(__('Goal created successfully.')) ?>');
            if (typeof refreshGoalsList === 'function') refreshGoalsList();
        });

        document.addEventListener('goal:add:error', (e) => {
            const msg = (e.detail && e.detail.message) ? String(e.detail.message) : '<?= h(__('Could not create goal.')) ?>';
            toast(msg, 3000);
        });
    })();
</script>

<style>
    #goalToast{
        position: fixed; right: 18px; top: 14px; z-index: 1200;
        background:#111827; color:#fff; padding:10px 12px; border-radius:10px;
        opacity:0; transform: translateY(-8px); transition: .18s ease;
        pointer-events: none; font-size:.95rem;
    }
    #goalToast.open{ opacity:1; transform: translateY(0); }
</style>
<script>
    // Delegated handler for the injected Add Goal form
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('#goalCreateForm');
        if (!form) return;

        e.preventDefault();

        // inline alert + error helpers (work even if alert is absent)
        const alertBox = document.getElementById('goalCreateAlert');
        const showAlert = (type, msg) => {
            if (!alertBox) return;
            alertBox.textContent = msg || '';
            alertBox.style.display = msg ? 'block' : 'none';
            alertBox.className = 'rf-alert ' + (type === 'error' ? 'rf-alert-error' : 'rf-alert-success');
        };
        const clearErrors = () => {
            form.querySelectorAll('.rf-field.error').forEach(el => el.classList.remove('error'));
            form.querySelectorAll('.rf-error').forEach(el => el.remove());
            showAlert('', '');
        };
        const applyErrors = (errs) => {
            if (!errs) return;
            Object.entries(errs).forEach(([field, msgs]) => {
                const input = form.querySelector('[name="'+field+'"]');
                if (!input) return;
                const wrap = input.closest('.rf-field') || input.parentElement;
                if (!wrap) return;
                wrap.classList.add('error');
                const div = document.createElement('div');
                div.className = 'rf-error';
                div.textContent = Array.isArray(msgs) ? msgs.join(', ') : String(msgs);
                wrap.appendChild(div);
            });
        };

        clearErrors();

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form)
            });

            const ct = res.headers.get('content-type') || '';
            const data = ct.includes('application/json') ? await res.json() : {};

            if (!res.ok || !data.success) {
                showAlert('error', data.message || '<?= h(__('The goal could not be saved. Please, try again.')) ?>');
                if (data.errors) applyErrors(data.errors);
                document.dispatchEvent(new CustomEvent('goal:add:error', { detail: data }));
                return;
            }

            showAlert('success', data.message || '<?= h(__('The goal has been saved.')) ?>');
            document.dispatchEvent(new CustomEvent('goal:add:success', { detail: data }));

            // Close the Add modal shortly after success
            setTimeout(() => { document.getElementById('goalCreateModal')?.remove(); }, 120);

        } catch (err) {
            showAlert('error', '<?= h(__('Network error. Please try again.')) ?>');
            document.dispatchEvent(new CustomEvent('goal:add:error', { detail: { message: 'network' } }));
        }
    });
</script>

