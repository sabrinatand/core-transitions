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
                    <?= __('Dob: {0}',$this->Time->i18nFormat($p->date_of_birth, 'dd/MM/yyyy')) ?>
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
        var pvFetchCtl = null; // abort controller for PV fetch (var avoids TDZ)

        // --- modal stack helpers (support show/hide or show/close; fallback to style) ---
        function msOpen(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.show === 'function') { MS.show(el); return; }
            if (typeof MS.open === 'function') { MS.open(el); return; } // in case you add it later
            el.style.display = 'flex';
        }
        function msClose(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.close === 'function') { MS.close(el); return; }
            if (typeof MS.hide  === 'function') { MS.hide(el);  return; }
            el.style.display = 'none';
        }
        // make helpers available to other script blocks on the page
        window.msOpen  = msOpen;
        window.msClose = msClose;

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

        // ----- Debounced live search (main) -----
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

        // ----- Filters popover (main) -----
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
            openPopover(); // keep open (main UX)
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
            openPopover(); // keep open (main UX)
            queueSearch(0);
        });

        // ===== Branch improvements: PV modal open/close via hash/history =====
        function show(id){ const el = document.getElementById(id); if (el) el.style.display = 'flex'; }
        function hide(id){ const el = document.getElementById(id); if (el) el.style.display = 'none'; }

        document.addEventListener('click', function(e){
            const a = e.target.closest('.js-open-pv');
            if (!a) return;
            e.preventDefault();

            const href = a.getAttribute('href') || '';
            const m = href.match(/\/(\d+)(?:$|\?)/);
            const pid = m ? m[1] : a.getAttribute('data-id') || '';
            if (pid) openPVById(pid);
        });

        function parsePvHash() {
            const m = location.hash.match(/^#pv\/(\d+)(?:\/([a-z]+)|\?tab=([a-z]+))?$/i);
            return m ? { id: m[1], tab: (m[2] || m[3] || '').toLowerCase() } : null;
        }

        // open on load if hash present
        (function bootFromHash() {
            const h = parsePvHash();
            if (h) openPVById(h.id, h.tab);
        })();

        window.addEventListener('popstate', () => {
            const h = parsePvHash();
            const pv = document.getElementById('pvModal');
            if (h) { if (!pv || pv.style.display === 'none') openPVById(h.id, h.tab); }
            else if (pv) pv.style.display = 'none';
        });

        window.addEventListener('hashchange', () => {
            const h = parsePvHash();
            const pv = document.getElementById('pvModal');
            if (h) openPVById(h.id, h.tab);
            else if (pv) pv.style.display = 'none';
        });

        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal]');
            if (closeBtn) {
                const id = closeBtn.getAttribute('data-close-modal');
                if (id === 'pvModal') closePVModalViaHistory(); else hide(id);
            }
            if (e.target.classList && e.target.classList.contains('modal-overlay')) {
                const id = e.target.id;
                if (id === 'pvModal') closePVModalViaHistory(); else hide(id);
            }
        });

        // Guardian modal bridge (main-compatible)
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

                const m = document.getElementById('assignModal');
                if (m) msOpen(m);
            });
        })();

        // Support worker modal bridge (main-compatible)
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
                if (label) {
                    label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');
                }

                window.SWCombo?.resetForParticipant?.(pid);

                const m = document.getElementById('assignSWModal');
                if (m) msOpen(m);

                window.SWCombo?.openInitialListForParticipant?.(pid);
            });
        })();
        // Accept an optional tab and forward it to the server (and fallback-click if needed)
        function openPVById(pid, tab) {
            const body  = document.getElementById('pvModalBody');
            const shell = document.getElementById('pvModal');
            if (!body || !shell) return;

            // cancel any prior request
            try { pvFetchCtl?.abort(); } catch {}

            let url = '<?= $this->Url->build(['action' => 'view', '__ID__']) ?>'
                .replace('__ID__', String(pid)) + '?modal=1';
            if (tab) url += '&tab=' + encodeURIComponent(tab);

            // show loader and open shell
            body.innerHTML = '<div class="pv-loading" style="padding:16px;">Loading…</div>';
            msOpen(shell);

            // keep hash in sync so back button works
            const targetHash = '#pv/' + pid + (tab ? '/' + tab : '');
            if (location.hash !== targetHash) {
                history.pushState({ pvId: String(pid) }, '', targetHash);
            }

            // fetch with abort support
            pvFetchCtl = new AbortController();
            const curCtl = pvFetchCtl;

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                signal: curCtl.signal,
                credentials: 'same-origin'
            })
                .then(async (r) => {
                    if (curCtl !== pvFetchCtl) return; // superseded
                    if (!r.ok) {
                        const raw = await r.text().catch(()=>'');
                        throw new Error('HTTP ' + r.status + ' ' + r.statusText + ' — ' + raw.slice(0,400));
                    }
                    return r.text();
                })
                .then((html) => {
                    if (curCtl !== pvFetchCtl) return; // superseded
                    if (!html || !/<\w+/i.test(html)) throw new Error('Empty response for PV.');

                    body.innerHTML = html;

                    // if PV content doesn't auto-switch tabs, nudge it
                    if (tab) {
                        body.querySelector('[data-pv-tab="'+tab+'"]')?.click?.();
                        body.querySelector('[data-tab="'+tab+'"]')?.click?.();
                    }
                })
                .catch((err) => {
                    if (curCtl !== pvFetchCtl) return; // aborted/superseded is fine
                    console.error('[PV] load failed:', err);
                    const fallback = url.replace('?modal=1','');
                    body.innerHTML = '<div class="pv-error" style="padding:16px;"><?= h(__('Couldn’t load.')) ?> ' +
                        '<a href="'+fallback+'"><?= h(__('Open full page')) ?></a></div>';
                });
        }

        // --- ESC handling for PV modal ---
// Close in this order: any open popover inside PV → PV modal (and clear the #pv/... hash)
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;

            const pv = document.getElementById('pvModal');
            if (!pv) return;

            // Only handle if PV is currently visible
            const pvVisible = getComputedStyle(pv).display !== 'none';
            if (!pvVisible) return;

            // 1) If PV has an open popover/dropdown, close that first and stop here
            //    (covers things like comboboxes/lists inside PV content)
            const openPop = pv.querySelector('[data-popover].open, .combo-list:not([hidden])');
            if (openPop) {
                // If it's one of our combobox lists, fully hide + fix aria-expanded
                if (openPop.classList.contains('combo-list')) {
                    openPop.hidden = true;
                    const combo = openPop.closest('.combo')?.querySelector('[role="combobox"]');
                    combo?.setAttribute('aria-expanded', 'false');
                } else {
                    // Generic popover: remove .open; ModalStack (if present) will respect that
                    openPop.classList.remove('open');
                    openPop.removeAttribute('data-popover');
                }
                e.stopPropagation(); // don't let ESC bubble to the stack yet
                return;
            }

            // 2) No popover open → clear the hash and close the PV
            //    Clearing the hash first avoids a hash listener reopening it.
            const pvRe = /^#pv\/\d+(?:\/[a-z]+)?$/i;
            if (pvRe.test(location.hash)) {
                history.replaceState(null, '', location.pathname + location.search);
            }

            // Let ModalStack close it if available; otherwise fall back
            const MS = window.ModalStack || {};
            if (typeof MS.close === 'function') {
                MS.close(pv);
            } else if (typeof MS.hide === 'function') {
                MS.hide(pv);
            } else {
                pv.style.display = 'none';
            }

            e.stopPropagation(); // we handled it
        });
        // --- Safety net: if PV becomes hidden by anything (stack/scripts), drop the #pv/... hash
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

            // Observe style/class changes that may hide the modal
            new MutationObserver(clearHashIfHidden).observe(pv, {
                attributes: true,
                attributeFilter: ['style', 'class']
            });
        })();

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
            try { el.setSelectionRange(pos, pos); } catch(_) {}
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
</script>

<script>
    (() => {
        // Open Add Goal as a full modal returned by /NdisGoals/add?modal=1&participant_id=...
        function openGoalAdd(pid) {
            document.getElementById('goalCreateModal')?.remove(); // de-dup

            const url = '<?= $this->Url->build(['controller' => 'NdisGoals', 'action' => 'add']) ?>'
                + '?modal=1&participant_id=' + encodeURIComponent(String(pid || ''));

            fetch(url, {
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            })
                .then(async (r) => {
                    const txt = await r.text().catch(() => '');
                    if (!r.ok) {
                        console.error('[AddGoal] HTTP', r.status, r.statusText, 'Body:', txt.slice(0, 400));
                        throw new Error('http_' + r.status);
                    }
                    return txt;
                })
                .then((html) => {
                    const tmp = document.createElement('div');
                    tmp.innerHTML = html.trim();
                    const modal = tmp.querySelector('#goalCreateModal');
                    if (!modal) {
                        console.error('[AddGoal] #goalCreateModal not found in response. First 200 chars:', html.slice(0,200));
                        throw new Error('no_modal');
                    }
                    modal.setAttribute('data-remove-on-close', 'true');
                    document.body.appendChild(modal);
                    msOpen(modal);
                    if (window.initGoalCreateForm) window.initGoalCreateForm(modal);
                })
                .catch((err) => {
                    console.error('Failed to load Add Goal modal.', err);
                });
        }

        // Catch clicks from inside the Participant modal content (which is injected)
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-open-goal-add');
            if (!btn) return;
            e.preventDefault();
            const pid = btn.getAttribute('data-participant-id') || '';
            openGoalAdd(pid);
        });

    })();
</script>

<style>
    .rf-error-summary{ margin:12px 0 0; padding:10px 12px; border:1px solid #ef4444; background:#fef2f2; border-radius:10px; display:flex; align-items:center; gap:8px; font-size:.95rem; }
    .rf-error-summary .icon{ font-weight:700; line-height:1; }
    .rf-error{ margin-top:6px; color:#b91c1c; font-size:.9rem; }
</style>
<script>
    (function(){
        if (window.__goalCreateHandlerBound) return; // guard against double binding
        window.__goalCreateHandlerBound = true;

        document.addEventListener('submit', async (e) => {
            const form = e.target.closest('#goalCreateForm');
            if (!form) return;

            e.preventDefault();

            // --- clear/apply/summary helpers ---
            const clearErrors = () => {
                form.querySelectorAll('.rf-field.error').forEach(el => el.classList.remove('error'));
                form.querySelectorAll('.rf-error').forEach(el => el.remove());
                form.querySelector('#goalCreateErrorBar')?.remove();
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
                const actions = form.querySelector('.rf-actions') || form.lastElementChild;
                (actions?.parentNode || form).insertBefore(bar, actions || null);
            };

            clearErrors();

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: new FormData(form)
                });

                // be robust about parsing
                let data = {};
                let raw = '';
                try {
                    raw = await res.text();          // read once
                    data = JSON.parse(raw);          // try to parse JSON
                } catch (_) {
                    data = {};                       // not JSON – keep empty so we hit your summary
                    console.error('[goalCreate] Non-JSON response:', raw.slice(0, 500));
                }
                if (!res.ok || !data.success) {
                    if (data?.errors) applyErrors(data.errors);

                    const locked = !!form.querySelector('input[name="participant_id"][type="hidden"]');
                    const defaultMsg = '<?= h(__('There was a problem creating the goal.')) ?>';
                    let msg = data?.message || defaultMsg;

                    if (data?.code === 'max_active_goals') {
                        msg = locked
                            ? '<?= h(__('This participant already has 5 active goals. Please archive an existing goal before creating a new one.')) ?>'
                            : '<?= h(__('This participant already has 5 active goals. Please archive an existing goal or select a different participant.')) ?>';
                        form.querySelector('[name="participant_id"]')?.focus();
                    }
                    showSummary(msg);
                    return;
                }

                // success → force a full reload so Flash renders, then reopen PV on Goals tab
                const pid  = (form.querySelector('[name="participant_id"]')?.value || '').trim();

                // keep any existing filters/search on Participants
                const base = '<?= $this->Url->build(['controller' => 'Participants', 'action' => 'index']) ?>' + window.location.search;
                const hash = pid ? '#pv/' + encodeURIComponent(pid) + '/goals' : '';

                // add a cache-buster so navigation is never a “same-URL no-op”
                const sep   = base.includes('?') ? '&' : '?';
                const bust  = sep + '_r=' + Date.now();
                const dest  = base + bust + hash;

                document.getElementById('goalCreateModal')?.remove();
                window.location.assign(dest);


            } catch {
                showSummary('<?= h(__('Network error. Please try again.')) ?>');
            }
        });
    })();
</script>




