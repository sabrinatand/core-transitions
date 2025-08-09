<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reward $reward
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Reward'), ['action' => 'edit', $reward->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Reward'), ['action' => 'delete', $reward->id], ['confirm' => __('Are you sure you want to delete # {0}?', $reward->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Rewards'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Reward'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="rewards view content">
            <h3><?= h($reward->title) ?></h3>
            <table>
                <tr>
                    <th><?= __('Title') ?></th>
                    <td><?= h($reward->title) ?></td>
                </tr>
                <tr>
                    <th><?= __('Type') ?></th>
                    <td><?= h($reward->type) ?></td>
                </tr>
                <tr>
                    <th><?= __('Milestone') ?></th>
                    <td><?= $reward->hasValue('milestone') ? $this->Html->link($reward->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $reward->milestone->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($reward->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($reward->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($reward->modified) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Description') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($reward->description)); ?>
                </blockquote>
            </div>
            <div class="related">
                <h4><?= __('Related Participant Rewards') ?></h4>
                <?php if (!empty($reward->participant_rewards)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Reward Id') ?></th>
                            <th><?= __('Participant Id') ?></th>
                            <th><?= __('Date Awarded') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($reward->participant_rewards as $participantReward) : ?>
                        <tr>
                            <td><?= h($participantReward->id) ?></td>
                            <td><?= h($participantReward->reward_id) ?></td>
                            <td><?= h($participantReward->participant_id) ?></td>
                            <td><?= h($participantReward->date_awarded) ?></td>
                            <td><?= h($participantReward->created) ?></td>
                            <td><?= h($participantReward->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'ParticipantRewards', 'action' => 'view', $participantReward->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'ParticipantRewards', 'action' => 'edit', $participantReward->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'ParticipantRewards', 'action' => 'delete', $participantReward->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $participantReward->id),
                                    ]
                                ) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>