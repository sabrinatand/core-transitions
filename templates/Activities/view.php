<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 */
?>
<div class="row">
    <div class="column column-80">
        <div class="activities view content">
            <h3><?= h($activity->title ?? ('Activity #'.$activity->id)) ?></h3>
            <table>
                <tr>
                    <th><?= __('Goal') ?></th>
                    <td><?= $activity->goal ? $this->Html->link(
                            $activity->goal->title,
                            ['controller' => 'NdisGoals', 'action' => 'view', $activity->goal->id]
                        ) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Milestone') ?></th>
                    <td><?= $activity->milestone ? $this->Html->link(
                            $activity->milestone->title,
                            ['controller' => 'Milestones', 'action' => 'view', $activity->milestone->id]
                        ) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Support Worker') ?></th>
                    <td><?= $activity->account ? $this->Html->link(
                            trim(($activity->account->first_name ?? '').' '.($activity->account->last_name ?? '')),
                            ['controller' => 'Accounts', 'action' => 'view', $activity->account->id]
                        ) : '' ?></td>
                </tr>
                <tr>
                    <th><?= __('Participant') ?></th>
                    <td><?= $activity->participant ? $this->Html->link(
                            trim($activity->participant->first_name.' '.($activity->participant->last_name ?? '')),
                            ['controller' => 'Participants', 'action' => 'view', $activity->participant->id]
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
                    ['action' => 'index'],
                    ['class' => 'btn rf-btn']
                ) ?>
            </div>
        </div>
    </div>
</div>
