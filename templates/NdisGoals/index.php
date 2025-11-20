<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal[]|\Cake\Datasource\ResultSetInterface $ndisGoals
 * @var \App\Model\Entity\Account[]|array $participants
 * @var string $role
 */
$this->assign('title', __('NDIS Goals'));

$chipForStatus = fn (?string $s) => match ((string)$s) {
    'planned'     => 'chip chip-red',
    'in_progress' => 'chip chip-blue',
    'on_hold'     => 'chip chip-grey',
    'completed'   => 'chip chip-green',
    default       => 'chip',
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

$csrfToken       = (string)($this->request->getAttribute('csrfToken') ?? '');
$actUpdateBase   = rtrim($this->Url->build(['controller'=>'Activities','action'=>'updateStatus','_full'=>false], ['escape'=>false]), '/') . '/';
$canEditStatus   = in_array(strtolower((string)$role), ['supportworker','admin'], true);

// -- journey helpers (index origin + safe entry)
$request = $this->request;
$indexAbsUrl = $this->Url->build(
    ['controller' => 'NdisGoals', 'action' => $inArchived ? 'archived' : 'index', '?' => $this->request->getQueryParams(), '_full' => true],
    ['escape' => false]
);

$encodeHash = static function (?string $u): string {
    $u = (string)($u ?? '');
    return str_contains($u, '#') ? str_replace('#', '%23', $u) : $u;
};

$entryParam  = (string)($request->getQuery('entry') ?? '');
if ($entryParam === '') {
    $entryParam = $indexAbsUrl; // index is the journey origin if none provided
}
$entrySafe = $encodeHash($entryParam);

?>
<?= $this->Html->css('rf-form', ['block' => true]) ?>

<section class="adb-shell goals-shell container">
    <meta name="csrfToken" content="<?= h($csrfToken) ?>">

    <div class="page-heading">
        <h1 class="page-heading__title">
            <?= __('NDIS Goals') ?>
            <span class="muted" style="font-size:1.1rem;" data-goals-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </h1>
    </div>

    <?php
    $goalTabs = ['active' => __('Active Goals')];
    if ($role === 'admin') {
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
                <button
                    id="goalsFiltersBtn"
                    class="btn-icon-filter"
                    type="button"
                    aria-label="<?= h(__('Filters')) ?>"
                    title="<?= h(__('Filters')) ?>"
                >
                    <img src="<?= $this->Url->image('icons/sort.png') ?>" alt="" width="18" height="18" />
                </button>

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

            <?php if ($role === 'admin'): ?>
                <?= $this->Html->link(
                    __('+ New goal'),
                    ['action' => 'add', '?' => ['modal' => 1]],
                    ['class' => 'btn rf-btn primary js-open-goal-add','id' => 'newAccountBtn']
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

                $statusKey   = (string)$g->status;
                $statusClass = $chipForStatus($statusKey);
                $goalsIndexAbs = $this->Url->build([
                    'controller' => 'NdisGoals',
                    'action'     => $inArchived ? 'archived' : 'index',
                    '?'          => $this->request->getQueryParams(),
                    '_full'      => true,
                ], ['escape' => false]);

                $actsUrl = $this->Url->build([
                    'controller' => 'Activities',
                    'action'     => 'listForGoal',
                    $g->id,
                    '?'          => [
                        'limit' => 20,
                        'back'  => $goalsIndexAbs,
                        'entry' => $entrySafe,
                    ],
                ], ['escape' => false]);
                $viewUrl = $this->Url->build([
                    'action' => 'view',
                    $g->id,
                    '?' => [
                        'back'  => $indexAbsUrl,
                        'entry' => $entrySafe,
                    ],
                ], ['escape' => false]);

                $isArchivedEntity = $inArchived
                    || (string)($g->status ?? '') === 'archived'
                    || !empty($g->archived)
                    || !empty($g->archived_at);

                $canCompleteGoal = (
                    !$isArchivedEntity
                    && in_array($role, ['supportworker','admin'], true)
                    && $totalActs > 0
                    && $doneActs >= $totalActs
                    && (string)$g->status !== 'completed'
                );
                ?>

                <article
                    class="goal-card row-link"
                    data-goal-id="<?= (int)$g->id ?>"
                    data-activities-url="<?= h($actsUrl) ?>"
                    data-view-url="<?= h($viewUrl) ?>"
                >

                <div class="goal-main">
                        <div class="goal-head">
                            <h3 class="goal-title"><?= h($g->title) ?></h3>
                            <div class="head-right">
                                <span class="pill <?= h($statusClass) ?>">
                                    <?= h(match ($statusKey) {
                                        'planned'     => __('Not Started'),
                                        'in_progress' => __('In Progress'),
                                        'on_hold'     => __('On Hold'),
                                        'completed'   => __('Completed'),
                                        default       => ucfirst($statusKey)
                                    }) ?>
                                </span>

                                <div class="menu">
                                    <button class="menu-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">•••</button>
                                    <div class="menu-pop" role="menu" tabindex="-1">
                                        <div class="menu-list">
                                            <?= $this->Html->link(
                                                __('Open'),
                                                ['action' => 'view', $g->id, '?' => ['back' => $indexAbsUrl, 'entry' => $entrySafe]],
                                                ['class' => 'menu-item', 'role' => 'menuitem']
                                            ) ?>

                                            <?php if (!empty($g->can_edit) && !$isArchivedEntity): ?>
                                                <?= $this->Html->link(
                                                    __('Edit'),
                                                    ['action' => 'edit', $g->id, '?' => ['modal' => 1, 'entry' => $entrySafe]],
                                                    [
                                                        'class' => 'menu-item js-goal-edit',
                                                        'role'  => 'menuitem',
                                                        'data-edit-url' => $this->Url->build(['action' => 'edit', $g->id, '?' => ['modal' => 1, 'entry' => $entrySafe]])
                                                    ]
                                                ) ?>
                                            <?php endif; ?>

                                            <?php if (!$isArchivedEntity && in_array($role, ['supportworker','admin'], true)): ?>
                                                <?php if ($statusKey === 'completed'): ?>
                                                    <span
                                                        class="menu-item menu-item-disabled"
                                                        role="menuitem"
                                                        aria-disabled="true"
                                                        title="<?= h(__('You cannot add activities to a completed goal.')) ?>"
                                                    >
                                                        <?= __('Add Activity') ?>
                                                    </span>
                                                <?php else: ?>
                                                    <?= $this->Html->link(
                                                        __('Add Activity'),
                                                        [
                                                            'controller' => 'Activities',
                                                            'action'     => 'add',
                                                            '?'          => [
                                                                'goal_id' => $g->id,
                                                                'back'    => $indexAbsUrl,
                                                                'entry'   => $entrySafe,
                                                            ]
                                                        ],
                                                        [
                                                            'class' => 'menu-item',
                                                            'role'  => 'menuitem',
                                                            'title' => __('Add a new activity for this goal'),
                                                        ]
                                                    ) ?>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <?php if ($role === 'admin' && !$isArchivedEntity): ?>
                                                <?= $this->Html->link(
                                                    __('Archive'),
                                                    ['action' => 'archive', $g->id],
                                                    [
                                                        'class'            => 'menu-item',
                                                        'role'             => 'menuitem',
                                                        'data-confirm'     => true,
                                                        'data-title'       => __('Archive goal?'),
                                                        'data-message'     => __('Are you sure you want to archive “{0}”? You can restore it later from Archived Goals.', (string)$g->title),
                                                        'data-ok-label'    => __('Archive'),
                                                        'data-ok-class'    => 'btn-danger',
                                                        'data-cancel-label'=> __('Cancel'),
                                                        'data-cancel-class'=> 'btn-outline',
                                                        'data-icon'        => $this->Url->image('icons/archive.png'),
                                                        'data-method'      => 'post',
                                                    ]
                                                ) ?>
                                            <?php elseif ($role === 'admin' && $isArchivedEntity): ?>
                                                <?= $this->Html->link(
                                                    __('Unarchive'),
                                                    ['action' => 'unarchive', $g->id],
                                                    [
                                                        'class'            => 'menu-item',
                                                        'role'             => 'menuitem',
                                                        'data-confirm'     => true,
                                                        'data-title'       => __('Restore goal?'),
                                                        'data-message'     => __('Restore “{0}” to Active Goals?', (string)$g->title),
                                                        'data-ok-label'    => __('Restore'),
                                                        'data-ok-class'    => 'btn-primary',
                                                        'data-cancel-label'=> __('Cancel'),
                                                        'data-cancel-class'=> 'btn-outline',
                                                        'data-icon'        => $this->Url->image('icons/unarchive.png'),
                                                        'data-method'      => 'post',
                                                    ]
                                                ) ?>
                                            <?php endif; ?>

                                            <?php if ($role === 'admin' && $inArchived): ?>
                                                <?php
                                                $redir = $this->Url->build(
                                                    ['controller'=>'NdisGoals','action'=>'archived','?' => $this->request->getQueryParams() ],
                                                    ['fullBase'=>true]
                                                );
                                                ?>
                                                <?= $this->Html->link(
                                                    __('Delete'),
                                                    ['action' => 'delete', $g->id, '?' => ['redirect' => $redir]],
                                                    [
                                                        'class'            => 'menu-item danger',
                                                        'role'             => 'menuitem',
                                                        'data-confirm'     => true,
                                                        'data-title'       => __('Confirm deletion'),
                                                        'data-message'     => __('Are you sure you want to permanently delete this goal: "{0}"? This action cannot be undone.', (string)$g->title),
                                                        'data-ok-label'    => __('Delete'),
                                                        'data-ok-class'    => 'btn-danger',
                                                        'data-cancel-label'=> __('Cancel'),
                                                        'data-cancel-class'=> 'btn-outline',
                                                        'data-icon'        => $this->Url->image('icons/delete-bin.png'),
                                                        'data-method'      => 'post',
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

                        <?php if ($canCompleteGoal): ?>
                            <div class="goal-complete-wrap">
                                <?= $this->Html->link(
                                    __('Complete Goal'),
                                    ['action' => 'complete', $g->id],
                                    [
                                        'class'            => 'btn rf-btn primary goal-complete-btn',
                                        'data-confirm'     => true,
                                        'data-title'       => __('Complete this goal?'),
                                        'data-message'     => __('All activities are completed. Mark this goal as Completed?'),
                                        'data-ok-label'    => __('Complete'),
                                        'data-ok-class'    => 'btn-primary',
                                        'data-cancel-label'=> __('Cancel'),
                                        'data-cancel-class'=> 'btn-outline',
                                        'data-icon'        => $this->Url->image('icons/check.png'),
                                        'data-method'      => 'post',
                                    ]
                                ) ?>
                            </div>
                        <?php endif; ?>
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
</section>

<script>
    (function () {
        const __csrf =
            document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';
        function getCsrfToken() { return __csrf; }

        function toUrl(path) {
            const base = '<?= $this->Url->build("/", ["escape" => false]) ?>'.replace(/\/+$/, '');
            if (!path) return base + '/';
            if (/^https?:\/\//i.test(path)) return path;
            if (String(path).startsWith('/')) return String(path);
            return base + '/' + String(path).replace(/^\/+/, '');
        }

        async function postJSON(pathOrUrl, data) {
            const url = toUrl(pathOrUrl);
            const res = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': getCsrfToken()
                },
                body: JSON.stringify(data || {})
            });

            const text = await res.text();
            let payload;
            try { payload = text ? JSON.parse(text) : {}; } catch { payload = { message: text }; }
            if (!res.ok) throw new Error(payload?.message || ('HTTP ' + res.status));
            return payload;
        }

        window.getCsrfToken = getCsrfToken;
        window.postJSON = postJSON;
        window.postJson = postJSON;
        window.toUrl = toUrl;
    })();
</script>

<script>
    window.__ROLE_FLAGS__ = { canEditStatus: <?= $canEditStatus ? 'true' : 'false' ?> };
    window.__ACT_UPDATE_BASE__ = <?= json_encode($actUpdateBase, JSON_UNESCAPED_SLASHES) ?>;
</script>

<script>
    (() => {
        const searchForm  = document.getElementById('goals-search-form');
        const searchInput = document.getElementById('goalsSearchInput');
        const filtersBtn  = document.getElementById('goalsFiltersBtn');
        const popover     = document.getElementById('goalsFilterPopover');
        const filterForm  = document.getElementById('goals-filter-form');
        const clearBtn    = document.getElementById('goalsFilterClear');

        const OPEN_KEY     = 'ndisGoals.openGoalId';   // existing: which goal to focus
        const EXPANDED_KEY = 'ndisGoals.expanded';     // 'true' | 'false' — was the card open?
        const SCROLL_KEY   = 'ndisGoals.scrollY';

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
            const theUrl  = base + (base.includes('?') ? '&' : '?') + params.toString();
            if (inFlight) inFlight.abort();
            inFlight = new AbortController();
            fetch(theUrl, { headers:{'X-Requested-With':'XMLHttpRequest'}, signal:inFlight.signal, credentials:'same-origin' })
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

                    history.replaceState(null, '', theUrl);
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
                if (!e.target.closest('.menu-pop')) {
                    openMenus.forEach(m => {
                        m.classList.remove('open');
                        const card = m.closest('.goal-card');
                        if (card) card.classList.remove('menu-open');
                        const b = m.previousElementSibling;
                        if (b && b.classList && b.classList.contains('menu-btn')) {
                            b.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
                return;
            }

            e.stopPropagation();

            // Close any other open menus first
            openMenus.forEach(m => {
                m.classList.remove('open');
                const card = m.closest('.goal-card');
                if (card) card.classList.remove('menu-open');
                const b = m.previousElementSibling;
                if (b && b.classList && b.classList.contains('menu-btn')) {
                    b.setAttribute('aria-expanded', 'false');
                }
            });

            const pop = btn.nextElementSibling;
            if (pop) {
                pop.classList.add('open');
                btn.setAttribute('aria-expanded', 'true');
                const card = btn.closest('.goal-card');
                if (card) card.classList.add('menu-open');
            }
        });

        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('.menu-pop.open').forEach(m => {
                m.classList.remove('open');
                const card = m.closest('.goal-card');
                if (card) card.classList.remove('menu-open');
                const btn = m.previousElementSibling;
                if (btn && btn.classList && btn.classList.contains('menu-btn')) {
                    btn.setAttribute('aria-expanded', 'false');
                }
            });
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
                    fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin' })
                        .then(async r => {
                            const html = await r.text();
                            if (!r.ok) throw new Error(`${r.status} ${r.statusText}\n${html.slice(0, 300)}`);
                            body.innerHTML = html;
                            body.dataset.loaded = '1';
                            wireActivityLinks(card, body);
                            if (window.enhanceRecentActivities) window.enhanceRecentActivities(body);
                        })
                        .catch(err => {
                            console.error('[listForGoal] fetch failed:', err);
                            body.innerHTML = `<pre style="white-space:pre-wrap;color:#b91c1c">${String(err)}</pre>`;
                            body.dataset.loaded = '1';
                        });
                }
            } else {
                if (body && window.enhanceRecentActivities) window.enhanceRecentActivities(body);
            }

            if (opts.forget) {
                const id = card.getAttribute('data-goal-id');
                if (id) {
                    sessionStorage.setItem(OPEN_KEY, String(id));       // keep focus on same goal
                    sessionStorage.setItem(EXPANDED_KEY, 'false');      // remember it was closed
                }
            }
        } // ← close openCardDetails here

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
                    if (/^javascript:/i.test(href)) return;
                    a.addEventListener('click', () => {
                        const id = card.getAttribute('data-goal-id');
                        if (id) {
                            const isOpen =
                                card.querySelector('.expander')?.getAttribute('aria-expanded') === 'true';
                            sessionStorage.setItem(OPEN_KEY, String(id));
                            sessionStorage.setItem(EXPANDED_KEY, isOpen ? 'true' : 'false');
                            sessionStorage.setItem(SCROLL_KEY, String(window.scrollY || 0));
                        }
                    });
                } catch(_) {}
            });
        }
        // Click anywhere on the goal card to open the goal view
        document.addEventListener('click', function (e) {
            const card = e.target.closest('.goal-card.row-link');
            if (!card) return;

            // Ignore clicks on interactive elements / menus / expander
            if (
                e.target.closest('a, button, input, select, textarea, label, [role="button"]') ||
                e.target.closest('.menu') ||
                e.target.closest('.menu-pop') ||
                e.target.closest('.card-foot .expander')
            ) {
                return;
            }

            const url = card.getAttribute('data-view-url');
            if (!url) return;

            // remember scroll + open state (reuse existing logic)
            try {
                const id = card.getAttribute('data-goal-id');
                if (id) {
                    const isOpen =
                        card.querySelector('.expander')?.getAttribute('aria-expanded') === 'true';
                    sessionStorage.setItem('ndisGoals.openGoalId', String(id));
                    sessionStorage.setItem('ndisGoals.expanded', isOpen ? 'true' : 'false');
                    sessionStorage.setItem('ndisGoals.scrollY', String(window.scrollY || 0));
                }
            } catch (_) {}

            window.location.assign(url);
        });

        function bindCards() {
            document.querySelectorAll('.goal-card').forEach(card => {
                const expander = card.querySelector('.expander');
                const details  = card.querySelector('.details');
                const body     = card.querySelector('[data-activities]');
                if (!expander || !details) return;
                let loaded = !!(body && body.children && body.children.length);
                if (loaded && body) {
                    body.dataset.loaded = '1';
                    if (window.enhanceRecentActivities) window.enhanceRecentActivities(body);
                }
                expander.addEventListener('click', () => {
                    const open = expander.getAttribute('aria-expanded') === 'true';
                    if (open) {
                        closeCardDetails(card, {forget:true});
                    } else {
                        openCardDetails(card, {remember:true});
                    }
                });

                card.querySelectorAll('a[href]').forEach(a => {
                    a.addEventListener('click', () => {
                        if (a.classList?.contains('js-goal-edit') || a.hasAttribute('data-edit-url')) return;
                        const id = card.getAttribute('data-goal-id');
                        if (id) {
                            const isOpen =
                                card.querySelector('.expander')?.getAttribute('aria-expanded') === 'true';
                            sessionStorage.setItem(OPEN_KEY, String(id));
                            sessionStorage.setItem(EXPANDED_KEY, isOpen ? 'true' : 'false');
                            sessionStorage.setItem(SCROLL_KEY, String(window.scrollY || 0));
                        }
                    });
                });
            });
        }

        window.addEventListener('beforeunload', () => {
            const opened = document.querySelector('.goal-card .details.open');
            if (opened) {
                const card = opened.closest('.goal-card');
                const id = card.getAttribute('data-goal-id');
                if (id) {
                    const isOpen =
                        card.querySelector('.expander')?.getAttribute('aria-expanded') === 'true';
                    sessionStorage.setItem(OPEN_KEY, String(id));
                    sessionStorage.setItem(EXPANDED_KEY, isOpen ? 'true' : 'false');
                    sessionStorage.setItem(SCROLL_KEY, String(window.scrollY || 0));
                }
            }
        });

            function restoreOpenCard() {
                const id = sessionStorage.getItem(OPEN_KEY);
                if (!id) return;
                const esc = window.CSS && CSS.escape ? CSS.escape(id) : id.replace(/"/g, '\\"');
                const card = document.querySelector(`.goal-card[data-goal-id="${esc}"]`);
                if (!card) return;

                const expanded = sessionStorage.getItem(EXPANDED_KEY) === 'true';
                if (expanded) {
                    openCardDetails(card, {remember:false});
                } else {
                    // ensure closed visuals
                    const expander = card.querySelector('.expander');
                    const details  = card.querySelector('.details');
                    if (expander && details) {
                        expander.setAttribute('aria-expanded', 'false');
                        details.classList.remove('open');
                        details.setAttribute('aria-hidden', 'true');
                    }
                }

                const savedY = sessionStorage.getItem(SCROLL_KEY);
                const y = savedY !== null ? parseInt(savedY || '0', 10) : NaN;
                if (savedY !== null && !Number.isNaN(y) && y >= 0) {
                    setTimeout(() => window.scrollTo(0, y), 0);
                } else {
                    setTimeout(() => {
                        try {
                            const rect = card.getBoundingClientRect();
                            const top  = rect.top + window.scrollY - 16;
                            window.scrollTo({ top, behavior: 'auto' });
                        } catch(_){
                            card.scrollIntoView({ block: 'start', inline: 'nearest', behavior: 'auto' });
                        }
                    }, 0);
                }
            }

            function hasOpenModal(){
            try {
                if (window.ModalStack && typeof window.ModalStack.isOpen === 'function' && window.ModalStack.isOpen()) {
                    return true;
                }
            } catch(_){}
            const overlay = document.querySelector('.modal-overlay');
            return overlay && getComputedStyle(overlay).display !== 'none';
        }

        function getOpenDetailCards(){
            return Array.from(document.querySelectorAll('.goal-card .details.open')).map(d => d.closest('.goal-card')).filter(Boolean);
        }

        function clickIsInsideAnyOpenCard(target){
            const openCards = getOpenDetailCards();
            return openCards.some(card => target.closest('article.goal-card') === card);
        }

        function closeAllOpenDetails(){
            const cards = getOpenDetailCards();
            cards.forEach(card => closeCardDetails(card, {forget:true}));
        }

        document.addEventListener('click', function(e){
            const anyOpen = document.querySelector('.goal-card .details.open');
            if (!anyOpen) return;
            if (hasOpenModal()) return;

            if (e.target.closest('.card-foot .expander')) return;
            if (e.target.closest('.menu-pop')) return;
            if (e.target.closest('#goalsFilterPopover')) return;

            if (!clickIsInsideAnyOpenCard(e.target)) {
                closeAllOpenDetails();
            }
        }, true);

        document.addEventListener('keydown', function(e){
            if (e.key !== 'Escape' && e.key !== 'Esc') return;
            if (hasOpenModal()) return;

            const anyOpen = document.querySelector('.goal-card .details.open');
            if (anyOpen) {
                e.stopPropagation();
                closeAllOpenDetails();
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('toggle-dashboard') && !e.target.disabled) {
                const url = e.target.dataset.url;
                const checked = e.target.checked;
                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ checked })
                })
                    .then(r => r.json())
                    .then(data => {
                        if (!data?.success) {
                            alert(data?.message || 'Update failed');
                            e.target.checked = !checked;
                        }
                    })
                    .catch(() => {
                        alert('Server error');
                        e.target.checked = !checked;
                    });
            }
        });

        bindCards();
        window.addEventListener('pageshow', restoreOpenCard);
        document.addEventListener('DOMContentLoaded', restoreOpenCard);
        syncTabLinks();
    })();
</script>

<script>
    window.closeAllMenus = function(){
        document.querySelectorAll('.menu-pop.open').forEach(pop => {
            pop.classList.remove('open');

            const card = pop.closest('.goal-card');
            if (card) card.classList.remove('menu-open');

            const btn = pop.previousElementSibling;
            if (btn && btn.classList && btn.classList.contains('menu-btn')) {
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    };
</script>

<script>
    (function initModalStack(){
        if (window.ModalStack && typeof window.ModalStack.show === 'function') return;

        const stack = [];
        function wire(el){
            if (!el || el.__msBound) return;
            el.__msBound = true;

            el.addEventListener('click', function (e) {
                if (e.target === el && el.classList.contains('modal-overlay')) {
                    const top = stack[stack.length - 1];
                    if (top === el) closeTop();
                }
            });

            const closeBtn = el.querySelector('[data-close-modal], .modal-close, [data-close="1"]');
            if (closeBtn) {
                closeBtn.addEventListener('click', function(){
                    const top = stack[stack.length - 1];
                    if (top === el) closeTop(); else close(el);
                });
            }
        }
        function show(el){
            wire(el);
            try { if (typeof closeAllMenus === 'function') closeAllMenus(); } catch(_){}
            if (getComputedStyle(el).display === 'none') el.style.display = 'flex';
            stack.push(el);
        }
        function close(el){
            try { el.style.display = 'none'; } catch(_){}
            if (el.getAttribute('data-remove-on-close') === 'true' || el.dataset.removeOnClose === 'true') {
                try { el.remove(); } catch(_){}
            }
        }
        function closeTop(){
            const el = stack.pop();
            if (el) close(el);
        }
        function isOpen(){ return stack.length > 0; }

        window.ModalStack = { show, closeTop, isOpen, _stack: stack };
        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape' && window.ModalStack && window.ModalStack._stack.length) {
                e.preventDefault();
                window.ModalStack.closeTop();
            }
        });
    })();
</script>

<script>
    (() => {
        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) {
                    s.src = old.src;
                    s.async = false;
                } else {
                    s.text = old.textContent || '';
                }
                document.body.appendChild(s);
            });
        }
        function wireCancelableLite(modal){
            if (!modal) return;
            const mc = modal.querySelector('.modal-content');
            if (mc){ mc.style.maxHeight = '92vh'; mc.style.overflow = 'auto'; }
            const mb = modal.querySelector('.modal-body');
            if (mb){ mb.style.maxHeight = 'calc(92vh - 80px)'; mb.style.overflow = 'auto'; }
            const closeTop = () => (window.ModalStack && window.ModalStack.closeTop && window.ModalStack.closeTop());

            const selectors = [
                '[data-close-modal]',
                '.modal-close',
                '[data-close="1"]',
                '.btn-cancel',
                'button[name="cancel"]',
                'button[type="button"].cancel',
                'button[type="button"][data-action="cancel"]'
            ];
            selectors.forEach(sel=>{
                modal.querySelectorAll(sel).forEach(btn=>{
                    if(btn.__wired) return;
                    btn.__wired = true;
                    btn.addEventListener('click', (e)=>{ e.preventDefault(); closeTop(); });
                });
            });
            if (!modal.__overlayWired) {
                modal.__overlayWired = true;
                modal.addEventListener('click', (e)=>{ if (e.target === modal) closeTop(); });
            }
        }

        function openGoalAdd() {
            const existing = document.getElementById('goalCreateModal');
            if (existing) existing.remove();

            const redirect = window.location.href;
            const url = '<?= $this->Url->build(['controller' => 'NdisGoals', 'action' => 'add']) ?>'
                + '?modal=1&redirect=' + encodeURIComponent(redirect);

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials:'same-origin' })
                .then(r => r.text())
                .then(html => {
                    const tmp = document.createElement('div');
                    tmp.innerHTML = html.trim();
                    const modal = tmp.querySelector('#goalCreateModal') || tmp.firstElementChild;
                    if (!modal) return;

                    modal.classList.add('modal-overlay');
                    modal.setAttribute('data-remove-on-close', 'true');

                    document.body.appendChild(modal);

                    if (window.initGoalCreateForm) window.initGoalCreateForm(modal);

                    runScripts(tmp);
                    runScripts(modal);
                    wireCancelableLite(modal);

                    closeAllMenus();
                    if (window.ModalStack) window.ModalStack.show(modal);
                    else modal.style.display = 'flex';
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
            const overlay = e.target.closest('#goalCreateModal.modal-overlay');
            if (!overlay) return;
            if (e.target === overlay && window.ModalStack) window.ModalStack.closeTop();
        });
    })();
</script>

<script>
    (() => {
        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) { s.src = old.src; s.async = false; }
                else { s.text = old.textContent || ''; }
                document.body.appendChild(s);
            });
        }

        async function openGoalEdit(url) {
            const existing = document.getElementById('goalEditModal');
            if (existing) existing.remove();
            try {
                const res  = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    },
                    credentials: 'same-origin'
                });
                const html = await res.text();
                const tmp  = document.createElement('div');
                tmp.innerHTML = html.trim();
                const modal = tmp.querySelector('#goalEditModal') || tmp.firstElementChild;
                if (!modal) return;

                modal.classList.add('modal-overlay');
                modal.setAttribute('data-remove-on-close', 'true');

                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);

                if (window.initGoalEditForm) window.initGoalEditForm(modal);

                closeAllMenus();
                if (window.ModalStack) window.ModalStack.show(modal);
                else modal.style.display = 'flex';
            } catch (e) {
                console.error('Failed to load Edit Goal modal.', e);
            }
        }

        document.addEventListener('click', (e) => {
            const a = e.target.closest('.js-goal-edit');
            if (!a) return;
            e.preventDefault();

            const base = a.getAttribute('data-edit-url') || a.getAttribute('href') || '';
            if (!base) return;

            const u = new URL(base, window.location.origin);
            u.searchParams.set('modal', '1');
            if (!u.searchParams.has('redirect')) {
                u.searchParams.set('redirect', window.location.href);
            }
            openGoalEdit(u.toString());
        });

        document.addEventListener('click', (e) => {
            const overlay = e.target.closest('#goalEditModal.modal-overlay');
            if (!overlay) return;
            if (e.target === overlay && window.ModalStack) window.ModalStack.closeTop();
        });
    })();
</script>

<script>
    (function () {
        function hardCapToMax(el){
            const max = parseInt(el.getAttribute('maxlength')||'0',10);
            if(!max || el.value.length <= max) return;
            const pos = Math.min(max, el.selectionStart ?? max);
            el.value = el.value.slice(0, max);
            try{ el.setSelectionRange(pos, pos); }catch(_){}
        }
        function updateHint(scope, el){
            const max  = parseInt(el.getAttribute('maxlength')||'0',10);
            if(!max) return;
            const id   = el.id || '';
            const hint = id ? (scope.querySelector(`.char-hint[data-for="${(window.CSS&&CSS.escape)?CSS.escape(id):id}"]`) || null) : null;
            if(!hint) return;
            const left = Math.max(0, max - el.value.length);
            hint.textContent = `${left} ${left===1?'character':'characters'} remaining`;
        }
        function wireCounter(scope, el){
            if(!el || el.__charCounterAttached) return;
            el.__charCounterAttached = true;
            let composing = false;
            el.addEventListener('compositionstart', () => composing = true);
            el.addEventListener('compositionend',   () => { composing=false; hardCapToMax(el); updateHint(scope, el); });
            el.addEventListener('input',            () => { if (!composing){ hardCapToMax(el); updateHint(scope, el); }});
            el.addEventListener('change',           () => { hardCapToMax(el); updateHint(scope, el); });
            updateHint(scope, el);
        }
        function applyAddCounters(root){
            const host = root?.querySelector ? root : document;
            const form = host.querySelector('#goalCreateForm');
            if(!form) return;
            const title = form.querySelector('#goal-create-title');
            const desc  = form.querySelector('#goal-create-description');
            wireCounter(form, title);
            wireCounter(form, desc);
        }
        const prevInit = window.initGoalCreateForm;
        window.initGoalCreateForm = function(root){
            try { if (typeof prevInit === 'function') prevInit(root); } catch(_) {}
            applyAddCounters(root);
        };
        applyAddCounters(document);
        try{
            const mo = new MutationObserver((muts)=>{
                for(const m of muts){
                    for(const n of m.addedNodes){
                        if(!(n instanceof Element)) continue;
                        if(n.id === 'goalCreateModal' || n.querySelector?.('#goalCreateForm')){
                            applyAddCounters(n);
                        }
                    }
                }
            });
            mo.observe(document.body, { childList:true, subtree:true });
        }catch(_){}
    })();
</script>

<script>
    (function () {
        const CSRF = getCsrfToken();
        const TEXT = {
            complete: <?= json_encode(__('Complete Activity')) ?>,
            addNotes: <?= json_encode(__('Add Shift Notes')) ?>,
            viewNote: <?= json_encode(__('View Shift Note')) ?>,
            confirmComplete: <?= json_encode(__('Mark this activity as Completed?')) ?>,
            mustCompletePrev: <?= json_encode(__('Please complete the previous activity first.')) ?>,
            completed: <?= json_encode(__('Activity has been marked as Completed.')) ?>,
            serverError: <?= json_encode(__('Server error')) ?>,
            ok: <?= json_encode(__('OK')) ?>,
        };

        function qsa(root, sel){ return Array.from((root || document).querySelectorAll(sel)); }

        function detectStatus(el){
            const d = el.getAttribute('data-status') || el.dataset?.status || '';
            const s = d.trim().toLowerCase();
            if (s) return s;
            const txt = (el.textContent || '').toLowerCase();
            if (/\bcompleted|done\b/.test(txt)) return 'done';
            if (/\bscheduled\b/.test(txt)) return 'scheduled';
            return null;
        }

        function extractActivityId(row){
            const d1 = row.getAttribute('data-activity-id') || row.dataset?.activityId;
            if (d1 && /^\d+$/.test(d1)) return parseInt(d1,10);
            const d2 = row.getAttribute('data-id') || row.dataset?.id;
            if (d2 && /^\d+$/.test(d2)) return parseInt(d2,10);
            const hid = row.querySelector('input[name="activity_id"], input[data-name="activity_id"]');
            if (hid && /^\d+$/.test(hid.value||'')) return parseInt(hid.value,10);
            const a = row.querySelector('a[href*="/activities/view/"], [data-href*="/activities/view/"]');
            let href = a?.getAttribute?.('href') || a?.getAttribute?.('data-href') || '';
            if (!href && a && 'dataset' in a && a.dataset.href) href = a.dataset.href;
            const m = href && href.match(/\/activities\/view\/(\d+)/i);
            if (m) return parseInt(m[1],10);
            const txt = (row.textContent || '').trim();
            const m2 = txt.match(/(?:ACT[-\s#:]*)?(\d{1,10})\b/);
            if (m2) return parseInt(m2[1],10);
            return null;
        }

        function hasNoteInfo(row){
            const id = row.getAttribute('data-progress-id') || row.dataset?.progressId;
            if (id && /^\d+$/.test(id)) return { has:true, id: parseInt(id,10) };
            const link = row.querySelector('a[href*="/progress-updates/view/"]');
            if (link){
                const m = (link.getAttribute('href')||'').match(/\/progress-updates\/view\/(\d+)/i);
                if (m) return { has:true, id: parseInt(m[1],10) };
                return { has:true, id:null };
            }
            return { has:false, id:null };
        }

        function controlsHost(row){
            let host = row.querySelector('.ra-controls');
            if (!host){
                host = document.createElement('div');
                host.className = 'ra-controls';
                host.style.display = 'flex';
                host.style.alignItems = 'center';
                host.style.gap = '8px';
                host.style.marginTop = '8px';
                row.appendChild(host);
            } else {
                host.innerHTML = '';
            }
            return host;
        }

        function btn(label, variant='primary'){
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `btn rf-btn ${variant}`;
            b.textContent = label;
            return b;
        }

        function linkBtn(label, href){
            const a = document.createElement('a');
            a.className = 'btn rf-btn';
            a.textContent = label;
            a.href = href;
            return a;
        }

        async function refreshActivitiesWithin(node){
            const card = node.closest('article.goal-card');
            const body = card?.querySelector('[data-activities]');
            const url  = card?.getAttribute('data-activities-url') || card?.dataset?.activitiesUrl;
            if (!card || !body || !url) { window.location.reload(); return; }
            const prevY = window.scrollY;
            body.innerHTML = '<div style="padding:8px 0;color:#6b7280;">Refreshing…</div>';
            const r = await fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin' });
            const html = await r.text();
            if (!r.ok) throw new Error('HTTP ' + r.status);
            body.innerHTML = html;
            enhanceRecentActivities(body);
            window.scrollTo(0, prevY);
        }

        function showConfirmModal(message) {
            return new Promise((resolve) => {
                let finished = false;
                function done(result) {
                    if (finished) return;
                    finished = true;
                    try {
                        if (window.ModalStack && typeof window.ModalStack.closeTop === 'function') {
                            window.ModalStack.closeTop();
                        } else if (overlay) {
                            overlay.style.display = 'none';
                            if (overlay.dataset.removeOnClose === 'true') {
                                overlay.remove();
                            }
                        }
                    } catch (_) {}
                    resolve(result);
                }

                const overlay = document.createElement('div');
                overlay.className = 'modal-overlay';
                overlay.id = 'activityCompleteConfirm';
                overlay.setAttribute('data-remove-on-close', 'true');

                overlay.innerHTML = `
                    <div class="modal-content" role="dialog" aria-modal="true">
                        <div class="modal-header">
                            <h2 class="modal-title"><?= h(__('Confirm completion')) ?></h2>
                            <button type="button" class="modal-close" aria-label="<?= h(__('Close')) ?>">×</button>
                        </div>
                        <div class="modal-body" style="padding: 18px 20px 10px;">
                            <p>${message}</p>
                        </div>
                        <div class="modal-footer" style="padding: 10px 18px 16px; display:flex; justify-content:flex-end; gap:10px;">
                            <button type="button" class="btn rf-btn" data-role="cancel">
                                <?= h(__('Cancel')) ?>
                            </button>
                            <button type="button" class="btn rf-btn primary" data-role="ok">
                                <?= h(__('Complete')) ?>
                            </button>
                        </div>
                    </div>
                `;

                document.body.appendChild(overlay);

                const okBtn     = overlay.querySelector('[data-role="ok"]');
                const cancelBtn = overlay.querySelector('[data-role="cancel"]');
                const closeBtn  = overlay.querySelector('.modal-close');

                okBtn?.addEventListener('click',   () => done(true));
                cancelBtn?.addEventListener('click', () => done(false));
                closeBtn?.addEventListener('click',  () => done(false));
                overlay.addEventListener('click', (e) => {
                    if (e.target === overlay) done(false);
                });

                if (window.ModalStack && typeof window.ModalStack.show === 'function') {
                    window.ModalStack.show(overlay);
                } else {
                    overlay.style.display = 'flex';
                }
            });
        }

        function showInfoModal(message) {
            return new Promise((resolve) => {
                let finished = false;
                function done() {
                    if (finished) return;
                    finished = true;
                    try {
                        if (window.ModalStack && typeof window.ModalStack.closeTop === 'function') {
                            window.ModalStack.closeTop();
                        } else if (overlay) {
                            overlay.style.display = 'none';
                            if (overlay.dataset.removeOnClose === 'true') {
                                overlay.remove();
                            }
                        }
                    } catch (_) {}
                    resolve();
                }

                const overlay = document.createElement('div');
                overlay.className = 'modal-overlay';
                overlay.id = 'activityInfoModal';
                overlay.setAttribute('data-remove-on-close', 'true');

                overlay.innerHTML = `
                    <div class="modal-content" role="dialog" aria-modal="true">
                        <div class="modal-header">
                            <h2 class="modal-title"><?= h(__('Notice')) ?></h2>
                            <button type="button" class="modal-close" aria-label="<?= h(__('Close')) ?>">×</button>
                        </div>
                        <div class="modal-body" style="padding: 18px 20px 10px;">
                            <p>${message}</p>
                        </div>
                        <div class="modal-footer" style="padding: 10px 18px 16px; display:flex; justify-content:flex-end; gap:10px;">
                            <button type="button" class="btn rf-btn primary" data-role="ok">
                                <?= h(__('OK')) ?>
                            </button>
                        </div>
                    </div>
                `;

                document.body.appendChild(overlay);

                const okBtn    = overlay.querySelector('[data-role="ok"]');
                const closeBtn = overlay.querySelector('.modal-close');

                okBtn?.addEventListener('click',   () => done());
                closeBtn?.addEventListener('click', () => done());
                overlay.addEventListener('click', (e) => {
                    if (e.target === overlay) done();
                });

                if (window.ModalStack && typeof window.ModalStack.show === 'function') {
                    window.ModalStack.show(overlay);
                } else {
                    overlay.style.display = 'flex';
                }
            });
        }

        async function handleComplete(row){
            const id = extractActivityId(row);
            if (!id) {
                await showInfoModal(TEXT.serverError);
                return;
            }

            try {
                const check = await postJson('<?= $this->Url->build(['controller'=>'Activities','action'=>'completeCheck'], ['escape'=>false]) ?>/'+id, {});
                if (!check?.ok) {
                    await showInfoModal(check?.message || TEXT.mustCompletePrev);
                    return;
                }
            } catch(e) {
                await showInfoModal(TEXT.serverError);
                return;
            }

            const ok = await showConfirmModal(TEXT.confirmComplete);
            if (!ok) return;

            try {
                const card = row.closest('article.goal-card');
                const goalId = card?.getAttribute('data-goal-id');
                if (goalId) {
                    sessionStorage.setItem('ndisGoals.openGoalId', String(goalId));
                    sessionStorage.setItem('ndisGoals.expanded', 'true'); // we were inside details
                    sessionStorage.setItem('ndisGoals.scrollY', String(window.scrollY || 0));
                }
            } catch(_) {}

            try {
                await postJson('<?= $this->Url->build(['controller'=>'Activities','action'=>'complete'], ['escape'=>false]) ?>/'+id, {});
                window.location.assign(window.location.href);
            } catch(e){
                await showInfoModal((e && e.message) ? e.message : TEXT.serverError);
            }
        }

        async function openAddNotesModal(activityId){
            const url = '<?= $this->Url->build(['controller'=>'ProgressUpdates','action'=>'add'], ['escape'=>false]) ?>'
                + '?modal=1&activity_id=' + encodeURIComponent(activityId);

            function runScripts(container) {
                const scripts = container.querySelectorAll('script');
                scripts.forEach((old) => {
                    const s = document.createElement('script');
                    for (const {name, value} of Array.from(old.attributes)) {
                        s.setAttribute(name, value);
                    }
                    if (old.src) {
                        s.src = old.src;
                        s.async = false;
                    } else {
                        s.text = old.textContent || '';
                    }
                    document.body.appendChild(s);
                });
            }

            try{
                document.getElementById('progressUpdateAddModal')?.remove();
                document.getElementById('shiftNoteAddModal')?.remove();

                const r = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal =
                    tmp.querySelector('#shiftNoteAddModal') ||
                    tmp.querySelector('#progressUpdateAddModal') ||
                    tmp.firstElementChild;

                if (!modal) throw new Error('Modal HTML not found');

                modal.classList.add('modal-overlay');
                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);

                const mc = modal.querySelector('.modal-content');
                if (mc){ mc.style.maxHeight='92vh'; mc.style.overflow='auto'; }

                modal.addEventListener('click', (e)=>{ if (e.target === modal) (window.ModalStack?.closeTop?.()); });

                if (window.ModalStack) window.ModalStack.show(modal); else modal.style.display='flex';

                const form = modal.querySelector('form');

                if (form && !form.__puBound && !form.__wired){
                    form.__wired = true;
                    form.addEventListener('submit', async (e)=>{
                        e.preventDefault();
                        const fd = new FormData(form);
                        const r2 = await fetch(form.action || url, {
                            method: (form.method || 'post').toUpperCase(),
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-Token': CSRF,
                                'Accept':'application/json, text/html;q=0.9'
                            },
                            body: fd,
                            credentials: 'same-origin'
                        });
                        const t  = await r2.text();
                        const ct = (r2.headers.get('content-type') || '').toLowerCase();

                        if (r2.ok) {
                            try { window.ModalStack?.closeTop?.(); } catch (_) {}

                            (function rememberOpenCard() {
                                const anchor = document.querySelector(
                                    `[data-activity-id="${activityId}"], [data-id="${activityId}"]`
                                );
                                const card   = anchor ? anchor.closest('article.goal-card') : null;
                                const goalId = card   ? card.getAttribute('data-goal-id')   : null;
                                if (goalId) {
                                    sessionStorage.setItem('ndisGoals.openGoalId', String(goalId));
                                    sessionStorage.setItem('ndisGoals.expanded', 'true'); // notes were from an open details view
                                    sessionStorage.setItem('ndisGoals.scrollY', String(window.scrollY || 0));
                                }
                            })();

                            window.location.assign(window.location.href);
                            return;
                        }

                        if (ct.includes('application/json')) {
                            let data = {};
                            try { data = JSON.parse(t); } catch {}

                            const bottom =
                                form.querySelector('#shiftNoteBottomMsg') ||
                                modal.querySelector('#shiftNoteBottomMsg');

                            const hasStart  = !!(data?.errors && data.errors.start_time);
                            const hasFinish = !!(data?.errors && data.errors.finish_time);

                            if ((hasStart || hasFinish) && bottom) {
                                bottom.style.display = 'block';
                                bottom.textContent = <?= json_encode(__('This activity is missing times. Edit the activity to add start/finish time, then try again.')) ?>;
                                return;
                            }

                            if (bottom) {
                                bottom.style.display = 'block';
                                bottom.textContent = data.message || <?= json_encode(__('Please fix the fields.')) ?>;
                                return;
                            }

                            alert(data.message || 'Validation failed.');
                            return;
                        }

                        const wrap = modal.querySelector('.modal-body') || modal;
                        wrap.innerHTML = t;
                    });
                }

            }catch(e){
                alert(TEXT.serverError);
                console.error(e);
            }
        }

        window.enhanceRecentActivities = function(root){
            if (!root) return;
            const items = qsa(root, '[data-activity-id], tr, .activity-item, .card, li').filter(el => !!extractActivityId(el));
            items.forEach(row => {
                const id = extractActivityId(row);
                const status = (detectStatus(row) || 'scheduled');
                const note = hasNoteInfo(row);
                const host = controlsHost(row);

                if (status === 'scheduled') {
                    const c = btn(TEXT.complete, 'primary');
                    c.addEventListener('click', () => handleComplete(row));
                    host.appendChild(c);
                } else {
                    if (note.has) {
                        const v = linkBtn(TEXT.viewNote, note.id ? ('<?= $this->Url->build(['controller'=>'ProgressUpdates','action'=>'view'], ['escape'=>false]) ?>/'+note.id) : '#');
                        host.appendChild(v);
                    } else {
                        const a = btn(TEXT.addNotes, 'primary');
                        a.addEventListener('click', () => openAddNotesModal(id));
                        host.appendChild(a);
                    }
                }
            });
        };
    })();
</script>

<script>
    (() => {
        if (window.__ACTIVITY_ADD_OPEN_HOOK_INSTALLED__) return;
        window.__ACTIVITY_ADD_OPEN_HOOK_INSTALLED__ = true;

        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) { s.src = old.src; s.async = false; document.body.appendChild(s); }
                else { s.text = old.textContent || ''; document.body.appendChild(s); }
            });
        }

        function wireCancelable(modal){
            if (!modal) return;
            const mc = modal.querySelector('.modal-content');
            if (mc){ mc.style.maxHeight = '92vh'; mc.style.overflow = 'auto'; }
            const mb = modal.querySelector('.modal-body');
            if (mb){ mb.style.maxHeight = 'calc(92vh - 80px)'; mb.style.overflow = 'auto'; }
            const closeTop = () => (window.ModalStack && window.ModalStack.closeTop && window.ModalStack.closeTop());
            const selectors = [
                '[data-close-modal]',
                '.modal-close',
                '[data-close="1"]',
                '.btn-cancel',
                'button[name="cancel"]',
                'button[type="button"].cancel',
                'button[type="button"][data-action="cancel"]'
            ];
            selectors.forEach(sel=>{
                modal.querySelectorAll(sel).forEach(btn=>{
                    if(btn.__wired) return;
                    btn.__wired = true;
                    btn.addEventListener('click', (e)=>{ e.preventDefault(); closeTop(); });
                });
            });
            if (!modal.__overlayWired) {
                modal.__overlayWired = true;
                modal.addEventListener('click', (e)=>{ if (e.target === modal) closeTop(); });
            }
        }

        async function openActivityAddModal(href){
            const base = href.includes('?') ? (href + '&') : (href + '?');
            const back = encodeURIComponent(window.location.href);
            const url  = base + 'modal=1&back=' + back;

            try{
                document.getElementById('activityAddModal')?.remove();
                const r = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);
                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();
                const modal = tmp.querySelector('#activityAddModal') || tmp.firstElementChild;
                if (!modal) throw new Error('Modal HTML not found (#activityAddModal)');
                modal.classList.add('modal-overlay');
                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);
                wireCancelable(modal);
                closeAllMenus();
                (window.ModalStack && window.ModalStack.show) ? window.ModalStack.show(modal) : modal.style.display='flex';
            }catch(err){
                console.error('[ActivityAddModal] load failed:', err);
                window.location.assign(href + (href.includes('?') ? '&' : '?') + 'modal=1&back=' + encodeURIComponent(window.location.href));
            }
        }

        document.addEventListener('click', function(e){
            const a = e.target.closest('a[href*="/activities/add"]');
            if (!a) return;
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
            e.preventDefault();
            openActivityAddModal(a.href);
        });
    })();
</script>
<script>
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-close-modal], .modal-close');
        if (!btn) return;

        const targetId = btn.getAttribute('data-close-modal');
        let modal = null;

        if (targetId) {
            modal = document.getElementById(targetId);
        } else {
            modal = btn.closest('.modal-overlay, [role="dialog"]');
        }

        if (window.ModalStack) {
            if (typeof window.ModalStack.close === 'function') {
                window.ModalStack.close(modal);
                return;
            }
            if (typeof window.ModalStack.closeTop === 'function') {
                window.ModalStack.closeTop();
                return;
            }
        }

        if (modal) {
            modal.style.display = 'none';
        }
    });
</script>

<style>
    .details{
        display:none;
        padding:25px 30px 8px;
        border-top:1px dashed #eee;
        margin-top:8px;
    }
    .details.open{display:block;}
    .goal-card.row-link { cursor:pointer; transition: box-shadow .15s ease, transform .05s ease; }
    .goal-card.row-link:hover { box-shadow: 0 6px 18px rgba(0,0,0,.06); }
    .goal-card.row-link:active{ transform: translateY(1px); }

    .menu{ position:relative; }
    .goal-card{
        position: relative;
        overflow: visible;
    }
    .goal-card.menu-open {
        z-index: 10;
    }
    .menu-pop{
        position:absolute; top:36px; right:0;
        display:none; background:#fff; border:1px solid #e5e7eb;
        border-radius:10px; min-width:140px; box-shadow:0 8px 24px rgba(0,0,0,.07);
        z-index:2001;
    }

    .menu-pop.open{display:block}
    .menu-list{display:flex;flex-direction:column;padding:6px}
    .menu-item-disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }


    .modal-overlay{
        position: fixed; inset: 0; display: none; z-index: 5000;
        align-items: center; justify-content: center; background: rgba(0,0,0,.35);
    }
    .modal-overlay[style*="display: flex"] { display:flex; }
    .modal-content{
        max-height: 92vh; display:flex; flex-direction:column;
        position:relative; margin:0; background:#fff; border-radius:12px;
        box-shadow:0 10px 30px rgba(0,0,0,.2); overflow:hidden;
    }
    .modal-header{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid #eee6d9;}
    .modal-title{font-size:1.6rem; line-height:1.25; margin:0;}
    .modal-close{
        appearance:none;
        border:0;
        background:transparent;
        color:#374151;
        width:32px;
        height:32px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        border-radius:8px;
        cursor:pointer;
    }
    .modal-close:hover{ color:#111827; }

    .ra-controls { display:flex; align-items:center; gap:12px; }
    .ra-controls .status-label { font-weight:600; color:#374151; }

    .goal-complete-wrap {
        margin-top: 8px;
        display: flex;
        justify-content: flex-end;
    }
    .goal-complete-btn {
        font-weight: 600;
    }
</style>


