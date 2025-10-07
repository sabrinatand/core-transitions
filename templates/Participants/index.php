<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Participant> $participants
 * @var string|null $role
 * @var array<int,array{id:int,label:string}> $allGuardians
 * @var array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 */
$this->assign('title', __('Participants'));
echo $this->Html->script('pvm-tabs', ['block' => true]);
echo $this->fetch('script');

$fullName = fn($p) => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
$role = strtolower((string)($role ?? ($this->Identity?->get('role') ?? '')));
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="pl-shell container">
    <header class="pl-head">
        <div class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
            <?php $this->start('page_heading'); ?>
            <h1 class="topbar__title">
                <?= __('Participants') ?>
                <span class="muted" style="font-size:1.1rem;" data-accounts-counter>
            <?= $this->Paginator->counter(__('({{count}} total)')) ?>
          </span>
            </h1>
            <?php $this->end(); ?>
        </div>

        <div class="acct-toolbar" style="margin-bottom:14px;">
            <nav class="tabs-nav" aria-hidden="true"></nav>

            <div class="pl-toolbar">
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'class' => 'search-form pl-search',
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
                            <?= $this->Form->button(__('Apply'), ['class' => 'btn rf-btn primary', 'type' => 'submit', 'id'=>'plFilterApply']) ?>
                            <button class="btn rf-btn" type="button" id="plFilterClear"><?= __('Clear') ?></button>
                        </div>
                        <?= $this->Form->end() ?>
                    </div>
                </div>

                <?php if ($role === 'admin'): ?>
                    <?= $this->Html->link(
                        __('Add participant'),
                        ['controller' => 'Accounts', 'action' => 'add', '?' => ['from' => 'participants']],
                        ['class' => 'btn rf-btn primary', 'id' => 'newActivityBtn']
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
                // support either eager ‘ndis_goals’ or aggregated ‘goals_count’
                $goalsN = isset($p->ndis_goals) ? count($p->ndis_goals) : (int)($p->goals_count ?? 0);
                $tag    = $goalsN > 0 ? 'has-goals' : 'no-goals';
                // email may come from joined account or be on the same row
                $email  = $p->hasValue('account') ? ($p->account->email ?? '—') : ($p->email ?? '—');
                $firstInitial = strtoupper(mb_substr($p->first_name ?: ($name ?: 'P'), 0, 1));
                ?>
                <li class="pl-item card" data-name="<?= h(mb_strtolower($name)) ?>" data-tag="<?= h($tag) ?>">
                    <a
                        class="pl-link js-open-pv"
                        href="<?= $this->Url->build(['action' => 'view', $p->id]) ?>"
                        data-pv-url="<?= $this->Url->build(['action' => 'view', $p->id, '?' => ['modal' => 1]]) ?>"
                    >
                        <div class="pl-avatar" aria-hidden="true"><?= $firstInitial ?></div>
                        <div class="pl-main">
                            <div class="pl-name"><?= h($name ?: __('(No name)')) ?></div>
                            <div class="pl-sub muted"><?= h($email) ?></div>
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
        'url' => ['action' => 'index', '?' => $this->request->getQueryParams()],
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
                title="<?= h(__('Close')) ?>"><?= $this->Html->image('close.png', ['alt' => '']) ?></button>
        </header>
        <div id="pvModalBody" class="modal-body is-pv"></div>
    </div>
</div>

<?php
// Shared modals (guardian + support worker)
echo $this->element('assign_guardian_modal', [
    'csrf'         => (string)($this->request->getAttribute('csrfToken') ?? ''),
    'allGuardians' => $allGuardians ?? [],
]);
echo $this->element('assign_support_worker_modal', [
    'allSupportWorkers' => $allSupportWorkers ?? [],
    'csrf'              => (string)($this->request->getAttribute('csrfToken') ?? ''),
]);

?>
<script>
    (() => {
        /* -------------------- Modal helpers (use everywhere) -------------------- */
        function mountToBody(el){
            if (el && el.parentElement !== document.body) document.body.appendChild(el);
        }
        function openOverlay(el){
            if (!el) return;
            mountToBody(el);
            el.style.display = 'flex';
            document.body.classList.add('modal-open');      // lock page scroll
        }
        function closeOverlay(el){
            if (!el) return;
            el.style.display = 'none';
            // unlock only if no other modals are visible
            if (!document.querySelector('.modal-overlay[style*="display: flex"]')) {
                document.body.classList.remove('modal-open');
            }
        }

        /* -------------------- Search + Filters (unchanged) -------------------- */
        const searchForm  = document.getElementById('pl-search-form');
        const searchInput = document.getElementById('plSearchInput');

        const filtersBtn  = document.getElementById('plFiltersBtn');
        const popover     = document.getElementById('plFilterPopover');
        const filterForm  = document.getElementById('pl-filter-form');
        const clearBtn    = document.getElementById('plFilterClear');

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

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const status = filterForm.querySelector('select[name="goal_filter"]')?.value || 'all';
            const sort   = filterForm.querySelector('select[name="sort"]')?.value || '';
            ensureHidden('goal_filter').value = status;
            ensureHidden('sort').value        = sort;
            openPopover(); // keep open
            queueSearch(0);
        });

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            const selStatus = filterForm.querySelector('select[name="goal_filter"]');
            const selSort   = filterForm.querySelector('select[name="sort"]');
            if (selStatus) selStatus.value = 'all';
            if (selSort)   selSort.value   = '';
            ensureHidden('goal_filter').value = 'all';
            ensureHidden('sort').value        = '';
            openPopover(); // keep open
            queueSearch(0);
        });

        /* -------------------- Participant View (PV) modal -------------------- */
        const pv = document.getElementById('pvModal');
        mountToBody(pv);

        function openPVById(pid) {
            const body = document.getElementById('pvModalBody');
            if (!body || !pv) return;

            const url = '<?= $this->Url->build(['action' => 'view', '__ID__']) ?>'
                .replace('__ID__', String(pid)) + '?modal=1';

            body.innerHTML = '<div class="pv-loading" style="padding:16px;">Loading…</div>';
            openOverlay(pv);

            if (location.hash !== '#pv/' + pid) {
                history.pushState({ pvId: String(pid) }, '', '#pv/' + pid);
            }

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.text())
                .then(html => { body.innerHTML = html; })
                .catch(() => {
                    body.innerHTML =
                        '<div class="pv-error" style="padding:16px;"><?= h(__('Couldn’t load.')) ?> ' +
                        '<a href="' + url.replace('?modal=1','') + '"><?= h(__('Open full page')) ?></a></div>';
                });
        }

        function closePVModalViaHistory() {
            if (/^#pv\/\d+$/i.test(location.hash)) { history.back(); return; }
            closeOverlay(pv);
        }

        // Open from card click
        document.addEventListener('click', function(e){
            const a = e.target.closest('.js-open-pv');
            if (!a) return;
            e.preventDefault();
            const href = a.getAttribute('href') || '';
            const m = href.match(/\/(\d+)(?:$|\?)/);
            const pid = m ? m[1] : a.getAttribute('data-id') || '';
            if (pid) openPVById(pid);
        });

        // Boot from hash
        (function bootFromHash() {
            const m = location.hash.match(/^#pv\/(\d+)$/i);
            if (m) openPVById(m[1]);
        })();
        window.addEventListener('popstate', () => {
            const m = location.hash.match(/^#pv\/(\d+)$/i);
            if (m) {
                if (pv.style.display === 'none') openPVById(m[1]);
            } else {
                closeOverlay(pv);
            }
        });
        window.addEventListener('hashchange', () => {
            const m = location.hash.match(/^#pv\/(\d+)$/i);
            if (m) openPVById(m[1]); else closeOverlay(pv);
        });

        // Close PV via buttons / overlay / Esc
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-close-modal="pvModal"]');
            if (btn) { closePVModalViaHistory(); return; }
            if (e.target === pv) closePVModalViaHistory();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePVModalViaHistory(); });

        /* -------------------- Assign Guardian modal -------------------- */
        (function(){
            const $ = (sel, root=document)=>root.querySelector(sel);
            const assign = $('#assignModal');
            mountToBody(assign);

            document.addEventListener('click', (e)=>{
                const btn = e.target.closest('.js-open-assign-guardian');
                if (!btn) return;

                const pid   = String(btn.getAttribute('data-participant-id') || '');
                const pname = String(btn.getAttribute('data-participant-name') || '');

                const pidInput = document.getElementById('am_participant_id');
                const label    = document.getElementById('am_participant_label');
                const relInput = document.getElementById('am_relationship');
                if (pidInput) pidInput.value = pid;
                if (label)    label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname ? pname + ' ' : '') + (pid ? '(#'+pid+')' : '');
                if (relInput) relInput.value = '';

                window.GuardianCombo?.resetForParticipant?.(pid);
                window.GuardianCombo?.openInitialListForParticipant?.(pid);

                openOverlay(assign);
            });

            // Close
            document.addEventListener('click', (e)=>{
                if (e.target === assign) closeOverlay(assign);
                const c = e.target.closest('[data-close-modal="assignModal"]');
                if (c) closeOverlay(assign);
            });
        })();

        /* -------------------- Assign Support Worker modal -------------------- */
        (function(){
            const $ = (sel, root=document)=>root.querySelector(sel);
            const swModal = $('#assignSWModal');
            mountToBody(swModal);

            document.addEventListener('click', (e)=>{
                const btn = e.target.closest('.js-open-assign-sw');
                if (!btn) return;

                const pid   = String(btn.getAttribute('data-participant-id') || '');
                const pname = String(btn.getAttribute('data-participant-name') || '');

                const pidInput = document.getElementById('psw_participant_id');
                const label    = document.getElementById('psw_participant_label');
                if (pidInput) pidInput.value = pid;
                if (label) label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');

                window.SWCombo?.resetForParticipant?.(pid);
                openOverlay(swModal);
                window.SWCombo?.openInitialListForParticipant?.(pid);
            });

            // Close
            document.addEventListener('click', (e)=>{
                if (e.target === swModal) closeOverlay(swModal);
                const c = e.target.closest('[data-close-modal="assignSWModal"]');
                if (c) closeOverlay(swModal);
            });
        })();

        /* -------------------- Injected Add Goal modal -------------------- */
        (function(){
            function openGoalAdd(pid) {
                const existing = document.getElementById('goalCreateModal');
                if (existing) existing.remove();

                const url = '<?= $this->Url->build(['controller' => 'NdisGoals', 'action' => 'add']) ?>'
                    + '?modal=1&participant_id=' + encodeURIComponent(String(pid || ''));

                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.text())
                    .then(html => {
                        const tmp = document.createElement('div');
                        tmp.innerHTML = html.trim();
                        const modal = tmp.querySelector('#goalCreateModal') || tmp.firstElementChild;
                        if (!modal) return;
                        document.body.appendChild(modal);
                        openOverlay(modal);
                    })
                    .catch(() => { console.error('Failed to load Add Goal modal.'); });
            }

            // Open from inside PV content
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.js-open-goal-add');
                if (!btn) return;
                e.preventDefault();
                const pid = btn.getAttribute('data-participant-id') || '';
                openGoalAdd(pid);
            });

            // Close handlers for injected modal
            document.addEventListener('click', (e) => {
                const closeBtn = e.target.closest('[data-close-modal="goalCreateModal"]');
                if (closeBtn) {
                    const el = document.getElementById('goalCreateModal');
                    if (el) { closeOverlay(el); el.remove(); }
                }
                const overlay = e.target.closest('#goalCreateModal.modal-overlay');
                if (overlay && e.target === overlay) { closeOverlay(overlay); overlay.remove(); }
            });
        })();

    })();
</script>
