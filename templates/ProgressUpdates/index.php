<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ProgressUpdate> $progressUpdates
 */
?>
<div class="progressUpdates index content">
    <?= $this->Html->link(__('New Progress Update'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Progress Updates') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('milestone_id') ?></th>
                    <th><?= $this->Paginator->sort('participant_id') ?></th>
                    <th><?= $this->Paginator->sort('goal_id') ?></th>
                    <th><?= $this->Paginator->sort('account_id') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($progressUpdates as $progressUpdate): ?>
                <tr>
                    <td><?= $this->Number->format($progressUpdate->id) ?></td>
                    <td><?= $progressUpdate->hasValue('milestone') ? $this->Html->link($progressUpdate->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $progressUpdate->milestone->id]) : '' ?></td>
                    <td><?= $progressUpdate->hasValue('participant') ? $this->Html->link($progressUpdate->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $progressUpdate->participant->id]) : '' ?></td>
                    <td><?= $progressUpdate->hasValue('goal') ? $this->Html->link($progressUpdate->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $progressUpdate->goal->id]) : '' ?></td>
                    <td><?= $progressUpdate->hasValue('account') ? $this->Html->link($progressUpdate->account->email, ['controller' => 'Accounts', 'action' => 'view', $progressUpdate->account->id]) : '' ?></td>
                    <td><?= h($progressUpdate->created) ?></td>
                    <td><?= h($progressUpdate->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $progressUpdate->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $progressUpdate->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $progressUpdate->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $progressUpdate->id),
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