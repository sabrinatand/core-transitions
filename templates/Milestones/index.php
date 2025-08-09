<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Milestone> $milestones
 */
?>
<div class="milestones index content">
    <?= $this->Html->link(__('New Milestone'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Milestones') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('goal_id') ?></th>
                    <th><?= $this->Paginator->sort('title') ?></th>
                    <th><?= $this->Paginator->sort('is_completed') ?></th>
                    <th><?= $this->Paginator->sort('due_date') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($milestones as $milestone): ?>
                <tr>
                    <td><?= $this->Number->format($milestone->id) ?></td>
                    <td><?= $milestone->hasValue('goal') ? $this->Html->link($milestone->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $milestone->goal->id]) : '' ?></td>
                    <td><?= h($milestone->title) ?></td>
                    <td><?= h($milestone->is_completed) ?></td>
                    <td><?= h($milestone->due_date) ?></td>
                    <td><?= h($milestone->created) ?></td>
                    <td><?= h($milestone->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $milestone->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $milestone->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $milestone->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $milestone->id),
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