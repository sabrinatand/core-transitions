<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 */
?>
<div class="ndisGoals index content">
    <?php if (($role ?? '') !== 'participant'): ?>
        <?= $this->Html->link(__('New Ndis Goal'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <?php endif; ?>

    <h3><?= __('Ndis Goals') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('participant_id') ?></th>
                    <th><?= $this->Paginator->sort('title') ?></th>
                    <th><?= $this->Paginator->sort('status') ?></th>
                    <th><?= $this->Paginator->sort('difficulty') ?></th>
                    <th><?= $this->Paginator->sort('target_date') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ndisGoals as $ndisGoal): ?>
                <tr>
                    <td><?= $this->Number->format($ndisGoal->id) ?></td>
                    <td><?= $ndisGoal->hasValue('participant') ? $this->Html->link($ndisGoal->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $ndisGoal->participant->id]) : '' ?></td>
                    <td><?= h($ndisGoal->title) ?></td>
                    <td><?= h($ndisGoal->status_label) ?></td>
                    <td><?= h($ndisGoal->difficulty) ?></td>
                    <td><?= h($ndisGoal->target_date) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $ndisGoal->id]) ?>

                        <?php if (!empty($ndisGoal->can_edit)): ?>
                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $ndisGoal->id]) ?>
                        <?php endif; ?>

                        <?php

                        $role         = $role         ?? '';
                        $canDeleteFor = $canDeleteFor ?? [];

                        $pid    = $ndisGoal->participant_id ?? null;
                        $pidKey = $pid === null ? null : (string)$pid;

                        $canDelete = ($role === 'admin')
                            || ($canDeleteFor['*'] ?? false)
                            || ($pidKey !== null && ($canDeleteFor[$pidKey] ?? false));
                        ?>

                        <?php if ($canDelete): ?>
                            <?= $this->Form->postLink(
                                __('Delete'),
                                ['action' => 'delete', $ndisGoal->id],
                                ['confirm' => __('Are you sure you want to delete this goal ({0})? This action can not be undone.', h($ndisGoal->title))]
                            ) ?>
                        <?php endif; ?>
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
