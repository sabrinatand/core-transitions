<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 */

$activityCode = 'ACT-' . (string)$activity->id;
?>
<div class="row">
    <div class="column column-80">
        <div class="activities view content">
            <h3>
                <?= h($activityCode . ' ' . ($activity->title ?? '')) ?>
            </h3>
            <table>
                <tr>
                    <th><?= __('Activity Code') ?></th>
                    <td><?= h($activityCode) ?></td>
                </tr>
                <tr>
                    <th><?= __('Goal') ?></th>
                    <td><?= $activity->ndis_goal ? $this->Html->link(
                            $activity->ndis_goal->title,
                            ['controller' => 'NdisGoals', 'action' => 'view', $activity->ndis_goal->id]
                        ) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Is Milestone') ?></th>
                    <td><?= $activity->is_milestone ? __('Yes') : __('No') ?></td>
                </tr>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $activity->participant ? $this->Html->link(
                            trim(($activity->participant->first_name ?? '') . ' ' . ($activity->participant->last_name ?? '')),
                            ['controller' => 'Accounts', 'action' => 'view', $activity->participant->id]
                        ) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Support Worker') ?></th>
                    <td><?= $activity->support_worker ? $this->Html->link(
                            trim(($activity->support_worker->first_name ?? '') . ' ' . ($activity->support_worker->last_name ?? '')),
                            ['controller' => 'Accounts', 'action' => 'view', $activity->support_worker->id]
                        ) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Location') ?></th>
                    <td><?= h($activity->location) ?></td>
                </tr>
                <tr>
                    <th><?= __('Activity Date') ?></th>
                    <td><?= h($activity->activity_date) ?></td>
                </tr>
                <tr>
                    <th><?= __('Start Time') ?></th>
                    <td><?= h($activity->start_time) ?></td>
                </tr>
                <tr>
                    <th><?= __('Finish Time') ?></th>
                    <td><?= h($activity->finish_time) ?></td>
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

            <?php if (!empty($activity->description)): ?>
                <div class="text">
                    <strong><?= __('Description') ?></strong>
                    <blockquote>
                        <?= $this->Text->autoParagraph(h($activity->description)); ?>
                    </blockquote>
                </div>
            <?php endif; ?>

            <!-- Back button -->
            <div class="actions" style="margin-top:1rem">
                <?= $this->Html->link(
                    __('Back to Activities'),
                    $backUrl,
                    ['class' => 'btn rf-btn']
                ) ?>
            </div>
        </div>
    </div>
</div>
