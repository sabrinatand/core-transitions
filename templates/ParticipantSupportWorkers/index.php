<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ParticipantSupportWorker> $participantSupportWorkers
 */
?>
<div class="participantSupportWorkers index content">
    <?= $this->Html->link(__('New Participant Support Worker'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Participant Support Workers') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('participant_id') ?></th>
                    <th><?= $this->Paginator->sort('support_worker_id') ?></th>
                    <th><?= $this->Paginator->sort('start_date') ?></th>
                    <th><?= $this->Paginator->sort('end_date') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($participantSupportWorkers as $participantSupportWorker): ?>
                <tr>
                    <td><?= $this->Number->format($participantSupportWorker->id) ?></td>
                    <td><?= $participantSupportWorker->hasValue('participant') ? $this->Html->link($participantSupportWorker->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $participantSupportWorker->participant->id]) : '' ?></td>
                    <td><?= $participantSupportWorker->hasValue('support_worker') ? $this->Html->link($participantSupportWorker->support_worker->first_name, ['controller' => 'SupportWorkers', 'action' => 'view', $participantSupportWorker->support_worker->id]) : '' ?></td>
                    <td><?= h($participantSupportWorker->start_date) ?></td>
                    <td><?= h($participantSupportWorker->end_date) ?></td>
                    <td><?= h($participantSupportWorker->created) ?></td>
                    <td><?= h($participantSupportWorker->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $participantSupportWorker->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $participantSupportWorker->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $participantSupportWorker->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $participantSupportWorker->id),
                            ]
                        ) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
    </div>
</div>