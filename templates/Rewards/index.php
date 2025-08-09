<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Reward> $rewards
 */
?>
<div class="rewards index content">
    <?= $this->Html->link(__('New Reward'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Rewards') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('title') ?></th>
                    <th><?= $this->Paginator->sort('type') ?></th>
                    <th><?= $this->Paginator->sort('milestone_id') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rewards as $reward): ?>
                <tr>
                    <td><?= $this->Number->format($reward->id) ?></td>
                    <td><?= h($reward->title) ?></td>
                    <td><?= h($reward->type) ?></td>
                    <td><?= $reward->hasValue('milestone') ? $this->Html->link($reward->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $reward->milestone->id]) : '' ?></td>
                    <td><?= h($reward->created) ?></td>
                    <td><?= h($reward->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $reward->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $reward->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $reward->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $reward->id),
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