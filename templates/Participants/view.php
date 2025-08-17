<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Participant $participant
 */
?>
<?php
$identity = $this->request->getAttribute('identity');
$role = strtolower((string)($identity?->get('role') ?? ''));
$canCreateGoal = ($role === 'supportworker' || $role === 'admin');
?>
<div class="row">
    <div class="column column-80">
        <div class="participants view content">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
                <h3 style="margin:0;">
                    <?= h($participant->first_name . ' ' . $participant->last_name) ?>
                </h3>
                <?php if ($canCreateGoal): ?>
                    <?= $this->Html->link(
                        __('Add Goal'),
                        // uses the route that calls NdisGoals::add($participant_id)
                        ['controller' => 'NdisGoals', 'action' => 'add', $participant->id],
                        ['class' => 'button btn btn-primary']
                    ) ?>
                <?php endif; ?>
            </div>

            <table>
                <tr>
                    <th><?= __('Account') ?></th>
                    <td><?= $participant->hasValue('account') ? $this->Html->link($participant->account->email, ['controller' => 'Accounts', 'action' => 'view', $participant->account->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('First Name') ?></th>
                    <td><?= h($participant->first_name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Last Name') ?></th>
                    <td><?= h($participant->last_name) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($participant->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Date Of Birth') ?></th>
                    <td><?= h($participant->date_of_birth) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($participant->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($participant->modified) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Diagnosis') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($participant->diagnosis)); ?>
                </blockquote>
            </div>
            <div class="text">
                <strong><?= __('Notes') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($participant->notes)); ?>
                </blockquote>
            </div>
            <div class="related">
                <h4><?= __('Related Activities') ?></h4>
                <?php if (!empty($participant->activities)) : ?>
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
                        <?php foreach ($participant->activities as $activity) : ?>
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
                <h4><?= __('Related Messages') ?></h4>
                <?php if (!empty($participant->messages)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Sender Id') ?></th>
                            <th><?= __('Receiver Id') ?></th>
                            <th><?= __('Participant Id') ?></th>
                            <th><?= __('Text') ?></th>
                            <th><?= __('Attachment Url') ?></th>
                            <th><?= __('Sent At') ?></th>
                            <th><?= __('Is Read') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($participant->messages as $message) : ?>
                        <tr>
                            <td><?= h($message->id) ?></td>
                            <td><?= h($message->sender_id) ?></td>
                            <td><?= h($message->receiver_id) ?></td>
                            <td><?= h($message->participant_id) ?></td>
                            <td><?= h($message->text) ?></td>
                            <td><?= h($message->attachment_url) ?></td>
                            <td><?= h($message->sent_at) ?></td>
                            <td><?= h($message->is_read) ?></td>
                            <td><?= h($message->created) ?></td>
                            <td><?= h($message->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Messages', 'action' => 'view', $message->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Messages', 'action' => 'edit', $message->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Messages', 'action' => 'delete', $message->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $message->id),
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
                <h4><?= __('Related Ndis Goals') ?></h4>
                <?php if (!empty($participant->ndis_goals)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Participant Id') ?></th>
                            <th><?= __('Title') ?></th>
                            <th><?= __('Description') ?></th>
                            <th><?= __('Status') ?></th>
                            <th><?= __('Target Date') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($participant->ndis_goals as $ndisGoal) : ?>
                        <tr>
                            <td><?= h($ndisGoal->id) ?></td>
                            <td><?= h($ndisGoal->participant_id) ?></td>
                            <td><?= h($ndisGoal->title) ?></td>
                            <td><?= h($ndisGoal->description) ?></td>
                            <td><?= h($ndisGoal->status) ?></td>
                            <td><?= h($ndisGoal->target_date) ?></td>
                            <td><?= h($ndisGoal->created) ?></td>
                            <td><?= h($ndisGoal->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'NdisGoals', 'action' => 'view', $ndisGoal->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'NdisGoals', 'action' => 'edit', $ndisGoal->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'NdisGoals', 'action' => 'delete', $ndisGoal->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $ndisGoal->id),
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
                <h4><?= __('Related Participant Rewards') ?></h4>
                <?php if (!empty($participant->participant_rewards)) : ?>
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
                        <?php foreach ($participant->participant_rewards as $participantReward) : ?>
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
            <div class="related">
                <h4><?= __('Related Participant Support Workers') ?></h4>
                <?php if (!empty($participant->participant_support_workers)) : ?>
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
                        <?php foreach ($participant->participant_support_workers as $participantSupportWorker) : ?>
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
            <div class="related">
                <h4><?= __('Related Progress Updates') ?></h4>
                <?php if (!empty($participant->progress_updates)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Milestone Id') ?></th>
                            <th><?= __('Participant Id') ?></th>
                            <th><?= __('Goal Id') ?></th>
                            <th><?= __('Account Id') ?></th>
                            <th><?= __('Notes') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($participant->progress_updates as $progressUpdate) : ?>
                        <tr>
                            <td><?= h($progressUpdate->id) ?></td>
                            <td><?= h($progressUpdate->milestone_id) ?></td>
                            <td><?= h($progressUpdate->participant_id) ?></td>
                            <td><?= h($progressUpdate->goal_id) ?></td>
                            <td><?= h($progressUpdate->account_id) ?></td>
                            <td><?= h($progressUpdate->notes) ?></td>
                            <td><?= h($progressUpdate->created) ?></td>
                            <td><?= h($progressUpdate->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'ProgressUpdates', 'action' => 'view', $progressUpdate->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'ProgressUpdates', 'action' => 'edit', $progressUpdate->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'ProgressUpdates', 'action' => 'delete', $progressUpdate->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $progressUpdate->id),
                                    ]
                                ) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <div style="margin-top: 20px;">
                <?= $this->Html->link(__('Back'), ['action' => 'index'], ['class' => 'button']) ?>
            </div>
        </div>
    </div>
</div>
