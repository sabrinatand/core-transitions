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

<section class="goals-shell container">
    <meta name="csrfToken" content="<?= h($this->request->getAttribute('csrfToken')) ?>">

    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;">
            <?php $this->start('page_heading'); ?>
            <h1 class="topbar__title">
                <?= __('NDIS Goals') ?>
                <span class="muted" style="font-size:1.1rem;" data-goals-counter>
                    <?= $this->Paginator->counter(__('({{count}} total)')) ?>
                </span>
            </h1>
            <?php $this->end(); ?>
        </div>
    </header>
    <?php
    $goalTabs = [
        'active'   => __('Active Goals'),
    ];
    if (in_array($role, ['admin','supportworker'], true)) {
        $goalTabs['archived'] = __('Archived Goals');
    }

    $activeKey = $inArchived ? 'archived' : 'active';

    $keep = [
        'q'              => $this->request->getQuery('q'),
        'status'         => $this->request->getQuery('status'),
        'difficulty'     => $this->request->getQuery('difficulty'),
        'participant_id' => $this->request->getQuery('participant_id'),
    ];
    ?>

    <div class="acct-toolbar">
        <nav class="tabs-nav" role="tablist" aria-label="<?= __('Goal filters') ?>">
            <?php foreach ($goalTabs as $key => $label):
                $isActive = ($activeKey === $key);
                $route    = ($key === 'archived') ? ['action' => 'archived'] : ['action' => 'index'];
                echo $this->Html->link(
                    $label,
                    $route + ['?' => array_merge($keep, ['page'=>1])],
                    [
                        'class' => 'tab-link' . ($isActive ? ' is-active' : ''),
                        'aria-current' => $isActive ? 'page' : null,
                        'role' => 'tab'
                    ]
                );
            endforeach; ?>
        </nav>
        <div class="tools-right">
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
                />
            </div>
            <?= $this->Form->end() ?>

            <div class="filters-wrap">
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
                    ['action' => 'add', '?' => ['modal' => 1]],
                    ['class' => 'btn rf-btn primary js-open-goal-add']
                ) ?>
            <?php endif; ?>
        </div>
    </div>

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

                $isArchivedEntity = $inArchived
                    || (string)($g->status ?? '') === 'archived'
                    || !empty($g->archived)
                    || !empty($g->archived_at);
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

                                            <?php if (!empty($g->can_edit) && !$isArchivedEntity): ?>
                                                <?= $this->Html->link(
                                                    __('Edit'),
                                                    ['action' => 'edit', $g->id, '?' => ['modal' => 1]],
                                                    [
                                                        'class' => 'menu-item js-goal-edit',
                                                        'role'  => 'menuitem',
                                                        'data-edit-url' => $this->Url->build(['action' => 'edit', $g->id, '?' => ['modal' => 1]])
                                                    ]
                                                ) ?>
                                                <?= $this->Html->link(
                                                    __('Add Activity'),
                                                    ['controller'=>'Activities','action'=>'add','?'=>['goal_id'=>$g->id]],
                                                    ['class'=>'menu-item','role'=>'menuitem']
                                                ) ?>
                                            <?php endif; ?>

                                            <?php if (!$isArchivedEntity && in_array($role, ['admin','supportworker'], true)): ?>
                                                <?= $this->Form->postLink(
                                                    __('Archive'),
                                                    ['action'=>'archive',$g->id],
                                                    ['class'=>'menu-item','role'=>'menuitem','confirm'=>__('Archive this goal?')]
                                                ) ?>
                                            <?php elseif ($isArchivedEntity): ?>
                                                <?= $this->Form->postLink(
                                                    __('Unarchive'),
                                                    ['action'=>'unarchive',$g->id],
                                                    ['class'=>'menu-item','role'=>'menuitem','confirm'=>__('Restore this goal?')]
                                                ) ?>
                                            <?php endif; ?>

                                            <?php if ($role === 'admin' && $inArchived): ?>
                                                <?php
                                                $redir = $this->Url->build(
                                                    ['controller' => 'NdisGoals', 'action' => 'archived', '?' => $this->request->getQueryParams()],
                                                    ['fullBase' => true]
                                                );
                                                ?>
                                                <?= $this->Form->postLink(
                                                    __('Delete'),
                                                    [
                                                        'action' => 'delete',
                                                        $g->id,
                                                        '?' => ['redirect' => $redir]
                                                    ],
                                                    [
                                                        'class'   => 'menu-item danger',
                                                        'role'    => 'menuitem',
                                                        'confirm' => __('Delete goal "{0}"?', (string)$g->title)
                                                    ]
                                                ) ?>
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

        function syncTabLinks() {
            const params = new URLSearchParams(window.location.search);
            params.delete('page');
            document.querySelectorAll('.tabs-nav a.tab-link').forEach(a => {
                try {
                    const u = new URL(a.href, window.location.origin);
                    const p = new URLSearchParams(params.toString());
                    u.search = p.toString();
                    const p2 = new URLSearchParams(u.search);
                    p2.set('page', '1');
                    u.search = p2.toString();
                    a.href = u.toString();
                } catch (_) {}
            });
        }

        const OPEN_KEY   = 'ndisGoals.openGoalId';
        const SCROLL_KEY = 'ndisGoals.scrollY';

        // ---- Debounced search + xhr replace ----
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
                    syncTabLinks();

                    bindCards();
                    restoreOpenCard();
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

        // ---- Filter popover ----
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

        // ---- Apply/Clear ----
        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const pid =
                filterForm.querySelector('[name="participant_id"]')?.value
                ?? searchForm.querySelector('[name="participant_id"]')?.value
                ?? '';
            const st  = filterForm.querySelector('[name="status"]')?.value ?? '';
            const df  = filterForm.querySelector('[name="difficulty"]')?.value ?? '';
            ensureHidden('participant_id').value = pid;
            ensureHidden('status').value         = st;
            ensureHidden('difficulty').value     = df;
            openPopover();
            queueSearch(0);
            syncTabLinks();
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
            syncTabLinks();
        });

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

        function openCardDetails(card, opts={remember:true}) {
            const expander = card.querySelector('.expander');
            const details  = card.querySelector('.details');
            const body     = card.querySelector('[data-activities]');
            if (!expander || !details) return;

            const isOpen = expander.getAttribute('aria-expanded') === 'true';
            if (!isOpen) {
                expander.setAttribute('aria-expanded', 'true');
                details.classList.add('open');
                details.setAttribute('aria-hidden', 'false');
            }
            if (body && !body.dataset.loaded) {
                const url = card.dataset.activitiesUrl || '';
                if (!url) {
                    body.innerHTML = '<div style="color:#b91c1c">No activities URL</div>';
                    body.dataset.loaded = '1';
                } else {
                    fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'} })
                        .then(async r => {
                            const html = await r.text();
                            if (!r.ok) throw new Error(`${r.status} ${r.statusText}\n${html.slice(0, 300)}`);
                            body.innerHTML = html;
                            body.dataset.loaded = '1';
                            wireActivityLinks(card, body);
                        })
                        .catch(err => {
                            console.error('[listForGoal] fetch failed:', err);
                            body.innerHTML = `<pre style="white-space:pre-wrap;color:#b91c1c">${String(err)}</pre>`;
                            body.dataset.loaded = '1';
                        });
                }
            }

            if (opts.remember) {
                const id = card.getAttribute('data-goal-id');
                if (id) sessionStorage.setItem(OPEN_KEY, String(id));
            }
        }

        function closeCardDetails(card, opts={forget:true}) {
            const expander = card.querySelector('.expander');
            const details  = card.querySelector('.details');
            if (!expander || !details) return;
            expander.setAttribute('aria-expanded', 'false');
            details.classList.remove('open');
            details.setAttribute('aria-hidden', 'true');

            if (opts.forget) {
                const id = card.getAttribute('data-goal-id');
                const saved = sessionStorage.getItem(OPEN_KEY);
                if (id && saved === String(id)) {
                    sessionStorage.removeItem(OPEN_KEY);
                }
            }
        }

        function wireActivityLinks(card, body) {
            body.querySelectorAll('a[href]').forEach(a => {
                try {
                    const href = a.getAttribute('href') || '';
                    if (/\/activities\/view\/\d+/i.test(href)) {
                        a.addEventListener('click', () => {
                            const id = card.getAttribute('data-goal-id');
                            if (id) {
                                sessionStorage.setItem(OPEN_KEY, String(id));
                                sessionStorage.setItem(SCROLL_KEY, String(window.scrollY || 0));
                            }
                        });
                    }
                } catch(_) {}
            });
        }

        function bindCards() {
            document.querySelectorAll('.goal-card').forEach(card => {
                const expander = card.querySelector('.expander');
                const details  = card.querySelector('.details');
                const body     = card.querySelector('[data-activities]');
                if (!expander || !details) return;

                let loaded = !!(body && body.children && body.children.length);
                if (loaded && body) body.dataset.loaded = '1';

                expander.addEventListener('click', () => {
                    const open = expander.getAttribute('aria-expanded') === 'true';
                    if (open) {
                        closeCardDetails(card, {forget:true});
                    } else {
                        openCardDetails(card, {remember:true});
                    }
                });
            });
        }

        function restoreOpenCard() {
            const id = sessionStorage.getItem(OPEN_KEY);
            if (!id) return;

            const esc = window.CSS && CSS.escape ? CSS.escape(id) : id.replace(/"/g, '\\"');
            const card = document.querySelector(`.goal-card[data-goal-id="${esc}"]`);
            if (!card) return;

            openCardDetails(card, {remember:false});

            const y = parseInt(sessionStorage.getItem(SCROLL_KEY) || '0', 10);
            if (!Number.isNaN(y) && y >= 0) {
                setTimeout(() => window.scrollTo(0, y), 0);
            }
        }

        bindCards();
        window.addEventListener('pageshow', restoreOpenCard);
        document.addEventListener('DOMContentLoaded', restoreOpenCard);

        // ---- Dashboard toggle with CSRF ----
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('toggle-dashboard') && !e.target.disabled) {
                const url = e.target.dataset.url;
                const checked = e.target.checked;
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrfToken"]')?.content || ''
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

        syncTabLinks();
    })(); // end IIFE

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

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-close-modal="goalEditModal"]');
        if (btn) closeGoalEditModal();
    });
</script>

<script>
    window.initGoalCreateForm = function initGoalCreateForm(root){
        const host = root || document;
        const form = host.querySelector('#goalCreateForm');
        if (!form) return;

        const titleInput = form.querySelector('#goal-create-title');
        const descInput  = form.querySelector('#goal-create-description');

        function hintFor(input){
            return input ? form.querySelector(`.char-hint[data-for="${input.id}"]`) : null;
        }
        function hardCapToMax(el){
            const max = parseInt(el.getAttribute('maxlength') || '0', 10);
            if (!max || el.value.length <= max) return;
            const selStart = el.selectionStart ?? el.value.length;
            el.value = el.value.slice(0, max);
            const pos = Math.min(max, selStart);
            try { el.setSelectionRange(pos, pos); } catch(_) {}
        }
        function updateHint(el){
            if (!el) return;
            const max  = parseInt(el.getAttribute('maxlength') || '0', 10);
            const hint = hintFor(el);
            if (!hint || !max) return;
            const left = Math.max(0, max - el.value.length);
            hint.textContent = `${left} ${left === 1 ? 'character' : 'characters'} remaining`;
        }
        function wireCounter(el){
            if (!el) return;
            let composing = false;
            el.addEventListener('compositionstart', () => composing = true);
            el.addEventListener('compositionend',   () => { composing = false; hardCapToMax(el); updateHint(el); });
            el.addEventListener('input',            () => { if (!composing){ hardCapToMax(el); updateHint(el);} });
            updateHint(el);
        }
        wireCounter(titleInput);
        wireCounter(descInput);

        const dateInput = form.querySelector('input[name="target_date"]');
        if (dateInput && !dateInput.hasAttribute('max')) {
            dateInput.setAttribute('max', '9999-12-31');
        }
        function clampYear(){
            if (!dateInput) return;
            const v = String(dateInput.value || '');
            const m = v.match(/^(\d{4,})(?:-(\d{1,2}))?(?:-(\d{1,2}))?$/);
            if (!m) return;
            const y  = m[1].slice(0, 4);
            const mm = (m[2] || '').padStart(2, '0').slice(0,2);
            const dd = (m[3] || '').padStart(2, '0').slice(0,2);
            if (mm && dd)      dateInput.value = `${y}-${mm}-${dd}`;
            else if (mm)       dateInput.value = `${y}-${mm}`;
            else               dateInput.value = y;
        }
        function validateYear(){
            if (!dateInput) return true;
            const v = String(dateInput.value || '');
            if (!v) { dateInput.setCustomValidity(''); return true; }
            if (/^(\d{5,})/.test(v)) {
                dateInput.setCustomValidity('Please enter a 4-digit year (YYYY-MM-DD).');
                dateInput.reportValidity();
                return false;
            }
            const ok = /^\d{4}-\d{2}-\d{2}$/.test(v);
            if (!ok) {
                dateInput.setCustomValidity('Please enter a valid date with a 4-digit year (YYYY-MM-DD).');
                dateInput.reportValidity();
                return false;
            }
            dateInput.setCustomValidity('');
            return true;
        }
        if (dateInput){
            dateInput.addEventListener('input',  () => { clampYear(); dateInput.setCustomValidity(''); });
            dateInput.addEventListener('change', () => { clampYear(); validateYear(); });
            dateInput.addEventListener('blur',   () => { clampYear(); validateYear(); });
            form.addEventListener('submit', (e) => { clampYear(); if (!validateYear() || !form.checkValidity()) e.preventDefault(); });
        }
    };
</script>
<style>
    .char-hint{display:block;margin-top:4px;font-size:.85rem;color:#6b7280;}
</style>

<script>
    (() => {
        function openGoalAdd() {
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
                    if (window.initGoalCreateForm) window.initGoalCreateForm(modal);
                })
                .catch(() => console.error('Failed to load Add Goal modal.'));
        }

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-open-goal-add');
            if (!btn) return;
            e.preventDefault();
            openGoalAdd();
        });

        document.addEventListener('click', (e) => {
            const closeBtn = e.target.closest('[data-close-modal="goalCreateModal"]');
            if (!closeBtn) return;
            const el = document.getElementById('goalCreateModal');
            if (el) el.remove();
        });

        document.addEventListener('click', (e) => {
            const overlay = e.target.closest('#goalCreateModal.modal-overlay');
            if (!overlay) return;
            if (e.target === overlay) overlay.remove();
        });
    })();
</script>

<style>
    .details{display:none;padding:10px 12px 4px;border-top:1px dashed #eee;}
    .details.open{display:block;}

    .goal-card.row-link { cursor:pointer; transition: box-shadow .15s ease, transform .05s ease; }
    .goal-card.row-link:hover { box-shadow: 0 6px 18px rgba(0,0,0,.06); }
    .goal-card.row-link:active{ transform: translateY(1px); }

    .menu-pop{position:absolute;top:36px;display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;min-width:140px;box-shadow:0 8px 24px rgba(0,0,0,.07);z-index:10}
    .menu-pop.open{display:block}
    .menu-list{display:flex;flex-direction:column;padding:6px}

    .goal-dashboard-toggle { font-size:0.9rem; color:#333; }
    .goal-dashboard-toggle input { margin-right:6px; }
</style>

<style>
    #goalToast{
        position: fixed; right: 18px; top: 14px; z-index: 1200;
        background:#111827; color:#fff; padding:10px 12px; border-radius:10px;
        opacity:0; transform: translateY(-8px); transition: .18s ease;
        pointer-events: none; font-size:.95rem;
    }
    #goalToast.open{ opacity:1; transform: translateY(0); }
</style>
<style>
    .rf-error-summary{
        margin: 12px 0 0;
        padding: 10px 12px;
        border: 1px solid #ef4444;
        background: #fef2f2;
        border-radius: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: .95rem;
    }
    .rf-error-summary .icon{font-weight:700; line-height:1;}
    .rf-error{margin-top:6px; color:#b91c1c; font-size:.9rem;}
</style>

<script>
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('#goalCreateForm');
        if (!form) return;
        e.preventDefault();

        const clearErrors = () => {
            form.querySelectorAll('.rf-field.error').forEach(el => el.classList.remove('error'));
            form.querySelectorAll('.rf-error').forEach(el => el.remove());
            const bar = form.querySelector('#goalCreateErrorBar');
            if (bar) bar.remove();
            form.querySelectorAll('.rf-alert,[data-top-msg]').forEach(el => el.style.display = 'none');
        };
        const applyErrors = (errs) => {
            if (!errs) return;
            Object.entries(errs).forEach(([field, msgs]) => {
                const input = form.querySelector(`[name="${field}"]`);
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
        const showSummary = (msg) => {
            const bar = document.createElement('div');
            bar.id = 'goalCreateErrorBar';
            bar.className = 'rf-error-summary';
            bar.setAttribute('role', 'alert');
            bar.innerHTML = `<span class="icon" aria-hidden="true">!</span> ${msg}`;
            const actions = form.querySelector('.form-actions') || form.lastElementChild;
            (actions?.parentNode || form).insertBefore(bar, actions || null);
        };

        clearErrors();

        try {
            const res  = await fetch(form.action, { method: 'POST', headers: { 'X-Requested-With':'XMLHttpRequest' }, body: new FormData(form) });
            const type = res.headers.get('content-type') || '';
            const data = type.includes('application/json') ? await res.json() : {};

            if (!res.ok || !data.success) {
                if (data?.errors) applyErrors(data.errors);
                const msg = data?.message || '<?= h(__('There was a problem creating the goal.')) ?>';
                showSummary(msg);
                if (data?.code === 'max_active_goals') {
                    form.querySelector('[name="participant_id"]')?.focus();
                }
                return;
            }

            document.getElementById('goalCreateModal')?.remove();
            window.location.reload();

        } catch {
            showSummary('<?= h(__('Network error. Please try again.')) ?>');
        }
    });
</script>







