<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Participant> $participants
 * @var string|null $role
 * @var array<int,array{id:int,label:string}> $allGuardians   // <- controller sets this
 * @var array<int,array{id:int,label:string,email?:string}> $allSupportWorkers // <- controller sets this (new)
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
    <!-- Title -->
    <header class="pl-head">
        <div class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
            <h1 class="pl-title" style="margin:0;"><?= __('Participants') ?></h1>
        </div>

        <!-- Toolbar -->
        <div class="acct-toolbar" style="margin-bottom:14px;">
            <nav class="tabs-nav" aria-hidden="true"></nav>

            <div class="tools-right">
                <!-- SEARCH (debounced; keeps hidden filters) -->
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

                <!-- FILTERS POPOVER -->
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
                title="<?= h(__('Close')) ?>"><?= $this->Html->image('close.png', ['alt' => '']) ?></button>
        </header>
        <div id="pvModalBody" class="modal-body is-pv"></div>
    </div>
</div>

<?php
// -------------- INCLUDE THE SHARED ASSIGN-GUARDIAN MODAL ONCE --------------
echo $this->element('assign_guardian_modal', [
    'csrf'         => (string)($this->request->getAttribute('csrfToken') ?? ''),
    'allGuardians' => $allGuardians ?? [],
]);
?>

<?php
// -------------- INCLUDE THE SHARED ASSIGN-SUPPORT-WORKER MODAL ONCE (NEW) --------------
echo $this->element('assign_support_worker_modal', [
    'allSupportWorkers' => $allSupportWorkers ?? [], // can be []
    'csrf'              => (string)($this->request->getAttribute('csrfToken') ?? ''),
]);
?>

<script>
    (() => {
        // ----- Elements -----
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

        // ----- Debounced live search -----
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

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const status = filterForm.querySelector('select[name="goal_filter"]')?.value || 'all';
            const sort   = filterForm.querySelector('select[name="sort"]')?.value || '';
            ensureHidden('goal_filter').value = status;
            ensureHidden('sort').value        = sort;
            openPopover();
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
            openPopover();
            queueSearch(0);
        });

        // ----- Participant modal (load) -----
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

        // ====== BRIDGE: open the global assign-guardian modal from inside participant modal ======
        (function(){
            const $ = (sel, root=document)=>root.querySelector(sel);

            // ensure assign modal is at <body> root (not inside pvModal)
            const assign = $('#assignModal');
            if (assign && assign.parentElement !== document.body) {
                document.body.appendChild(assign);
            }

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

                if (window.GuardianCombo && typeof window.GuardianCombo.resetForParticipant === 'function') {
                    window.GuardianCombo.resetForParticipant(pid);
                }
                if (window.GuardianCombo && typeof window.GuardianCombo.openInitialListForParticipant === 'function') {
                    // show the full dropdown immediately (filtered to exclude already-linked)
                    window.GuardianCombo.openInitialListForParticipant(pid);
                }

                const m = document.getElementById('assignModal');
                if (m) m.style.display = 'flex';
            });
        })();

        // ====== BRIDGE: open the global assign-SW modal from inside participant modal ======
        (function(){
            const $ = (sel, root=document)=>root.querySelector(sel);

            // make sure the SW modal lives directly under <body> (not inside pvModal’s DOM)
            const swModal = $('#assignSWModal');
            if (swModal && swModal.parentElement !== document.body) {
                document.body.appendChild(swModal);
            }

            document.addEventListener('click', (e)=>{
                const btn = e.target.closest('.js-open-assign-sw');
                if (!btn) return;

                const pid   = String(btn.getAttribute('data-participant-id') || '');
                const pname = String(btn.getAttribute('data-participant-name') || '');

                // Fill hidden + label
                const pidInput = document.getElementById('psw_participant_id');
                const label    = document.getElementById('psw_participant_label');
                if (pidInput) pidInput.value = pid;
                if (label) {
                    label.textContent = '<?= addslashes(__('Participant:')) ?> ' +
                        (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');
                }

                // Reset list and open modal (preload or remote)
                if (window.SWCombo && typeof window.SWCombo.resetForParticipant === 'function') {
                    window.SWCombo.resetForParticipant(pid);
                }

                const m = document.getElementById('assignSWModal');
                if (m) m.style.display = 'flex';

                // Open the initial list after showing the modal (so focus/keys work)
                if (window.SWCombo && typeof window.SWCombo.openInitialListForParticipant === 'function') {
                    window.SWCombo.openInitialListForParticipant(pid);
                }
            });
        })();
        // =========================================================================================
    })();
</script>

<?php
/**
 * Element: Assign Support Worker Modal
 *
 * Expects:
 * - array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * - string $csrf
 */
$allSupportWorkers = $allSupportWorkers ?? [];
$csrf = $csrf ?? '';
$todayYmd = (new \DateTimeImmutable('today'))->format('Y-m-d'); // default for start date
?>
<div class="modal-overlay" id="assignSWModal" style="display:none;">
    <div class="modal-content" style="max-width:560px;">
        <header class="modal-header">
            <h2 class="modal-title"><?= __('Assign Support Worker') ?></h2>
            <button type="button" class="modal-close" data-close-modal="assignSWModal">×</button>
        </header>

        <div class="modal-body">
            <form id="psw_form">
                <input type="hidden" name="participant_id" id="psw_participant_id">
                <div class="muted" id="psw_participant_label" style="margin-bottom:10px;"></div>

                <label class="rf-label" for="swcombo_input"><?= __('Support Worker') ?></label>
                <div class="combo" id="swcombo">
                    <input class="rf-input" id="swcombo_input" type="text"
                           placeholder="<?= __('Type a name or email…') ?>" autocomplete="off"
                           role="combobox" aria-autocomplete="list" aria-expanded="false" aria-owns="swcombo_list" />
                    <button type="button" class="combo-clear" id="swcombo_clear" aria-label="<?= __('Clear selection') ?>" hidden>×</button>
                    <input type="hidden" id="psw_account_id" name="account_id" />
                    <ul class="combo-list" id="swcombo_list" role="listbox" hidden></ul>
                    <div class="combo-hint muted" id="swcombo_hint">
                        <?= __('Type to search. ↑/↓ to navigate, Enter to select.') ?>
                    </div>
                </div>

                <div class="grid-2" style="margin-top:12px;">
                    <div>
                        <label class="rf-label" for="psw_start"><?= __('Start date') ?></label>
                        <input class="rf-input" id="psw_start" name="start_date" type="date" value="<?= h($todayYmd) ?>">
                    </div>
                    <div>
                        <label class="rf-label" for="psw_end"><?= __('End date (optional)') ?></label>
                        <input class="rf-input" id="psw_end" name="end_date" type="date">
                    </div>
                </div>
                <div class="muted" style="margin-top:6px;">
                    <?= __('Status is derived from dates: Active if no end date or end date ≥ today; else Ended.') ?>
                </div>
            </form>
        </div>

        <footer class="modal-footer">
            <button class="btn rf-btn" id="psw_submit" type="button" disabled><?= __('Assign') ?></button>
            <button class="btn rf-btn" data-close-modal="assignSWModal" type="button"><?= __('Cancel') ?></button>
        </footer>
    </div>
</div>

<style>
    .modal-overlay{ position:fixed; inset:0; background:rgba(17,24,39,.45); display:flex; align-items:center; justify-content:center; z-index:1000; }
    .modal-content{ background:#fff; border-radius:14px; width:92%; max-width:640px; box-shadow:0 10px 40px rgba(0,0,0,.15); }
    .modal-header, .modal-footer{ padding:12px 14px; border-bottom:1px solid #eee; }
    .modal-footer{ border-top:1px solid #eee; border-bottom:0; display:flex; gap:8px; justify-content:flex-end; }
    .modal-body{ padding:14px; }
    .modal-close{ background:none; border:0; font-size:1.4rem; cursor:pointer; }
    .rf-input{ width:100%; border:1px solid #e5e7eb; border-radius:10px; padding:8px 36px 8px 10px; }
    .rf-input.has-value{ padding-right:36px; }
    .rf-label{ display:block; font-weight:600; margin:6px 0 6px; }
    .muted{ color:#6b7280; }
    .combo { position: relative; }
    .combo-clear{ position:absolute; right:8px; top:25%; transform:translateY(-50%); width:24px; height:24px; border:0; border-radius:999px; background:transparent; color:#9ca3af; font-size:18px; line-height:1; cursor:pointer; }
    .combo-clear:hover{ color:#6b7280; background:#f3f4f6; }
    .combo-list{ position: absolute; left: 0; right: 0; top: calc(100% + 6px); list-style: none; margin: 0; padding: 6px 0; max-height: 260px; overflow: auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; box-shadow: 0 6px 18px rgba(0,0,0,.06); z-index: 1010; }
    .combo-list li{ padding: 8px 10px; cursor: pointer; display: flex; gap: 8px; align-items: center; }
    .combo-list li .id{ margin-left: auto; opacity: .6; font-size: .85em; }
    .combo-list li.is-active, .combo-list li:hover{ background: #f3f4f6; }
    .combo-empty, .combo-loading{ padding: 8px 10px; color: #6b7280; }
    .combo-hint{ margin-top: 6px; font-size: .9em; }
    .combo mark{ background: #ffe08a; border-radius: 3px; padding: 0 2px; }
    .grid-2{ display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .chip{ display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:.9rem; background:#f3f4f6; color:#111827; }
    .chip-green{ background:#dcfce7; }
    .chip-grey{ background:#e5e7eb; }
</style>

<script>
    (() => {
        // Preloaded options can be empty; in that case we search remotely.
        const PRELOAD = <?= json_encode($allSupportWorkers, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        const CSRF = '<?= h($csrf) ?>' || (document.querySelector('meta[name="csrfToken"]')?.content || '');
        const TODAY = new Date('<?= h($todayYmd) ?>T00:00:00');

        const T_PLEASE_PICK = <?= json_encode(__('Please choose a support worker from the dropdown.')) ?>;
        const T_FAILED_SAVE = <?= json_encode(__('Could not create link.')) ?>;
        const T_ASSIGN_ANOTHER = <?= json_encode(__('Connect another support worker')) ?>;

        const $  = (s,r=document)=>r.querySelector(s);
        const $$ = (s,r=document)=>Array.from(r.querySelectorAll(s));

        const input  = $('#swcombo_input');
        const list   = $('#swcombo_list');
        const hidden = $('#psw_account_id');
        const clear  = $('#swcombo_clear');
        const submit = $('#psw_submit');

        let preload = Array.isArray(PRELOAD) ? PRELOAD : [];
        let baseItems = [];
        let items = [];
        let active = -1;
        let lastQuery = '';
        let remoteTimer = null;
        let suppressOutsideCloseOnce = false;

        function escapeHtml(s){return String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
        function hi(text, q){
            if(!q) return escapeHtml(text);
            const re = new RegExp('('+q.replace(/[.*+?^${}()|[\\]\\\\]/g,'\\$&')+')','ig');
            return escapeHtml(text).replace(re,'<mark>$1</mark>');
        }

        function openList(){ list.hidden = false; input.setAttribute('aria-expanded','true'); }
        function closeList(){ list.hidden = true; input.setAttribute('aria-expanded','false'); }
        function highlight(){
            $$('#swcombo_list li').forEach((li,i)=>li.classList.toggle('is-active', i===active));
            const el = $('#swcombo_list li.is-active'); el && el.scrollIntoView({block:'nearest'});
        }
        function render(q){
            list.innerHTML = '';
            if (!items.length) {
                list.innerHTML = '<li class="combo-empty" aria-disabled="true"><?= __('No matches') ?></li>';
                list.hidden = false;
                return;
            }
            list.innerHTML = items.map((it,i)=>
                `<li role="option" id="swopt_${it.id}" data-i="${i}" class="${i===active?'is-active':''}">
                <span>${hi(it.label, q)}</span><span class="id">#${it.id}</span>
            </li>`).join('');
            $$('#swcombo_list li').forEach(li=>{
                li.addEventListener('mouseenter', ()=>{ active = parseInt(li.dataset.i,10); highlight(); });
                li.addEventListener('mousedown', (e)=>{ e.preventDefault(); pick(parseInt(li.dataset.i,10)); });
            });
            list.hidden = false;
        }

        function linkedIdsFor(pid){
            return $$('#swlist-' + pid + ' .sw-item').map(li => parseInt(li.dataset.swid, 10));
        }
        function buildOptionsFor(pid){
            const linked = linkedIdsFor(pid);
            const pool = preload && preload.length ? preload : [];
            return pool.filter(x => !linked.includes(x.id));
        }

        // NOTE: point to correct controller
        async function remoteSearch(q){
            const url = '<?= $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'typeaheadSupportWorkers']) ?>' + (q ? ('?q=' + encodeURIComponent(q)) : '');
            const res = await fetch(url, { headers:{ 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest' }});
            let data={}; try{ data = JSON.parse(await res.text()); }catch{}
            const arr = Array.isArray(data.items) ? data.items : [];
            return arr.map(x => ({ id:Number(x.id||0), label:String(x.label||''), email:String(x.email||'') }));
        }

        function filterLocal(q){
            q = (q||'').trim().toLowerCase();
            items = !q ? baseItems.slice(0,50) : baseItems.filter(sw =>
                sw.label.toLowerCase().includes(q) || String(sw.id).includes(q)
            ).slice(0,50);
            active = items.length ? 0 : -1;
            render(q);
            openList();
        }
        async function filterRemote(q){
            const pid = String($('#psw_participant_id')?.value || '');
            const linked = linkedIdsFor(pid);
            const results = await remoteSearch(q);
            items = results.filter(sw => linked.indexOf(sw.id) === -1).slice(0,50);
            active = items.length ? 0 : -1;
            render(q);
            openList();
        }

        async function bootstrapList(pid){
            if (preload && preload.length){
                baseItems = buildOptionsFor(pid);
                items = baseItems.slice(0,50);
                active = items.length ? 0 : -1;
                render('');
                openList();
            } else {
                // fetch a default list when there is no preload
                await filterRemote('');
            }
        }

        function showClear(show){
            clear.hidden = !show;
            input.classList.toggle('has-value', !!show);
        }
        function pick(i){
            if (i<0 || !items[i]) return;
            const it = items[i];
            input.value = `${it.label} (#${it.id})`;
            hidden.value = it.id;
            submit?.removeAttribute('disabled');
            showClear(true);
            closeList();
        }
        function clearSelection(){
            hidden.value = '';
            input.value = '';
            submit?.setAttribute('disabled','disabled');
            showClear(false);
            const pid = String($('#psw_participant_id')?.value || '');
            bootstrapList(pid);
            input.focus();
        }

        // Public API for the host page
        window.SWCombo = {
            resetForParticipant(pid){
                if (preload && preload.length){
                    baseItems = buildOptionsFor(String(pid));
                    items = baseItems.slice(0,50);
                } else {
                    baseItems = []; items = [];
                }
                active = items.length ? 0 : -1;
                hidden.value = '';
                input.value = '';
                submit?.setAttribute('disabled','disabled');
                showClear(false);
            },
            openInitialListForParticipant: async (pid)=>{
                suppressOutsideCloseOnce = true;
                await bootstrapList(String(pid));
                setTimeout(()=>{ input.focus(); }, 0);
            }
        };

        // typing behavior
        input.addEventListener('input', ()=>{
            if (hidden.value) { hidden.value=''; submit?.setAttribute('disabled','disabled'); showClear(false); }
            const q = input.value || '';
            lastQuery = q;
            if (preload && preload.length){
                filterLocal(q);
            } else {
                if (remoteTimer) clearTimeout(remoteTimer);
                remoteTimer = setTimeout(()=>{ if (q===lastQuery) filterRemote(q); }, 150);
            }
        });
        // arrows/enter/escape
        input.addEventListener('keydown', (e)=>{
            if (list.hidden && (e.key==='ArrowDown' || e.key==='ArrowUp')) { openList(); }
            if (e.key==='ArrowDown'){ e.preventDefault(); if(items.length){ active = Math.min(items.length-1, active+1); highlight(); } }
            if (e.key==='ArrowUp'){ e.preventDefault(); if(items.length){ active = Math.max(0, active-1); highlight(); } }
            if (e.key==='Enter'){ e.preventDefault(); pick(active>=0?active:0); }
            if (e.key==='Escape'){ closeList(); }
        });
        // click-away
        document.addEventListener('click', (e)=>{
            if (suppressOutsideCloseOnce){ suppressOutsideCloseOnce = false; return; }
            if (!$('#swcombo').contains(e.target)) closeList();
        });
        // clear button
        clear.addEventListener('click', clearSelection);

        // Submit: create link (ensure start_date exists to satisfy validation)
        $('#psw_submit')?.addEventListener('click', async ()=>{
            const pid = $('#psw_participant_id').value;
            const aid = $('#psw_account_id').value;
            let   start = $('#psw_start').value;
            const end   = $('#psw_end').value;

            if(!aid || !pid){ alert(T_PLEASE_PICK); return; }
            if(!start){ start = '<?= h($todayYmd) ?>'; $('#psw_start').value = start; }

            const body = new URLSearchParams({ account_id: aid, participant_id: pid, start_date: start, end_date: end });
            let res, raw='';

            try{
                res = await fetch('<?= $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'addLink']) ?>', {
                    method:'POST',
                    credentials:'same-origin',
                    headers:{
                        'X-CSRF-Token': CSRF,
                        'Content-Type':'application/x-www-form-urlencoded',
                        'Accept':'application/json',
                        'X-Requested-With':'XMLHttpRequest'
                    },
                    body: body.toString()
                });
                raw = await res.text(); let payload={}; try{ payload = JSON.parse(raw); }catch{}

                if (!(res.ok && payload && payload.ok)) {
                    console.error('[addLink] status', res.status, 'response:', raw);
                    alert((payload && (payload.message || JSON.stringify(payload.errors))) || T_FAILED_SAVE);
                    return;
                }

                // ----- success: insert into the current UI -----
                const ul = document.getElementById('swlist-' + pid);
                if (ul){
                    // remove placeholder note if present
                    ul.parentElement?.querySelector('.pvm-note')?.remove();

                    const L = payload.link;
                    const name = (L.first_name || '') + ' ' + (L.last_name || '');
                    const displayName = name.trim() || (L.email || ('#' + L.account_id));

                    // If this is the cards page list (.psw-list), keep chips + remove button.
                    // Else (participant modal’s simple list), insert a simple row like guardians.
                    if (ul.classList.contains('psw-list')) {
                        const startText = L.start_date ? new Date(L.start_date+'T00:00:00').toLocaleDateString(undefined,{month:'short',day:'numeric',year:'2-digit'}) : '—';
                        const endDate   = L.end_date ? new Date(L.end_date+'T00:00:00') : null;
                        const endText   = endDate ? endDate.toLocaleDateString(undefined,{month:'short',day:'numeric',year:'2-digit'}) : '—';
                        const isActive  = !endDate || endDate >= TODAY;
                        const statusClass = isActive ? 'chip chip-green' : 'chip chip-grey';

                        const li = document.createElement('li');
                        li.className = 'sw-item';
                        li.setAttribute('data-link-id', String(L.id));
                        li.setAttribute('data-swid', String(L.account_id));
                        li.innerHTML =
                            '<div class="sw-left">' +
                            '<a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view']) ?>/'+L.account_id+'">' +
                            '<span class="pvm-person-name">'+escapeHtml(displayName)+'</span>' +
                            (L.email ? '<span class="pvm-person-email">'+escapeHtml(L.email)+'</span>' : '') +
                            '</a>' +
                            '</div>' +
                            '<div class="sw-right">' +
                            '<span class="chip"><?= __('Start:') ?> '+escapeHtml(startText)+'</span>' +
                            '<span class="chip"><?= __('End:') ?> '+escapeHtml(endText)+'</span>' +
                            '<span class="'+statusClass+'">'+(isActive ? '<?= __('Active') ?>' : '<?= __('Ended') ?>')+'</span>' +
                            '<button class="link danger js-psw-remove" type="button" data-link-id="'+L.id.'"><?= __('Remove') ?></button>' +
                        '</div>';

                        ul.appendChild(li);

                        // If this list lives inside a card header, update button copy there
                        const card = ul.closest('.gp-card');
                        const btn  = card?.querySelector('.psv-connect-btn');
                        if (btn) btn.textContent = <?= json_encode(__('Assign another support worker')) ?>;
                    } else {
                        // Participant modal: simple person row (no chips/remove)
                        const li = document.createElement('li');
                        li.innerHTML =
                            '<a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view']) ?>/'+L.account_id+'">' +
                            '<span class="pvm-person-name">'+escapeHtml(displayName)+'</span>' +
                            (L.email ? '<span class="pvm-person-email">'+escapeHtml(L.email)+'</span>' : '') +
                            '</a>';
                        ul.appendChild(li);

                        // Ensure the trigger button sits below the list and uses "Connect another support worker"
                        const field = ul.closest('.pvm-field');
                        const btn   = field?.querySelector('.pvm-connect-sw-btn');
                        if (btn) {
                            if (ul.nextElementSibling !== btn) {
                                field.appendChild(ul); // keep list before the button
                                field.appendChild(btn);
                            }
                            btn.textContent = T_ASSIGN_ANOTHER;
                            btn.style.marginTop = '8px';
                        }
                    }
                }

                // Close modal
                const modal = document.getElementById('assignSWModal');
                if (modal) modal.style.display = 'none';
            }catch(err){
                console.error('[addLink] error', err, 'resp:', raw);
                alert(T_FAILED_SAVE);
            }
        });
    })();
</script>
