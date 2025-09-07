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

// Inline permission check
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

$viewMode  = (string)($this->request->getQuery('view') ?? 'cards'); // 'cards'|'table'
$showTable = $viewMode === 'table';
$toggleTo  = $showTable ? 'cards' : 'table';

$prettyStatus = function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done'        => __('Completed'),
        'cancelled'   => __('Cancelled'),
        default       => (string)$s,
    };
};
$statusClass = function (?string $s): string {
    $s = strtolower((string)$s);
    return 'st-' . preg_replace('/[^a-z0-9]+/', '-', $s);
};
?>

<section class="rf-shell container act-shell">
    <header class="rf-header act-head">
        <h1 class="rf-title"><?= $showTable ? __('Activities (Table)') : __('Recent Activities') ?></h1>

        <div class="act-actions">
            <?= $this->Html->link(
                $showTable ? __('Card view') : __('Table view'),
                ['?' => array_merge($this->request->getQueryParams(), ['view' => $toggleTo])],
                ['class' => 'btn rf-btn view-toggle']
            ) ?>

            <?php if ($isAdmin || $isSupportWorker): ?>
                <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
            <?php endif; ?>
        </div>
    </header>

    <!-- Filters -->
    <div class="rf-card act-filters">
        <?= $this->Form->create(null, ['type' => 'get', 'id' => 'filters', 'class' => 'rf-form']) ?>
        <?= $this->Form->hidden('view', ['value' => $viewMode]) ?>

        <div class="rf-row rf-gap">
            <?php if (!$isParticipant && !empty($participantOptions)): ?>
                <div class="rf-col rf-col-4">
                    <label class="rf-label" for="participant_id"><?= __('Participant') ?></label>
                    <div class="rf-select-wrapper">
                        <select id="participant_id" name="participant_id" class="rf-input">
                            <?php
                            $currentPid = (int)($this->request->getQuery('participant_id') ?? ($participant->id ?? 0));
                            ?>
                            <option value="" <?= $currentPid === 0 ? 'selected' : '' ?>>
                                <?= __('All participants') ?>
                            </option>
                            <?php foreach ($participantOptions as $p):
                                $pid  = (int)$p->id;
                                $name = trim(($p->first_name ?? '').' '.($p->last_name ?? ''));
                                $sel  = $pid === $currentPid ? 'selected' : '';
                                ?>
                                <option value="<?= $pid ?>" <?= $sel ?>>
                                    <?= h($name ?: ('#'.$pid)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                    </div>
                </div>
            <?php endif; ?>

            <div class="rf-col rf-col-4 rf-col-6-md">
                <label class="rf-label" for="from"><?= __('From') ?></label>
                <input id="from" type="datetime-local" name="from"
                       value="<?= h($from ?? '') ?>"
                       class="rf-input"
                       min="1000-01-01T00:00"
                       max="9999-12-31T23:59">
            </div>

            <div class="rf-col rf-col-4 rf-col-6-md">
                <label class="rf-label" for="to"><?= __('To') ?></label>
                <input id="to" type="datetime-local" name="to"
                       value="<?= h($to ?? '') ?>"
                       class="rf-input"
                       min="1000-01-01T00:00"
                       max="9999-12-31T23:59">
            </div>

            <div class="rf-col rf-col-6 rf-col-4-md">
                <label class="rf-label" for="goal_id"><?= __('Goal') ?></label>
                <div class="rf-select-wrapper">
                    <select id="goal_id" name="goal_id" class="rf-input">
                        <option value=""><?= __('All goals') ?></option>
                        <?php foreach ($goalOptions ?? [] as $g): ?>
                            <option
                                value="<?= (int)$g->id ?>"
                                data-pid="<?= (int)($g->participant_id ?? 0) ?>"
                                <?= ((string)$goalId === (string)$g->id) ? 'selected' : '' ?>>
                                <?= h($g->title) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>

            <div class="rf-col rf-col-6 rf-col-4-md act-filter-cta">
                <label class="rf-label" style="visibility:hidden">.</label>
                <div style="display:flex; gap:8px;">
                    <button class="btn rf-btn primary" type="submit"><?= __('Apply') ?></button>
                    <?= $this->Html->link(
                        __('Clear'),
                        ['action' => 'index', '?' => ['view' => $viewMode]],
                        ['class' => 'btn rf-btn']
                    ) ?>
                </div>
            </div>
        </div>
        <?= $this->Form->end() ?>
    </div>

    <?php if ($showTable): ?>
        <!-- TABLE VIEW -->
        <div class="table-responsive card">
            <table>
                <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('title',__('Title')) ?></th>
                    <th><?= $this->Paginator->sort('goal_id', __('Goal')) ?></th>
                    <th><?= $this->Paginator->sort('milestone_id', __('Milestone')) ?></th>
                    <th><?= $this->Paginator->sort('account_id', __('Support Worker')) ?></th>
                    <th><?= $this->Paginator->sort('participant_id', __('Participant')) ?></th>
                    <th><?= $this->Paginator->sort('location', __('Location')) ?></th>
                    <th><?= $this->Paginator->sort('status', __('Status')) ?></th>
                    <th><?= $this->Paginator->sort('activity_date', __('Date')) ?></th>
                    <th><?= $this->Paginator->sort('start_time', __('Start')) ?></th>
                    <th><?= $this->Paginator->sort('finish_time', __('Finish')) ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <?php if ($isAdmin || $isSupportWorker || $isParticipant): ?>
                        <th class="actions"><?= __('Actions') ?></th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td><?= $this->Number->format($activity->id) ?></td>
                        <td><?= h($activity->title) ?></td>
                        <td>
                            <?php if ($activity->goal): ?>
                                <?= $this->Html->link(
                                    $activity->goal->title,
                                    ['controller'=>'NdisGoals','action'=>'view',$activity->goal->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($activity->milestone): ?>
                                <?= $this->Html->link(
                                    $activity->milestone->title,
                                    ['controller'=>'Milestones','action'=>'view',$activity->milestone->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($activity->account): ?>
                                <?= $this->Html->link(
                                    trim(($activity->account->first_name ?? '').' '.($activity->account->last_name ?? '')),
                                    ['controller'=>'Accounts','action'=>'view',$activity->account->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($activity->participant): ?>
                                <?= $this->Html->link(
                                    trim($activity->participant->first_name.' '.($activity->participant->last_name ?? '')),
                                    ['controller'=>'Participants','action'=>'view',$activity->participant->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td><?= h($activity->location) ?></td>

                        <td>
                            <?php if (!empty($activity->status)): ?>
                                <span class="pill status <?= $statusClass($activity->status) ?>">
                                    <?= $prettyStatus($activity->status) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= h($activity->activity_date) ?></td>
                        <td><?= h($activity->start_time) ?></td>
                        <td><?= h($activity->finish_time) ?></td>
                        <td><?= h($activity->created) ?></td>
                        <td><?= h($activity->modified) ?></td>

                        <?php if ($isAdmin || $isSupportWorker): ?>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $activity->id]) ?>

                                <?= $this->Html->link(
                                    __('Edit'),
                                    ['action' => 'edit', $activity->id, '?' => $this->request->getQueryParams()]
                                ) ?>

                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['action' => 'delete', $activity->id, '?' => $this->request->getQueryParams()],
                                    ['confirm' => __('Are you sure you want to delete # {0}?', $activity->id)]
                                ) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <!-- CARD VIEW -->
        <div id="activity-list" class="act-cards">
            <?php if (empty($activities) || $activities->count() === 0): ?>
                <div class="card empty"><?= __('No recent activities found.') ?></div>
            <?php else: ?>
                <?php foreach ($activities as $a): ?>
                    <article class="card act-card"
                             data-id="<?= (int)$a->id ?>">

                        <div class="act-card__top">
                            <h3 class="act-card__title">
                                <?= h($a->title ?? ($a->goal->title ?? __('Activity #{0}', $a->id))) ?>
                            </h3>
                            <?php if (!empty($a->status)): ?>
                                <span class="pill status <?= $statusClass($a->status) ?>">
                                    <?= $prettyStatus($a->status) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="act-card__meta muted">
                            <?= h($a->activity_date) ?>
                            <?php if ($a->start_time): ?> • <?= __('Start: {0}', h($a->start_time)) ?><?php endif; ?>
                            <?php if ($a->finish_time): ?> • <?= __('Finish: {0}', h($a->finish_time)) ?><?php endif; ?>
                            <?php if ($a->goal): ?> • <?= __('Goal: {0}', h($a->goal->title)) ?><?php endif; ?>
                            <?php if ($a->milestone): ?> • <?= __('Milestone: {0}', h($a->milestone->title)) ?><?php endif; ?>
                            <?php if ($a->account): ?> • <?= __('Support Worker: {0}', h($a->account->first_name.' '.$a->account->last_name)) ?><?php endif; ?>
                            <?php if (!empty($a->location)): ?> • <?= __('Location: {0}', h($a->location)) ?><?php endif; ?>
                        </div>

                        <?php if (!empty($a->description)): ?>
                            <p class="act-card__desc"><?= nl2br(h($a->description)) ?></p>
                        <?php endif; ?>

                        <?php if ($isAdmin || $isSupportWorker || $isParticipant): ?>
                            <div class="act-card__actions">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $a->id], ['class'=>'btn rf-btn']) ?>

                                <?php if ($can('edit', $a)) : ?>
                                    <?= $this->Html->link(__('Edit'), ['action' => 'edit', $a->id], ['class'=>'btn rf-btn']) ?>
                                <?php endif; ?>

                                <?php if ($can('delete', $a)) : ?>
                                    <?= $this->Form->postLink(
                                        __('Delete'),
                                        ['action' => 'delete', $a->id],
                                        ['confirm' => __('Delete activity #{0}?', $a->id), 'class'=>'btn rf-btn danger-soft']
                                    ) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?= $this->element('pagination') ?>
</section>
