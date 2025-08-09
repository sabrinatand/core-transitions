<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Milestone $milestone
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Milestone'), ['action' => 'edit', $milestone->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Milestone'), ['action' => 'delete', $milestone->id], ['confirm' => __('Are you sure you want to delete # {0}?', $milestone->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Milestones'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Milestone'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="milestones view content">
            <h3><?= h($milestone->title) ?></h3>
            <table>
                <tr>
                    <th><?= __('Goal') ?></th>
                    <td><?= $milestone->hasValue('goal') ? $this->Html->link($milestone->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $milestone->goal->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Title') ?></th>
                    <td><?= h($milestone->title) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($milestone->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Due Date') ?></th>
                    <td><?= h($milestone->due_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($milestone->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($milestone->modified) ?></td>
                </tr>
                <tr>
                    <th><?= __('Is Completed') ?></th>
                    <td><?= $milestone->is_completed ? __('Yes') : __('No'); ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Description') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($milestone->description)); ?>
                </blockquote>
            </div>
            <div class="related">
                <h4><?= __('Related Activities') ?></h4>
                <?php if (!empty($milestone->activities)) : ?>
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
                        <?php foreach ($milestone->activities as $activity) : ?>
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
                <h4><?= __('Related Progress Updates') ?></h4>
                <?php if (!empty($milestone->progress_updates)) : ?>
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
                        <?php foreach ($milestone->progress_updates as $progressUpdate) : ?>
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
            <div class="related">
                <h4><?= __('Related Rewards') ?></h4>
                <?php if (!empty($milestone->rewards)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Title') ?></th>
                            <th><?= __('Type') ?></th>
                            <th><?= __('Description') ?></th>
                            <th><?= __('Milestone Id') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($milestone->rewards as $reward) : ?>
                        <tr>
                            <td><?= h($reward->id) ?></td>
                            <td><?= h($reward->title) ?></td>
                            <td><?= h($reward->type) ?></td>
                            <td><?= h($reward->description) ?></td>
                            <td><?= h($reward->milestone_id) ?></td>
                            <td><?= h($reward->created) ?></td>
                            <td><?= h($reward->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Rewards', 'action' => 'view', $reward->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Rewards', 'action' => 'edit', $reward->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Rewards', 'action' => 'delete', $reward->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $reward->id),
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