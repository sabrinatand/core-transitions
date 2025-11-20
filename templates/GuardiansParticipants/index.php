<?php
/**
 * View: GuardiansParticipants/index (Guardian assignment, ASW-style cards)
 *
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Account[] $participants
 * @var array<int,array{id:int,label:string}> $allGuardians
 */
$this->assign('title', __('Participant ⇆ Guardian Links'));

$csrf  = (string)($this->request->getAttribute('csrfToken') ?? '');
$qVal  = trim((string)($this->request->getQuery('q') ?? ''));
$status = (string)($this->request->getQuery('status') ?? 'all'); // all|has-guardians|no-guardians
$sort   = (string)($this->request->getQuery('sort')   ?? '');
?>

<section class="adb-shell container gp-shell" aria-label="<?= h(__('Connect Guardian')) ?>">
    <div class="page-heading">
        <h1 class="page-heading__title">
            <?= __('Connect Guardian') ?>
            <span class="muted" style="font-size:1.1rem;" data-accounts-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </h1>
        <p class="page-heading__sub muted" style="margin:.25rem 0 0;">
            <?= __('Link participants to their guardians. Use Filters to focus on who still needs a guardian.') ?>
        </p>
    </div>

    <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
        <?= $this->Form->create(null, [
            'type' => 'get',
            'url'  => ['action' => 'index'],
            'class'=> 'search-form',
            'role' => 'search',
            'id'   => 'gp-search-form',
            'autocomplete' => 'off'
        ]) ?>
        <?= $this->Form->hidden('status', ['value' => $status]) ?>
        <?= $this->Form->hidden('sort',   ['value' => $sort]) ?>

        <div class="search">
            <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
            <input
                class="search-input"
                type="search"
                name="q"
                id="gpSearchInput"
                value="<?= h($qVal) ?>"
                placeholder="<?= __('Search participants by name or email') ?>"
                aria-label="<?= __('Search participants by name or email') ?>"
                autocomplete="off"
                maxlength="60"
                style="min-width:260px;"
            />
        </div>
        <?= $this->Form->end() ?>

        <div class="filters-wrap" style="position:relative;">
            <button
                id="gpFiltersBtn"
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

            <div id="gpFilterPopover" class="filter-popover" aria-hidden="true" style="display:none;">
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'url'  => ['action' => 'index'],
                    'class'=> 'filter-form',
                    'id'   => 'gp-filter-form',
                    'autocomplete' => 'off'
                ]) ?>
                <?= $this->Form->hidden('q', ['value' => $qVal]) ?>

                <div class="filter-pop-grid">
                    <div class="form-group">
                        <?= $this->Form->control('status', [
                            'label'   => __('Status'),
                            'options' => [
                                'all'           => __('All'),
                                'has-guardians' => __('With guardians'),
                                'no-guardians'  => __('Without guardians'),
                            ],
                            'default' => $status,
                            'class'   => 'form-select',
                            'id'      => 'gp_status'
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
                            'default' => $sort,
                            'class'   => 'form-select',
                            'id'      => 'gp_sort'
                        ]) ?>
                    </div>
                </div>

                <div class="filter-pop-actions">
                    <button class="btn rf-btn" type="button" id="gpFilterClear"><?= __('Clear') ?></button>
                    <button class="btn rf-btn primary" type="submit" id="gpFilterApply"><?= __('Apply') ?></button>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>

    <?php
    // Normalise participants to an array so we can safely count + loop
    $participantsArr = [];
    if (is_array($participants)) {
        $participantsArr = $participants;
    } elseif ($participants instanceof Traversable) {
        foreach ($participants as $pp) {
            $participantsArr[] = $pp;
        }
    }
    $participantsEmpty = count($participantsArr) === 0;
    ?>

    <div id="gpContainer" data-gp-container>
        <?php if ($participantsEmpty): ?>
            <div class="asw-empty">
                <p class="asw-empty-text"><?= __('No participants found.') ?></p>
            </div>
        <?php else: ?>
            <div class="task-grid gp-task-grid">
                <?php foreach ($participantsArr as $p): ?>
                    <?php
                    $pid = (int)$p->id;
                    $participantLabel = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
                    if ($participantLabel === '') {
                        $participantLabel = (string)($p->email ?? ('#' . $pid));
                    }

                    /** @var array<int,array{guardian_id:int,first_name:?string,last_name:?string,email:string,relationship:?string}>|null $pg */
                    $pg = $p->participant_guardians ?? null;
                    $linksFromAssoc = $p->guardians ?? [];

                    // Normalise guardians so we can summarise consistently
                    $guardians = [];
                    if (!empty($pg)) {
                        foreach ($pg as $row) {
                            $guardians[] = [
                                'id'    => (int)($row['guardian_id'] ?? 0),
                                'name'  => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                                'email' => (string)($row['email'] ?? ''),
                                'rel'   => $row['relationship'] ?? null,
                                'raw'   => $row,
                                'mode'  => 'pg',
                            ];
                        }
                    } elseif (!empty($linksFromAssoc)) {
                        foreach ($linksFromAssoc as $g) {
                            $guardians[] = [
                                'id'    => (int)$g->id,
                                'name'  => trim(($g->first_name ?? '') . ' ' . ($g->last_name ?? '')),
                                'email' => (string)($g->email ?? ''),
                                'rel'   => $g->_joinData->relationship ?? null,
                                'raw'   => $g,
                                'mode'  => 'legacy',
                            ];
                        }
                    }

                    $hasLinks = !empty($guardians);

                    // Build summary like ASW cards ("John, Mary + (3)")
                    $gCount = count($guardians);
                    $gNames = [];
                    foreach ($guardians as $gRow) {
                        $label = $gRow['name'] !== '' ? $gRow['name'] : $gRow['email'];
                        if ($label !== '' && count($gNames) < 2) {
                            $gNames[] = $label;
                        }
                    }

                    if (!$hasLinks) {
                        $summary = __('No guardians yet');
                    } else {
                        $summary = sprintf(
                            '%s%s (%d)',
                            implode(', ', $gNames),
                            $gCount > count($gNames) ? ' +' : '',
                            $gCount
                        );
                    }

                    $statusLabel = $hasLinks ? __('Linked') : __('Needs guardian');
                    $statusClass = $hasLinks ? 'chip chip-green' : 'chip chip-grey';
                    ?>
                    <article
                        class="task-card gp-card"
                        data-participant-id="<?= $pid ?>"
                        role="button"
                        tabindex="0"
                        aria-expanded="false"
                    >
                        <span class="task-card-flag <?= $hasLinks ? 'flag-assigned' : 'flag-unassigned' ?>"></span>

                        <div class="task-card-top">
                            <div class="task-card-main">
                                <div class="task-card-title-row">
                                    <h2 class="task-card-title"><?= h($participantLabel) ?></h2>
                                </div>

                                <div class="task-card-sub muted">
                                    <?= h($summary) ?>
                                </div>

                                <div class="task-card-meta">
                                    <span class="<?= h($statusClass) ?> task-card-status">
                                        <?= h($statusLabel) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="task-card-actions">
                                <button
                                    class="btn rf-btn small js-open-add gp-connect-btn"
                                    type="button"
                                    data-participant-id="<?= $pid ?>"
                                    data-participant-name="<?= h($participantLabel) ?>"
                                >
                                    <?= $hasLinks
                                        ? __('Connect another guardian')
                                        : __('Connect guardian') ?>
                                </button>

                                <button
                                    class="task-card-toggle"
                                    type="button"
                                    aria-label="<?= h(__('View details')) ?>"
                                    aria-expanded="false"
                                >
                                    <span class="material-symbols-outlined">expand_more</span>
                                </button>
                            </div>
                        </div>

                        <div class="task-card-details" hidden>
                            <ul class="gp-list" id="list-<?= $pid ?>">
                                <?php if (!$hasLinks): ?>
                                    <li class="muted"><?= __('No guardians yet.') ?></li>
                                <?php else: ?>
                                    <?php foreach ($guardians as $gRow): ?>
                                        <?php
                                        $gid   = $gRow['id'];
                                        $name  = $gRow['name'];
                                        $email = $gRow['email'];
                                        $rel   = $gRow['rel'];
                                        $displayName = $name !== '' ? $name : $email;

                                        if ($gRow['mode'] === 'pg') {
                                            $accountUrl = $this->Url->build([
                                                'controller' => 'Accounts',
                                                'action'     => 'view',
                                                $gid,
                                            ]);
                                        } else {
                                            /** @var \App\Model\Entity\Account $entity */
                                            $entity = $gRow['raw'];
                                            $accountUrl = $this->Url->build([
                                                'controller' => 'Accounts',
                                                'action'     => 'view',
                                                $entity->id,
                                            ]);
                                        }
                                        ?>
                                        <li class="gp-item" data-gid="<?= $gid ?>">
                                            <div class="gp-left">
        <span class="asw-person-name">
            <?= h($name !== '' ? $name : ($row['email'] ?? '')) ?>
        </span>

                                                <?php if (!empty($row['email'])): ?>
                                                    <span class="asw-person-email muted">
                <?= h($row['email']) ?>
            </span>
                                                <?php endif; ?>

                                                <?php if ($rel): ?>
                                                    <span class="chip gp-rel-chip"><?= h($rel) ?></span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="gp-right">
                                                <button
                                                    class="btn rf-btn btn-remove js-remove"
                                                    type="button"
                                                    data-account-id="<?= $gid ?>"
                                                    data-participant-id="<?= (int)$p->id ?>"
                                                >
                                                    <?= __('Remove') ?>
                                                </button>
                                            </div>
                                        </li>


                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php
            $this->Paginator->options(['url' => ['action'=>'index','?' => $this->request->getQueryParams()]]);
            ?>
            <nav class="asw-pager" aria-label="<?= h(__('Pagination')) ?>">
                <ul class="asw-pagination">
                    <?= $this->Paginator->first('<< ' . __('first')) ?>
                    <?= $this->Paginator->prev('< ' . __('previous')) ?>
                    <?= $this->Paginator->numbers() ?>
                    <?= $this->Paginator->next(__('next') . ' >') ?>
                    <?= $this->Paginator->last(__('last') . ' >>') ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>

<style>
    /* Reuse the same card layout as Assign Support Workers.
       If you've already moved these into admin.css, you can remove this block. */
    .task-grid {
        display: flex;
        flex-direction: column;
        gap: 18px;
        margin-top: 18px;
    }
    .task-card {
        position: relative;
        background: #fff;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 2px 6px rgba(15,23,42,0.08);
        padding: 18px 24px 16px 30px;
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        cursor: pointer;
        transition: box-shadow .15s ease, transform .15s ease;
    }
    .task-card:hover {
        box-shadow: 0 6px 14px rgba(15,23,42,0.12);
        transform: translateY(-1px);
    }
    @media (min-width: 900px) {
        .task-card {
            flex: 1 1 calc(50% - 12px);
        }
    }
    .task-card-flag {
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 5px;
        border-radius: 10px 0 0 10px;
        background: #e5e7eb;
    }
    .task-card-flag.flag-assigned { background: #22c55e; }
    .task-card-flag.flag-unassigned { background: #fbbf24; }
    .task-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .task-card-main { min-width: 0; }
    .task-card-title-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        margin-bottom: 4px;
    }
    .task-card-title {
        font-size: 1.5rem;
        font-weight: 600;
        margin: 0;
    }
    .task-card-sub {
        font-size: 0.98rem;
        margin-bottom: 6px;
    }
    .task-card-meta { margin-top: 4px; }
    .task-card-status { font-size: 0.98rem; }
    .task-card-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .task-card-actions .btn.small {
        padding-inline: 14px;
        height: 32px;
        font-size: 0.85rem;
    }
    .task-card-toggle {
        border: none;
        background: none;
        color: grey;
        border-radius: 999px;
        width: 12px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .task-card-toggle:hover {
        background: none;
        color: darkgrey;
    }
    .task-card-toggle .material-symbols-outlined {
        font-size: 20px;
    }
    .task-card.is-open .task-card-toggle .material-symbols-outlined {
        transform: rotate(180deg);
    }
    .task-card-details {
        margin-top: 10px;
        border-top: 1px solid #e5e7eb;
        padding-top: 10px;
    }

    .gp-list {
        list-style:none;
        margin:0;
        padding:0;
        display:flex;
        flex-direction:column;
        gap:8px;
    }
    .gp-item {
        display:flex;
        justify-content:space-between;
        align-items:center;
        padding:10px 12px;
    }
    /* Stack name over email, like the design */
    .gp-left {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
    }

    /* Name: bold & dark */
    .gp-left .asw-person-name {
        font-size: 1rem;
        font-weight: 600;
        color: #111827;
    }

    /* Email: smaller & muted */
    .gp-left .asw-person-email {
        font-size: 0.94rem;
        color: #6b7280;
    }

    /* Optional: little spacing before the relationship chip */
    .gp-left .gp-rel-chip {
        margin-top: 4px;
    }

    .gp-right {
        display:flex;
        align-items:center;
        gap:10px;
    }
    .gp-rel-chip {
        background:#e5e7eb;
        font-size:.85rem;
        padding:2px 8px;
        border-radius:999px;
    }
    .gp-right .btn.btn-remove {
        border-radius: 999px;
        border: 1px solid #b91c1c;
        background: transparent;
        color: #b91c1c;
        height: 10px;
        padding: 4px 14px;
        font-size: 0.9rem;
        line-height: 1;
        font-weight: 500;
        letter-spacing: 0.03em;
        box-sizing: border-box;
    }

    .gp-right .btn.btn-remove:hover {
        background: #fee2e2;
        border-color: #b91c1c;
        color: #7f1d1d;
    }

    .asw-empty {
        margin-top:30px;
        text-align:center;
    }
    .asw-empty-text {
        color:#6b7280;
        font-size:1rem;
    }
</style>

<?php
echo $this->element('assign_guardian_modal', [
    'csrf'         => $csrf,
    'allGuardians' => $allGuardians,
]);
?>

<script>
    /* === Expand/collapse behaviour for guardian task cards (same as ASW) === */
    (function () {
        const OPEN_KEY = 'gp.openPid';
        const EXP_KEY  = 'gp.expanded';
        const SCROLL   = 'gp.scrollY';

        function remember(pid, expanded = true){
            if (!pid) return;
            sessionStorage.setItem(OPEN_KEY, String(pid));
            sessionStorage.setItem(EXP_KEY,  expanded ? 'true' : 'false');
            sessionStorage.setItem(SCROLL,   String(window.scrollY || 0));
        }

        function rememberBy(el, expanded = true){
            const card = el && el.closest ? el.closest('.task-card') : null;
            remember(card?.dataset?.participantId || '', expanded);
        }

        function setOpenState(card, expanded){
            if (!card) return;
            const details = card.querySelector('.task-card-details');
            const toggle  = card.querySelector('.task-card-toggle');
            if (!details) return;

            if (expanded){
                details.removeAttribute('hidden');
                card.classList.add('is-open');
                card.setAttribute('aria-expanded','true');
                toggle?.setAttribute('aria-expanded','true');
            } else {
                details.setAttribute('hidden','hidden');
                card.classList.remove('is-open');
                card.setAttribute('aria-expanded','false');
                toggle?.setAttribute('aria-expanded','false');
            }
        }

        function restore(){
            const pid = sessionStorage.getItem(OPEN_KEY);
            if (!pid) return;
            const sel = `.task-card[data-participant-id="${(window.CSS&&CSS.escape)?CSS.escape(pid):pid}"]`;
            const card = document.querySelector(sel);
            if (!card) return;

            const expanded = sessionStorage.getItem(EXP_KEY) === 'true';
            setOpenState(card, expanded);

            const y = parseInt(sessionStorage.getItem(SCROLL) || '0', 10);
            if (!Number.isNaN(y)) setTimeout(()=>window.scrollTo(0,y), 0);
        }

        window.GPState = { remember, rememberBy, restore, setOpenState };

        function toggleDetails(card){
            if (!card) return;
            const details = card.querySelector('.task-card-details');
            const toggle  = card.querySelector('.task-card-toggle');
            if (!details) return;

            const isOpen = !details.hasAttribute('hidden');
            setOpenState(card, !isOpen);

            try {
                const pid = card.dataset?.participantId || '';
                if (pid) remember(pid, !isOpen);
            } catch(_){}
        }

        document.addEventListener('click', function (e) {
            const toggleBtn = e.target.closest('.task-card-toggle');
            if (toggleBtn) {
                e.preventDefault();
                e.stopPropagation();
                toggleDetails(toggleBtn.closest('.task-card'));
                return;
            }

            const card = e.target.closest('.task-card');
            if (!card) return;

            if (e.target.closest('.gp-connect-btn') ||
                e.target.closest('.js-remove') ||
                e.target.closest('a')) {
                return;
            }

            toggleDetails(card);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const card = e.target.closest('.task-card');
            if (!card) return;
            if (e.target.closest('button, a, input, select, textarea')) return;
            e.preventDefault();
            toggleDetails(card);
        });

        window.addEventListener('pageshow', () => { try { restore(); } catch(_){ } });
        document.addEventListener('DOMContentLoaded', () => { try { restore(); } catch(_){ } });
    })();

    /* === Search + Filter behaviour (mirrors ASW behaviour) === */
    (() => {
        const searchForm  = document.getElementById('gp-search-form');
        const searchInput = document.getElementById('gpSearchInput');

        const filtersBtn  = document.getElementById('gpFiltersBtn');
        const popover     = document.getElementById('gpFilterPopover');
        const filterForm  = document.getElementById('gp-filter-form');
        const clearBtn    = document.getElementById('gpFilterClear');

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
        const hStatus = ensureHidden('status');
        const hSort   = ensureHidden('sort');

        let debounceTimer = null;
        let composing = false;
        let inFlight = null;

        function queueSearch(delay){
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, delay);
        }

        function runSearch(){
            if (!searchForm) return;

            const fd = new FormData(searchForm);
            const base = searchForm.getAttribute('action') || window.location.pathname;
            const params = new URLSearchParams();
            for (const [k,v] of fd.entries()) params.set(k, String(v));
            params.set('page','1');
            const fetchUrl = base + '?' + params.toString();

            const clean = new URLSearchParams();
            if (fd.get('q'))      clean.set('q', String(fd.get('q')));
            if (fd.get('status')) clean.set('status', String(fd.get('status')));
            if (fd.get('sort'))   clean.set('sort', String(fd.get('sort')));
            clean.set('page','1');
            const cleanUrl = base + '?' + clean.toString();

            if (inFlight) inFlight.abort();
            inFlight = new AbortController();

            fetch(fetchUrl, { headers:{'X-Requested-With':'XMLHttpRequest'}, signal:inFlight.signal })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const newWrap = doc.querySelector('[data-gp-container]');
                    const curWrap = document.querySelector('[data-gp-container]');
                    if (newWrap && curWrap) curWrap.replaceWith(newWrap);

                    const newCounter = doc.querySelector('[data-accounts-counter]');
                    const curCounter = document.querySelector('[data-accounts-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    history.replaceState(null, '', cleanUrl);

                    try { window.GPState?.restore(); } catch(_){}
                })
                .catch(err => {
                    if (err.name !== 'AbortError') searchForm.submit();
                });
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
            popover.setAttribute('aria-hidden','false');
            filtersBtn?.setAttribute('aria-expanded', 'true');
            (popover.querySelector('select, input, button') || popover).focus();
        }
        function closePopover(){
            if (!popover) return;
            popover.style.display = 'none';
            popover.setAttribute('aria-hidden','true');
            filtersBtn?.setAttribute('aria-expanded', 'false');
        }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            const open = popover && getComputedStyle(popover).display !== 'none';
            if (open) closePopover(); else openPopover();
        });
        document.addEventListener('click', (e) => {
            if (!popover || getComputedStyle(popover).display === 'none') return;
            if (e.target.closest('#gpFilterPopover') || e.target.closest('#gpFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            if (hStatus) hStatus.value = filterForm.querySelector('[name="status"]')?.value || 'all';
            if (hSort)   hSort.value   = filterForm.querySelector('[name="sort"]')?.value   || '';
            closePopover();
            queueSearch(0);
        });

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            const selStatus = filterForm.querySelector('[name="status"]');
            const selSort   = filterForm.querySelector('[name="sort"]');
            if (selStatus) selStatus.value = 'all';
            if (selSort)   selSort.value   = '';
            if (hStatus) hStatus.value = 'all';
            if (hSort)   hSort.value   = '';
            closePopover();
            queueSearch(0);
        });
    })();

    /* === Unlink logic (unchanged, works with new markup) === */
    (() => {
        if (window.__GP_REMOVE_WIRED_CAPTURE__) return;
        window.__GP_REMOVE_WIRED_CAPTURE__ = true;

        const CSRF       = <?= json_encode($csrf) ?>;
        const UNLINK_URL = <?= json_encode($this->Url->build(['controller'=>'GuardiansParticipants','action'=>'unlink'])) ?>;
        const T_REMOVE_Q      = <?= json_encode(__('Remove this link?')) ?>;
        const T_FAILED_REMOVE = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_NONE_YET      = <?= json_encode(__('No guardians yet.')) ?>;

        const confirmModal = (message) => {
            if (window.confirmViaAppModal) {
                // Use the same helper as Assign Support Workers
                return window.confirmViaAppModal(message, {
                    title: <?= json_encode(__('Confirm removal')) ?>,
                    okText: <?= json_encode(__('Remove')) ?>,
                    cancelText: <?= json_encode(__('Cancel')) ?>
                });
            }
            // Fallback if helper is not available
            return Promise.resolve(window.confirm(message));
        };


        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.js-remove');
            if (!btn) return;
            e.preventDefault(); e.stopPropagation(); e.stopImmediatePropagation();

            const ok = await confirmModal(T_REMOVE_Q);
            if (!ok) return;

            const gid = btn.getAttribute('data-account-id');
            const pid = btn.getAttribute('data-participant-id');
            const li  = btn.closest('.gp-item');
            const ul  = li?.closest('.gp-list');

            try{
                const res = await fetch(UNLINK_URL, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': CSRF,
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({ account_id: gid, participant_id: pid }).toString()
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok) { alert(T_FAILED_REMOVE); return; }

                li?.remove();
                if (ul && !ul.querySelector('.gp-item')) {
                    const pl = document.createElement('li');
                    pl.className = 'muted';
                    pl.textContent = T_NONE_YET;
                    ul.appendChild(pl);
                }
            } catch(err){
                console.error('[gp unlink] error', err);
                alert(T_FAILED_REMOVE);
            }
        }, true);
    })();
</script>
