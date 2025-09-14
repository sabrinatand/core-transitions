<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Participant> $participants
 */
$this->assign('title', __('Participants'));


$fullName = fn($p) => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>
<section class="pl-shell container">
    <header class="pl-head">
        <h1 class="pl-title"><?= __('Participants') ?></h1>

        <div class="pl-tools">
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'search-bar-wrapper']) ?>
            <?= $this->Form->hidden('goal_filter', ['value' => $this->request->getQuery('goal_filter')]) ?>
            <?= $this->Form->hidden('sort',        ['value' => $this->request->getQuery('sort')]) ?>

<!--            <div class="search-group w-100">-->
<!--                <label for="plSearchInput" class="visually-hidden">--><?php //= __('Search') ?><!--</label>-->
<!--                <div class="input-group">-->
<!--                    --><?php //= $this->Form->text('q', [
//                        'label' => false,
//                        'value' => $this->request->getQuery('q'),
//                        'placeholder' => __('Search participants'),
//                        'class' => 'form-control border-end-0',
//                        'id' => 'plSearchInput',
//                        'autocomplete' => 'off'
//                    ]) ?>
<!--                    <button type="submit" class="btn btn-outline-secondary search-btn" aria-label="Search">-->
<!--                        <img src="--><?php //= $this->Url->image('search.png') ?><!--" class="search-icon" alt="">-->
<!--                    </button>-->
<!--                </div>-->
<!--            </div>-->
            <?= $this->Form->end() ?>
        </div>


        <div class="filter-bar">
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'filter-form', 'id' => 'pl-filter-form']) ?>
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

                <!-- NEW: Search next to Status/Sort, reusing your search styles -->
                <div class="form-group" style="min-width:260px;">
                    <div class="search">
                        <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                        <input
                            class="search-input"
                            type="search"
                            name="q"
                            value="<?= h($this->request->getQuery('q') ?? '') ?>"
                            placeholder="<?= __('Search participants') ?>"
                            aria-label="<?= __('Search participants') ?>"
                            id="plSearchInput"
                            autocomplete="off"
                        />
                    </div>
                </div>
            </div>

            <div class="filter-actions">
                <?= $this->Form->button(__('Apply Filter'), [
                    'class' => 'btn rf-btn primary',
                    'type'  => 'submit'
                ]) ?>
                <a href="<?= $this->Url->build(['action' => 'index']) ?>" class="btn rf-btn" role="button">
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
            <li class="pl-item card">
                <a class="pl-link pl-link--add"
                   href="<?= $this->Url->build(['controller'=>'Participants','action'=>'add']) ?>">
    <span class="goal-add__icon" aria-hidden="true">
      <?= $this->Html->image('plus.png', ['alt' => '', 'class' => 'goal-add__img']) ?>
    </span>
                    <span class="goal-add__text"><?= __('Add participant') ?></span>
                </a>
            </li>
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

<!-- Participant View Modal-->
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
    (function () {
        // ---------- Live search / soft navigation ----------
        const filterForm  = document.getElementById('pl-filter-form');
        const searchInput = document.getElementById('plSearchInput');

        let debounceTimer = null;
        let composing = false;
        let inFlight = null; // AbortController for cancelling fetches

        if (filterForm && searchInput) {
            // IME safety for JP/CN etc.
            searchInput.addEventListener('compositionstart', () => { composing = true; });
            searchInput.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });

            searchInput.addEventListener('input', () => {
                if (composing) return;
                queueSearch(200); // tweak 200–300ms if desired
            });

            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    searchInput.value = '';
                    queueSearch(100);
                }
            });
        }

        function queueSearch(delay) {
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, delay);
        }

        function runSearch() {
            if (!filterForm || !searchInput) return;

            // Start from current URL params so Status/Sort persist
            const params = new URLSearchParams(window.location.search);

            // Override with current form values (q, goal_filter, sort, …)
            const fd = new FormData(filterForm);
            for (const [k, v] of fd.entries()) params.set(k, v);

            // New search -> reset pagination
            params.set('page', '1');

            const base = filterForm.getAttribute('action') || window.location.pathname;
            const url  = base + (base.includes('?') ? '&' : '?') + params.toString();

            // Cancel any in-flight request
            if (inFlight) inFlight.abort();
            inFlight = new AbortController();

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: inFlight.signal
            })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    // Replace the list (or empty-state card if no results)
                    const newList  = doc.querySelector('.pl-list');
                    const newEmpty = doc.querySelector('.card.empty');
                    const curList  = document.querySelector('.pl-list');
                    const curEmpty = document.querySelector('.card.empty');

                    if (newList && curList) {
                        curList.replaceWith(newList);
                    } else if (newEmpty && (curList || curEmpty)) {
                        (curList || curEmpty).replaceWith(newEmpty);
                    }

                    // Replace the paginator
                    const newPager = doc.querySelector('.paginator');
                    const curPager = document.querySelector('.paginator');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    // Update address bar
                    window.history.replaceState(null, '', url);
                })
                .catch(err => {
                    if (err.name === 'AbortError') return; // expected when typing quickly
                    // Fallback: full GET submit
                    filterForm.submit();
                });
        }

        // ---------- Modal behaviours ----------
        function show(id){ const el = document.getElementById(id); if (el) el.style.display = 'flex'; }
        function hide(id){ const el = document.getElementById(id); if (el) el.style.display = 'none'; }

        // Open participant modal (event delegation so it still works after list swaps)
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
                    body.innerHTML = '<div class="pv-error" style="padding:16px;">' +
                        <?= json_encode(__('Couldn’t load.')) ?> + ' ' +
                        '<a href="'+ a.href +'"><?= h(__('Open full page')) ?></a></div>';
                });
        });

        // Close modal (button, overlay click, or Escape)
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
