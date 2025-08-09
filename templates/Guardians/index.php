<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Guardian> $guardians
 */
?>
<div class="guardians index content">
    <?= $this->Html->link(__('New Guardian'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Guardians') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('account_id') ?></th>
                    <th><?= $this->Paginator->sort('name') ?></th>
                    <th><?= $this->Paginator->sort('relationship_with_participant') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($guardians as $guardian): ?>
                <tr>
                    <td><?= $this->Number->format($guardian->id) ?></td>
                    <td><?= $guardian->hasValue('account') ? $this->Html->link($guardian->account->email, ['controller' => 'Accounts', 'action' => 'view', $guardian->account->id]) : '' ?></td>
                    <td><?= h($guardian->name) ?></td>
                    <td><?= h($guardian->relationship_with_participant) ?></td>
                    <td><?= h($guardian->created) ?></td>
                    <td><?= h($guardian->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $guardian->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $guardian->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $guardian->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $guardian->id),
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