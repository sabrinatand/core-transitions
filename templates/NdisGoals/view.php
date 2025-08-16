<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Ndis Goal'), ['action' => 'edit', $ndisGoal->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Ndis Goal'), ['action' => 'delete', $ndisGoal->id], ['confirm' => __('Are you sure you want to delete # {0}?', $ndisGoal->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Ndis Goals'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Ndis Goal'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="ndisGoals view content">
            <h3><?= h($ndisGoal->title) ?></h3>
            <table>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $ndisGoal->hasValue('participant') ? $this->Html->link($ndisGoal->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $ndisGoal->participant->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Title') ?></th>
                    <td><?= h($ndisGoal->title) ?></td>
                </tr>
                <tr>
                    <th><?= __('Status') ?></th>
                    <td><?= h($ndisGoal->status) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($ndisGoal->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Target Date') ?></th>
                    <td><?= h($ndisGoal->target_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($ndisGoal->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($ndisGoal->modified) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Description') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($ndisGoal->description)); ?>
                </blockquote>
            </div>
            <div style="margin-top: 20px;">
                <?= $this->Html->link(__('Back'), ['action' => 'index'], ['class' => 'button']) ?>
            </div>
        </div>
    </div>
</div>
