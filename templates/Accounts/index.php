<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Account> $accounts
 * @var string $roleFilter
 * @var string $q
 */
$this->assign('title', __('Accounts'));

$tabs = [
    'all'           => __('View all'),
    'admin'         => __('Admin'),
    'supportworker' => __('Support worker'),
    'participant'   => __('Participant'),
    'guardian'      => __('Guardian'),
];

$roleLabels = [
    'admin'         => 'Admin',
    'guardian'      => 'Guardian',
    'participant'   => 'Participant',
    'supportworker' => 'Support Worker',
];

$roleChip = function (?string $role): string {
    return match ($role) {
        'admin'         => 'chip chip-lg chip-red',
        'supportworker' => 'chip chip-lg chip-blue',
        'participant'   => 'chip chip-lg chip-green',
        'guardian'      => 'chip chip-lg chip-grey',
        default         => 'chip chip-lg',
    };
};
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="container">
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;">
            <?php $this->start('page_heading'); ?>
            <h1 class="topbar__title">All accounts<span class="muted" style="font-size:1.1rem;" data-accounts-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?></h1>
            <?php $this->end(); ?>

      </span>
        </div>
    </header>

    <div class="acct-toolbar">
        <nav class="tabs-nav" role="tablist" aria-label="<?= __('Account filters') ?>">
            <?php
            // keep other filters when switching tabs
            $keep = [
                'q'       => $this->request->getQuery('q'),
                'status'  => $this->request->getQuery('status', 'all'),
                'sort_by' => $this->request->getQuery('sort_by', ''),
            ];
            foreach ($tabs as $key => $label):
                $isActive = ($roleFilter === $key);
                echo $this->Html->link(
                    $label,
                    ['action' => 'index', '?' => array_merge($keep, ['role' => $key])],
                    [
                        'class' => 'tab-link' . ($isActive ? ' is-active' : ''),
                        'aria-current' => $isActive ? 'page' : null,
                        'role' => 'tab'
                    ]
                );
            endforeach; ?>
        </nav>

        <div class="tools-right">
            <!-- Search (keeps role/status/sort_by via hidden inputs) -->
            <?= $this->Form->create(null, [
                'type' => 'get',
                'class' => 'search-form',
                'role' => 'search',
                'id' => 'acct-search-form',
                'autocomplete' => 'off'
            ]) ?>
            <?= $this->Form->hidden('role',    ['value' => $roleFilter]) ?>
            <?= $this->Form->hidden('status',  ['value' => $this->request->getQuery('status', 'all')]) ?>
            <?= $this->Form->hidden('sort_by', ['value' => $this->request->getQuery('sort_by', '')]) ?>

            <div class="search">
                <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                <input
                    class="search-input"
                    type="search"
                    name="q"
                    id="acctSearchInput"
                value="<?= h($this->request->getQuery('q') ?? '') ?>"
                placeholder="<?= __('Search by name or email') ?>"
                aria-label="<?= __('Search accounts') ?>"
                autocomplete="off"
                />
            </div>
            <?= $this->Form->end() ?>

            <!-- Filters popover -->
            <div class="filters-wrap">
                <button
                    id="plFiltersBtn"
                    class="btn-icon-filter"
                    type="button"
                    aria-label="<?= h(__('Filters')) ?>"
                    title="<?= h(__('Filters')) ?>"
                >
                    <img
                        src="<?= $this->Url->image('icons/sort.png') ?>"
                        alt=""
                        width="18"
                        height="18"
                    />
                </button>

                <div id="filterPopover" class="filter-popover" aria-hidden="true">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'class' => 'filter-form',
                        'id' => 'acct-filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <?= $this->Form->hidden('role', ['value' => $roleFilter]) ?>
                    <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                    <div class="filter-pop-grid">
                        <div class="form-group">
                            <?= $this->Form->control('status', [
                                'label'   => __('Status'),
                                'options' => [
                                    'all'      => __('All'),
                                    'active'   => __('Active'),
                                    'inactive' => __('Inactive'),
                                ],
                                'default' => $this->request->getQuery('status', 'all'),
                                'class'   => 'form-select'
                            ]) ?>
                        </div>

                        <div class="form-group">
                            <?= $this->Form->control('sort_by', [
                                'label'   => __('Sort By'),
                                'options' => [
                                    ''          => __('Default'),
                                    'name_asc'  => __('Name A-Z'),
                                    'name_desc' => __('Name Z-A'),
                                    'newest'    => __('Newest'),
                                    'oldest'    => __('Oldest'),
                                ],
                                'default' => $this->request->getQuery('sort_by', ''),
                                'class'   => 'form-select'
                            ]) ?>
                        </div>
                    </div>

                    <div class="filter-pop-actions">
                        <?= $this->Form->button(__('Apply'), ['class' => 'btn rf-btn primary', 'type' => 'submit']) ?>
                        <a id="filterClearBtn"
                           href="<?= $this->Url->build(['action' => 'index', '?' => ['role' => $roleFilter]]) ?>"
                           class="btn rf-btn" role="button"><?= __('Clear') ?></a>

                    </div>
                    <?= $this->Form->end() ?>
                </div>
            </div>

            <?= $this->Html->link(__('+ New Account'), ['action' => 'add'], ['class' => 'btn rf-btn primary', 'id' => 'newAccountBtn']) ?>
        </div>
    </div>

    <div class="table-wrap card">
        <table class="acct-table">
            <thead>
            <tr>
                <th><?= $this->Paginator->sort('first_name', __('Name')) ?></th>
                <th><?= __('Role') ?></th>
                <th><?= __('Status') ?></th>
                <th class="th-created"><?= $this->Paginator->sort('created', __('Created')) ?></th>
                <th class="actions" style="text-align:right;"><?= __('Actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($accounts as $a): ?>
                <tr
                    class="row-link"
                    data-href="<?= $this->Url->build(['action' => 'view', $a->id]) ?>"
                    role="link"
                    tabindex="0"
                >
                    <td>
                        <div class="cell-flex">
                            <div class="avatar-dot">
                                <?php
                                $fi = strtoupper(substr((string)($a->first_name ?? ''), 0, 1));
                                echo $fi ?: strtoupper(substr((string)$a->email, 0, 1));
                                ?>
                            </div>
                            <div class="cell-stack">
                                <div class="txt-strong wrap-wide">
                                    <?= h(trim(($a->first_name ?? '') . ' ' . ($a->last_name ?? '')) ?: $a->email) ?>
                                </div>
                                <?php if (!empty($a->first_name) || !empty($a->last_name)): ?>
                                    <div class="muted small wrap-ellipsis-lg"><?= h($a->email) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>

                    <td>
                        <?php
                        $isSuper = !empty($a->is_super_admin);
                        $chipCls = $isSuper ? 'chip ch
                        ip-lg chip-red' : $roleChip($a->role);
                        $label   = $isSuper ? __('Super Admin') : ($roleLabels[$a->role] ?? $a->role);
                        ?>
                        <span class="<?= h($isSuper ? 'chip chip-lg' : $roleChip($a->role)) ?>"
                              style="<?= $isSuper ? 'background:#fccaca;color:#5e1d1d;border:none;' : '' ?>">
    <?= h($label) ?>
</span>

                    </td>

                    <td>
                        <?= $this->Form->create(null, [
                            'url'   => ['action' => 'toggleActive', $a->id],
                            'style' => 'display:inline;'
                        ]) ?>
                        <?php
                        $current = $a->is_active ? 'active' : 'inactive';
                        echo $this->Form->select('status_fake', ['active'=>__('Active'),'inactive'=>__('Inactive')], [
                            'value' => $current,
                            'class' => 'account-status-select',
                            'data-current' => $current,
                            'aria-label' => __('Change status'),
                        ]);
                        ?>
                        <?= $this->Form->end() ?>
                    </td>

                    <td class="th-created nowrap muted">
                        <?= h($a->created ? $a->created->i18nFormat('dd MMM yyyy') : '') ?>
                    </td>

                    <td class="actions" style="text-align:right; position:relative;">
                        <button class="menu-btn dots-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">
                            <img src="<?= $this->Url->image('dots.png') ?>" alt="" aria-hidden="true" />
                        </button>
                        <div class="menu-pop" role="menu" tabindex="-1" style="right:0;">
                            <div class="menu-list">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $a->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                <?= $this->Html->link(__('Edit'), ['action' => 'edit', $a->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                <?php if (empty($a->is_super_admin)): ?>
                                    <?= $this->Html->link(
                                        __('Delete'),
                                        ['action' => 'delete', $a->id],
                                        [
                                            'class'             => 'menu-item danger',
                                            'role'              => 'menuitem',

                                            'data-confirm'      => true,
                                            'data-title'        => __('Delete account?'),
                                            'data-message'      => __('Are you sure you want to delete “{0}”? This cannot be undone.', $a->email),

                                            'data-ok-label'     => __('Delete'),
                                            'data-ok-class'     => 'btn-brown',          // solid pill
                                            'data-cancel-label' => __('Cancel'),
                                            'data-cancel-class' => 'btn-outline-brown',  // outline pill

                                            'data-icon'         => $this->Url->image('icons/delete-bin.png'),

                                            'data-method'       => 'post',
                                        ]
                                    ) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($accounts) === 0): ?>
                <tr><td colspan="5" class="muted" style="text-align:center;"><?= __('No accounts found.') ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php
    $qs = $this->request->getQueryParams();
    unset($qs['page']); // ← do not lock the current page into generated links
    $this->Paginator->options([
        'url' => ['action' => 'index', '?' => $qs],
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
        // ---------- Elements ----------
        const searchForm  = document.getElementById('acct-search-form');   // search bar (q + hidden role/status/sort_by)
        const searchInput = document.getElementById('acctSearchInput');

        const filtersBtn  = document.getElementById('filtersBtn');         // the "Filters" button
        const popover     = document.getElementById('filterPopover');      // popover container
        const filterForm  = document.getElementById('acct-filter-form');   // form inside the popover

        // Ensure hidden inputs (status/sort_by/role) exist in the SEARCH form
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
        ensureHidden('status');
        ensureHidden('sort_by');
        ensureHidden('role'); // usually already present

        // ---------- Debounced live search (same logic you used before) ----------
        let debounceTimer = null;
        let composing = false;
        let inFlight = null;

        function queueSearch(delay){
        if (debounceTimer) clearTimeout(debounceTimer);
        debounceTimer = setTimeout(runSearch, delay);
    }

        function runSearch(){
        if (!searchForm) return;

        // Start from current URL params to preserve tab, etc.
        const params = new URLSearchParams(window.location.search);

        // Copy all fields from the SEARCH form (q, role, status, sort_by)
        const fd = new FormData(searchForm);
        for (const [k, v] of fd.entries()) params.set(k, v);

        // Reset page on new query
        params.set('page', '1');

        const base = searchForm.getAttribute('action') || window.location.pathname;
        const url  = base + (base.includes('?') ? '&' : '?') + params.toString();

        if (inFlight) inFlight.abort();
        inFlight = new AbortController();

        fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest'}, signal:inFlight.signal })
        .then(r => r.text())
        .then(html => {
        const doc = new DOMParser().parseFromString(html, 'text/html');

        // Swap table body
        const newBody = doc.querySelector('.acct-table tbody');
        const curBody = document.querySelector('.acct-table tbody');
        if (newBody && curBody) curBody.replaceWith(newBody);

        // Swap paginator
        const newPager = doc.querySelector('.paginator');
        const curPager = document.querySelector('.paginator');
        if (newPager && curPager) curPager.replaceWith(newPager);

        // Swap total counter
        const newCounter = doc.querySelector('[data-accounts-counter]');
        const curCounter = document.querySelector('[data-accounts-counter]');
        if (newCounter && curCounter) curCounter.replaceWith(newCounter);

        // Keep URL in sync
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

        // ---------- Filters popover (updates hidden fields in the SEARCH form, then calls the same search) ----------
        function setHidden(name, value){
        const el = ensureHidden(name);
        if (el) el.value = value ?? '';
    }

        function openPopover(){
        if (!popover) return;
        popover.classList.add('open');
        filtersBtn?.setAttribute('aria-expanded', 'true');
        // focus first control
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
        if (e.target.closest('#filterPopover') || e.target.closest('#filtersBtn')) return;
        closePopover();
    });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

// APPLY from popover (keep open)
            filterForm?.addEventListener('submit', (e) => {
                e.preventDefault();
                const status  = filterForm.querySelector('select[name="status"]')?.value || 'all';
                const sort_by = filterForm.querySelector('select[name="sort_by"]')?.value || '';
                setHidden('status', status);
                setHidden('sort_by', sort_by);
                // ⛔ do not closePopover();
                queueSearch(0);
            });

// CLEAR button (keep open)
            document.getElementById('filterClearBtn')?.addEventListener('click', (e) => {
                e.preventDefault();

                // Reset selects to defaults
                const statusSel  = filterForm.querySelector('select[name="status"]');
                const sortSel    = filterForm.querySelector('select[name="sort_by"]');
                if (statusSel) statusSel.value = 'all';
                if (sortSel)   sortSel.value   = '';

                // Reset hidden inputs that power the search
                setHidden('status', 'all');
                setHidden('sort_by', '');

                // Optional: also clear search box but keep role/tab
                const searchInput = document.getElementById('acctSearchInput');
                if (searchInput) searchInput.value = '';

                // ⛔ do not closePopover();
                queueSearch(0);
            });

        // ---------- Inline status quick-submit in rows ----------
        document.addEventListener('change', function(e){
        const sel = e.target.closest('.account-status-select');
        if(!sel) return;
        const current = sel.getAttribute('data-current');
        const chosen  = sel.value;
        if(current !== chosen){
        const f = sel.closest('form');
        if(f) f.submit();
    }
    });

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

        // ---------- Row-as-link: click / Enter / Space ----------
        document.addEventListener('click', function (e) {
        const row = e.target.closest('.acct-table tbody tr.row-link');
        if (!row) return;

        // Skip interactive controls
        if (e.target.closest('a, button, .menu-btn, .menu-pop, select, input, textarea, label, [role="menu"], [role="button"]')) return;

        // Ignore while selecting text
        if (window.getSelection?.().toString().length) return;

        const url = row.getAttribute('data-href');
        if (!url) return;

        if (e.metaKey || e.ctrlKey) window.open(url, '_blank');
        else window.location.href = url;
    });

        document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const row = e.target.closest('.acct-table tbody tr.row-link');
        if (!row) return;

        const url = row.getAttribute('data-href');
        if (url) { e.preventDefault(); window.location.href = url; }
    });
    })();
</script>
