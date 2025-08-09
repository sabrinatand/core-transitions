<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ParticipantReward> $participantRewards
 */
?>
<div class="participantRewards index content">
    <?= $this->Html->link(__('New Participant Reward'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Participant Rewards') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('reward_id') ?></th>
                    <th><?= $this->Paginator->sort('participant_id') ?></th>
                    <th><?= $this->Paginator->sort('date_awarded') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($participantRewards as $participantReward): ?>
                <tr>
                    <td><?= $this->Number->format($participantReward->id) ?></td>
                    <td><?= $participantReward->hasValue('reward') ? $this->Html->link($participantReward->reward->title, ['controller' => 'Rewards', 'action' => 'view', $participantReward->reward->id]) : '' ?></td>
                    <td><?= $participantReward->hasValue('participant') ? $this->Html->link($participantReward->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $participantReward->participant->id]) : '' ?></td>
                    <td><?= h($participantReward->date_awarded) ?></td>
                    <td><?= h($participantReward->created) ?></td>
                    <td><?= h($participantReward->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $participantReward->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $participantReward->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $participantReward->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $participantReward->id),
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