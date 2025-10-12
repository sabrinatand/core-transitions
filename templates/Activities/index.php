<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface|\App\Model\Entity\Activity[] $activities
 * @var \App\Model\Entity\Participant|null $participant
 * @var \Cake\Collection\CollectionInterface $goalOptions
 * @var \Cake\Collection\CollectionInterface|null $participantOptions
 * @var string|null $from
 * @var string|null $to
 * @var int|string|null $goalId
 */

$this->assign('title', __('Activities'));

$identity = $this->request->getAttribute('identity');
$authz    = $this->request->getAttribute('authorization');

$can = function (string $ability, $resource) use ($authz, $identity): bool {
    if (!$authz || !$identity || !is_object($resource)) return false;
    return (bool)$authz->can($identity, $ability, $resource);
};

$role = strtolower((string)($identity?->get('role') ?? ''));
$isParticipant   = $role === 'participant';
$isSupportWorker = $role === 'supportworker';
$isAdmin         = $role === 'admin';

$viewMode  = (string)($this->request->getQuery('view') ?? 'cards');
$showTable = $viewMode === 'table';

$prettyStatus = function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done'        => __('Completed'),
        'cancelled'   => __('Cancelled'),
        default       => (string)$s,
    };
};
$statusClass = fn(?string $s): string =>
    'st-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$s));

$makeActivityCode = fn($activity): string => 'ACT-' . (string)$activity->id;

$shortPlain = function (?string $t, int $limit = 160): string {
    $t = trim((string)$t);
    if ($t === '') return '';
    $t = preg_replace('/\s+/u', ' ', $t);
    return mb_strwidth($t) > $limit ? rtrim(mb_strimwidth($t, 0, $limit, '…')) : $t;
};

$qVal = trim((string)($this->request->getQuery('q') ?? ''));

$fmtDate = function ($v): string {
    if (empty($v)) return '—';
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('dd MMM yyyy');
        }
        $ts = strtotime((string)$v);
        return $ts ? (new \Cake\I18n\FrozenTime($ts))->i18nFormat('dd MMM yyyy') : (string)$v;
    } catch (\Throwable $e) {
        return (string)$v;
    }
};
$fmtDateTime = function ($v): string {
    if (empty($v)) return '—';
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('dd MMM yyyy, h:mm a');
        }
        $ts = strtotime((string)$v);
        return $ts ? (new \Cake\I18n\FrozenTime($ts))->i18nFormat('dd MMM yyyy, h:mm a') : (string)$v;
    } catch (\Throwable $e) {
        return (string)$v;
    }
};

$csrfToken = (string)($this->request->getAttribute('csrfToken') ?? '');
$updateUrlBase = rtrim($this->Url->build('/activities/update-status/', ['escape' => false]), '/') . '/';
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="container act-shell">
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;">
            <?php $this->start('page_heading'); ?>
            <h1 class="topbar__title">Activities<span class="muted" style="font-size:1.1rem;" data-accounts-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?></h1>
                <?php $this->end(); ?>
            </span>
        </div>

        <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
            <?= $this->Form->create(null, [
                'type' => 'get',
                'url'  => ['action' => 'index'], // ensure clean action path
                'class' => 'search-form',
                'role' => 'search',
                'id' => 'act-search-form',
                'autocomplete' => 'off'
            ]) ?>
            <?= $this->Form->hidden('state', ['value' => $stateToken ?? '']) ?> <!-- state token -->
            <?= $this->Form->hidden('view', ['value' => $viewMode]) ?>
            <?= $this->Form->hidden('participant_id', ['value' => $this->request->getQuery('participant_id')]) ?>
            <?= $this->Form->hidden('goal_id',        ['value' => $this->request->getQuery('goal_id')]) ?>
            <?= $this->Form->hidden('from',           ['value' => $this->request->getQuery('from')]) ?>
            <?= $this->Form->hidden('to',             ['value' => $this->request->getQuery('to')]) ?>
            <?= $this->Form->hidden('status',         ['value' => $this->request->getQuery('status')]) ?>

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

            <div class="filters-wrap" style="position:relative;">
                <button id="filtersBtn" class="btn rf-btn" type="button"><?= __('Filters') ?></button>
                <div id="filterPopover" class="filter-popover" aria-hidden="true" style="display:none;position:absolute;right:0;top:calc(100% + 6px);background:#fff;border:1px solid #eee6d9;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.08);padding:12px;min-width:280px;z-index:20;">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'url'  => ['action' => 'index'], // ensure clean action path
                        'class' => 'filter-form',
                        'id' => 'act-filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <?= $this->Form->hidden('state', ['value' => $stateToken ?? '']) ?> <!-- state token -->
                    <?= $this->Form->hidden('view', ['value' => $viewMode]) ?>
                    <?= $this->Form->hidden('q',    ['value' => $this->request->getQuery('q')]) ?>

                    <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr;gap:10px;">
                        <?php if (!empty($participantOptions)): ?>
                            <div class="form-group">
                                <label class="rf-label" for="fp_participant_id"><?= __('Participant') ?></label>
                                <?php
                                // Determine the currently selected pid (forced for participant role)
                                $currentPid = (int)(
                                    $this->request->getQuery('participant_id')
                                    ?? ($currentPidForced ?? 0)
                                    ?? ($participant->id ?? 0)
                                );
                                ?>
                                <select id="fp_participant_id" name="participant_id" class="form-select"
                                    <?= $isParticipant ? 'disabled aria-disabled="true"' : '' ?>>
                                    <?php if (!$isParticipant): ?>
                                        <option value=""><?= __('All participants') ?></option>
                                    <?php endif; ?>
                                    <?php foreach ($participantOptions as $p): ?>
                                        <?php
                                        $pid  = (int)$p->id;
                                        $name = trim(($p->first_name ?? '').' '.($p->last_name ?? '')) ?: ('#'.$pid);
                                        ?>
                                        <option value="<?= $pid ?>" <?= $pid === $currentPid ? 'selected' : '' ?>>
                                            <?= h($name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($isParticipant): ?>
                                    <!-- Ensure the value still submits even though the select is disabled -->
                                    <input type="hidden" name="participant_id" value="<?= (int)$currentPid ?>">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="rf-label" for="fp_goal_id"><?= __('Goal') ?></label>
                            <!-- Disabled by default; populated via JS when a participant is selected -->
                            <select id="fp_goal_id" name="goal_id" class="form-select" disabled>
                                <option value=""><?= __('All goals') ?></option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="rf-label" for="fp_status"><?= __('Status') ?></label>
                            <select id="fp_status" name="status" class="form-select">
                                <?php $curStatus = (string)($this->request->getQuery('status') ?? ''); ?>
                                <option value=""><?= __('All statuses') ?></option>
                                <option value="scheduled"   <?= $curStatus==='scheduled'   ? 'selected' : '' ?>><?= __('Scheduled') ?></option>
                                <option value="in_progress" <?= $curStatus==='in_progress' ? 'selected' : '' ?>><?= __('In Progress') ?></option>
                                <option value="done"        <?= $curStatus==='done'        ? 'selected' : '' ?>><?= __('Completed') ?></option>
                                <option value="cancelled"   <?= $curStatus==='cancelled'   ? 'selected' : '' ?>><?= __('Cancelled') ?></option>
                            </select>
                        </div>

                        <!-- From / To now DATE-ONLY -->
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

            <?php if ($isAdmin || $isSupportWorker): ?>
                <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
            <?php endif; ?>
        </div>
    </header>

    <div id="actContainer" data-activities-container>
        <?php if ($showTable): ?>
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
                    <?php foreach ($activities as $a): ?>
                        <?php
                        $activityCode = $makeActivityCode($a);
                        $pName = $a->participant ? trim(($a->participant->first_name ?? '').' '.($a->participant->last_name ?? '')) : '';
                        $sName = $a->support_worker ? trim(($a->support_worker->first_name ?? '').' '.($a->support_worker->last_name ?? '')) : '';
                        $firstLetter = strtoupper(mb_substr($a->title ?: 'A', 0, 1));
                        $viewUrl = $this->Url->build(['action' => 'view', $a->id]);
                        $updateUrl = $this->Url->build(['controller' => 'Activities', 'action' => 'updateStatus', $a->id]);
                        ?>
                        <tr class="row-link" data-href="<?= $viewUrl ?>" role="link" tabindex="0">
                            <td>
                                <div class="cell-flex">
                                    <div class="avatar-dot"><?= h($firstLetter) ?></div>
                                    <div class="cell-stack">
                                        <div class="txt-strong wrap-wide">
                                            <?= h($a->title ?: $activityCode) ?>
                                            <?php if ($a->is_milestone): ?>
                                                <span class="chip chip-blue" style="margin-left:6px;"><?= __('Milestone') ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="muted small wrap-ellipsis-lg">
                                            <?= __('Code: {0}', h($activityCode)) ?>
                                            <?php if ($a->activity_date): ?> • <?= h($a->activity_date) ?><?php endif; ?>
                                            <?php if ($a->start_time || $a->finish_time): ?>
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
                                    <?php if (!empty($a->status)): ?>
                                        <span class="pill status <?= $statusClass($a->status) ?>">
                                            <?= $prettyStatus($a->status) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>

                                    <select class="form-select status-dropdown"
                                            data-id="<?= (int)$a->id ?>"
                                            data-url="<?= $updateUrl ?>"
                                            aria-label="<?= h(__('Change status for {0}', $a->title ?: $activityCode)) ?>"
                                            style="min-width:160px;">
                                        <option value="scheduled"   <?= $a->status==='scheduled'   ? 'selected' : '' ?>><?= __('Scheduled') ?></option>
                                        <option value="in_progress" <?= $a->status==='in_progress' ? 'selected' : '' ?>><?= __('In Progress') ?></option>
                                        <option value="done"        <?= $a->status==='done'        ? 'selected' : '' ?>><?= __('Completed') ?></option>
                                        <option value="cancelled"   <?= $a->status==='cancelled'   ? 'selected' : '' ?>><?= __('Cancelled') ?></option>
                                    </select>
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
                                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $a->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                        <?php endif; ?>

                                        <?php if ($a->status === 'done' && empty($a->progress_update)): ?>
                                            <?= $this->Html->link(__('Add Shift Note'), [
                                                'controller' => 'ProgressUpdates',
                                                'action' => 'add',
                                                '?' => ['activity_id' => $a->id]
                                            ], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                        <?php elseif ($a->status === 'done' && !empty($a->progress_update)): ?>
                                            <span class="muted menu-item"><?= __('Shift note already added') ?></span>
                                        <?php else: ?>
                                            <span class="muted menu-item"><?= __('Shift note available after completion.') ?></span>
                                        <?php endif; ?>

                                        <?php if ($can('delete', $a)) : ?>
                                            <?= $this->Form->postLink(
                                                __('Delete'),
                                                ['action' => 'delete', $a->id],
                                                [
                                                    'class'   => 'menu-item danger',
                                                    'role'    => 'menuitem',
                                                    'confirm' => __('Delete activity {0}?', $activityCode)
                                                ]
                                            ) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($activities) === 0): ?>
                        <tr>
                            <td colspan="8" class="muted" style="text-align:center;">
                                <?= $qVal !== '' ? __('No matching search results :(') : __('No activities yet.') ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="act-cards" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;">
                <?php if (empty($activities) || $activities->count() === 0): ?>
                    <div class="pl-empty" style="--empty-img: url('<?= $this->Url->image('empty-search.png') ?>'); grid-column:1 / -1;">
                        <div class="empty-illustration" aria-hidden="true"></div>
                        <h3 class="empty-title">
                            <?= $qVal !== '' ? __('No matching search results :(') : __('No activities yet.') ?>
                        </h3>
                        <img src="<?= $this->Url->image('empty-search.png') ?>" alt="" class="empty-img-fallback">
                    </div>
                <?php else: ?>
                    <?php foreach ($activities as $a): ?>
                        <?php
                        $activityCode = $makeActivityCode($a);
                        $pName = $a->participant ? trim(($a->participant->first_name ?? '').' '.($a->participant->last_name ?? '')) : '';
                        $sName = $a->support_worker ? trim(($a->support_worker->first_name ?? '').' '.($a->support_worker->last_name ?? '')) : '';
                        $desc  = $shortPlain($a->description ?? '');
                        $viewUrl = $this->Url->build(['action' => 'view', $a->id]);
                        $updateUrl = $this->Url->build(['controller' => 'Activities', 'action' => 'updateStatus', $a->id]);
                        ?>
                        <article class="card act-card row-link"
                                 data-href="<?= $viewUrl ?>"
                                 role="link" tabindex="0"
                                 aria-label="<?= h(__('View activity: {0}', $a->title ?? $activityCode)) ?>"
                                 style="padding:12px;">
                            <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
                                <h3 class="act-card__title" style="margin:0;font-weight:700;">
                                    <?= h($a->title ?? $activityCode) ?>
                                    <?php if ($a->is_milestone): ?>
                                        <span class="chip chip-blue" style="margin-left:6px;"><?= __('Milestone') ?></span>
                                    <?php endif; ?>
                                </h3>
                                <?php if (!empty($a->status)): ?>
                                    <span class="pill status <?= $statusClass($a->status) ?>">
                                        <?= $prettyStatus($a->status) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($desc !== ''): ?>
                                <p class="act-card__desc" style="margin:.35rem 0 .5rem;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">
                                    <?= h($desc) ?>
                                </p>
                            <?php endif; ?>

                            <dl class="act-card__meta" style="display:grid;grid-template-columns:auto 1fr;gap:6px 10px;font-size:.95rem;">
                                <dt class="muted"><?= __('Date') ?></dt>
                                <dd><?= h($a->activity_date) ?: '—' ?></dd>

                                <dt class="muted"><?= __('Start') ?></dt>
                                <dd><?= h($a->start_time) ?: '—' ?></dd>

                                <dt class="muted"><?= __('Finish') ?></dt>
                                <dd><?= h($a->finish_time) ?: '—' ?></dd>

                                <dt class="muted"><?= __('Participant') ?></dt>
                                <dd><?= h($pName) ?: '—' ?></dd>

                                <dt class="muted"><?= __('Support worker') ?></dt>
                                <dd><?= h($sName) ?: '—' ?></dd>
                            </dl>

                            <div class="muted" style="margin-top:.5rem;font-size:.9rem;">
                                <?= __('Activity Code: {0}', h($activityCode)) ?>
                            </div>

                            <div style="margin-top:.5rem;display:flex;align-items:center;gap:8px;">
                                <label for="status-<?= (int)$a->id ?>" class="muted" ><?= __('Update status') ?>:</label>
                                <select id="status-<?= (int)$a->id ?>" class="form-select status-dropdown"
                                        data-id="<?= (int)$a->id ?>" data-url="<?= $updateUrl ?>" style="min-width:180px;">
                                    <option value="scheduled"   <?= $a->status==='scheduled'   ? 'selected' : '' ?>><?= __('Scheduled') ?></option>
                                    <option value="in_progress" <?= $a->status==='in_progress' ? 'selected' : '' ?>><?= __('In Progress') ?></option>
                                    <option value="done"        <?= $a->status==='done'        ? 'selected' : '' ?>><?= __('Completed') ?></option>
                                    <option value="cancelled"   <?= $a->status==='cancelled'   ? 'selected' : '' ?>><?= __('Cancelled') ?></option>
                                </select>
                            </div>

                            <?php if ($a->status === 'done' && empty($a->progress_update)): ?>
                                <?= $this->Html->link(__('Add Shift Note'), [
                                    'controller' => 'ProgressUpdates',
                                    'action' => 'add',
                                    '?' => ['activity_id' => $a->id]
                                ], ['class' => 'btn rf-btn primary', 'style' => 'margin-top:.5rem;']) ?>
                            <?php elseif ($a->status === 'done' && !empty($a->progress_update)): ?>
                                <span class="muted" style="font-size:.85rem;margin-top:.5rem;display:inline-block;">
                                    <?= __('Shift note already added') ?>
                                </span>
                            <?php else: ?>
                                <span class="muted" style="font-size:.85rem;margin-top:.5rem;display:inline-block;">
                                    <?= __('Shift note available after completion.') ?>
                                </span>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    // Keep URL clean in paginator: only pass state; Cake adds page=N.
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
    .act-card.row-link { transition: box-shadow .15s ease, transform .05s ease; cursor: pointer; }
    .act-card.row-link:hover { box-shadow: 0 6px 18px rgba(0,0,0,.06); }
    .act-card.row-link:active { transform: translateY(1px); }
</style>

<!-- Payload for dependent goal dropdown -->
<script>
    window.__ACT_FILTER_DATA__ = {
        goalsByParticipant: <?= json_encode($goalsByParticipant ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        currentPid: <?= (int)($currentPid ?? 0) ?>,
        currentGid: <?= (int)($currentGid ?? 0) ?>,
        isParticipant: <?= $isParticipant ? 'true' : 'false' ?>, // NEW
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

        const filtersBtn  = document.getElementById('filtersBtn');
        const popover     = document.getElementById('filterPopover');
        const filterForm  = document.getElementById('act-filter-form');
        const clearBtn    = document.getElementById('actFilterClear');

        const csrf = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES) ?>;
        const updateBase = <?= json_encode($updateUrlBase, JSON_UNESCAPED_SLASHES) ?>;

        // Shared confirmation modal elements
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
        // include state so AJAX requests carry the token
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

            // Build full params for the server request from the form
            const fd = new FormData(searchForm);
            const state = (fd.get('state') || '').toString();
            const page  = '1';

            const action = searchForm.getAttribute('action') || window.location.href;
            const u = new URL(action, window.location.origin);
            u.search = ''; u.hash = '';

            // Full params (server needs everything to render)
            const fullParams = new URLSearchParams();
            for (const [k, v] of fd.entries()) fullParams.set(k, String(v));
            fullParams.set('page', page);
            const fetchUrl = u.pathname + '?' + fullParams.toString();

            // Clean URL (only state + page) for the address bar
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

                    history.replaceState(null, '', cleanUrl); // hide raw filters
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
            if (e.target.closest('#filterPopover') || e.target.closest('#filtersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        // ------------------ Dependent Goal Filter ------------------
        const d = window.__ACT_FILTER_DATA__ || {};
        const goalsByParticipant = d.goalsByParticipant || {};
        const curPid = Number(d.currentPid || 0);
        const curGid = Number(d.currentGid || 0);

        const selPid = filterForm?.querySelector('#fp_participant_id'); // may be null for participant role
        const selGid = filterForm?.querySelector('#fp_goal_id');

        function labelForGoal(goal) {
            return goal.archived ? `${goal.title} (${d.i18n.archived})` : goal.title;
        }

        function populateGoalsFor(pid, keepSelection=false) {
            if (!selGid) return;

            // reset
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

        // Initial state:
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
                // Participant role: use currentPid if provided
                if (curPid) populateGoalsFor(curPid, true);
                else { selGid.disabled = true; selGid.value = ''; }
            }
        })();
        // ------------------ END Dependent Goal Filter -------------------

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

        // UPDATED: Clear handler — also re-disables the Goal dropdown
        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();

            const selPidEl = filterForm.querySelector('[name="participant_id"]');
            const selGidEl = filterForm.querySelector('[name="goal_id"]');
            const selSta   = filterForm.querySelector('[name="status"]');
            const inpFrom  = filterForm.querySelector('[name="from"]');
            const inpTo    = filterForm.querySelector('[name="to"]');

            const isParticipantRole = !!(window.__ACT_FILTER_DATA__ && window.__ACT_FILTER_DATA__.isParticipant);
            const pinnedPid = Number(window.__ACT_FILTER_DATA__?.currentPid || 0);

            // Reset non-participant filters
            if (selSta) selSta.value = '';
            if (inpFrom) inpFrom.value = '';
            if (inpTo)   inpTo.value   = '';

            if (isParticipantRole) {
                // Keep the participant pinned to themselves
                if (selPidEl) selPidEl.value = String(pinnedPid || '');
                ensureHidden('participant_id').value = String(pinnedPid || '');

                // Reset goal to "All goals" but keep it enabled for this participant
                if (selGidEl) {
                    selGid.innerHTML = '';
                    const o = document.createElement('option');
                    o.value = '';
                    o.textContent = (window.__ACT_FILTER_DATA__?.i18n?.allGoals) || 'All goals';
                    selGid.appendChild(o);

                    // repopulate with their goals and keep dropdown enabled
                    if (pinnedPid) {
                        populateGoalsFor(pinnedPid, false);
                        selGid.value = '';       // clear selection
                        selGid.disabled = false; // stays usable for the participant’s goals
                    } else {
                        selGid.disabled = true;
                    }
                }

                // Clear other hidden fields, but KEEP participant_id
                ensureHidden('goal_id').value        = '';
                ensureHidden('status').value         = '';
                ensureHidden('from').value           = '';
                ensureHidden('to').value             = '';

            } else {
                // Non-participant roles: behave as before (fully clear)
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
            const card = e.target.closest('.act-card.row-link');
            if (!card) return;
            if (e.target.closest('a, button, select, input, textarea, label, [role="button"]')) return;
            if (window.getSelection?.().toString().length) return;
            const url = card.getAttribute('data-href');
            if (!url) return;
            openUrl(url, e.metaKey || e.ctrlKey);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const card = e.target.closest('.act-card.row-link');
            if (!card) return;
            const url = card.getAttribute('data-href');
            if (url) { e.preventDefault(); openUrl(url, false); }
        });

        // Clamp helper for date-only inputs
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

        // ===== Status dropdown: confirmation + AJAX save + rollback (增强版) =====
        function attachStatusHandlers(ctx){
            (ctx || document).querySelectorAll('.status-dropdown').forEach(function(sel){
                if (sel.dataset.bound === '1') return;
                sel.dataset.bound = '1';

                sel.setAttribute('data-original', sel.value);

                sel.addEventListener('mousedown', e => e.stopPropagation());
                sel.addEventListener('click',     e => e.stopPropagation());

                sel.addEventListener('change', async function(){
                    const id = this.dataset.id;
                    const url = this.dataset.url || (updateBase + id); // ✅ 优先 data-url
                    const newStatus = this.value;
                    const original  = this.getAttribute('data-original') || '';
                    const label = this.options[this.selectedIndex]?.text || newStatus;

                    // Build a friendlier confirm message using the context (title/code if available)
                    const getActivityLabel = (sel) => {
                        // 1) From aria-label on the select (table view sets this)
                        const aria = sel.getAttribute('aria-label');
                        if (aria) {
                            // "Change status for XYZ" -> "XYZ"
                            return aria.replace(/^<?= addslashes(__('Change status for')) ?>\s*/i, '').trim();
                        }
                        // 2) Card view: read the card title
                        const card = sel.closest('.act-card');
                        const cardTitle = card?.querySelector('.act-card__title')?.textContent?.trim();
                        if (cardTitle) return cardTitle;

                        // 3) Table row: read the main title/code cell
                        const row = sel.closest('tr');
                        const rowTitle = row?.querySelector('.txt-strong')?.textContent?.trim();
                        if (rowTitle) return rowTitle;

                        return '';
                    };

                    const subject = getActivityLabel(this);
                    const message = subject
                        ? `<?= addslashes(__('Change status for')) ?> ${subject} <?= addslashes(__('to')) ?> "${label}"?`
                        : `<?= addslashes(__('Change status to')) ?> "${label}"?`;

// If modal isn’t present for any reason, fall back gracefully
                    if (!appModal || !appMsg || !appOk) {
                        if (!window.confirm(message)) { this.value = original; }
                        else proceed();
                        return;
                    }

// Open shared modal
                    appMsg.textContent = message;

// Temporarily tweak header + button text, then restore on close
                    const titleEl   = appModal.querySelector('.modal-header h3');
                    const prevTitle = titleEl?.textContent;
                    const prevOkTxt = appOk?.textContent;
                    if (titleEl) titleEl.textContent = '<?= addslashes(__('Confirm status update')) ?>';
                    if (appOk)   appOk.textContent   = '<?= addslashes(__('Update')) ?>';

                    const closeModal = () => { appModal.style.display = 'none'; };
                    const openModal  = () => { appModal.style.display = 'flex'; };

// Restore labels when modal is dismissed (by cancel, X, overlay, or Esc)
                    const restore = () => {
                        if (titleEl && typeof prevTitle === 'string') titleEl.textContent = prevTitle;
                        if (appOk   && typeof prevOkTxt === 'string') appOk.textContent   = prevOkTxt;
                        document.removeEventListener('click', onClose);
                        document.removeEventListener('keydown', onEsc);
                        appOk?.removeEventListener('click', onOk);
                    };

                    const onClose = (ev) => {
                        if (ev.target === appModal || ev.target.closest?.('[data-close-modal="appConfirmModal"]')) {
                            this.value = original; // rollback on cancel/close
                            restore();
                            closeModal();
                        }
                    };
                    const onEsc = (ev) => {
                        if (ev.key === 'Escape') {
                            this.value = original; // rollback on Esc
                            restore();
                            closeModal();
                        }
                    };

                    const proceed = async () => {
                        try {
                            const res = await fetch(url, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-Token': csrf
                                },
                                body: JSON.stringify({ status: newStatus })
                            });

                            const ct = res.headers.get('content-type') || '';
                            if (!ct.includes('application/json')) {
                                const text = await res.text();
                                throw new Error(`Non-JSON response (HTTP ${res.status}). ${text.slice(0,200)}`);
                            }
                            const data = await res.json();
                            if (!res.ok || !data?.success) {
                                throw new Error(data?.message || `HTTP ${res.status}`);
                            }

                            // Commit new value and update the pill
                            this.setAttribute('data-original', newStatus);
                            const scope = this.closest('td, article') || this.parentElement;
                            const pill  = scope?.querySelector('.pill.status');
                            if (pill) {
                                pill.textContent = label;
                                pill.className = 'pill status ' + ('st-' + newStatus.replace(/[^a-z0-9]+/g,'-'));
                            }
                        } catch (err) {
                            alert('<?= addslashes(__('Update failed:')) ?> ' + (err?.message || 'Unknown'));
                            this.value = original; // rollback on failure
                        }
                    };

                    const onOk = async () => {
                        // Confirm -> proceed with save
                        document.removeEventListener('click', onClose);
                        document.removeEventListener('keydown', onEsc);
                        restore();
                        closeModal();
                        await proceed();
                    };

                    document.addEventListener('click', onClose);
                    document.addEventListener('keydown', onEsc);
                    appOk?.addEventListener('click', onOk, { once: true });

                    openModal();

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-Token': csrf
                            },
                            body: JSON.stringify({ status: newStatus })
                        });

                        const ct = res.headers.get('content-type') || '';
                        if (!ct.includes('application/json')) {
                            const text = await res.text();
                            throw new Error(`Non-JSON response (HTTP ${res.status}). ${text.slice(0,200)}`);
                        }
                        const data = await res.json();
                        if (!res.ok || !data?.success) {
                            throw new Error(data?.message || `HTTP ${res.status}`);
                        }

                        this.setAttribute('data-original', newStatus);
                        const scope = this.closest('td, article') || this.parentElement;
                        const pill = scope?.querySelector('.pill.status');
                        if (pill) {
                            pill.textContent = label;
                            pill.className = 'pill status ' + ('st-' + newStatus.replace(/[^a-z0-9]+/g,'-'));
                        }
                    } catch (err) {
                        alert('<?= addslashes(__('Update failed:')) ?> ' + (err?.message || 'Unknown'));
                        this.value = original;
                    }
                });
            });
        }

        // 初始绑定
        attachStatusHandlers(document);

        // 若使用了 AJAX 过滤替换 DOM，需要重新绑定
        const observer = new MutationObserver(muts => {
            muts.forEach(m => {
                if ([...m.addedNodes].some(n => n.nodeType === 1 && (n.matches?.('[data-activities-container]') || n.querySelector?.('.status-dropdown')))) {
                    attachStatusHandlers(document);
                }
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    })();
</script>

<style>
    .act-card.row-link { transition: box-shadow .15s ease, transform .05s ease; cursor: pointer; }
    .act-card.row-link:hover { box-shadow: 0 6px 18px rgba(0,0,0,.06); }
    .act-card.row-link:active { transform: translateY(1px); }
</style>


