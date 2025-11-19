<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface|array<\App\Model\Entity\Activity> $activities
 * @var \App\Model\Entity\Participant|null $participant
 * @var \Cake\Collection\CollectionInterface $goalOptions
 * @var \Cake\Collection\CollectionInterface|null $participantOptions
 * @var string|null $from
 * @var string|null $to
 * @var string|int|null $goalId
 */
use Cake\I18n\FrozenTime;

$this->assign('title', __('Activities'));

$identity = $this->request->getAttribute('identity');
$authz    = $this->request->getAttribute('authorization');

$can = function (string $ability, $resource) use ($authz, $identity): bool {
    if (!$authz || !$identity || !is_object($resource)) {
        return false;
    }

    return (bool)$authz->can($identity, $ability, $resource);
};

$role = strtolower((string)($identity?->get('role') ?? ''));
$isParticipant   = $role === 'participant';
$isSupportWorker = $role === 'supportworker';
$isAdmin         = $role === 'admin';
$isGuardian      = $role === 'guardian';
$userId          = (int)($identity?->get('id') ?? 0);

// Only support workers and admins can see "Add Shift Note"
$canAddShiftNote = ($isSupportWorker || $isAdmin);

$viewMode  = (string)($this->request->getQuery('view') ?? 'cards');
$showTable = $viewMode === 'table';

$prettyStatus = function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done'        => __('Completed'),
        'cancelled'   => __('Cancelled'),
        'on_hold'     => __('On Hold'),
        default       => (string)$s,
    };
};

// NEW: your chip helper for card layout
$chipForStatus = static function (?string $s): string {
    return match (strtolower((string)$s)) {
        'scheduled'   => 'chip chip-grey',
        'in_progress' => 'chip chip-blue',
        'done'        => 'chip chip-green',
        'cancelled'   => 'chip chip-red',
        'on_hold'     => 'chip chip-grey',
        default       => 'chip chip-grey',
    };
};

$statusClass = fn(?string $s): string => 'st-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$s));

$makeActivityCode = fn($activity): string => 'ACT-' . (string)$activity->id;

$shortPlain = function (?string $t, int $limit = 160): string {
    $t = trim((string)$t);
    if ($t === '') {
        return '';
    }
    $t = preg_replace('/\s+/u', ' ', $t);

    return mb_strwidth($t) > $limit ? rtrim(mb_strimwidth($t, 0, $limit, '…')) : $t;
};

$qVal = trim((string)($this->request->getQuery('q') ?? ''));

$fmtDate = function ($v): string {
    if (empty($v)) {
        return '—';
    }
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('dd MMM yyyy');
        }
        $ts = strtotime((string)$v);

        return $ts ? (new FrozenTime($ts))->i18nFormat('dd MMM yyyy') : (string)$v;
    } catch (Throwable $e) {
        return (string)$v;
    }
};
$fmtDateTime = function ($v): string {
    if (empty($v)) {
        return '—';
    }
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('dd MMM yyyy, h:mm a');
        }
        $ts = strtotime((string)$v);

        return $ts ? (new FrozenTime($ts))->i18nFormat('dd MMM yyyy, h:mm a') : (string)$v;
    } catch (Throwable $e) {
        return (string)$v;
    }
};

$csrfToken = (string)($this->request->getAttribute('csrfToken') ?? '');
$updateUrlBase = rtrim($this->Url->build('/activities/update-status/', ['escape' => false]), '/') . '/';
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="adb-shell container gp-shell">
    <div class="page-heading">
        <h1 class="page-heading__title">
            <?= __('Activities') ?>
            <span class="muted" style="font-size:1.1rem;" data-activities-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </h1>
    </div>

    <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
        <?= $this->Form->create(null, [
            'type' => 'get',
            'url'  => ['action' => 'index'],
            'class' => 'search-form',
            'role' => 'search',
            'id' => 'act-search-form',
            'autocomplete' => 'off',
        ]) ?>
        <?= $this->Form->hidden('state', ['value' => $stateToken ?? '']) ?>
        <?= $this->Form->hidden('view', ['value' => $viewMode]) ?>
        <?= $this->Form->hidden('participant_id', ['value' => $this->request->getQuery('participant_id')]) ?>
        <?= $this->Form->hidden('goal_id', ['value' => $this->request->getQuery('goal_id')]) ?>
        <?= $this->Form->hidden('from', ['value' => $this->request->getQuery('from')]) ?>
        <?= $this->Form->hidden('to', ['value' => $this->request->getQuery('to')]) ?>
        <?= $this->Form->hidden('status', ['value' => $this->request->getQuery('status')]) ?>

        <div class="search">
            <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
            <input
                class="search-input"
                type="search"
                name="q"
                id="actSearchInput"
                value="<?= h($this->request->getQuery('q') ?? '') ?>"
                placeholder="<?= __('Search by title') ?>"
                aria-label="<?= __('Search activities by title') ?>"
                autocomplete="off"
                style="min-width:260px;"
                maxlength="60"
                pattern="^[^<>]*$"
                title="<?= h(__('Angle brackets are not allowed.')) ?>"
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

            <div id="filterPopover" class="filter-popover" aria-hidden="true" style="display:none;position:absolute;right:0;top:calc(100% + 6px);background:#fff;border:1px solid #eee6d9;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.08);padding:12px;min-width:280px;z-index:20;">
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'url'  => ['action' => 'index'],
                    'class' => 'filter-form',
                    'id' => 'act-filter-form',
                    'autocomplete' => 'off',
                ]) ?>
                <?= $this->Form->hidden('state', ['value' => $stateToken ?? '']) ?>
                <?= $this->Form->hidden('view', ['value' => $viewMode]) ?>
                <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr;gap:10px;">
                    <?php if (!empty($participantOptions)) : ?>
                        <div class="form-group">
                            <label class="rf-label" for="fp_participant_id"><?= __('Participant') ?></label>
                            <?php
                            $currentPid = (int)(
                                $this->request->getQuery('participant_id')
                                ?? ($currentPidForced ?? 0)
                                ?? ($participant->id ?? 0)
                            );
                            ?>
                            <select id="fp_participant_id" name="participant_id" class="form-select"
                                <?= $isParticipant ? 'disabled aria-disabled="true"' : '' ?>>
                                <?php if (!$isParticipant) : ?>
                                    <option value=""><?= __('All participants') ?></option>
                                <?php endif; ?>
                                <?php foreach ($participantOptions as $p) : ?>
                                    <?php
                                    $pid  = (int)$p->id;
                                    $name = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: '#' . $pid;
                                    ?>
                                    <option value="<?= $pid ?>" <?= $pid === $currentPid ? 'selected' : '' ?>>
                                        <?= h($name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($isParticipant) : ?>
                                <input type="hidden" name="participant_id" value="<?= (int)$currentPid ?>">
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="rf-label" for="fp_goal_id"><?= __('Goal') ?></label>
                        <select id="fp_goal_id" name="goal_id" class="form-select" disabled>
                            <option value=""><?= __('All goals') ?></option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="rf-label" for="fp_status"><?= __('Status') ?></label>
                        <select id="fp_status" name="status" class="form-select">
                            <?php $curStatus = (string)($this->request->getQuery('status') ?? ''); ?>
                            <option value=""><?= __('All statuses') ?></option>
                            <option value="scheduled"   <?= $curStatus === 'scheduled'   ? 'selected' : '' ?>><?= __('Scheduled') ?></option>
                            <option value="in_progress" <?= $curStatus === 'in_progress' ? 'selected' : '' ?>><?= __('In Progress') ?></option>
                            <option value="done"        <?= $curStatus === 'done'        ? 'selected' : '' ?>><?= __('Completed') ?></option>
                            <option value="cancelled"   <?= $curStatus === 'cancelled'   ? 'selected' : '' ?>><?= __('Cancelled') ?></option>
                            <option value="on_hold"     <?= $curStatus === 'on_hold'     ? 'selected' : '' ?>><?= __('On Hold') ?></option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="rf-label" for="fp_from"><?= __('From') ?></label>
                        <input id="fp_from" type="date" name="from"
                               value="<?= h(isset($from) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$from) ? substr((string)$from, 0, 10) : '') ?>"
                               class="form-input"
                               max="9999-12-31"
                               placeholder="dd/mm/yyyy">
                    </div>
                    <div class="form-group">
                        <label class="rf-label" for="fp_to"><?= __('To') ?></label>
                        <input id="fp_to" type="date" name="to"
                               value="<?= h(isset($to) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string)$to) ? substr((string)$to, 0, 10) : '') ?>"
                               class="form-input"
                               max="9999-12-31"
                               placeholder="dd/mm/yyyy">
                    </div>
                </div>

                <div class="filter-pop-actions" style="margin-top:10px;display:flex;gap:8px;justify-content:flex-end;">
                    <button class="btn rf-btn primary" type="submit" id="actFilterApply"><?= __('Apply') ?></button>
                    <button class="btn rf-btn" type="button" id="actFilterClear"><?= __('Clear') ?></button>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>

        <?php if ($isAdmin || $isSupportWorker) : ?>
            <a
                href="<?= $this->Url->build(['action' => 'add']) ?>"
                class="btn rf-btn primary js-open-activity-add"
                id="newAccountBtn"
                data-view="<?= h($viewMode) ?>"
                data-participant="<?= (int)($this->request->getQuery('participant_id') ?? 0) ?>"
                data-goal="<?= (int)($this->request->getQuery('goal_id') ?? 0) ?>"
                aria-haspopup="dialog"
            ><?= __('+ New Activity') ?></a>
        <?php endif; ?>
    </div>
    </header>

    <script>
        (function(){
            try {
                var url = new URL(window.location.href);
                var openAdd = url.searchParams.get('open_add');

                if (openAdd === '1') {
                    url.searchParams.delete('open_add');
                    var sp   = url.searchParams.toString();
                    var newUrl = url.pathname + (sp ? ('?' + sp) : '') + url.hash;
                    if (window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', newUrl);
                    }

                    var btn = document.querySelector('.js-open-activity-add');
                    if (btn) {
                        setTimeout(function () {
                            btn.click();
                        }, 20);
                    }
                }
            } catch (e) {
            }
        })();
    </script>

    <div id="actContainer" data-activities-container>
        <?php if ($showTable) : ?>
            <div class="table-wrap card">
                <table class="acct-table">
                    <thead>
                    <tr>
                        <th><?= $this->Paginator->sort('title', __('Title')) ?></th>
                        <th><?= $this->Paginator->sort('participant_id', __('Participant')) ?></th>
                        <th><?= $this->Paginator->sort('account_id', __('Support Worker')) ?></th>
                        <th><?= $this->Paginator->sort('activity_date', __('Date')) ?></th>
                        <th><?= $this->Paginator->sort('start_time', __('Start')) ?></th>
                        <th><?= $this->Paginator->sort('finish_time', __('Finish')) ?></th>
                        <th><?= $this->Paginator->sort('status', __('Status')) ?></th>
                        <th class="actions" style="text-align:right;"><?= __('Actions') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($activities as $a) : ?>
                        <?php
                        $activityCode = $makeActivityCode($a);
                        $pName = $a->participant ? trim(($a->participant->first_name ?? '') . ' ' . ($a->participant->last_name ?? '')) : '';
                        $sName = $a->support_worker ? trim(($a->support_worker->first_name ?? '') . ' ' . ($a->support_worker->last_name ?? '')) : '';
                        $firstLetter = strtoupper(mb_substr($a->title ?: 'A', 0, 1));
                        $viewUrl = $this->Url->build(['action' => 'view', $a->id]);

                        $statusNow = (string)($a->status ?? '');
                        $canCompleteActivity = false;
                        if ($isAdmin && !in_array($statusNow, ['done', 'cancelled'], true)) {
                            $canCompleteActivity = true;
                        } elseif ($isSupportWorker && $userId && (int)$a->account_id === $userId && !in_array($statusNow, ['done', 'cancelled'], true)) {
                            $canCompleteActivity = true;
                        }
                        ?>
                        <tr class="row-link" data-href="<?= $viewUrl ?>" role="link" tabindex="0">
                            <td>
                                <div class="cell-flex">
                                    <div class="avatar-dot"><?= h($firstLetter) ?></div>
                                    <div class="cell-stack">
                                        <div class="txt-strong wrap-wide">
                                            <?= h($a->title ?: $activityCode) ?>
                                            <?php if ($a->is_milestone) : ?>
                                                <span class="chip chip-blue" style="margin-left:6px;"><?= __('Milestone') ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="muted small wrap-ellipsis-lg">
                                            <?= __('Code: {0}', h($activityCode)) ?>
                                            <?php if ($a->activity_date) :
                                                ?> • <?= h($a->activity_date) ?><?php
                                            endif; ?>
                                            <?php if ($a->start_time || $a->finish_time) : ?>
                                                • <?= h(($a->start_time ?: '—') . ' – ' . ($a->finish_time ?: '—')) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="wrap-ellipsis-lg"><?= h($pName) ?: '—' ?></td>
                            <td class="wrap-ellipsis-lg"><?= h($sName) ?: '—' ?></td>
                            <td class="nowrap muted"><?= h($fmtDate($a->activity_date)) ?></td>
                            <td class="nowrap"><?= h($a->start_time) ?: '—' ?></td>
                            <td class="nowrap"><?= h($a->finish_time) ?: '—' ?></td>

                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <?php if (!empty($a->status)) : ?>
                                        <span class="pill status <?= $statusClass($a->status) ?>">
                                            <?= $prettyStatus($a->status) ?>
                                        </span>
                                    <?php else : ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <td class="actions" style="text-align:right; position:relative;">
                                <button class="menu-btn dots-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">
                                    <img src="<?= $this->Url->image('dots.png') ?>" alt="" aria-hidden="true" />
                                </button>
                                <div class="menu-pop" role="menu" tabindex="-1" style="right:0;">
                                    <div class="menu-list">
                                        <?= $this->Html->link(__('View'), ['action' => 'view', $a->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                        <?php if ($can('edit', $a)) : ?>
                                            <?= $this->Html->link(
                                                __('Edit'),
                                                ['action' => 'edit', $a->id, '?' => ['modal' => 1, 'back' => $this->request->getRequestTarget()]],
                                                ['role' => 'menuitem', 'class' => 'menu-item js-open-activity-edit'],
                                            ) ?>
                                        <?php endif; ?>

                                        <?php if ($canCompleteActivity) : ?>
                                            <button
                                                type="button"
                                                class="menu-item"
                                                role="menuitem"
                                                data-role="complete-activity"
                                                data-activity-id="<?= (int)$a->id ?>">
                                                <?= __('Mark as completed') ?>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($canAddShiftNote && $a->status === 'done' && empty($a->progress_update)) : ?>
                                            <a href="<?= $this->Url->build(['controller' => 'ProgressUpdates','action' => 'add','?' => ['activity_id' => $a->id, 'modal' => 1, 'back' => $this->request->getRequestTarget()]]) ?>"
                                               role="menuitem"
                                               class="menu-item js-open-shiftnote-add"
                                               data-activity-id="<?= (int)$a->id ?>"
                                               aria-haspopup="dialog">
                                                <?= __('Add Shift Note') ?>
                                            </a>
                                        <?php elseif ($a->status === 'done' && !empty($a->progress_update)) : ?>
                                            <?= $this->Html->link(__('View Shift Note'), [
                                                'controller' => 'ProgressUpdates',
                                                'action' => 'view',
                                                $a->progress_update->id,
                                            ], [
                                                'class' => 'btn rf-btn gray',
                                                'style' => 'margin-top:.5rem;',
                                            ]) ?>
                                        <?php else : ?>
                                            <div class="muted shift-note-hint">
                                                <?= __('Shift note available after completion.') ?>
                                            </div>
                                        <?php endif; ?>



                                        <?php if ($can('delete', $a)) : ?>
                                            <?= $this->Form->postLink(
                                                __('Delete'),
                                                ['action' => 'delete', $a->id],
                                                [
                                                    'class'   => 'menu-item danger',
                                                    'role'    => 'menuitem',
                                                    'confirm' => __('Delete activity {0}?', $activityCode),
                                                ],
                                            ) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($activities) === 0) : ?>
                        <tr>
                            <td colspan="8" class="muted" style="text-align:center;">
                                <?= $qVal !== '' ? __('No matching search results :(') : __('No activities yet.') ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="act-cards">
                <?php if (empty($activities) || $activities->count() === 0) : ?>
                    <div class="pl-empty" style="--empty-img: url('<?= $this->Url->image('empty-search.png') ?>'); grid-column:1 / -1;">
                        <div class="empty-illustration" aria-hidden="true"></div>
                        <h3 class="empty-title">
                            <?= $qVal !== '' ? __('No matching search results :(') : __('No activities yet.') ?>
                        </h3>
                        <img src="<?= $this->Url->image('empty-search.png') ?>" alt="" class="empty-img-fallback">
                    </div>
                <?php else : ?>
                    <!-- YOUR STYLED CARD LAYOUT, WITH MAIN'S LOGIC MERGED IN -->
                    <ul class="goal-acts-ul act-long-ul">
                        <?php foreach ($activities as $a) : ?>
                            <?php
                            $activityCode = $makeActivityCode($a);
                            $title   = trim((string)($a->title ?? '')) ?: $activityCode;

                            $pName = $a->participant
                                ? trim(($a->participant->first_name ?? '') . ' ' . ($a->participant->last_name ?? ''))
                                : '';
                            $sName = $a->support_worker
                                ? trim(($a->support_worker->first_name ?? '') . ' ' . ($a->support_worker->last_name ?? ''))
                                : '';

                            $dateLabel = $fmtDate($a->activity_date);
                            $start  = $a->start_time ?: '';
                            $finish = $a->finish_time ?: '';

                            $statusKey = strtolower((string)($a->status ?? ''));
                            $chips = [];

                            if ($statusKey !== '') {
                                $chips[] = sprintf(
                                    '<span class="status-pill %s">%s</span>',
                                    h($chipForStatus($a->status)),
                                    h($prettyStatus($a->status)),
                                );
                            }

                            if (!empty($a->is_milestone)) {
                                $chips[] = '<span class="status-pill chip chip-milestone">'
                                    . h(__('Milestone'))
                                    . '</span>';
                            }

                            // MAIN LOGIC: canCompleteActivity
                            $statusNow = (string)($a->status ?? '');
                            $canCompleteActivity = false;
                            if ($isAdmin && !in_array($statusNow, ['done', 'cancelled'], true)) {
                                $canCompleteActivity = true;
                            } elseif ($isSupportWorker && $userId && (int)$a->account_id === $userId && !in_array($statusNow, ['done', 'cancelled'], true)) {
                                $canCompleteActivity = true;
                            }

                            $viewUrl = $this->Url->build(['action' => 'view', $a->id]);
                            ?>
                            <li class="goal-acts-li act-row row-link"
                                data-activity-id="<?= (int)$a->id ?>"
                                data-status="<?= h($statusKey) ?>"
                                data-href="<?= h($viewUrl) ?>"
                                tabindex="0"
                                aria-label="<?= h(__('View activity: {0}', $title)) ?>"
                            >
                                <div class="mid">
                                    <h3 class="goal-title act-title">
                                        <?php if (!empty($a->is_milestone)) : ?>
                                            <span class="milestone-icon" aria-label="<?= h(__('Milestone')) ?>" title="<?= h(__('Milestone')) ?>">★</span>
                                        <?php endif; ?>
                                        <?= h($title) ?>
                                    </h3>

                                    <div class="act-sub muted">
                                        <?php if ($dateLabel && $dateLabel !== '—') : ?>
                                            <?= h($dateLabel) ?>
                                        <?php endif; ?>
                                        <?php if ($start || $finish) : ?>
                                            • <?= h(($start ?: '—') . ' – ' . ($finish ?: '—')) ?>
                                        <?php endif; ?>
                                    </div>

                                    <div class="act-meta-inline">
                                        <span><?= __('Participant: {0}', h($pName ?: '—')) ?></span>
                                        <span>• <?= __('Support worker: {0}', h($sName ?: '—')) ?></span>
                                        <span>• <?= __('Activity Code: {0}', h($activityCode)) ?></span>
                                    </div>

                                    <?php if ($chips) : ?>
                                        <div class="chips">
                                            <?= implode('', $chips) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="right" title="<?= h($pName) ?>">
                                    <?php if ($pName) : ?>
                                        <div class="ac-right-top">
                                            <span class="avatar" aria-hidden="true">
                                                <?= h(mb_strtoupper(mb_substr($pName, 0, 1))) ?>
                                            </span>
                                            <span class="assignees wrap-ellipsis-lg"><?= h($pName) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="ac-right-actions">
                                        <?php
                                        // same condition as your old "else" branch:
                                        $showHint =
                                            !($canAddShiftNote && $a->status === 'done' && empty($a->progress_update))
                                            && !($a->status === 'done' && !empty($a->progress_update));
                                        ?>

                                        <?php if ($showHint) : ?>
                                            <span class="muted shift-note-hint" style="margin-bottom:6px;">
                                            <?= __('Shift note available after completion.') ?>
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($canAddShiftNote && $a->status === 'done' && empty($a->progress_update)) : ?>
                                            <a href="<?= $this->Url->build([
                                                'controller' => 'ProgressUpdates',
                                                'action'    => 'add',
                                                '?' => [
                                                    'activity_id' => $a->id,
                                                    'modal'       => 1,
                                                    'back'        => $this->request->getRequestTarget(),
                                                ],
                                            ]) ?>"
                                               class="btn rf-btn primary js-open-shiftnote-add"
                                               data-activity-id="<?= (int)$a->id ?>"
                                               aria-haspopup="dialog">
                                                <?= __('Add Shift Note') ?>
                                            </a>
                                        <?php elseif ($a->status === 'done' && !empty($a->progress_update)) : ?>
                                            <?= $this->Html->link(
                                                __('View Shift Note'),
                                                ['controller' => 'ProgressUpdates', 'action' => 'view', $a->progress_update->id],
                                                ['class' => 'btn rf-btn gray'],
                                            ) ?>
                                        <?php endif; ?>

                                        <?php if ($canCompleteActivity) : ?>
                                            <button
                                                type="button"
                                                class="btn rf-btn primary"
                                                data-role="complete-activity"
                                                data-activity-id="<?= (int)$a->id ?>">
                                                <?= __('Mark as completed') ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>

                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    $this->Paginator->options([
        'url' => ['action' => 'index', '?' => ['state' => $stateToken ?? '']],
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
<?= $this->element('confirm_modal') ?>

<style>
    .chip { display:inline-block; padding:2px 8px; border-radius:12px; font-size:0.75rem; line-height:1.2; }
    .chip-blue { background:#e0f2ff; color:#0366d6; }

    .goal-acts-li.row-link,
    .act-card.row-link {
        position: relative;
        cursor: pointer;
        transition: box-shadow .16s ease, transform .12s ease;
    }

    .goal-acts-li.row-link:hover,
    .act-card.row-link:hover {
        box-shadow: 0 16px 40px rgba(0,0,0,.08);
        transform: translateY(-1px);
    }

    .goal-acts-li.row-link:active,
    .act-card.row-link:active {
        transform: translateY(1px);
        box-shadow: 0 8px 22px rgba(0,0,0,.06);
    }

    .goal-acts-li.row-link:focus-visible,
    .act-card.row-link:focus-visible {
        outline: 2px solid #c9a36a;
        outline-offset: 2px;
        box-shadow: 0 0 0 1px #c9a36a, 0 10px 26px rgba(0,0,0,.08);
    }




    .btn.rf-btn.gray {
        background:#e5e7eb;
        color:#111827;
        border-color:#d1d5db;
    }
    .btn.rf-btn.gray:hover { background:#d1d5db; }

    #shiftNoteAddModal input[type="time"].rf-input,
    #shiftNoteAddModal select.rf-input,
    #shiftNoteAddModal textarea.rf-textarea {
        min-height:42px;
    }
</style>

<script>
    window.__ACT_FILTER_DATA__ = {
        goalsByParticipant: <?= json_encode($goalsByParticipant ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        currentPid: <?= (int)($currentPid ?? 0) ?>,
        currentGid: <?= (int)($currentGid ?? 0) ?>,
        isParticipant: <?= $isParticipant ? 'true' : 'false' ?>,
        i18n: {
            allParticipants: <?= json_encode(__('All participants')) ?>,
            allGoals:        <?= json_encode(__('All goals')) ?>,
            archived:        <?= json_encode(__('archived')) ?>,
        }
    };
</script>

<script>
    (() => {
        const searchForm  = document.getElementById('act-search-form');
        const searchInput = document.getElementById('actSearchInput');

        const filtersBtn  = document.getElementById('plFiltersBtn');
        const popover     = document.getElementById('filterPopover');
        const filterForm  = document.getElementById('act-filter-form');
        const clearBtn    = document.getElementById('actFilterClear');

        const csrf = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>;
        const updateBase = <?= json_encode($updateUrlBase, JSON_UNESCAPED_SLASHES) ?>;

        const appModal = document.getElementById('appConfirmModal');
        const appMsg   = document.getElementById('appConfirmText');
        const appOk    = document.getElementById('appConfirmOk');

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
        ['state','view','participant_id','goal_id','from','to','q','status'].forEach(ensureHidden);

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
            const state = (fd.get('state') || '').toString();
            const page  = '1';

            const action = searchForm.getAttribute('action') || window.location.href;
            const u = new URL(action, window.location.origin);
            u.search = ''; u.hash = '';

            const fullParams = new URLSearchParams();
            for (const [k, v] of fd.entries()) fullParams.set(k, String(v));
            fullParams.set('page', page);
            const fetchUrl = u.pathname + '?' + fullParams.toString();

            const cleanParams = new URLSearchParams();
            if (state) cleanParams.set('state', state);
            cleanParams.set('page', page);
            const cleanUrl = u.pathname + '?' + cleanParams.toString();

            if (inFlight) inFlight.abort();
            inFlight = new AbortController();

            fetch(fetchUrl, { headers:{'X-Requested-With':'XMLHttpRequest'}, signal:inFlight.signal })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const newWrap = doc.querySelector('[data-activities-container]');
                    const curWrap = document.querySelector('[data-activities-container]');
                    if (newWrap && curWrap) curWrap.replaceWith(newWrap);

                    const newPager = doc.querySelector('.paginator');
                    const curPager = document.querySelector('.paginator');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    const newCounter = doc.querySelector('[data-activities-counter]');
                    const curCounter = document.querySelector('[data-activities-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    history.replaceState(null, '', cleanUrl);
                })
                .catch(err => {
                    if (err.name !== 'AbortError') searchForm.submit();
                });
        }

        if (searchInput) {
            searchInput.addEventListener('compositionstart', () => { composing = true; });
            searchInput.addEventListener('compositionend', () => { composing = false; queueSearch(0); });
            searchInput.addEventListener('input', () => { if (!composing) queueSearch(200); });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { searchInput.value = ''; queueSearch(100); }
            });
        }

        function openPopover(){
            if (!popover) return;
            popover.style.display = 'block';
            filtersBtn?.setAttribute('aria-expanded', 'true');
            (popover.querySelector('select, input, button') || popover).focus();
        }
        function closePopover(){
            if (!popover) return;
            popover.style.display = 'none';
            filtersBtn?.setAttribute('aria-expanded', 'false');
        }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const open = popover && popover.style.display !== 'none';
            if (open) closePopover(); else openPopover();
        });
        document.addEventListener('click', (e) => {
            if (!popover || popover.style.display === 'none') return;
            if (e.target.closest('#filterPopover') || e.target.closest('#plFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        const d = window.__ACT_FILTER_DATA__ || {};
        const goalsByParticipant = d.goalsByParticipant || {};
        const curPid = Number(d.currentPid || 0);
        const curGid = Number(d.currentGid || 0);

        const selPid = filterForm?.querySelector('#fp_participant_id');
        const selGid = filterForm?.querySelector('#fp_goal_id');

        function labelForGoal(goal) {
            return goal.archived ? `${goal.title} (${d.i18n.archived})` : goal.title;
        }

        function populateGoalsFor(pid, keepSelection=false) {
            if (!selGid) return;

            selGid.innerHTML = '';
            const optAll = document.createElement('option');
            optAll.value = '';
            optAll.textContent = d.i18n.allGoals;
            selGid.appendChild(optAll);

            if (!pid) {
                selGid.disabled = true;
                selGid.value = '';
                return;
            }

            const list = goalsByParticipant[pid] || [];
            for (const g of list) {
                const opt = document.createElement('option');
                opt.value = String(g.id);
                opt.textContent = labelForGoal(g);
                selGid.appendChild(opt);
            }
            selGid.disabled = false;

            if (keepSelection && curGid && list.some(x => Number(x.id) === curGid)) {
                selGid.value = String(curGid);
            } else {
                const urlParams = new URLSearchParams(window.location.search);
                const gidParam = Number(urlParams.get('goal_id') || 0);
                if (gidParam && list.some(x => Number(x.id) === gidParam)) {
                    selGid.value = String(gidParam);
                } else {
                    selGid.value = '';
                }
            }
        }

        (function initDependentGoal(){
            if (!selGid) return;

            if (selPid) {
                const pidNow = selPid.value ? Number(selPid.value) : (curPid || 0);
                if (pidNow) populateGoalsFor(pidNow, true);
                else { selGid.disabled = true; selGid.value = ''; }

                selPid.addEventListener('change', () => {
                    const newPid = Number(selPid.value || 0);
                    populateGoalsFor(newPid, false);
                });
            } else {
                if (curPid) populateGoalsFor(curPid, true);
                else { selGid.disabled = true; selGid.value = ''; }
            }
        })();

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const from = filterForm.querySelector('#fp_from');
            const to   = filterForm.querySelector('#fp_to');
            if (from?.value && to?.value && from.value > to.value) {
                alert('<?= addslashes(__('“From” must be earlier than or equal to “To”.')) ?>');
                return;
            }
            setHiddenFromFilter();
            openPopover();
            queueSearch(0);
        });

        function setHiddenFromFilter(){
            const pid   = filterForm.querySelector('[name="participant_id"]')?.value ?? '';
            const gid   = filterForm.querySelector('[name="goal_id"]')?.value ?? '';
            const from  = filterForm.querySelector('[name="from"]')?.value ?? '';
            const to    = filterForm.querySelector('[name="to"]')?.value ?? '';
            const status= filterForm.querySelector('[name="status"]')?.value ?? '';
            ensureHidden('participant_id').value = pid;
            ensureHidden('goal_id').value        = gid;
            ensureHidden('from').value           = from;
            ensureHidden('to').value             = to;
            ensureHidden('status').value         = status;
        }

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();

            const selPidEl = filterForm.querySelector('[name="participant_id"]');
            const selGidEl = filterForm.querySelector('[name="goal_id"]');
            const selSta   = filterForm.querySelector('[name="status"]');
            const inpFrom  = filterForm.querySelector('[name="from"]');
            const inpTo    = filterForm.querySelector('[name="to"]');

            const isParticipantRole = !!(window.__ACT_FILTER_DATA__ && window.__ACT_FILTER_DATA__.isParticipant);
            const pinnedPid = Number(window.__ACT_FILTER_DATA__?.currentPid || 0);

            if (selSta) selSta.value = '';
            if (inpFrom) inpFrom.value = '';
            if (inpTo)   inpTo.value   = '';

            if (isParticipantRole) {
                if (selPidEl) selPidEl.value = String(pinnedPid || '');
                ensureHidden('participant_id').value = String(pinnedPid || '');

                if (selGidEl) {
                    selGid.innerHTML = '';
                    const o = document.createElement('option');
                    o.value = '';
                    o.textContent = (window.__ACT_FILTER_DATA__?.i18n?.allGoals) || 'All goals';
                    selGid.appendChild(o);

                    if (pinnedPid) {
                        populateGoalsFor(pinnedPid, false);
                        selGid.value = '';
                        selGid.disabled = false;
                    } else {
                        selGid.disabled = true;
                    }
                }

                ensureHidden('goal_id').value        = '';
                ensureHidden('status').value         = '';
                ensureHidden('from').value           = '';
                ensureHidden('to').value             = '';
            } else {
                if (selPidEl) selPidEl.value = '';
                if (selGidEl) {
                    selGid.innerHTML = '';
                    const o = document.createElement('option');
                    o.value = '';
                    o.textContent = (window.__ACT_FILTER_DATA__?.i18n?.allGoals) || 'All goals';
                    selGid.appendChild(o);
                    selGid.disabled = true;
                    selGid.value = '';
                }
                ensureHidden('participant_id').value = '';
                ensureHidden('goal_id').value        = '';
                ensureHidden('status').value         = '';
                ensureHidden('from').value           = '';
                ensureHidden('to').value             = '';
            }

            openPopover();
            queueSearch(0);
        });

        function openUrl(url, newTab){
            if (newTab) window.open(url, '_blank', 'noopener');
            else window.location.href = url;
        }

        document.addEventListener('click', function (e) {
            const row = e.target.closest('.acct-table tbody tr.row-link');
            if (!row) return;
            if (e.target.closest('a, button, .menu-btn, .menu-pop, select, input, textarea, label, [role="menu"], [role="button"]')) return;
            if (window.getSelection?.().toString().length) return;
            const url = row.getAttribute('data-href');
            if (!url) return;
            openUrl(url, e.metaKey || e.ctrlKey);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const row = e.target.closest('.acct-table tbody tr.row-link');
            if (!row) return;
            const url = row.getAttribute('data-href');
            if (url) { e.preventDefault(); openUrl(url, false); }
        });

        document.addEventListener('click', function (e) {
            const card = e.target.closest('.act-card.row-link, .goal-acts-li.row-link');
            if (!card) return;
            if (e.target.closest('a, button, select, input, textarea, label, [role="button"]')) return;
            if (window.getSelection?.().toString().length) return;
            const url = card.getAttribute('data-href');
            if (!url) return;
            openUrl(url, e.metaKey || e.ctrlKey);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const card = e.target.closest('.act-card.row-link, .goal-acts-li.row-link');
            if (!card) return;
            const url = card.getAttribute('data-href');
            if (url) { e.preventDefault(); openUrl(url, false); }
        });

        function clampYear4Date(el){
            const v = el.value;
            if (!v) return;
            const m = v.match(/^(\d{4,})-(\d{1,2})-(\d{1,2})$/);
            if (m) {
                const y  = String(m[1]).slice(0,4);
                const mo = String(m[2]).padStart(2,'0');
                const d  = String(m[3]).padStart(2,'0');
                el.value = `${y}-${mo}-${d}`;
            }
        }
        ['fp_from','fp_to'].forEach(id=>{
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('input',  () => clampYear4Date(el));
            el.addEventListener('blur',   () => clampYear4Date(el));
            el.addEventListener('change', () => clampYear4Date(el));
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

        function attachStatusHandlers(ctx){
            (ctx || document).querySelectorAll('.status-dropdown').forEach(function(sel){
                if (sel.dataset.bound === '1') return;
                sel.dataset.bound = '1';
            });
        }
        attachStatusHandlers(document);

        const observer = new MutationObserver(muts => {
            muts.forEach(m => {
                if ([...m.addedNodes].some(n => n.nodeType === 1 && (n.matches?.('[data-activities-container]') || n.querySelector?.('.status-dropdown')))) {
                    attachStatusHandlers(document);
                }
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });

        function showConfirm(message, onOk, opts) {
            opts = opts || {};
            if (!appModal || !appMsg || !appOk) {
                if (window.confirm(message)) {
                    if (typeof onOk === 'function') onOk();
                }
                return;
            }

            const titleEl = document.getElementById('appConfirmTitle');
            const okBtn   = appOk;

            if (titleEl) {
                if (!titleEl.dataset.baseTitle) {
                    titleEl.dataset.baseTitle = titleEl.textContent || '';
                }
                titleEl.textContent = opts.title || titleEl.dataset.baseTitle;
            }
            if (okBtn) {
                if (!okBtn.dataset.baseLabel) {
                    okBtn.dataset.baseLabel = okBtn.textContent || '';
                }
                okBtn.textContent = opts.okLabel || okBtn.dataset.baseLabel;
            }

            appMsg.textContent = message;

            function okHandler() {
                okBtn.removeEventListener('click', okHandler);
                if (typeof onOk === 'function') onOk();
            }

            okBtn.addEventListener('click', okHandler);

            if (window.ModalStack && typeof window.ModalStack.show === 'function') {
                window.ModalStack.show(appModal);
            } else if (window.ModalStack && typeof window.ModalStack.open === 'function') {
                window.ModalStack.open(appModal);
            } else {
                appModal.style.display = 'flex';
            }
        }

        function postCompleteActivity(id) {
            if (!id) return;
            const body = new URLSearchParams();
            body.append('status', 'done');

            fetch(updateBase + encodeURIComponent(id), {
                method: 'POST',
                headers: {
                    'X-CSRF-Token': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body
            }).then(() => {
                window.location.reload();
            }).catch(() => {
                window.location.reload();
            });
        }

        function showActivityCompleteConfirm(message) {
            return new Promise((resolve) => {
                let finished = false;
                function done(result) {
                    if (finished) return;
                    finished = true;
                    try {
                        if (window.ModalStack && typeof window.ModalStack.closeTop === 'function') {
                            window.ModalStack.closeTop();
                        } else if (overlay) {
                            overlay.style.display = 'none';
                            if (overlay.dataset.removeOnClose === 'true') {
                                overlay.remove();
                            }
                        }
                    } catch (_) {}
                    resolve(result);
                }

                const overlay = document.createElement('div');
                overlay.className = 'modal-overlay';
                overlay.id = 'activityCompleteConfirm';
                overlay.setAttribute('data-remove-on-close', 'true');

                overlay.innerHTML = `
                    <div class="modal-content" role="dialog" aria-modal="true">
                        <div class="modal-header">
                            <h2 class="modal-title"><?= h(__('Confirm completion')) ?></h2>
                            <button type="button" class="modal-close" aria-label="<?= h(__('Close')) ?>">×</button>
                        </div>
                        <div class="modal-body" style="padding: 18px 20px 10px;">
                            <p>${message}</p>
                        </div>
                        <div class="modal-footer" style="padding: 10px 18px 16px; display:flex; justify-content:flex-end; gap:10px;">
                            <button type="button" class="btn rf-btn" data-role="cancel">
                                <?= h(__('Cancel')) ?>
                            </button>
                            <button type="button" class="btn rf-btn primary" data-role="ok">
                                <?= h(__('Complete')) ?>
                            </button>
                        </div>
                    </div>
                `;

                document.body.appendChild(overlay);

                const okBtn     = overlay.querySelector('[data-role="ok"]');
                const cancelBtn = overlay.querySelector('[data-role="cancel"]');
                const closeBtn  = overlay.querySelector('.modal-close');

                okBtn?.addEventListener('click',   () => done(true));
                cancelBtn?.addEventListener('click', () => done(false));
                closeBtn?.addEventListener('click',  () => done(false));
                overlay.addEventListener('click', (e) => {
                    if (e.target === overlay) done(false);
                });

                if (window.ModalStack && typeof window.ModalStack.show === 'function') {
                    window.ModalStack.show(overlay);
                } else {
                    overlay.style.display = 'flex';
                }
            });
        }

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-role="complete-activity"]');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();

            const id = btn.getAttribute('data-activity-id');
            if (!id) return;

            let label = '';
            const row = btn.closest('tr');
            const card = btn.closest('.act-card, .goal-acts-li');
            if (row) {
                const titleEl = row.querySelector('.txt-strong');
                if (titleEl) label = titleEl.textContent.trim();
            } else if (card) {
                const titleEl = card.querySelector('.act-card__title, .act-title');
                if (titleEl) label = titleEl.textContent.trim();
            }
            if (!label) label = 'activity #' + id;

            const msg = '<?= addslashes(__('Mark this activity as completed?')) ?>' + '\n' + label;

            showActivityCompleteConfirm(msg).then((ok) => {
                if (!ok) return;
                postCompleteActivity(id);
            });
        });
    })();
</script>

<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(el);
            else if (typeof MS.open==='function') MS.open(el);
            else if (el) el.style.display='flex';
        }

        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) { s.src = old.src; s.async = false; document.body.appendChild(s); }
                else { s.text = old.textContent || ''; document.body.appendChild(s); }
            });
        }

        async function openActivityAddModal(params){
            document.getElementById('activityAddModal')?.remove();

            const addBase = <?= json_encode($this->Url->build(['controller' => 'Activities','action' => 'add']), JSON_UNESCAPED_SLASHES) ?>;
            const view    = encodeURIComponent(params?.view || 'cards');
            const pid     = Number(params?.participant || 0) || 0;
            const gid     = Number(params?.goal || 0) || 0;
            const backUrl = encodeURIComponent(window.location.href);

            const qs = [
                'modal=1',
                'view=' + view,
                pid ? ('participant_id=' + pid) : '',
                gid ? ('goal_id=' + gid) : '',
                'back=' + backUrl
            ].filter(Boolean).join('&');

            const url = addBase + (addBase.includes('?') ? '&' : '?') + qs;

            try {
                const r = await fetch(url, {
                    headers: { 'X-Requested-With':'XMLHttpRequest', 'Accept':'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#activityAddModal');
                if (!modal) throw new Error('Modal HTML not found (#activityAddModal)');

                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);

                if (typeof window.initActivityAddModal === 'function') {
                    try { window.initActivityAddModal(modal); } catch (e) { console.warn(e); }
                }

                msOpen(modal);
            } catch (err){
                console.error('[AddActivityModal] load failed:', err);
                const fallback = addBase + (addBase.includes('?') ? '&' : '?')
                    + (pid ? ('participant_id='+pid+'&') : '')
                    + (gid ? ('goal_id='+gid+'&') : '')
                    + 'back=' + encodeURIComponent(window.location.href);
                window.location.assign(fallback);
            }
        }

        document.addEventListener('click', function(e){
            const btn = e.target.closest('.js-open-activity-add');
            if (!btn) return;
            if (e.metaKey || e.ctrlKey) return;
            e.preventDefault();
            openActivityAddModal({
                view: btn.getAttribute('data-view') || 'cards',
                participant: btn.getAttribute('data-participant') || '0',
                goal: btn.getAttribute('data-goal') || '0'
            });
        });
    })();
</script>

<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(el);
            else if (typeof MS.open==='function') MS.open(el);
            else if (el) el.style.display='flex';
        }

        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) { s.src = old.src; s.async = false; document.body.appendChild(s); }
                else { s.text = old.textContent || ''; document.body.appendChild(s); }
            });
        }

        async function openShiftNoteAddModal(activityId){
            document.getElementById('shiftNoteAddModal')?.remove();

            const addBase = <?= json_encode($this->Url->build(['controller' => 'ProgressUpdates','action' => 'add']), JSON_UNESCAPED_SLASHES) ?>;
            const backUrl = encodeURIComponent(window.location.href);
            const qs = [
                'modal=1',
                activityId ? ('activity_id=' + encodeURIComponent(activityId)) : '',
                'back=' + backUrl
            ].filter(Boolean).join('&');
            const url = addBase + (addBase.includes('?') ? '&' : '?') + qs;

            try {
                const r = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#shiftNoteAddModal');
                if (!modal) throw new Error('Modal HTML not found (#shiftNoteAddModal)');

                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);

                if (typeof window.initShiftNoteAddModal === 'function') {
                    try { window.initShiftNoteAddModal(modal); } catch (e) { console.warn(e); }
                }
                msOpen(modal);
            } catch (err){
                console.error('[AddShiftNoteModal] load failed:', err);
                const fallback = addBase + (addBase.includes('?') ? '&' : '?')
                    + 'modal=1&'
                    + (activityId ? ('activity_id=' + encodeURIComponent(activityId) + '&') : '')
                    + 'back=' + encodeURIComponent(window.location.href);
                window.location.assign(fallback);
            }
        }

        document.addEventListener('click', function(e){
            const btn = e.target.closest('.js-open-shiftnote-add');
            if (!btn) return;
            if (e.metaKey || e.ctrlKey) return;
            e.preventDefault();
            const id = btn.getAttribute('data-activity-id') || '';
            openShiftNoteAddModal(id);
        });
    })();
</script>
