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
$csrf = (string)($this->request->getAttribute('csrfToken') ?? '');

$toggleUrlPattern = $this->Url->build(
    ['prefix'=>false, 'controller'=>'NdisGoals', 'action'=>'toggleDashboard', '__ID__'],
    ['_full'=>true]
);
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
                            <button class="btn rf-btn" type="button" id="plFilterClear"><?= __('Clear') ?></button>
                            <?= $this->Form->button(__('Apply'), ['class' => 'btn rf-btn primary', 'type' => 'submit', 'id'=>'plFilterApply']) ?>
                        </div>
                        <?= $this->Form->end() ?>
                    </div>
                </div>

                <?php if ($role === 'admin'): ?>
                    <?= $this->Html->link(
                        __('+ New participant'),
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
                $goalsN = isset($p->ndis_goals) ? count($p->ndis_goals) : (int)($p->goals_count ?? 0);
                $tag    = $goalsN > 0 ? 'has-goals' : 'no-goals';
                $email  = $p->hasValue('account') ? ($p->account->email ?? '—') : ($p->email ?? '—');
                $firstInitial = strtoupper(mb_substr($p->first_name ?: ($name ?: 'P'), 0, 1));
                ?>
                <li class="pl-item card" data-name="<?= h(mb_strtolower($name)) ?>" data-tag="<?= h($tag) ?>">
                    <a
                        class="pl-link js-open-pv"
                        href="<?= $this->Url->build(['action' => 'view', $p->id]) ?>"
                        data-pv-url="<?= $this->Url->build(['action' => 'view', $p->id, '?' => ['modal' => 1]]) ?>"
                        data-name="<?= h($name ?: __('Participant')) ?>"
                    >
                        <div class="pl-avatar" aria-hidden="true"><?= $firstInitial ?></div>
                        <div class="pl-main">
                            <div class="pl-name"><?= h($name ?: __('(No name)')) ?></div>
                            <div class="pl-sub muted"><?= h($email) ?></div>
                            <div class="pl-chips">
                                <span class="chip"><?= __('Goals: {0}', $goalsN) ?></span>
                                <?php if (!empty($p->date_of_birth)): ?>
                                    <span class="chip chip-grey">
                                        <?= __('Dob: {0}', $this->Time->i18nFormat($p->date_of_birth, 'dd/MM/yyyy')) ?>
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
<div id="pvModal" class="modal-overlay" data-onclose="closePVModalViaHistory" style="display:none;">
    <div class="modal-content modal-xl">
        <header class="modal-header center-title">
            <h2 id="pvModalTitle" class="modal-title"><?= __('Participant Detail') ?></h2>
            <button type="button" class="modal-close ico-btn" data-close-modal="pvModal" aria-label="<?= h(__('Close')) ?>" title="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
            </button>
        </header>
        <div id="pvModalBody" class="modal-body is-pv"></div>
    </div>
</div>

<?php if ($role === 'admin'): ?>
    <?= $this->element('assign_guardian_modal', [
        'csrf'         => (string)($this->request->getAttribute('csrfToken') ?? ''),
        'allGuardians' => $allGuardians ?? [],
    ]) ?>
    <?= $this->element('assign_support_worker_modal', [
        'allSupportWorkers' => $allSupportWorkers ?? [],
        'csrf'              => (string)($this->request->getAttribute('csrfToken') ?? ''),
    ]) ?>
<?php endif; ?>

<style>
    #pvModal[style*="display: none"],
    #pvModal[hidden] { pointer-events: none !important; }

    .rf-error-summary{ margin:12px 0 0; padding:10px 12px; border:1px solid #ef4444; background:#fef2f2; border-radius:10px; display:flex; align-items:center; gap:8px; font-size:.95rem; }
    .rf-error-summary .icon{ font-weight:700; line-height:1; }
    .rf-error{ margin-top:6px; color:#b91c1c; font-size:.9rem; }
</style>

<script>
    (() => {
        var pvFetchCtl = null;
        let __pvLoading = false;

        function msOpen(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.show === 'function') return MS.show(el);
            if (typeof MS.open === 'function') return MS.open(el);
            el.style.display = 'flex';
        }
        function msClose(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.close === 'function') return MS.close(el);
            if (typeof MS.hide  === 'function') return MS.hide(el);
            el.style.display = 'none';
        }
        window.msOpen = msOpen; window.msClose = msClose;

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

        // live search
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

        // filters popover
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

        // ===== PV modal helpers =====
        function makePossessive(subject){
            const s = String(subject || '').trim();
            if (!s) return '<?= addslashes(__('Participant')) ?>’s details';
            return /s$/i.test(s) ? (s + '’ details') : (s + '’s details');
        }
        function setPvModalTitle(name){
            const el = document.getElementById('pvModalTitle');
            if (el) el.textContent = makePossessive(name);
        }
        window.setPvModalTitle = setPvModalTitle;

        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal]');
            if (closeBtn) {
                const id = closeBtn.getAttribute('data-close-modal');
                if (id === 'pvModal') closePVModalViaHistory(); else msClose(document.getElementById(id));
            }
            if (e.target.classList && e.target.classList.contains('modal-overlay')) {
                const id = e.target.id;
                if (id === 'pvModal') closePVModalViaHistory(); else msClose(e.target);
            }
        });

        function runScripts(container){
            if (!container) return;
            window.__pvLoadedScripts = window.__pvLoadedScripts || new Set();
            const nodes = container.querySelectorAll('script');
            nodes.forEach(old => {
                const t = (old.type || '').trim().toLowerCase();
                if (t && t !== 'text/javascript' && t !== 'application/javascript' && t !== 'module') return;

                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) {
                    if (name === 'id') continue;
                    s.setAttribute(name, value);
                }

                if (old.src) {
                    const key = old.src;
                    if (window.__pvLoadedScripts.has(key)) return;
                    window.__pvLoadedScripts.add(key);
                    s.async = false;
                    s.src = old.src;
                    document.body.appendChild(s);
                } else {
                    s.text = old.textContent || '';
                    document.body.appendChild(s);
                    setTimeout(() => { try { s.remove(); } catch(_) {} }, 0);
                }
            });
        }

        function openPVById(pid, tab, displayName) {
            try {
                const shell = document.getElementById('pvModal');
                const body  = document.getElementById('pvModalBody');
                const visible = shell && getComputedStyle(shell).display !== 'none';
                const curPid  = body?.querySelector('.pvm-shell')?.getAttribute('data-participant-id') || '';
                if (visible && curPid && String(curPid) === String(pid)) {
                    if (tab) {
                        body.querySelector('[data-pv-tab="'+tab+'"]')?.click?.();
                        body.querySelector('[data-tab="'+tab+'"]')?.click?.();
                    }
                    return;
                }
            } catch(_) {}

            if (__pvLoading) return;
            __pvLoading = true;

            const body  = document.getElementById('pvModalBody');
            const shell = document.getElementById('pvModal');
            if (!body || !shell) { __pvLoading = false; return; }

            try { pvFetchCtl?.abort(); } catch {}

            const effTab = (tab && String(tab).trim()) ? String(tab).trim() : 'overview';

            let url = '<?= $this->Url->build(['action' => 'view', '__ID__']) ?>'
                .replace('__ID__', String(pid)) + '?modal=1';
            if (effTab) url += '&tab=' + encodeURIComponent(effTab);

            setPvModalTitle(displayName || '<?= addslashes(__('Participant')) ?>');

            body.innerHTML = '<div class="pv-loading" style="padding:16px;">Loading…</div>';
            msOpen(shell);

            const targetHash = '#pv/' + pid + (effTab ? '/' + effTab : '');
            if (location.hash !== targetHash) {
                history.pushState({ pvId: String(pid) }, '', targetHash);
            }

            pvFetchCtl = new AbortController();
            const curCtl = pvFetchCtl;

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                signal: curCtl.signal,
                credentials: 'same-origin'
            })
                .then(async (r) => {
                    if (curCtl !== pvFetchCtl) return;
                    if (!r.ok) {
                        const raw = await r.text().catch(()=> '');
                        throw new Error('HTTP ' + r.status + ' ' + r.statusText + ' — ' + raw.slice(0,400));
                    }
                    return r.text();
                })
                .then((html) => {
                    if (curCtl !== pvFetchCtl) return;
                    if (!html || !/<\w+/i.test(html)) throw new Error('Empty response for PV.');
                    body.innerHTML = html;

                    runScripts(body);

                    if (!displayName) {
                        const found = body.querySelector('.pv-title')?.textContent?.trim();
                        if (found) setPvModalTitle(found);
                    }

                    if (effTab) {
                        body.querySelector('[data-pv-tab="'+effTab+'"]')?.click?.();
                        body.querySelector('[data-tab="'+effTab+'"]')?.click?.();
                    }
                })
                .catch((err) => {
                    if (curCtl !== pvFetchCtl) return;
                    console.error('[PV] load failed:', err);
                    const fallback = url.replace('?modal=1','');
                    body.innerHTML = '<div class="pv-error" style="padding:16px;"><?= h(__('Couldn’t load.')) ?> ' +
                        '<a href="'+fallback+'"><?= h(__('Open full page')) ?></a></div>';
                })
                .finally(() => { __pvLoading = false; });
        }
        window.openPVById = openPVById;

        function closePVModalViaHistory() {
            const pv = document.getElementById('pvModal');
            if (!pv) return;
            const pvRe = /^#pv\/\d+(?:\/[a-z]+)?$/i;
            if (pvRe.test(location.hash)) {
                history.replaceState(null, '', location.pathname + location.search);
            }
            msClose(pv);
        }
        window.closePVModalViaHistory = closePVModalViaHistory;

        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            const pv = document.getElementById('pvModal');
            if (!pv || getComputedStyle(pv).display === 'none') return;

            const openPop = pv.querySelector('[data-popover].open, .combo-list:not([hidden])');
            if (openPop) {
                if (openPop.classList.contains('combo-list')) {
                    openPop.hidden = true;
                    const combo = openPop.closest('.combo')?.querySelector('[role="combobox"]');
                    combo?.setAttribute('aria-expanded', 'false');
                } else {
                    openPop.classList.remove('open');
                    openPop.removeAttribute('data-popover');
                }
                e.stopPropagation();
                return;
            }

            const pvRe = /^#pv\/\d+(?:\/[a-z]+)?$/i;
            if (pvRe.test(location.hash)) {
                history.replaceState(null, '', location.pathname + location.search);
            }
            msClose(pv);
            e.stopPropagation();
        });

        (function(){
            const pv = document.getElementById('pvModal');
            if (!pv) return;
            const pvRe = /^#pv\/\d+(?:\/[a-z]+)?$/i;
            const clearHashIfHidden = () => {
                const isHidden = getComputedStyle(pv).display === 'none';
                if (isHidden && pvRe.test(location.hash)) {
                    history.replaceState(null, '', location.pathname + location.search);
                }
            };
            new MutationObserver(clearHashIfHidden).observe(pv, {
                attributes: true,
                attributeFilter: ['style', 'class']
            });
        })();

        // ----- Assign Guardian -----
        (function(){
            const $ = (sel, root=document)=>root.querySelector(sel);
            const assign = $('#assignModal');
            if (assign && assign.parentElement !== document.body) document.body.appendChild(assign);

            document.addEventListener('click', (e)=>{
                const btn = e.target.closest('.js-open-assign-guardian');
                if (!btn) return;

                const pid   = String(btn.getAttribute('data-participant-id') || '');
                const pname = String(btn.getAttribute('data-participant-name') || '');

                const pidInput = document.getElementById('am_participant_id');
                const label    = document.getElementById('am_participant_label');
                const relInput = document.getElementById('am_relationship');

                if (pidInput) pidInput.value = pid;
                if (label)    label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname || '');
                if (relInput) relInput.value = '';

                window.GuardianCombo?.resetForParticipant?.(pid);
                window.GuardianCombo?.openInitialListForParticipant?.(pid);

                if (assign) msOpen(assign);
            });
        })();

        // ----- Assign Support Worker -----
        (function(){
            const $ = (sel, root=document)=>root.querySelector(sel);
            const swModal = $('#assignSWModal');
            if (swModal && swModal.parentElement !== document.body) document.body.appendChild(swModal);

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
                if (swModal) msOpen(swModal);
                window.SWCombo?.openInitialListForParticipant?.(pid);
            });
        })();

        // list item -> open PV
        document.addEventListener('click', function(e){
            const a = e.target.closest('.js-open-pv');
            if (!a) return;
            e.preventDefault();

            const href = a.getAttribute('href') || '';
            const m = href.match(/\/(\d+)(?:$|\?)/);
            const pid = m ? m[1] : a.getAttribute('data-id') || '';
            const pname = a.getAttribute('data-name') || '';

            if (pid) openPVById(pid, undefined, pname);
        });

        // dashboard toggle
        (function bindDashboardToggle(){
            if (window.__pvmDashBound) return;
            window.__pvmDashBound = true;

            const ABS_TOGGLE_PATTERN = <?= json_encode($toggleUrlPattern) ?>;
            const CSRF_FALLBACK = <?= json_encode($csrf) ?>;

            function getCsrf(){
                const m = document.querySelector('meta[name="csrfToken"]');
                return (m && m.content) || CSRF_FALLBACK || '';
            }
            function resolveEndpoint(el){
                const ep = el.getAttribute('data-endpoint');
                if (ep) return ep;
                const id = (el.getAttribute('data-goal-id') || '').replace(/[^0-9]/g,'');
                if (!id) return '';
                return ABS_TOGGLE_PATTERN.replace('__ID__', id);
            }
            async function postToggle(url, checked){
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': getCsrf(),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ checked: !!checked })
                });
                let raw = '';
                try { raw = await res.clone().text(); } catch(_){}
                let data = {};
                try { data = JSON.parse(raw); } catch(_){}
                if (!res.ok || data?.success !== true) {
                    throw new Error('HTTP ' + res.status + (raw ? (' ' + raw) : ''));
                }
                return data;
            }
            async function handle(el){
                const url  = resolveEndpoint(el);
                const want = !!el.checked;
                try{
                    await postToggle(url, want);
                }catch(e){
                    console.error('[toggleDashboard] failed:', e);
                    el.checked = !want;
                    alert('Failed to save: ' + e.message);
                }
            }

            document.addEventListener('change', function(e){
                const el = e.target && e.target.closest && e.target.closest('.js-toggle-dashboard');
                if (!el) return;
                handle(el);
            }, true);

            const modalBody = document.getElementById('pvModalBody');
            if (modalBody) {
                modalBody.addEventListener('change', function(e){
                    const el = e.target && e.target.closest && e.target.closest('.js-toggle-dashboard');
                    if (!el) return;
                    handle(el);
                }, true);

                modalBody.addEventListener('click', function(e){
                    const el = e.target && e.target.closest && e.target.closest('.js-toggle-dashboard');
                    if (!el) return;
                    if (el.__pvm_click_lock__) return;
                    el.__pvm_click_lock__ = true;
                    setTimeout(()=>{ el.__pvm_click_lock__ = false; }, 0);
                    handle(el);
                }, true);
            }
        })();

        /**
         * Robust status update inside PV modal: supports repeated updates with auto-refresh.
         */
        (function bindPvStatusUpdates(){
            if (window.__PV_STATUS_UPDATE_BOUND__) return;
            window.__PV_STATUS_UPDATE_BOUND__ = true;

            const CSRF = <?= json_encode($csrf) ?>;

            function currentPvPid(){
                const el = document.querySelector('#pvModalBody .pvm-shell');
                return el?.getAttribute('data-participant-id') || '';
            }
            function currentPvTab(){
                const active = document.querySelector('#pvModalBody [data-tab].is-active') || document.querySelector('#pvModalBody .pvm-tabs .is-active[data-tab]');
                if (active && active.getAttribute) return active.getAttribute('data-tab') || '';
                const m = location.hash.match(/^#pv\/\d+\/([a-z0-9_-]+)/i);
                return m ? m[1] : '';
            }
            function pvRefreshCurrent(){
                const pid = currentPvPid();
                const tab = currentPvTab();
                if (pid) window.openPVById(pid, tab || undefined);
            }

            function extractActivityIdFrom(el){
                const idAttr = el.getAttribute('data-id');
                if (idAttr && /^\d+$/.test(idAttr)) return idAttr;
                const row = el.closest('[data-activity-id], tr, .activity-item, .card, li');
                const rid = row?.getAttribute('data-activity-id') || row?.dataset?.activityId || '';
                if (rid && /^\d+$/.test(rid)) return rid;
                const a = row?.querySelector('a[href*="/activities/view/"]');
                if (a){
                    const m = (a.getAttribute('href')||'').match(/\/activities\/view\/(\d+)/i);
                    if (m) return m[1];
                }
                return '';
            }

            async function postStatus(url, payload){
                const res = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': CSRF
                    },
                    body: JSON.stringify(payload)
                });
                const ct = res.headers.get('content-type') || '';
                if (!ct.includes('application/json')) {
                    const text = await res.text();
                    throw new Error(`Non-JSON response (HTTP ${res.status}). ${text.slice(0,200)}`);
                }
                const data = await res.json();
                if (!res.ok || !data?.success) throw new Error(data?.message || `HTTP ${res.status}`);
                return data;
            }

            document.addEventListener('change', async function(e){
                const sel = e.target && e.target.closest && e.target.closest('select.status-dropdown');
                if (!sel) return;

                const newStatus = sel.value;
                const original  = sel.getAttribute('data-original') || '';
                const explicitUrl = sel.getAttribute('data-url') || sel.dataset?.url || '';
                const id = sel.getAttribute('data-id') || extractActivityIdFrom(sel);

                let url = explicitUrl;
                if (!url && id) url = '/activities/update-status/' + encodeURIComponent(String(id));

                if (!url || !id) {
                    console.warn('[PV status update] missing url or id');
                    return;
                }

                try {
                    await postStatus(url, { status: newStatus });
                    sel.setAttribute('data-original', newStatus);
                    pvRefreshCurrent();
                } catch (err) {
                    console.error('[PV status update] failed:', err);
                    try { sel.value = original; } catch(_){}
                    alert('Update failed: ' + (err?.message || 'Unknown'));
                }
            }, true);
        })();

    })();
</script>

<script>
    (function PVM_RETURN_STABLE(){
        if (window.__PVM_RETURN_STABLE__) return; window.__PVM_RETURN_STABLE__ = true;

        const PV_BODY_SEL   = '#pvModalBody';
        const SHELL_SEL     = '.pvm-shell';
        const GOAL_LINKS    = 'a.pvm-goal-title-link, a.pvm-goal-arrow, a.js-new-activity, a.js-activity-view';

        let lastHandledHash = '';
        let hashTimer = null;

        function parsePvHash(){
            const m = location.hash.match(/^#pv\/(\d+)(?:\/([a-z0-9_-]+))?$/i);
            return m ? { id:m[1], tab:(m[2]||'').toLowerCase() } : null;
        }
        function lastTabGet(id){ try{ return sessionStorage.getItem('pvm:lastTab:'+String(id)) || ''; }catch(_){ return ''; } }
        function lastTabSet(id,tab){ try{ sessionStorage.setItem('pvm:lastTab:'+String(id), String(tab||'')); }catch(_){} }
        function setHash(id, tab, replace){
            const h = '#pv/'+String(id)+(tab?('/'+String(tab)):''), state = { pvId:String(id), tab:tab||'' };
            if (location.hash === h) return;
            if (replace) history.replaceState(state, '', h); else history.pushState(state, '', h);
        }
        function currentPid(){
            const domId = document.querySelector(SHELL_SEL)?.getAttribute('data-participant-id');
            if (domId) return domId;
            const h = parsePvHash(); return h?.id || '';
        }
        function buildBackUrl(href){
            try{ const u = new URL(href, window.location.origin);
                u.searchParams.set('back', location.pathname + location.search + location.hash);
                return u.toString();
            }catch(_){ return href; }
        }

        // Default to "overview" if no tab specified in hash
        function ensureFromHashImmediate(){
            const st = parsePvHash();
            if (!st) return;
            const tab = st.tab || 'overview';

            if (location.hash === lastHandledHash) return;
            lastHandledHash = location.hash;

            if (typeof window.openPVById === 'function') window.openPVById(st.id, tab);
        }

        function ensureFromHash(){
            if (hashTimer) clearTimeout(hashTimer);
            hashTimer = setTimeout(ensureFromHashImmediate, 10);
        }

        if (document.readyState !== 'loading') ensureFromHash();
        else document.addEventListener('DOMContentLoaded', ensureFromHash);
        window.addEventListener('pageshow', ensureFromHash);
        window.addEventListener('hashchange', ensureFromHash);

        document.addEventListener('click', function(e){
            const el = e.target.closest?.('[data-pv-tab],[data-tab]');
            if (!el) return;
            const tab = (el.getAttribute('data-pv-tab') || el.getAttribute('data-tab') || '').toLowerCase();
            if (!tab) return;
            const id = currentPid(); if (!id) return;
            lastTabSet(id, tab);
            setHash(id, tab, /*replace*/true);
            lastHandledHash = location.hash;
        }, true);

        function preGo(link, ev){
            if (ev && (ev.which === 2 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey)) {
                const pid = currentPid();
                if (pid){ lastTabSet(pid,'goals'); setHash(pid,'goals',/*replace*/true); lastHandledHash = location.hash; }
                link.href = buildBackUrl(link.href);
                return;
            }
            const pid = currentPid();
            if (pid){ lastTabSet(pid,'goals'); setHash(pid,'goals',/*replace*/true); lastHandledHash = location.hash; }
            window.location.assign(buildBackUrl(link.href));
        }

        document.addEventListener('click', function(e){
            const goalLink = e.target.closest?.('a.pvm-goal-title-link, a.pvm-goal-arrow');
            if (goalLink) { e.preventDefault(); preGo(goalLink, e); return; }

            const newAct = e.target.closest?.('a.js-new-activity');
            if (newAct) { e.preventDefault(); preGo(newAct, e); return; }

            const viewAct = e.target.closest?.('a.js-activity-view');
            if (viewAct) { e.preventDefault(); preGo(viewAct, e); return; }
        }, true);
    })();
</script>

<script>
    window.initGoalCreateForm = window.initGoalCreateForm || function initGoalCreateForm(root){
        const form = (root || document).querySelector('#goalCreateForm');
        if (!form) return;

        const fields = [
            form.querySelector('#goal-create-title'),
            form.querySelector('#goal-create-description')
        ].filter(Boolean);

        function hintFor(input){ return form.querySelector(`.char-hint[data-for="${input.id}"]`); }
        function hardCapToMax(el){
            const max = parseInt(el.getAttribute('maxlength')||'0',10);
            if(!max || el.value.length <= max) return;
            const pos = Math.min(max, el.selectionStart ?? el.value.length);
            el.value = el.value.slice(0, max);
            try { el.setSelectionRange(pos, pos); } catch(_){}
        }
        function updateHint(el){
            const max = parseInt(el.getAttribute('maxlength')||'0',10);
            const hint = hintFor(el);
            if (!max || !hint) return;
            const left = Math.max(0, max - el.value.length);
            hint.textContent = `${left} ${left === 1 ? 'character' : 'characters'} remaining`;
        }
        function attach(el){
            let composing = false;
            el.addEventListener('compositionstart', () => composing = true);
            el.addEventListener('compositionend',   () => { composing=false; hardCapToMax(el); updateHint(el); });
            el.addEventListener('input',            () => { if (!composing) { hardCapToMax(el); updateHint(el); } });
            updateHint(el);
        }

        fields.forEach(attach);
    };

    (() => {
        function openGoalAdd(pid) {
            // remove any old modal
            document.getElementById('goalCreateModal')?.remove();

            const backToHereWithPV =
                (window.location.href.split('#')[0]) + '#pv/' + String(pid || '') + '/goals';

            const url = '<?= $this->Url->build(['controller' => 'NdisGoals', 'action' => 'add']) ?>'
                + '?modal=1'
                + '&participant_id=' + encodeURIComponent(String(pid || ''))
                + '&redirect=' + encodeURIComponent(backToHereWithPV);

            fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
            })
                .then((r) => r.text())
                .then((html) => {
                    const tmp = document.createElement('div');
                    tmp.innerHTML = html.trim();

                    // 1) grab modal out of temp container
                    const modal = tmp.querySelector('#goalCreateModal');
                    if (!modal) {
                        console.error('[AddGoal] #goalCreateModal not found in response.');
                        return;
                    }

                    modal.setAttribute('data-remove-on-close', 'true');

                    // 2) put it in the document FIRST
                    document.body.appendChild(modal);

                    // 3) now run the scripts (now #goalCreateForm actually exists in document)
                    runScriptsFrom(tmp);
                    runScriptsFrom(modal);

                    // 4) open modal
                    if (window.msOpen) msOpen(modal); else modal.style.display = 'flex';

                    // 5) init helpers
                    if (window.initGoalCreateForm) window.initGoalCreateForm(modal);

                    const form = modal.querySelector('#goalCreateForm');
                    if (form && window.__bindGoalCreateGuard) {
                        window.__bindGoalCreateGuard(form);
                    }
                })
                .catch((err) => { console.error('Failed to load Add Goal modal.', err); });

            function runScriptsFrom(root) {
                root.querySelectorAll('script').forEach((oldScript) => {
                    const s = document.createElement('script');
                    for (const { name, value } of oldScript.attributes) {
                        s.setAttribute(name, value);
                    }
                    if (oldScript.src) {
                        s.src = oldScript.src;
                        s.async = false;
                    } else {
                        s.textContent = oldScript.textContent;
                    }
                    document.body.appendChild(s);
                });
            }
        }

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-open-goal-add');
            if (!btn) return;
            e.preventDefault();
            const pid = btn.getAttribute('data-participant-id') || '';
            openGoalAdd(pid);
        });
    })();
</script>
