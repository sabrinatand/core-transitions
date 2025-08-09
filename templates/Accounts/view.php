<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('Edit Account'), ['action' => 'edit', $account->id], ['class' => 'side-nav-item']) ?>
            <?= $this->Form->postLink(__('Delete Account'), ['action' => 'delete', $account->id], ['confirm' => __('Are you sure you want to delete # {0}?', $account->id), 'class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('List Accounts'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
            <?= $this->Html->link(__('New Account'), ['action' => 'add'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="accounts view content">
            <h3><?= h($account->email) ?></h3>
            <table>
                <tr>
                    <th><?= __('Email') ?></th>
                    <td><?= h($account->email) ?></td>
                </tr>
                <tr>
                    <th><?= __('Role') ?></th>
                    <td><?= h($account->role) ?></td>
                </tr>
                <tr>
                    <th><?= __('Admin') ?></th>
                    <td><?= $account->hasValue('admin') ? $this->Html->link($account->admin->first_name, ['controller' => 'Admins', 'action' => 'view', $account->admin->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Guardian') ?></th>
                    <td><?= $account->hasValue('guardian') ? $this->Html->link($account->guardian->name, ['controller' => 'Guardians', 'action' => 'view', $account->guardian->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $account->hasValue('participant') ? $this->Html->link($account->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $account->participant->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Support Worker') ?></th>
                    <td><?= $account->hasValue('support_worker') ? $this->Html->link($account->support_worker->first_name, ['controller' => 'SupportWorkers', 'action' => 'view', $account->support_worker->id]) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Id') ?></th>
                    <td><?= $this->Number->format($account->id) ?></td>
                </tr>
                <tr>
                    <th><?= __('Created') ?></th>
                    <td><?= h($account->created) ?></td>
                </tr>
                <tr>
                    <th><?= __('Modified') ?></th>
                    <td><?= h($account->modified) ?></td>
                </tr>
                <tr>
                    <th><?= __('Is Active') ?></th>
                    <td><?= $account->is_active ? __('Yes') : __('No'); ?></td>
                </tr>
            </table>
            <div class="related">
                <h4><?= __('Related Photos') ?></h4>
                <?php if (!empty($account->photos)) : ?>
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
                        <?php foreach ($account->photos as $photo) : ?>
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
            <div class="related">
                <h4><?= __('Related Progress Updates') ?></h4>
                <?php if (!empty($account->progress_updates)) : ?>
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
                        <?php foreach ($account->progress_updates as $progressUpdate) : ?>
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
        </div>
    </div>
</div>