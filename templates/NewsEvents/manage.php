<?php
$this->assign('title', __('Manage News & Events'));
$qs = $this->request->getQueryParams();
unset($qs['page']);
$this->Paginator->options(['url' => ['action' => 'manage', '?' => $qs]]);
?>
<section class="container">
    <header class="list-head no-title">
        <h1 class="sr-only"><?= h(__('Manage News & Events')) ?></h1>

        <div class="ne-tools">
            <?= $this->Form->create(null, [
                'type' => 'get',
                'class' => 'search-form',
                'role'  => 'search',
                'id'    => 'news-search-form',
                'autocomplete' => 'off',
                'url'   => $this->Url->build(['controller' => 'NewsEvents', 'action' => 'manage'], ['fullBase' => true]),
            ]) ?>
            <?= $this->Form->hidden('kind',    ['value' => $this->request->getQuery('kind','all')]) ?>
            <?= $this->Form->hidden('sort_by', ['value' => $this->request->getQuery('sort_by','')]) ?>

            <div class="search ne-search">
                <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                <input
                    class="search-input"
                    type="search"
                    name="q"
                    id="newsSearchInput"
                    value="<?= h($this->request->getQuery('q') ?? '') ?>"
                    placeholder="<?= __('Search by title or body') ?>"
                    aria-label="<?= __('Search posts') ?>"
                    autocomplete="off"
                />
            </div>
            <?= $this->Form->end() ?>

            <div class="filters-wrap">
                <button id="newsFiltersBtn" class="btn-icon-filter ne-icon" type="button"
                        aria-label="<?= h(__('Filters')) ?>" title="<?= h(__('Filters')) ?>">
                    <img src="<?= $this->Url->image('icons/sort.png') ?>" alt="" width="18" height="18" />
                </button>

                <div id="newsFilterPopover" class="filter-popover" aria-hidden="true">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'class' => 'filter-form',
                        'id' => 'news-filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                    <div class="filter-pop-grid">
                        <?= $this->Form->control('kind', [
                            'label'   => __('Type'),
                            'options' => ['all' => __('All'), 'news' => __('News'), 'event' => __('Events')],
                            'default' => $this->request->getQuery('kind','all'),
                            'class'   => 'form-select'
                        ]) ?>

                        <?= $this->Form->control('sort_by', [
                            'label'   => __('Sort By'),
                            'options' => [
                                ''        => __('Default'),
                                'newest'  => __('Newest'),
                                'oldest'  => __('Oldest'),
                                'az'      => __('Title A-Z'),
                                'za'      => __('Title Z-A'),
                            ],
                            'default' => $this->request->getQuery('sort_by',''),
                            'class'   => 'form-select'
                        ]) ?>
                    </div>

                    <div class="filter-pop-actions">
                        <?= $this->Form->button(__('Apply'), ['class' => 'btn rf-btn primary', 'type' => 'submit']) ?>
                        <a id="newsFilterClearBtn"
                           href="<?= $this->Url->build(['action' => 'manage']) ?>"
                           class="btn rf-btn" role="button"><?= __('Clear') ?></a>
                    </div>
                    <?= $this->Form->end() ?>
                </div>
            </div>

            <?= $this->Html->link(__('Add Post'), ['controller'=>'NewsEvents','action'=>'add'], ['class'=>'btn rf-btn primary ne-btn']) ?>
        </div>
    </header>




    <div class="table-wrap card">
        <table class="acct-table">
            <thead>
            <tr>
                <th><?= __('Title') ?></th>
                <th><?= __('Kind') ?></th>
                <th class="th-created"><?= __('Created') ?></th>
                <th class="actions" style="text-align:right;"><?= __('Actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php if ($items->isEmpty()): ?>
                <tr>
                    <td colspan="4" class="muted" style="text-align:center;"><?= __('No posts yet.') ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                    <tr
                        class="row-link"
                        data-href="<?= $this->Url->build(['action' => 'view', $it->id]) ?>"
                        role="link"
                        tabindex="0"
                    >
                        <td>
                            <div class="cell-stack">
                                <div class="txt-strong wrap-wide"><?= h($it->title) ?></div>
                                <?php if ($it->image_path): ?>
                                    <div class="muted small wrap-ellipsis-lg"><?= __('With image') ?></div>
                                <?php endif; ?>
                            </div>
                        </td>

                        <td>
                            <?php
                            $isEvent = ($it->kind === 'event');
                            $chipCls = $isEvent ? 'chip chip-lg chip-blue' : 'chip chip-lg chip-grey';
                            $label   = $isEvent ? __('Event') : __('News');
                            ?>
                            <span class="<?= h($chipCls) ?>"><?= h($label) ?></span>
                        </td>

                        <td class="th-created nowrap muted">
                            <?= $it->created?->i18nFormat('dd MMM yyyy, h:mm a') ?>
                        </td>

                        <td class="actions" style="text-align:right; position:relative;">
                            <button class="menu-btn dots-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">
                                <img src="<?= $this->Url->image('dots.png') ?>" alt="" aria-hidden="true" />
                            </button>

                            <div class="menu-pop" role="menu" tabindex="-1" style="right:0;">
                                <div class="menu-list">
                                    <?= $this->Html->link(
                                        __('View'),
                                        ['controller' => 'NewsEvents', 'action' => 'view', $it->id],
                                        ['role' => 'menuitem', 'class' => 'menu-item']
                                    ) ?>
                                    <?= $this->Html->link(
                                        __('Edit'),
                                        ['controller' => 'NewsEvents', 'action' => 'edit', $it->id],
                                        ['role' => 'menuitem', 'class' => 'menu-item']
                                    ) ?>
                                    <?= $this->Form->postLink(
                                        __('Delete'),
                                        ['controller' => 'NewsEvents', 'action' => 'delete', $it->id],
                                        [
                                            'role'        => 'menuitem',
                                            'class'       => 'menu-item danger',
                                            'data-confirm'=> __('Delete this post?'),
                                        ]
                                    ) ?>
                                </div>
                            </div>
                        </td>

                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<style>
    /* small cosmetics so it visually matches Accounts list */
    .table-wrap.card { padding:0; }
    .acct-table th { font-weight:600; }
    .acct-table td { vertical-align:middle; }
    .link.danger { color:#b04a4a; }
    .list-head.no-title {
        margin-bottom: 20px;   /* tweak 16–32px to taste */
    }
    .ne-tools{
        display:flex;
        align-items:center;
        gap:12px;
        margin-left:auto;         /* pushes tools to the right */
    }

    /* Kill default form spacing and make it inline */
    .ne-tools .search-form{ display:flex; margin:0; }

    /* Consistent control size */
    :root{ --ne-h: 44px; }

    /* Search box sizing + alignment */
    .ne-search{
        box-sizing: border-box; height: var(--ne-h);
        display:flex; align-items:center; gap:10px;
        padding:0 16px;
        background:#fff;
        border-radius:9999px;
        /* keep it tidy beside buttons */
        flex: 0 1 520px;          /* shrinks if needed, max ~520px */
        max-width: 60vw;          /* don't let it run too long */
    }

    .ne-search .search-input{
        border:0; outline:0; background:transparent;
        height:100%; padding:0; min-width:220px;
    }

    .ne-icon {
        box-sizing: border-box;
        height: var(--ne-h);
        width:  var(--ne-h);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        vertical-align: middle;
        transform: translateY(6px);
    }
    .ne-icon img { display: block; }

    /* Add Post button height alignment */
    .ne-btn{
        height:var(--ne-h);
        display:inline-flex; align-items:center; justify-content:center;
        padding:0 18px;
        border-radius:9999px;
    }

    /* Optional: if your global .search styles fight these, scope them */
    .list-head .ne-search{ box-shadow: none; }

</style>
<script>
    document.addEventListener('click', function (e) {
        const row = e.target.closest('.acct-table tbody tr.row-link');
        if (!row) return;

        // Skip interactive controls inside the row
        if (e.target.closest('a, button, .menu-btn, .menu-pop, select, input, textarea, label, [role="menu"], [role="button"]')) {
            return;
        }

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

    (() => {
        // Toggle the three-dots menus
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.menu-btn');
            const openMenus = document.querySelectorAll('.menu-pop.open');

            if (!btn) {
                if (!e.target.closest('.menu-pop')) openMenus.forEach(m => m.classList.remove('open'));
                return;
            }

            e.stopPropagation();
            openMenus.forEach(m => m.classList.remove('open'));
            const pop = btn.parentElement?.querySelector('.menu-pop');
            if (pop) { pop.classList.add('open'); (pop.querySelector('.menu-item')||pop).focus(); }
        });

        (() => {
            // Elements from this page
            const searchForm  = document.getElementById('news-search-form');
            const searchInput = document.getElementById('newsSearchInput');

            const filtersBtn  = document.getElementById('newsFiltersBtn');
            const popover     = document.getElementById('newsFilterPopover');
            const filterForm  = document.getElementById('news-filter-form');
            const clearBtn    = document.getElementById('newsFilterClearBtn');

            // Create/ensure hidden inputs in the SEARCH form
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
            ensureHidden('kind');
            ensureHidden('sort_by');

            // Debounced live search (same as Participants)
            let debounceTimer = null, composing = false, inFlight = null;

            function queueSearch(delay){
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, delay);
        }



            if (searchInput) {
            searchInput.addEventListener('compositionstart', () => { composing = true; });
            searchInput.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });
            searchInput.addEventListener('input',            () => { if (!composing) queueSearch(200); });
            searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') { searchInput.value = ''; queueSearch(100); }
        });
        }

            // Popover open/close
            function openPopover(){
            if (!popover) return;
            popover.classList.add('open');
            filtersBtn?.setAttribute('aria-expanded','true');
            (popover.querySelector('select, input, button') || popover).focus();
        }
            function closePopover(){
            if (!popover) return;
            popover.classList.remove('open');
            filtersBtn?.setAttribute('aria-expanded','false');
        }
            filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            popover?.classList.contains('open') ? closePopover() : openPopover();
        });
            document.addEventListener('click', (e) => {
            if (!popover?.classList.contains('open')) return;
            if (e.target.closest('#newsFilterPopover') || e.target.closest('#newsFiltersBtn')) return;
            closePopover();
        });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

            // Apply — write to hidden inputs in SEARCH form, keep popover open, live update
            filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const kind    = filterForm.querySelector('select[name="kind"]')?.value || 'all';
            const sort_by = filterForm.querySelector('select[name="sort_by"]')?.value || '';

            ensureHidden('kind').value    = kind;
            ensureHidden('sort_by').value = sort_by;

            openPopover();        // keep it open (matches Participants)
            queueSearch(0);
        });

            // Clear — reset selects + hidden inputs + search q, keep popover open, live update
            clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();

            const selKind = filterForm.querySelector('select[name="kind"]');
            const selSort = filterForm.querySelector('select[name="sort_by"]');
            if (selKind) selKind.value = 'all';
            if (selSort) selSort.value = '';

            ensureHidden('kind').value    = 'all';
            ensureHidden('sort_by').value = '';

            if (searchInput) searchInput.value = '';

            openPopover();
            queueSearch(0);
        });
            function runSearch(){
                if (!searchForm) return;

                const params = new URLSearchParams(window.location.search);
                const fd = new FormData(searchForm);
                for (const [k,v] of fd.entries()) params.set(k, v);
                params.set('page','1');

                // action is now absolute; pathname includes /team009-app_fit3048
                const basePath = new URL(searchForm.action, window.location.origin).pathname;
                const url = basePath + (basePath.includes('?') ? '&' : '?') + params.toString();

                if (inFlight) inFlight.abort();
                inFlight = new AbortController();

                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    signal: inFlight.signal,
                    credentials: 'same-origin'
                })
                    .then(r => r.text())
                    .then(html => {
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newBody  = doc.querySelector('.acct-table tbody');
                        const curBody  = document.querySelector('.acct-table tbody');
                        if (newBody && curBody) curBody.replaceWith(newBody);

                        const newPager = doc.querySelector('.paginator');
                        const curPager = document.querySelector('.paginator');
                        if (newPager && curPager) curPager.replaceWith(newPager);

                        history.replaceState(null, '', url);
                    })
                    .catch(err => {
                        if (err.name !== 'AbortError') console.error('[news search] fetch failed:', err);
                    });
            }

        })();
    })();

</script>
