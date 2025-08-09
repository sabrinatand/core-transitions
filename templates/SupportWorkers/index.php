<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\SupportWorker> $supportWorkers
 */
?>
<div class="supportWorkers index content">
    <?= $this->Html->link(__('New Support Worker'), ['action' => 'add'], ['class' => 'button float-right']) ?>
    <h3><?= __('Support Workers') ?></h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('account_id') ?></th>
                    <th><?= $this->Paginator->sort('first_name') ?></th>
                    <th><?= $this->Paginator->sort('last_name') ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <th class="actions"><?= __('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($supportWorkers as $supportWorker): ?>
                <tr>
                    <td><?= $this->Number->format($supportWorker->id) ?></td>
                    <td><?= $supportWorker->hasValue('account') ? $this->Html->link($supportWorker->account->email, ['controller' => 'Accounts', 'action' => 'view', $supportWorker->account->id]) : '' ?></td>
                    <td><?= h($supportWorker->first_name) ?></td>
                    <td><?= h($supportWorker->last_name) ?></td>
                    <td><?= h($supportWorker->created) ?></td>
                    <td><?= h($supportWorker->modified) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $supportWorker->id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $supportWorker->id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $supportWorker->id],
                            [
                                'method' => 'delete',
                                'confirm' => __('Are you sure you want to delete # {0}?', $supportWorker->id),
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