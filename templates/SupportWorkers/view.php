<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\SupportWorker $supportWorker
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Support Worker'), ['action' => 'edit', $supportWorker->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Support Worker'), ['action' => 'delete', $supportWorker->id], ['confirm' => __('Are you sure you want to delete # {0}?', $supportWorker->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Support Workers'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Support Worker'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="supportWorkers view content">
            <h3><?= h($supportWorker->first_name) ?></h3>
            <table>
                <tr>
                    <th><?= __('Account') ?></th>
                    <td><?= $supportWorker->hasValue('account') ? $this->Html->link($supportWorker->account->email, ['controller' => 'Accounts', 'action' => 'view', $supportWorker->account->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('First Name') ?></th>
                    <td><?= h($supportWorker->first_name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Last Name') ?></th>
                    <td><?= h($supportWorker->last_name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($supportWorker->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($supportWorker->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($supportWorker->modified) ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Activities') ?></h4>
                <?php if (!empty($supportWorker->activities)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Goal Id') ?></th>
                            <th><?= __('Milestone Id') ?></th>
                            <th><?= __('Support Worker Id') ?></th>
                            <th><?= __('Participant Id') ?></th>
                            <th><?= __('Description') ?></th>
                            <th><?= __('Location') ?></th>
                            <th><?= __('Activity Date') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($supportWorker->activities as $activity) : ?>
                        <tr>
                            <td><?= h($activity->id) ?></td>
                            <td><?= h($activity->goal_id) ?></td>
                            <td><?= h($activity->milestone_id) ?></td>
                            <td><?= h($activity->support_worker_id) ?></td>
                            <td><?= h($activity->participant_id) ?></td>
                            <td><?= h($activity->description) ?></td>
                            <td><?= h($activity->location) ?></td>
                            <td><?= h($activity->activity_date) ?></td>
                            <td><?= h($activity->created) ?></td>
                            <td><?= h($activity->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Activities', 'action' => 'view', $activity->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Activities', 'action' => 'edit', $activity->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Activities', 'action' => 'delete', $activity->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $activity->id),
                                    ]
                                ) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <div class="related">
                <h4><?= __('Related Participant Support Workers') ?></h4>
                <?php if (!empty($supportWorker->participant_support_workers)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Participant Id') ?></th>
                            <th><?= __('Support Worker Id') ?></th>
                            <th><?= __('Start Date') ?></th>
                            <th><?= __('End Date') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($supportWorker->participant_support_workers as $participantSupportWorker) : ?>
                        <tr>
                            <td><?= h($participantSupportWorker->id) ?></td>
                            <td><?= h($participantSupportWorker->participant_id) ?></td>
                            <td><?= h($participantSupportWorker->support_worker_id) ?></td>
                            <td><?= h($participantSupportWorker->start_date) ?></td>
                            <td><?= h($participantSupportWorker->end_date) ?></td>
                            <td><?= h($participantSupportWorker->created) ?></td>
                            <td><?= h($participantSupportWorker->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'ParticipantSupportWorkers', 'action' => 'view', $participantSupportWorker->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'ParticipantSupportWorkers', 'action' => 'edit', $participantSupportWorker->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'ParticipantSupportWorkers', 'action' => 'delete', $participantSupportWorker->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $participantSupportWorker->id),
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