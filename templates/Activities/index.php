<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Activity> $activities
 */
?>
<div class="activities index content">
    <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Activities') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('goal_id') ?></th>
                    <th><?= $this->Paginator->sort('milestone_id') ?></th>
                    <th><?= $this->Paginator->sort('support_worker_id') ?></th>
                    <th><?= $this->Paginator->sort('participant_id') ?></th>
                    <th><?= $this->Paginator->sort('location') ?></th>
                    <th><?= $this->Paginator->sort('activity_date') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activities as $activity): ?>
                <tr>
                    <td><?= $this->Number->format($activity->id) ?></td>
                    <td><?= $activity->hasValue('goal') ? $this->Html->link($activity->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $activity->goal->id]) : '' ?></td>
                    <td><?= $activity->hasValue('milestone') ? $this->Html->link($activity->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $activity->milestone->id]) : '' ?></td>
                    <td><?= $activity->hasValue('support_worker') ? $this->Html->link($activity->support_worker->first_name, ['controller' => 'SupportWorkers', 'action' => 'view', $activity->support_worker->id]) : '' ?></td>
                    <td><?= $activity->hasValue('participant') ? $this->Html->link($activity->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $activity->participant->id]) : '' ?></td>
                    <td><?= h($activity->location) ?></td>
                    <td><?= h($activity->activity_date) ?></td>
                    <td><?= h($activity->created) ?></td>
                    <td><?= h($activity->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $activity->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $activity->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $activity->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $activity->id),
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