<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Progress Update'), ['action' => 'edit', $progressUpdate->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Progress Update'), ['action' => 'delete', $progressUpdate->id], ['confirm' => __('Are you sure you want to delete # {0}?', $progressUpdate->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Progress Updates'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Progress Update'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="progressUpdates view content">
            <h3><?= h($progressUpdate->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Milestone') ?></th>
                    <td><?= $progressUpdate->hasValue('milestone') ? $this->Html->link($progressUpdate->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $progressUpdate->milestone->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $progressUpdate->hasValue('participant') ? $this->Html->link($progressUpdate->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $progressUpdate->participant->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Goal') ?></th>
                    <td><?= $progressUpdate->hasValue('goal') ? $this->Html->link($progressUpdate->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $progressUpdate->goal->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Account') ?></th>
                    <td><?= $progressUpdate->hasValue('account') ? $this->Html->link($progressUpdate->account->email, ['controller' => 'Accounts', 'action' => 'view', $progressUpdate->account->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($progressUpdate->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($progressUpdate->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($progressUpdate->modified) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Notes') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($progressUpdate->notes)); ?>
                </blockquote>
            </div>
        </div>
    </div>
</div>