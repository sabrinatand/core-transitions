<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Participant> $participants
 * @var string|null $role
 */
$this->assign('title', __('Participants'));

$fullName = fn($p) => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
$role = strtolower((string)($role ?? ($this->Identity?->get('role') ?? '')));
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="pl-shell container">
    <!-- Title -->
    <header class="pl-head">
        <div class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
            <h1 class="pl-title" style="margin:0;"><?= __('Participants') ?></h1>
        </div>

        <!-- Toolbar: (left spacer) | (right: Search, Filters, Add) -->
        <div class="acct-toolbar" style="margin-bottom:14px;">
            <nav class="tabs-nav" aria-hidden="true"></nav>

            <div class="tools-right">
                <!-- SEARCH (keeps current filters via hidden inputs) -->
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'class' => 'search-form',
                    'role' => 'search',
                    'id' => 'pl-search-form',
                    'autocomplete' => 'off'
                ]) ?>
                <?= $this->Form->hidden('goal_filter', ['value' => $this->request->getQuery('goal_filter', 'all')]) ?>
                <?= $this->Form->hidden('sort',        ['value' => $this->request->getQuery('sort', '')]) ?>
                <div class="search">
                    <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                    <input
                        class="search-input"
                        type="search"
                        name="q"
                        id="plSearchInput"
                        value="<?= h($this->request->getQuery('q') ?? '') ?>"
                        placeholder="<?= __('Search by name') ?>"
                        aria-label="<?= __('Search participants by name') ?>"
                        autocomplete="off"
                    />
                </div>
                <?= $this->Form->end() ?>

                <!-- FILTERS POPOVER (Status + Sort) -->
                <div class="filters-wrap">
                    <button id="plFiltersBtn" class="btn rf-btn" type="button"><?= __('Filters') ?></button>

                    <div id="plFilterPopover" class="filter-popover" aria-hidden="true">
                        <?= $this->Form->create(null, [
                            'type' => 'get',
                            'class' => 'filter-form',
                            'id' => 'pl-filter-form',
                            'autocomplete' => 'off'
                        ]) ?>
                        <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                        <div class="filter-pop-grid">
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

                        <div class="filter-pop-actions">
                            <?= $this->Form->button(__('Apply'), ['class' => 'btn rf-btn primary', 'type' => 'submit']) ?>
                            <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn rf-btn" role="button">
                                <?= __('Clear') ?>
                            </a>
                        </div>
                        <?= $this->Form->end() ?>
                    </div>
                </div>

                <!-- ADD participant (admin only) -->
                <?php if ($role === 'admin'): ?>
                    <?= $this->Html->link(
                        __('Add participant'),
                        ['controller' => 'Accounts', 'action' => 'add', '?' => ['from' => 'participants']],
                        ['class' => 'btn rf-btn primary']
                    ) ?>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php $qVal = trim((string)$this->request->getQuery('q')); ?>

    <ul class="pl-list" id="plList">
        <?php if (count($participants) === 0): ?>
            <li class="pl-empty-page">
                <div class="pl-empty" style="--empty-img: url('<?= $this->Url->image('empty-search.png') ?>')">
                    <div class="empty-illustration" aria-hidden="true"></div>
                    <h3 class="empty-title">
                        <?= $qVal !== '' ? __('No matching search results :(') : __('No participants yet.') ?>
                    </h3>
                    <img src="<?= $this->Url->image('empty-search.png') ?>" alt="" class="empty-img-fallback">
                </div>
            </li>
        <?php else: ?>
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
        <?php endif; ?>
    </ul>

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

<!-- Participant View Modal -->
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
    (() => {
        // ----- Elements -----
        const searchForm  = document.getElementById('pl-search-form');   // search bar (q + hidden goal_filter/sort)
        const searchInput = document.getElementById('plSearchInput');

        const filtersBtn  = document.getElementById('plFiltersBtn');     // Filters button
        const popover     = document.getElementById('plFilterPopover');  // popover container
        const filterForm  = document.getElementById('pl-filter-form');   // form inside the popover

        // Ensure hidden inputs exist in the SEARCH form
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
        ensureHidden('goal_filter');
        ensureHidden('sort');

        // ----- Debounced live search (same pattern as Accounts) -----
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
            const fd = new FormData(searchForm);           // q + hidden goal_filter/sort
            for (const [k, v] of fd.entries()) params.set(k, v);
            params.set('page', '1');

            const base = searchForm.getAttribute('action') || window.location.pathname;
            const url  = base + (base.includes('?') ? '&' : '?') + params.toString();

            if (inFlight) inFlight.abort();
            inFlight = new AbortController();

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: inFlight.signal })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const newList = doc.querySelector('.pl-list');
                    const curList = document.querySelector('.pl-list');
                    if (newList && curList) curList.replaceWith(newList);

                    const newPager = doc.querySelector('.paginator');
                    const curPager = document.querySelector('.paginator');
                    if (newPager && curPager) curPager.replaceWith(newPager);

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

        // ----- Filters popover -----
        function openPopover(){
            if (!popover) return;
            popover.classList.add('open');
            filtersBtn?.setAttribute('aria-expanded', 'true');
            (popover.querySelector('select, input, button') || popover).focus();
        }
        function closePopover(){
            if (!popover) return;
            popover.classList.remove('open');
            filtersBtn?.setAttribute('aria-expanded', 'false');
        }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (popover?.classList.contains('open')) closePopover(); else openPopover();
        });

        document.addEventListener('click', (e) => {
            if (!popover?.classList.contains('open')) return;
            if (e.target.closest('#plFilterPopover') || e.target.closest('#plFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        // Apply filters (submit)
        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const status = filterForm.querySelector('select[name="goal_filter"]')?.value || 'all';
            const sort   = filterForm.querySelector('select[name="sort"]')?.value || '';
            const goalHidden = ensureHidden('goal_filter');
            const sortHidden = ensureHidden('sort');
            if (goalHidden) goalHidden.value = status;
            if (sortHidden) sortHidden.value = sort;
            closePopover();
            queueSearch(0);
        });

        // Instant apply on change
        filterForm?.addEventListener('change', (e) => {
            if (!e.target.matches('select[name="goal_filter"], select[name="sort"]')) return;
            const status = filterForm.querySelector('select[name="goal_filter"]')?.value || 'all';
            const sort   = filterForm.querySelector('select[name="sort"]')?.value || '';
            const goalHidden = ensureHidden('goal_filter');
            const sortHidden = ensureHidden('sort');
            if (goalHidden) goalHidden.value = status;
            if (sortHidden) sortHidden.value = sort;
            queueSearch(0);
        });

        // ----- Participant modal (unchanged) -----
        function show(id){ const el = document.getElementById(id); if (el) el.style.display = 'flex'; }
        function hide(id){ const el = document.getElementById(id); if (el) el.style.display = 'none'; }

        document.addEventListener('click', function(e){
            const a = e.target.closest('.js-open-pv');
            if (!a) return;

            e.preventDefault();
            const url  = a.getAttribute('data-pv-url') || (a.href + (a.href.includes('?') ? '&' : '?') + 'modal=1');
            const body = document.getElementById('pvModalBody');
            if (!body) return;

            body.innerHTML = '<div class="pv-loading" style="padding:16px;">Loading…</div>';
            show('pvModal');

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.text())
                .then(html => { body.innerHTML = html; })
                .catch(() => {
                    body.innerHTML = '<div class="pv-error" style="padding:16px;"><?= h(__('Couldn’t load.')) ?> ' +
                        '<a href="'+ a.href +'"><?= h(__('Open full page')) ?></a></div>';
                });
        });

        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal]');
            if (closeBtn) { hide(closeBtn.getAttribute('data-close-modal')); }
            if (e.target.classList && e.target.classList.contains('modal-overlay')) {
                hide(e.target.id);
            }
        });
        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape'){ hide('pvModal'); }
        });
    })();
</script>
