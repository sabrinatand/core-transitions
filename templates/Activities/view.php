<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Activity'), ['action' => 'edit', $activity->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Activity'), ['action' => 'delete', $activity->id], ['confirm' => __('Are you sure you want to delete # {0}?', $activity->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Activities'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activities view content">
            <h3><?= h($activity->id) ?></h3>
            <table>
                <tr>
                    <th><?= __('Goal') ?></th>
                    <td><?= $activity->hasValue('goal') ? $this->Html->link($activity->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $activity->goal->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Milestone') ?></th>
                    <td><?= $activity->hasValue('milestone') ? $this->Html->link($activity->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $activity->milestone->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Support Worker') ?></th>
                    <td><?= $activity->hasValue('support_worker') ? $this->Html->link($activity->support_worker->first_name, ['controller' => 'SupportWorkers', 'action' => 'view', $activity->support_worker->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $activity->hasValue('participant') ? $this->Html->link($activity->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $activity->participant->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Location') ?></th>
                    <td><?= h($activity->location) ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($activity->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Activity Date') ?></th>
                    <td><?= h($activity->activity_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($activity->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($activity->modified) ?></td>
                </tr>
            </table>
            <div class="text">
                <strong><?= __('Description') ?></strong>
                <blockquote>
                    <?= $this->Text->autoParagraph(h($activity->description)); ?>
                </blockquote>
            </div>
            <div class="related">
                <h4><?= __('Related Photos') ?></h4>
                <?php if (!empty($activity->photos)) : ?>
                <div class="table-responsive">
                    <table>
                        <tr>
                            <th><?= __('Id') ?></th>
                            <th><?= __('Activity Id') ?></th>
                            <th><?= __('File Path') ?></th>
                            <th><?= __('Caption') ?></th>
                            <th><?= __('Account Id') ?></th>
                            <th><?= __('Uploaded At') ?></th>
                            <th><?= __('Is Visible') ?></th>
                            <th><?= __('Created') ?></th>
                            <th><?= __('Modified') ?></th>
                            <th class="actions"><?= __('Actions') ?></th>
                        </tr>
                        <?php foreach ($activity->photos as $photo) : ?>
                        <tr>
                            <td><?= h($photo->id) ?></td>
                            <td><?= h($photo->activity_id) ?></td>
                            <td><?= h($photo->file_path) ?></td>
                            <td><?= h($photo->caption) ?></td>
                            <td><?= h($photo->account_id) ?></td>
                            <td><?= h($photo->uploaded_at) ?></td>
                            <td><?= h($photo->is_visible) ?></td>
                            <td><?= h($photo->created) ?></td>
                            <td><?= h($photo->modified) ?></td>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['controller' => 'Photos', 'action' => 'view', $photo->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['controller' => 'Photos', 'action' => 'edit', $photo->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['controller' => 'Photos', 'action' => 'delete', $photo->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $photo->id),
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