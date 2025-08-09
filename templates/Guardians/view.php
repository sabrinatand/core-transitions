<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Guardian $guardian
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Guardian'), ['action' => 'edit', $guardian->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Guardian'), ['action' => 'delete', $guardian->id], ['confirm' => __('Are you sure you want to delete # {0}?', $guardian->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Guardians'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Guardian'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="guardians view content">
            <h3><?= h($guardian->name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Account') ?></th>
                    <td><?= $guardian->hasValue('account') ? $this->Html->link($guardian->account->email, ['controller' => 'Accounts', 'action' => 'view', $guardian->account->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Name') ?></th>
                    <td><?= h($guardian->name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Relationship With Participant') ?></th>
                    <td><?= h($guardian->relationship_with_participant) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($guardian->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($guardian->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($guardian->modified) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>