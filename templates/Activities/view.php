<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var mixed $backUrl
 */

$this->assign('title', h($activity->title ?: ('ACT-' . (string)$activity->id)));

$activityCode = 'ACT-' . (string)$activity->id;

// Authorization helper (optional, matches your other views)
$authz    = $this->request->getAttribute('authorization');
$identity = $this->request->getAttribute('identity');
$can = function (string $ability) use ($authz, $identity, $activity): bool {
    return $authz && $identity ? (bool)$authz->can($identity, $ability, $activity) : false;
};

// Status helpers
$prettyStatus = function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done'        => __('Completed'),
        'cancelled'   => __('Cancelled'),
        default       => (string)$s,
    };
};
$chipForStatus = function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => 'chip chip-blue',
        'in_progress' => 'chip chip-blue',
        'done'        => 'chip chip-green',
        'cancelled'   => 'chip chip-grey',
        default       => 'chip',
    };
};

// Names/links
$pName = $activity->participant
    ? trim(($activity->participant->first_name ?? '') . ' ' . ($activity->participant->last_name ?? ''))
    : null;
$sName = $activity->support_worker
    ? trim(($activity->support_worker->first_name ?? '') . ' ' . ($activity->support_worker->last_name ?? ''))
    : null;

$backSafe = $backUrl ?? $this->request->referer(true) ?: ['controller' => 'Activities', 'action' => 'index'];
$statusLabel = $activity->status_label ?? $prettyStatus($activity->status);
?>
<section class="rf-shell container">

    <!-- Header -->
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            ['escape'=>false,'class'=>'rf-back-link','aria-label'=>__('Back'),
                'onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>

        <h1 class="rf-title">
            <?= h($activity->title ?: $activityCode) ?>
        </h1>

        <div class="rf-actions" style="display:flex;gap:10px;">
            <?php if ($can('edit')): ?>
                <?= $this->Html->link(__('Edit Activity'), ['action' => 'edit', $activity->id], ['class'=>'btn rf-btn primary']) ?>
            <?php endif; ?>

            <?php if ($can('delete')): ?>
                <?= $this->Form->postLink(
                    __('Delete'),
                    ['action' => 'delete', $activity->id],
                    ['class'=>'btn rf-btn',
                        'confirm'=>__('Delete activity {0}?', $activityCode)]
                ) ?>
            <?php endif; ?>
        </div>
    </header>

    <!-- Progress Updates -->
    <div class="pul-card">
        <h4 class="pul-subtitle"><?= __('Shift Note') ?></h4>

        <?php if (!empty($activity->progress_updates)): ?>
            <div class="pul-list">
                <?php foreach ($activity->progress_updates as $update): ?>
                    <div class="pul-list-item" style="margin-bottom:12px;padding:8px;border-bottom:1px solid #eee;">
                        <p><strong><?= h($update->title ?: __('(No title)')) ?></strong></p>
                        <p class="muted" style="font-size:.9rem;">
                            <?= __('By: ') ?><?= h($update->account?->first_name . ' ' . $update->account?->last_name) ?>
                            • <?= h($update->created) ?>
                        </p>
                        <?php if (!empty($update->support_provided)): ?>
                            <p><?= h(mb_strimwidth($update->support_provided, 0, 120, '…')) ?></p>
                        <?php endif; ?>
                        <div style="margin-top:6px;display:flex;gap:8px;">
                            <?= $this->Html->link(__('View'), [
                                'controller' => 'ProgressUpdates',
                                'action' => 'view',
                                $update->id
                            ], ['class'=>'btn rf-btn small']) ?>

                            <?= $this->Html->link(__('Edit'), [
                                'controller' => 'ProgressUpdates',
                                'action' => 'edit',
                                $update->id
                            ], ['class'=>'btn rf-btn small']) ?>

                            <?= $this->Form->postLink(
                                __('Delete'),
                                ['controller' => 'ProgressUpdates', 'action' => 'delete', $update->id],
                                [
                                    'class' => 'btn rf-btn small danger',
                                    'confirm' => __('Are you sure you want to delete progress update #{0}?', $update->id)
                                ]
                            ) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted"><?= __('No shift note yet.') ?></p>
        <?php endif; ?>

        <div style="margin-top:10px;">
            <?php if ($activity->status === 'done'): ?>
                <?= $this->Html->link(
                    __('Add Progress Update'),
                    ['controller' => 'ProgressUpdates', 'action' => 'add', '?' => ['activity_id' => $activity->id]],
                    ['class'=>'btn rf-btn primary']
                ) ?>
            <?php else: ?>
                <p class="muted"><?= __('Shift notes can only be added once the activity is completed.') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Content grid -->
    <div class="pul-grid">

        <!-- Overview -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Activity Overview') ?></h4>

            <div class="pul-info">
                <p><strong><?= __('Activity Code: ') ?></strong><?= h($activityCode) ?></p>

                <p><strong><?= __('Status: ') ?></strong>
                    <span class="<?= $chipForStatus($activity->status) ?>">
                        <?= h($statusLabel) ?>
                    </span>
                </p>

                <p><strong><?= __('Milestone: ') ?></strong>
                    <?= (int)$activity->is_milestone === 1 ? __('Yes') : __('No') ?>
                </p>
            </div>

            <div class="pul-info">
                <p><strong><?= __('Goal: ') ?></strong>
                    <?php if ($activity->ndis_goal): ?>
                        <?= $this->Html->link(
                            h($activity->ndis_goal->title),
                            ['controller' => 'NdisGoals', 'action' => 'view', $activity->ndis_goal->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('—') ?>
                    <?php endif; ?>
                </p>

                <p><strong><?= __('Participant: ') ?></strong>
                    <?php if ($activity->participant): ?>
                        <?= $this->Html->link(
                            h($pName ?: ('#'.$activity->participant->id)),
                            ['controller' => 'Accounts', 'action' => 'view', $activity->participant->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('—') ?>
                    <?php endif; ?>
                </p>

                <p><strong><?= __('Support Worker: ') ?></strong>
                    <?php if ($activity->support_worker): ?>
                        <?= $this->Html->link(
                            h($sName ?: ('#'.$activity->support_worker->id)),
                            ['controller' => 'Accounts', 'action' => 'view', $activity->support_worker->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('—') ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Schedule -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Schedule') ?></h4>
            <div class="pul-info">
                <p><strong><?= __('Date: ') ?></strong><?= h($activity->activity_date) ?: '—' ?></p>
                <p><strong><?= __('Start: ') ?></strong><?= h($activity->start_time) ?: '—' ?></p>
                <p><strong><?= __('Finish: ') ?></strong><?= h($activity->finish_time) ?: '—' ?></p>
                <p><strong><?= __('Location: ') ?></strong><?= h($activity->location) ?: '—' ?></p>
            </div>
        </div>

        <!-- Description -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Description') ?></h4>
            <blockquote class="pul-notes">
                <?= $activity->description
                    ? $this->Text->autoParagraph(h($activity->description))
                    : '<span class="muted">'.__('No description.').'</span>' ?>
            </blockquote>
        </div>

        <!-- Meta -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Details & History') ?></h4>
            <div class="pul-info">
                <p><strong><?= __('Created: ') ?></strong><?= h($activity->created) ?></p>
                <p><strong><?= __('Modified: ') ?></strong><?= h($activity->modified) ?></p>
            </div>
        </div>
    </div>

    <div class="rf-actions" style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <?= $this->Html->link(
            __('Back'),
            $backSafe,
            ['class'=>'btn rf-btn','onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>
    </div>
</section>
