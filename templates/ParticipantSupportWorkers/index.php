<?php
/**
 * View: ParticipantSupportWorkers/index (ASW clean version)
 *
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|array<\App\Model\Entity\Account> $participants
 * @var array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * @var string $csrf
 */
$this->assign('title', __('Assign Support Workers'));

// IMPORTANT: echo the modal so it's in the DOM
echo $this->element('assign_support_worker_modal', [
    'allSupportWorkers' => $allSupportWorkers ?? [],
    'csrf'              => $csrf ?? '',
]);

$today = new DateTimeImmutable('today');
$csrf  = (string)($csrf ?? $this->request->getAttribute('csrfToken') ?? '');

$getVal = static function ($src, array $keys) {
    foreach ($keys as $k) {
        if ($src === null) {
            continue;
        }
        if (is_array($src) && array_key_exists($k, $src)) {
            return $src[$k];
        }
        if (is_object($src)) {
            if (method_exists($src, 'get') && $src->get($k) !== null) {
                return $src->get($k);
            }
            if (isset($src->$k)) {
                return $src->$k;
            }
        }
    }

    return null;
};
$toDate = static function ($v): ?DateTimeImmutable {
    if ($v instanceof DateTimeInterface) {
        return DateTimeImmutable::createFromInterface($v);
    }
    if ($v === null) {
        return null;
    }

    // handle timestamps or numeric strings (rare, but cheap to support)
    if (is_int($v) || (is_string($v) && ctype_digit($v))) {
        try {
            return (new DateTimeImmutable('@' . (string)$v))
                ->setTimezone(new DateTimeZone(date_default_timezone_get()));
        } catch (Throwable $e) {
            /* fall through */
        }
    }

    $s = trim((string)$v);
    if ($s === '' || $s === '0000-00-00' || $s === '0000-00-00 00:00:00') {
        return null;
    }

    // Try common formats first (your data shows 21/9/25 etc.)
    $formats = [
        'Y-m-d',
        'Y-m-d H:i:s',
        'd/m/Y',
        'd/m/y',   // <-- 21/9/25 -> 2025-09-21
        'j/n/Y',
        'j/n/y',
        'n/j/Y',
        'n/j/y',
        'd-m-Y',
        'd-m-y',
    ];
    foreach ($formats as $f) {
        $dt = DateTimeImmutable::createFromFormat($f, $s);
        if ($dt !== false) {
            return $dt;
        }
    }

    // Last chance: let PHP try to parse it heuristically
    try {
        return new DateTimeImmutable($s);
    } catch (Throwable $e) {
        return null;
    }
};

$fmtDate = static fn(?DateTimeImmutable $d): string => $d ? $d->format('d/m/Y') : '—';
$fmtDT   = static fn(?DateTimeImmutable $d): string => $d ? $d->format('d/m/Y, h:i a') : '—';
$DEV = (isset($_GET['debug']) && $_GET['debug'] === 'psw'); // visit ?debug=psw to see dumps


$status = (string)($this->request->getQuery('status') ?? 'all'); // all | has-sw | no-sw
$sort   = (string)($this->request->getQuery('sort')   ?? '');    // '' | name_asc | name_desc | newest | oldest
?>
<section class="adb-shell container gp-shell" aria-label="<?= h(__('Assign Support Workers')) ?>">
    <div class="page-heading">
        <h1 class="page-heading__title">
            <?= __('Assign Support Workers') ?>
            <span class="muted" style="font-size:1.1rem;" data-accounts-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </h1>
        <p class="page-heading__sub muted" style="margin:.25rem 0 0;">
            <?= __('Select a participant to assign or remove support workers. Use Filters to focus on who needs attention.') ?>
        </p>
    </div>

    <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
        <?= $this->Form->create(null, [
            'type' => 'get',
            'url'  => ['action' => 'index'],
            'class' => 'search-form',
            'role' => 'search',
            'id'   => 'asw-search-form',
            'autocomplete' => 'off',
        ]) ?>
        <?= $this->Form->hidden('status', ['value' => $status]) ?>
        <?= $this->Form->hidden('sort', ['value' => $sort]) ?>

        <div class="search">
            <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
            <input
                class="search-input"
                type="search"
                name="q"
                id="aswSearchInput"
                value="<?= h($this->request->getQuery('q') ?? '') ?>"
                placeholder="<?= __('Search participants by name') ?>"
                aria-label="<?= __('Search participants by name') ?>"
                autocomplete="off"
                maxlength="60"
                style="min-width:260px;"
            />
        </div>
        <?= $this->Form->end() ?>

        <div class="filters-wrap" style="position:relative;">
            <button
                id="aswFiltersBtn"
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

            <div id="aswFilterPopover" class="filter-popover" aria-hidden="true" style="display:none;">
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'url'  => ['action' => 'index'],
                    'class' => 'filter-form',
                    'id'   => 'asw-filter-form',
                    'autocomplete' => 'off',
                ]) ?>
                <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                <div class="filter-pop-grid">
                    <div class="form-group">
                        <?= $this->Form->control('status', [
                            'label'   => __('Status'),
                            'options' => [
                                'all'   => __('All'),
                                'has-sw' => __('With support workers'),
                                'no-sw' => __('Without support workers'),
                            ],
                            'default' => $status,
                            'class'   => 'form-select',
                            'id'      => 'asw_status',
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
                            'id'      => 'asw_sort',
                        ]) ?>
                    </div>
                </div>

                <div class="filter-pop-actions">
                    <button class="btn rf-btn" type="button" id="aswFilterClear"><?= __('Clear') ?></button>
                    <button class="btn rf-btn primary" type="submit" id="aswFilterApply"><?= __('Apply') ?></button>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>

    <?php
    // Normalise participants so we can safely count + loop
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

    <div id="aswContainer" data-asw-container>
        <?php if ($participantsEmpty) : ?>
            <div class="asw-empty">
                <p class="asw-empty-text"><?= __('No participants found.') ?></p>
            </div>
        <?php else : ?>
            <div class="asw-grid task-grid">
                <?php foreach ($participantsArr as $p) : ?>
                    <?php
                    $pid   = (int)$p->id;
                    $pname = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: ($p->email ?? '#' . $pid);
                    $links = $p->support_workers ?? [];
                    $hasLinks = !empty($links);

                    // summary + counts
                    $swCount = 0;
                    $swNames = [];
                    if ($hasLinks && is_iterable($links)) {
                        foreach ($links as $L) {
                            $swCount++;
                            $fn = trim((string)($getVal($L, ['first_name']) ?? ''));
                            $ln = trim((string)($getVal($L, ['last_name'])  ?? ''));
                            $nm = trim($fn . ' ' . $ln);
                            if ($nm === '') {
                                $nm = (string)($getVal($L, ['email']) ?? '');
                            }
                            if ($nm !== '' && count($swNames) < 2) {
                                $swNames[] = $nm;
                            }
                        }
                    }
                    if (!$hasLinks) {
                        $summary = __('No support workers yet');
                    } else {
                        $summary = sprintf(
                            '%s (%d)',
                            implode(', ', $swNames) . ( $swCount > count($swNames) ? ' +' : ''),
                            $swCount,
                        );
                    }

                    $statusLabel = $hasLinks ? __('Assigned') : __('Needs assignment');
                    $statusClass = $hasLinks ? 'chip chip-green' : 'chip chip-grey';


                    ?>
                    <article
                        class="asw-card task-card"
                        data-participant-id="<?= $pid ?>"
                        role="button"
                        tabindex="0"
                        aria-expanded="false"
                    >
                        <span class="task-card-flag <?= $hasLinks ? 'flag-assigned' : 'flag-unassigned' ?>"></span>

                        <div class="task-card-top">
                            <div class="task-card-main">
                                <div class="task-card-title-row">
                                    <h2 class="task-card-title"><?= h($pname) ?></h2>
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
                                <!-- ALWAYS allow assigning more -->
                                <button
                                    class="btn rf-btn small js-open-add js-open-psw-add psv-connect-btn"
                                    data-participant-id="<?= $pid ?>"
                                    data-participant-name="<?= h($pname) ?>"
                                    type="button"
                                >
                                    <?= $hasLinks
                                        ? __('Assign another support worker')
                                        : __('Assign support worker') ?>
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
                            <ul class="asw-list" id="swlist-<?= $pid ?>">
                                <?php if (empty($links)) : ?>
                                    <li class="asw-list-empty"><?= __('No support workers yet.') ?></li>
                                <?php else : ?>
                                    <?php foreach ($links as $L) : ?>
                                        <?php
                                        $accountId = (int)($getVal($L, ['account_id','id']) ?? 0);
                                        $firstName = (string)($getVal($L, ['first_name']) ?? '');
                                        $lastName  = (string)($getVal($L, ['last_name'])  ?? '');
                                        $email     = (string)($getVal($L, ['email'])      ?? '');
                                        $display   = trim($firstName . ' ' . $lastName) ?: ($email ?: '#' . $accountId);
                                        $linkId    = (int)($getVal($L, ['link_id']) ?? 0);

                                        // Robust read: direct fields → _joinData → common SQL aliases
                                        $J = $getVal($L, ['_joinData']) ?? null;

                                        $aliases = [
                                            'id'         => ['ParticipantSupportWorkers__id', 'psw_id', 'assignment_id', 'link_id'],
                                            'start_date' => ['ParticipantSupportWorkers__start_date', 'psw_start_date', 'start', 'startAt', 'start_at'],
                                            'end_date'   => ['ParticipantSupportWorkers__end_date', 'psw_end_date', 'end', 'endAt', 'end_at'],
                                            'created'    => ['ParticipantSupportWorkers__created', 'psw_created'],
                                            'modified'   => ['ParticipantSupportWorkers__modified', 'psw_modified', 'updated', 'updated_at'],
                                        ];

                                        $firstHit = static function ($src, array $keys, $fallback = null) use ($getVal) {
                                            foreach ($keys as $k) {
                                                $v = $getVal($src, [$k]);
                                                if ($v !== null) {
                                                    return $v;
                                                }
                                            }
                                            return $fallback;
                                        };

                                        // link id (prefer direct, then _joinData, then aliases)
                                        if (empty($linkId)) {
                                            $linkId = (int)(
                                                $firstHit($L, ['link_id', ...$aliases['id']]) ??
                                                $firstHit($J, ['id']) ??
                                                0
                                            );
                                        }

                                        // dates: direct → joinData → aliases
                                        $startRaw = $firstHit($L, ['start_date', 'startDate'])
                                            ?? $firstHit($J, ['start_date', 'startDate'])
                                            ?? $firstHit($L, $aliases['start_date']);

                                        $endRaw   = $firstHit($L, ['end_date', 'endDate'])
                                            ?? $firstHit($J, ['end_date', 'endDate'])
                                            ?? $firstHit($L, $aliases['end_date']);

                                        $createdRaw = $firstHit($L, ['created', 'created_at'])
                                            ?? $firstHit($J, ['created', 'created_at'])
                                            ?? $firstHit($L, $aliases['created']);

                                        $modifiedRaw = $firstHit($L, ['modified', 'modified_at', 'updated', 'updated_at'])
                                            ?? $firstHit($J, ['modified', 'modified_at', 'updated', 'updated_at'])
                                            ?? $firstHit($L, $aliases['modified']);

                                        $startDt    = $toDate($startRaw);
                                        $endDt      = $toDate($endRaw);
                                        $createdDt  = $toDate($createdRaw);
                                        $modifiedDt = $toDate($modifiedRaw);

                                        // raw hover text
                                        $startTitle = $startRaw !== null ? (string)$startRaw : '∅';
                                        $endTitle   = $endRaw   !== null ? (string)$endRaw   : '∅';

                                        $accountUrl = $this->Url->build([
                                            'controller' => 'Accounts',
                                            'action'     => 'view',
                                            $accountId,
                                            '?' => array_filter([
                                                'assignment_id'  => $linkId ?: null,
                                                'participant_id' => $pid ?: null,
                                            ]),
                                        ]);
                                        ?>

                                        <?php if ($DEV): ?>
                                            <details style="margin:.5rem 0;">
                                                <summary><strong>DEV:</strong> Dump for <?= h($display) ?> (link_id <?= h((string)$linkId) ?>)</summary>
                                                <pre style="white-space:pre-wrap;font-size:.9rem;"><?php
                                                    $dumpEntity = (is_object($L) && method_exists($L, 'toArray')) ? $L->toArray() : (array)$L;
                                                    $dumpJoin   = (is_object($J) && method_exists($J, 'toArray')) ? $J->toArray() : (array)$J;
                                                    echo h(print_r(['entity' => $dumpEntity, '_joinData' => $dumpJoin], true));
                                                    ?></pre>
                                            </details>
                                        <?php endif; ?>
                                        <li class="asw-item sw-item" data-link-id="<?= $linkId ?>" data-swid="<?= $accountId ?>">
                                            <div class="asw-left">
                                                <a class="asw-person" href="<?= $accountUrl ?>">
                                                    <span class="asw-person-name"><?= h($display) ?></span>
                                                    <?php if ($email !== '') : ?>
                                                        <span class="asw-person-email"><?= h($email) ?></span>
                                                    <?php endif; ?>
                                                </a>
                                            </div>

                                            <div class="asw-right">
                                                <span class="asw-chip" title="raw: <?= h($startTitle) ?>"><?= __('Start:') ?> <?= h($fmtDate($startDt)) ?></span>
                                                <?php
                                                // Friendly text + tooltip when no end date is set
                                                $endText = $endDt ? $fmtDate($endDt) : __('Until unassigned');
                                                $endTip  = $endDt ? ('raw: ' . (string)$endTitle) : __('No end date — remains until unassigned');
                                                ?>
                                                <span class="asw-chip" title="<?= h($endTip) ?>">
                                                    <?= __('End:') ?> <?= h($endText) ?>
                                                </span>

                                                <button
                                                    class="btn rf-btn btn-remove js-psw-remove"
                                                    type="button"
                                                    data-link-id="<?= $linkId ?>"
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

            <?php $this->Paginator->options(['url' => ['action' => 'index', '?' => $this->request->getQueryParams()]]); ?>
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
    .task-card-main {
        min-width: 0;
    }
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
    .task-card-meta {
        margin-top: 4px;
    }
    .task-card-status {
        font-size: 0.98rem;
    }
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
    .asw-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .asw-list-empty {
        font-size: 0.95rem;
        color: #6b7280;
    }

    .asw-person-name {
        font-size: 1rem;
        font-weight: 500;
    }
    .asw-person-email {
        font-size: 0.95rem;
    }

    .asw-chip {
        display: inline-flex;
        align-items: center;
        font-size: 0.95rem;
    }

    .asw-link,
    .asw-link--danger {
        font-size: 0.95rem;
    }

    .asw-empty {
        margin-top: 30px;
        text-align: center;
    }
    .asw-empty-text {
        color: #6b7280;
        font-size: 1rem;
    }
    .asw-right .btn.btn-remove {
        border-radius: 999px;
        border: 1px solid #b91c1c;
        background: transparent;
        color: #b91c1c;
        height: 20px;
        padding: 4px 10px;
        font-size: 1rem;
        line-height: 1;
        font-weight: 500;
        letter-spacing: 0.03em;
        box-sizing: border-box;
    }

    .asw-right .btn.btn-remove:hover {
        background: #fee2e2;
        border-color: #b91c1c;
        color: #7f1d1d;
    }


</style>

<script>
    (function(){
        const OPEN_KEY = 'asw.openPid';
        const EXP_KEY  = 'asw.expanded';
        const SCROLL   = 'asw.scrollY';

        function remember(pid, expanded=true){
            if(!pid) return;
            sessionStorage.setItem(OPEN_KEY, String(pid));
            sessionStorage.setItem(EXP_KEY,  expanded ? 'true' : 'false');
            sessionStorage.setItem(SCROLL,   String(window.scrollY || 0));
        }

        function rememberBy(el, expanded=true){
            const card = el && el.closest ? el.closest('.asw-card') : null;
            remember(card?.dataset?.participantId || '', expanded);
        }

        function setOpenState(card, expanded){
            if(!card) return;
            const details = card.querySelector('.task-card-details');
            const toggle  = card.querySelector('.task-card-toggle');
            if(!details) return;

            if(expanded){
                details.removeAttribute('hidden');
                card.classList.add('is-open');
                card.setAttribute('aria-expanded','true');
                toggle?.setAttribute('aria-expanded','true');
            }else{
                details.setAttribute('hidden','hidden');
                card.classList.remove('is-open');
                card.setAttribute('aria-expanded','false');
                toggle?.setAttribute('aria-expanded','false');
            }
        }

        function restore(){
            const pid = sessionStorage.getItem(OPEN_KEY);
            if(!pid) return;
            const sel = `.asw-card[data-participant-id="${(window.CSS&&CSS.escape)?CSS.escape(pid):pid}"]`;
            const card = document.querySelector(sel);
            if(!card) return;

            const expanded = sessionStorage.getItem(EXP_KEY) === 'true';
            setOpenState(card, expanded);

            const y = parseInt(sessionStorage.getItem(SCROLL) || '0', 10);
            if(!Number.isNaN(y)) setTimeout(()=>window.scrollTo(0,y), 0);
        }

        // expose helpers
        window.ASWState = { remember, rememberBy, restore, setOpenState };
    })();
</script>


<script>
    /* ===== Keep your existing hooks for modal + removal ===== */
    (function(){
        const CSRF = <?= json_encode($csrf ?? '') ?> || (document.querySelector('meta[name="csrfToken"]')?.content || '');
        const T_FAILED_REM  = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_REMOVE_Q    = <?= json_encode(__('Remove this link?')) ?>;
        const $ = (s,r=document)=>r.querySelector(s);

        if (!window.msOpen)  window.msOpen  = el => { if (!el) return; (window.ModalStack?.show?.(el) ?? (el.style.display='flex')); };
        if (!window.msClose) window.msClose = el => { if (!el) return; (window.ModalStack?.close?.(el) ?? (el.style.display='none')); };

        // ASSIGN – open modal
        document.addEventListener('click', e=>{
            const btn = e.target.closest('.js-open-psw-add.psv-connect-btn');
            if(!btn) return;

            // remember this card as open after reload
            try { window.ASWState?.rememberBy(btn, true); } catch(_){}

            const pid   = btn.dataset.participantId;
            const pname = btn.dataset.participantName || '';
            const modal = document.getElementById('assignSWModal');
            if (!modal) { console.warn('[assign_support_worker_modal] missing'); return; }
            if (modal.parentElement !== document.body) document.body.appendChild(modal);

            $('#psw_participant_id')?.setAttribute('value', String(pid || ''));
            const label = document.getElementById('psw_participant_label');
            if (label) label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');

            window.SWCombo?.resetForParticipant?.(String(pid || ''), 'index');
            msOpen(modal);
            window.SWCombo?.openInitialListForParticipant?.(String(pid || ''));
        });

        // REMOVE – unlink
        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.js-psw-remove');
            if (!btn) return;

            const ok = window.confirmViaAppModal
                ? await window.confirmViaAppModal(T_REMOVE_Q, {
                    title: <?= json_encode(__('Confirm removal')) ?>,
                    okText: <?= json_encode(__('Remove')) ?>,
                    cancelText: <?= json_encode(__('Cancel')) ?>
                })
                : window.confirm(T_REMOVE_Q);

            if (!ok) return;

            const linkId = btn.dataset.linkId;
            if (!linkId) return;
            // keep this participant open after refresh
            try { window.ASWState?.rememberBy(btn, true); } catch(_){}

            try {
                const res = await fetch(<?= json_encode($this->Url->build(['controller' => 'ParticipantSupportWorkers','action' => 'unlink'])) ?>, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': CSRF,
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({ id: linkId }).toString()
                });
                const raw = await res.text(); let data = {}; try { data = JSON.parse(raw); } catch {}
                if (!res.ok || !data.ok) { alert((data && data.message) || T_FAILED_REM); return; }

                const next = new URL(window.location.href);
                next.searchParams.set('flash', 'psw-removed');
                window.location.assign(next.toString());
            } catch {
                alert(T_FAILED_REM);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            const modal = document.getElementById('assignSWModal');
            if (!modal || getComputedStyle(modal).display === 'none') return;

            const list  = document.getElementById('swcombo_list');
            const input = document.getElementById('swcombo_input');
            const listOpen = !!(list && !list.hidden);
            if (listOpen) {
                list.hidden = true;
                input?.setAttribute('aria-expanded','false');
                e.stopPropagation();
                return;
            }
            setTimeout(() => { if (getComputedStyle(modal).display !== 'none') msClose(modal); }, 0);
        });
    })();

    /* === Make the cards clickable to expand/collapse details === */
    (function () {
        function toggleDetails(card) {
            if (!card) return;
            var details = card.querySelector('.task-card-details');
            var toggle  = card.querySelector('.task-card-toggle');
            if (!details) return;

            var isOpen = !details.hasAttribute('hidden');
            if (isOpen) {
                details.setAttribute('hidden', 'hidden');
                card.classList.remove('is-open');
                card.setAttribute('aria-expanded', 'false');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            } else {
                details.removeAttribute('hidden');
                card.classList.add('is-open');
                card.setAttribute('aria-expanded', 'true');
                if (toggle) toggle.setAttribute('aria-expanded', 'true');
            }

            // persist current state
            try {
                var pid = card.dataset?.participantId || '';
                if (pid) window.ASWState?.remember(pid, !isOpen);
            } catch(_){}
        }

        document.addEventListener('click', function (e) {
            // expand/collapse via the chevron button
            var toggleBtn = e.target.closest('.task-card-toggle');
            if (toggleBtn) {
                e.preventDefault();
                e.stopPropagation();
                toggleDetails(toggleBtn.closest('.task-card'));
                return;
            }

            var card = e.target.closest('.task-card');
            if (!card) return;

            // ignore clicks on interactive elements inside the card
            if (e.target.closest('.psv-connect-btn') ||
                e.target.closest('.js-psw-remove') ||
                e.target.closest('a')) {
                return;
            }

            toggleDetails(card);
        });

        // keyboard accessibility for the whole card
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            var card = e.target.closest('.task-card');
            if (!card) return;
            if (e.target.closest('button, a, input, select, textarea')) return;
            e.preventDefault();
            toggleDetails(card);
        });
    })();

    /* ===== Search + Filter behaviour (same as guardian) ===== */
    (() => {
        const searchForm  = document.getElementById('asw-search-form');
        const searchInput = document.getElementById('aswSearchInput');

        const filtersBtn  = document.getElementById('aswFiltersBtn');
        const popover     = document.getElementById('aswFilterPopover');
        const filterForm  = document.getElementById('asw-filter-form');
        const clearBtn    = document.getElementById('aswFilterClear');

        if (!searchForm) return;

        function ensureHidden(name){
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

                    const newWrap = doc.querySelector('[data-asw-container]');
                    const curWrap = document.querySelector('[data-asw-container]');
                    if (newWrap && curWrap) curWrap.replaceWith(newWrap);

                    const newCounter = doc.querySelector('[data-accounts-counter]');
                    const curCounter = document.querySelector('[data-accounts-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    const newPager = doc.querySelector('.asw-pager');
                    const curPager = document.querySelector('.asw-pager');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    history.replaceState(null, '', cleanUrl);

                    // reopen the card we were on before the refresh
                    try { window.ASWState?.restore(); } catch(_){}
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
            if (e.target.closest('#aswFilterPopover') || e.target.closest('#aswFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            hStatus.value = filterForm.querySelector('[name="status"]')?.value || 'all';
            hSort.value   = filterForm.querySelector('[name="sort"]')?.value   || '';
            closePopover();
            queueSearch(0);
        });

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            const selStatus = filterForm?.querySelector('[name="status"]');
            const selSort   = filterForm?.querySelector('[name="sort"]');
            if (selStatus) selStatus.value = 'all';
            if (selSort)   selSort.value   = '';
            hStatus.value = 'all';
            hSort.value   = '';
            closePopover();
            queueSearch(0);
        });
    })();
    window.addEventListener('pageshow', () => { try{ window.ASWState?.restore(); }catch(_){ } });
    document.addEventListener('DOMContentLoaded', () => { try{ window.ASWState?.restore(); }catch(_){ } });
</script>
