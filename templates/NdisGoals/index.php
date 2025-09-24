<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal[]|\Cake\Datasource\ResultSetInterface $ndisGoals
 * @var \App\Model\Entity\Account[]|array $participants
 * @var string $role
 */
$this->assign('title', __('NDIS Goals'));

$chipForStatus = fn (?string $s) => match ($s) {
    'planned'     => 'chip chip-red',
    'in_progress' => 'chip chip-blue',
    'on_hold'     => 'chip chip-grey',
    'completed'   => 'chip chip-green',
    default       => 'chip',
};
$chipForDifficulty = fn (?string $d) => match (strtolower((string)$d)) {
    'easy'   => 'chip chip-green',
    'medium' => 'chip chip-orange',
    'hard'   => 'chip chip-red',
    default  => 'chip',
};

$inArchived = ($this->request->getParam('action') === 'archived');
$qVal = trim((string)($this->request->getQuery('q') ?? ''));

// 列表计数（兼容 Collection/Array）
$goalsCount = is_array($ndisGoals) ? count($ndisGoals) : (method_exists($ndisGoals, 'count') ? $ndisGoals->count() : 0);
$noGoals = ($goalsCount === 0);
?>
<head>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
    <meta name="baseUrl" content="<?= $this->Url->build('/') ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="goals-shell container">
    <!-- Title + tools -->
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;">
            <h1 class="goals-title" style="margin:0;"><?= __('NDIS Goals') ?></h1>
            <span class="muted" style="font-size:1.1rem;" data-goals-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </div>

        <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
            <!-- Search (debounced; keeps hidden filters) -->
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

            <!-- Filters popover -->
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

    <!-- Tabs row under title -->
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
                <?php if ($qVal !== ''): ?>
                    <?= __('No matching search results :(') ?>
                <?php else: ?>
                    <?= $inArchived ? __('No archived goals.') : __('No active goals found.') ?>
                <?php endif; ?>
            </h3>
            <img src="<?= $this->Url->image('empty-search.png') ?>" alt="" class="empty-img-fallback">
        </div>
    <?php else: ?>
        <div class="goals-grid">
            <?php foreach ($ndisGoals as $g): ?>
                <?php
                // ====== 进度逻辑（与 view 相同）：仅基于 activities 的 done/total ======
                $acts   = is_iterable($g->activities ?? null) ? $g->activities : [];
                $totalA = 0;
                $doneA  = 0;
                foreach ($acts as $a) {
                    $totalA++;
                    if (($a->status ?? null) === 'done') $doneA++;
                }
                $pct = $totalA > 0 ? (int)round($doneA * 100 / $totalA) : 0;

                // 描述（descriptor 优先，其次 description）
                $descSrc = (string)($g->descriptor ?? $g->description ?? '');
                $desc    = trim($descSrc);
                if ($desc !== '') {
                    $desc = preg_replace('/\s+/u', ' ', $desc);
                    if (mb_strwidth($desc) > 110) {
                        $desc = rtrim(mb_strimwidth($desc, 0, 110, '…'));
                    }
                } else {
                    $desc = '—';
                }

                // 进度条颜色依据状态（可自行调整）
                $barClass = match ((string)$g->status) {
                    'in_progress' => 'gp-fill--blue',
                    'planned'     => 'gp-fill--gray',
                    'on_hold'     => 'gp-fill--orange',
                    'completed'   => 'gp-fill--green',
                    default       => 'gp-fill--gray',
                };

                $viewUrl = $this->Url->build(['action' => 'view', $g->id]);
                ?>
                <article class="goal-card card row-link"
                         data-href="<?= $viewUrl ?>"
                         role="link"
                         tabindex="0"
                         aria-label="<?= h(__('View goal: {0}', $g->title)) ?>">
                    <div class="goal-main">
                        <div class="goal-row" style="display:flex;justify-content:space-between;gap:8px;align-items:start;">
                            <h3 class="goal-title" style="margin:0;font-weight:700;"><?= h($g->title) ?></h3>

                            <div class="menu">
                                <button class="menu-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">
                                    <?= $this->Html->image('dots.png', ['alt' => '', 'class' => 'menu-icon']) ?>
                                </button>
                                <div class="menu-pop" role="menu" tabindex="-1">
                                    <div class="menu-list">
                                        <?= $this->Html->link(__('View'), ['action' => 'view', $g->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                        <?php if (!empty($g->can_edit)): ?>
                                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $g->id, '?' => ['modal' => 1]], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                            <?= $this->Html->link(
                                                __('Add Activity'),
                                                ['controller' => 'Activities', 'action' => 'add', '?' => ['goal_id' => $g->id]],
                                                ['role' => 'menuitem', 'class' => 'menu-item']
                                            ) ?>
                                        <?php endif; ?>
                                        <?php if ($role === 'admin'): ?>
                                            <?= $this->Form->postLink(__('Delete'), ['action' => 'delete', $g->id], [
                                                'class' => 'menu-item danger',
                                                'role'  => 'menuitem',
                                                'confirm' => __('Delete goal "{0}"?', h($g->title))
                                            ]) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 短描述 -->
                        <p class="goal-desc" style="margin:.4rem 0 .6rem;"><?= h($desc) ?></p>

                        <!-- 进度条 + 百分比（与 view 同步） -->
                        <div class="goal-progress">
                            <div class="gp-bar" aria-label="<?= h(__('Progress')) ?>" role="img">
                                <span class="gp-fill <?= $barClass ?>" style="width: <?= (int)$pct ?>%;"></span>
                            </div>
                            <div class="gp-meta">
                                <strong><?= (int)$pct ?>%</strong>
                                <?php if ($totalA > 0): ?>
                                    <span><?= __('Activities: {0}/{1} done', (int)$doneA, (int)$totalA) ?></span>
                                <?php else: ?>
                                    <span class="muted"><?= __('No activities yet') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 显示到 Dashboard 的开关（仅 Active 页 & 有权限 & 允许的状态） -->
                        <?php if (
                            !$inArchived
                            && in_array($role, ['supportworker','admin'], true)
                            && in_array((string)$g->status, ['planned','in_progress','completed'], true)
                        ): ?>
                            <div class="goal-dashboard-toggle" style="margin-top:8px;">
                                <label>
                                    <input type="checkbox"
                                           class="toggle-dashboard"
                                           data-url="<?= $this->Url->build([
                                               'controller' => 'NdisGoals',
                                               'action' => 'toggleDashboard',
                                               $g->id
                                           ]) ?>"
                                        <?= $g->show_on_dashboard ? 'checked' : '' ?>>
                                    <?= __('Show on participant dashboard') ?>
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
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

        // Debounced live search
        let debounceTimer = null;
        let composing = false;
        let inFlight = null;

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

        // Filters popover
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

        // APPLY (keep open)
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

        // CLEAR (keep open)
        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            const selPid = filterForm.querySelector('[name="participant_id"]');
            const selSt  = filterForm.querySelector('[name="status"]');
            const selDf  = filterForm.querySelector('[name="difficulty"]');
            if (selPid) selPid.value = '';
            if (selSt)  selSt.value  = '';
            if (selDf)  selDf.value  = '';
            ensureHidden('participant_id').value = '';
            ensureHidden('status').value         = '';
            ensureHidden('difficulty').value     = '';
            openPopover();
            queueSearch(0);
        });

        // Menus
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.menu-btn');
            const openMenus = document.querySelectorAll('.menu-pop.open');
            if(!btn){
                if (!e.target.closest('.menu-pop')) openMenus.forEach(m => m.classList.remove('open'));
                return;
            }
            e.stopPropagation();
            openMenus.forEach(m => m.classList.remove('open'));
            const pop = btn.parentElement?.querySelector('.menu-pop');
            if(pop){ pop.classList.add('open'); (pop.querySelector('.menu-item')||pop).focus(); }
        });
        document.addEventListener('keydown', e => {
            if(e.key === 'Escape'){
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            }
        });

        // Card-as-link
        document.addEventListener('click', function (e) {
            const card = e.target.closest('.goal-card.row-link');
            if (!card) return;
            if (e.target.closest('a, button, .menu, .menu-pop, [role="menu"], [role="button"], input, select, textarea, label')) return;
            if (window.getSelection?.().toString().length) return;
            const url = card.getAttribute('data-href');
            if (!url) return;
            if (e.metaKey || e.ctrlKey) window.open(url, '_blank');
            else window.location.href = url;
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const card = e.target.closest('.goal-card.row-link');
            if (!card) return;
            const url = card.getAttribute('data-href');
            if (url) { e.preventDefault(); window.location.href = url; }
        });

        // Dashboard toggle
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

    .goal-progress{margin-top:.25rem}
    .gp-bar{position:relative;height:8px;background:#f1f5f9;border-radius:999px;overflow:hidden}
    .gp-fill{position:absolute;left:0;top:0;bottom:0;border-radius:999px}
    .gp-fill--blue{background:#3b82f6}
    .gp-fill--green{background:#10b981}
    .gp-fill--orange{background:#f59e0b}
    .gp-fill--gray{background:#cbd5e1}
    .gp-meta{display:flex;gap:.5rem;align-items:center;margin-top:.4rem;font-size:.92rem;color:#374151}
</style>

