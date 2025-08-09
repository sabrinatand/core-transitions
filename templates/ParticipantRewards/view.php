<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantReward $participantReward
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Participant Reward'), ['action' => 'edit', $participantReward->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Participant Reward'), ['action' => 'delete', $participantReward->id], ['confirm' => __('Are you sure you want to delete # {0}?', $participantReward->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Participant Rewards'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Participant Reward'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="participantRewards view content">
            <h3><?= h($participantReward->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Reward') ?></th>
                    <td><?= $participantReward->hasValue('reward') ? $this->Html->link($participantReward->reward->title, ['controller' => 'Rewards', 'action' => 'view', $participantReward->reward->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $participantReward->hasValue('participant') ? $this->Html->link($participantReward->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $participantReward->participant->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($participantReward->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Date Awarded') ?></th>
                    <td><?= h($participantReward->date_awarded) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($participantReward->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($participantReward->modified) ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>