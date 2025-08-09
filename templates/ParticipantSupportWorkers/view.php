<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantSupportWorker $participantSupportWorker
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Participant Support Worker'), ['action' => 'edit', $participantSupportWorker->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Participant Support Worker'), ['action' => 'delete', $participantSupportWorker->id], ['confirm' => __('Are you sure you want to delete # {0}?', $participantSupportWorker->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Participant Support Workers'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Participant Support Worker'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="participantSupportWorkers view content">
            <h3><?= h($participantSupportWorker->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $participantSupportWorker->hasValue('participant') ? $this->Html->link($participantSupportWorker->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $participantSupportWorker->participant->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Support Worker') ?></th>
                    <td><?= $participantSupportWorker->hasValue('support_worker') ? $this->Html->link($participantSupportWorker->support_worker->first_name, ['controller' => 'SupportWorkers', 'action' => 'view', $participantSupportWorker->support_worker->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($participantSupportWorker->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Date') ?></th>
                    <td><?= h($participantSupportWorker->start_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('End Date') ?></th>
                    <td><?= h($participantSupportWorker->end_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($participantSupportWorker->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($participantSupportWorker->modified) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>