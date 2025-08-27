<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantSupportWorker $participantSupportWorker
 */

$participantName = $participantSupportWorker->hasValue('participant')
    ? trim(($participantSupportWorker->participant->first_name ?? '') . ' ' . ($participantSupportWorker->participant->last_name ?? ''))
    : __('Participant');

$supportName = $participantSupportWorker->hasValue('support_worker')
    ? trim(($participantSupportWorker->support_worker->first_name ?? '') . ' ' . ($participantSupportWorker->support_worker->last_name ?? ''))
    : __('Support Worker');

$title = $participantName && $supportName
    ? sprintf('%s ↔ %s', $participantName, $supportName)
    : __('Participant Support Worker');

$this->assign('title', h($title));

$start = $participantSupportWorker->start_date ? $participantSupportWorker->start_date->format('M j, Y') : '—';
$end   = $participantSupportWorker->end_date   ? $participantSupportWorker->end_date->format('M j, Y')   : '—';

$today = new \DateTimeImmutable('today');
$isActive = !$participantSupportWorker->end_date || ($participantSupportWorker->end_date >= $today);
$statusLabel = $isActive ? __('Active') : __('Ended');
$statusClass = $isActive ? 'chip chip-green' : 'chip chip-grey';

$backSafe = $this->request->referer(true) ?: ['controller' => 'ParticipantSupportWorkers', 'action' => 'index'];
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            ['escape' => false, 'class' => 'rf-back-link', 'aria-label' => __('Back'),
                'onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>

        <h1 class="rf-title"><?= h($title) ?></h1>

        <div class="rf-actions" style="display:flex;gap:10px;">
            <?= $this->Html->link(
                __('Edit'),
                ['action' => 'edit', $participantSupportWorker->id],
                ['class' => 'btn rf-btn primary']
            ) ?>

            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $participantSupportWorker->id],
                ['class' => 'btn rf-btn danger',
                    'confirm' => __('Are you sure you want to delete assignment #{0}?', $participantSupportWorker->id)]
            ) ?>

            <?= $this->Html->link(
                __('New Assignment'),
                ['action' => 'add'],
                ['class' => 'btn rf-btn']
            ) ?>
        </div>
    </header>

    <div class="pul-grid">
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Assignment Overview') ?></h4>

            <div class="pul-info">
                <p>
                    <strong><?= __('Participant: ') ?></strong>
                    <?php if ($participantSupportWorker->hasValue('participant')): ?>
                        <?= $this->Html->link(
                            h($participantName),
                            ['controller' => 'Participants', 'action' => 'view', $participantSupportWorker->participant->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('Not Available') ?>
                    <?php endif; ?>
                </p>

                <p>
                    <strong><?= __('Support Worker: ') ?></strong>
                    <?php if ($participantSupportWorker->hasValue('support_worker')): ?>
                        <?= $this->Html->link(
                            h($supportName),
                            ['controller' => 'SupportWorkers', 'action' => 'view', $participantSupportWorker->support_worker->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('Not Available') ?>
                    <?php endif; ?>
                </p>

                <p>
                    <strong><?= __('Status: ') ?></strong>
                    <span class="<?= $statusClass ?>"><?= $statusLabel ?></span>
                </p>
            </div>

            <div class="pul-info">
                <p><strong><?= __('Start Date: ') ?></strong> <?= h($start) ?></p>
                <p><strong><?= __('End Date: ') ?></strong> <?= h($end) ?></p>
                <p><strong><?= __('Assignment ID: ') ?></strong> <?= $this->Number->format($participantSupportWorker->id) ?></p>
            </div>

            <div class="pul-info">
                <p><strong><?= __('Created: ') ?></strong> <?= h($participantSupportWorker->created) ?></p>
                <p><strong><?= __('Modified: ') ?></strong> <?= h($participantSupportWorker->modified) ?></p>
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

<style>
    .btn.danger{ background: #b13b3b; color: #ffffff; }
    .btn.danger:hover{ background:#fecaca; }
</style>
