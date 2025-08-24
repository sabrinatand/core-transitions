<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 * @var string $role  current login roles：admin/supportworker/participant/...
 */
?>
<div class="ndisGoals index content">

    <div class="tabs" style="margin-bottom:12px;">
        <?= $this->Html->link(__('Active Goals'), ['action' => 'index'], ['class' => 'button']) ?>
        <?= $this->Html->link(__('Archived Goals'), ['action' => 'archived'], ['class' => 'button button-outline']) ?>
    </div>

    <h3><?= __('Archived Goals') ?></h3>

    <div class="table-responsive">
        <table>
            <thead>
            <tr>
                <th><?= $this->Paginator->sort('id') ?></th>
                <th><?= $this->Paginator->sort('participant_id', __('Participant')) ?></th>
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

                    <td>
                        <?php if ($ndisGoal->hasValue('participant')): ?>
                            <?= $this->Html->link(
                                h($ndisGoal->participant->first_name ?? ('#' . $ndisGoal->participant_id)),
                                ['controller' => 'Participants', 'action' => 'view', $ndisGoal->participant->id]
                            ) ?>
                        <?php else: ?>
                            <?= h($ndisGoal->participant_id) ?>
                        <?php endif; ?>
                    </td>

                    <td><?= h($ndisGoal->title) ?></td>
                    <td><?= h($ndisGoal->status_label ?? $ndisGoal->status) ?></td>
                    <td><?= h($ndisGoal->difficulty) ?></td>
                    <td><?= h($ndisGoal->target_date) ?></td>

                    <td class="actions">
                        <!-- 查看 -->
                        <?= $this->Html->link(__('View'), ['action' => 'view', $ndisGoal->id]) ?>


                        <?php if (!empty($ndisGoal->can_edit)): ?>
                            <?= $this->Html->link(
                                __('Edit'),
                                ['action' => 'edit', $ndisGoal->id],
                                ['class' => 'btn btn-sm btn-primary']
                            ) ?>


                            <?= $this->Form->postLink(
                                __('Unarchive'),
                                ['action' => 'unarchive', $ndisGoal->id],
                                ['confirm' => __('Restore this goal to Active list?'), 'class' => 'btn btn-sm']
                            ) ?>
                        <?php endif; ?>


                        <?php if (($role ?? '') === 'admin'): ?>
                            <?= $this->Form->postLink(
                                __('Delete'),
                                ['action' => 'delete', $ndisGoal->id],
                                ['confirm' => __('Are you sure you want to delete this goal ({0})? This action cannot be undone.', h($ndisGoal->title))]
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
        <p><?= $this->Paginator->counter(
                __('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')
            ) ?></p>
    </div>
</div>

