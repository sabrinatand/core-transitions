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

                <div id="goalsFilterPopover" class="filter-popover" aria-hidden="true" style="display:none;position:absolute;right:0;top:calc(100% + 6px);background:#fff;border:1px solid #eee6d9;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.08);padding:12px;min-width:300px;z-index:20;">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'class' => 'filter-form',
                        'id'   => 'goals-filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                    <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr;gap:10px;">
                        <?php if (!empty($participants) && $role !== 'participant'): ?>
                            <div class="form-group">
                                <label class="rf-label" for="gf_participant_id"><?= __('Participant') ?></label>
                                <select id="gf_participant_id" name="participant_id" class="form-select">
                                    <?php $currentPid = (string)($this->request->getQuery('participant_id') ?? ''); ?>
                                    <option value=""><?= __('All participants') ?></option>
                                    <?php foreach ($participants as $p):
                                        $pid  = (string)$p->id;
                                        $name = trim(($p->first_name ?? '').' '.($p->last_name ?? '')) ?: ('#'.$pid); ?>
                                        <option value="<?= h($pid) ?>" <?= $pid === $currentPid ? 'selected' : '' ?>>
                                            <?= h($name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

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
                <?= $this->Html->link(__('New goal'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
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

        function openPopover(){
            if (!popover) return;
            popover.style.display = 'block';
            filtersBtn?.setAttribute('aria-expanded', 'true');
            (popover.querySelector('select, input, button') || popover).focus();
        }
        function closePopover(){
            if (!popover) return;
            popover.style.display = 'none';
            filtersBtn?.setAttribute('aria-expanded', 'false');
        }
        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const open = popover && popover.style.display !== 'none';
            if (open) closePopover(); else openPopover();
        });
        document.addEventListener('click', (e) => {
            if (!popover || popover.style.display === 'none') return;
            if (e.target.closest('#goalsFilterPopover') || e.target.closest('#goalsFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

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
            openPopover();
            queueSearch(0);
        });

        // Kebab menu open/close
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

        // Expander + lazy-load activities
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
    })();
    //
    // ---- Goal Edit Modal (open, close, load) ----
    function openGoalEditModal(){ document.getElementById('goalEditModal')?.classList.add('open'); }
    function closeGoalEditModal(){
        const m = document.getElementById('goalEditModal');
        if (!m) return;
        m.classList.remove('open');
        const body = document.getElementById('goalEditModalBody');
        if (body) body.innerHTML = '';
    }
    window.closeGoalEditModal = closeGoalEditModal; // used by edit_form.php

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

    // Open modal when clicking “Edit” in kebab menu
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

    // Close modal on backdrop / close button
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-close-modal="goalEditModal"]');
        if (btn) closeGoalEditModal();
    });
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

    /* Minimal modal shell so it is hidden until opened and doesn’t block clicks */
    .rf-modal{position:fixed; inset:0; display:none; z-index:1000;}
    .rf-modal.open{display:block;}
    .rf-modal__backdrop{position:absolute; inset:0; background:rgba(0,0,0,.35);}
    .rf-modal__dialog{
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        position:relative; margin:2vh auto; max-width:680px; width:92%;
        background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,.2); overflow:hidden;
    }
    .rf-modal__head{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid #eee6d9;}
    .rf-modal__title{
        font-size: 1.6rem;
        line-height: 1.25;
        margin: 0;
    }
    .rf-modal__close{
        appearance: none;
        border: 0;
        background: transparent;
        color: #374151;
        font-size: 22px;
        line-height: 1;
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        cursor: pointer;
    }
    .rf-modal__close:hover{ color:#111827; background:transparent; }
    .rf-modal__close:active{ transform: translateY(0.5px); }
    .rf-modal__close:focus-visible{
        outline: 2px solid rgba(17,24,39,.35);
        outline-offset: 2px;
    }
    .rf-modal__body{overflow: auto;
        padding-right: 12px;}
</style>
