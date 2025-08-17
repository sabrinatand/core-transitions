<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var mixed $backUrl
 */
?>
<div class="row">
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
                    <td><?= h($ndisGoal->status_label) ?></td>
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
                    <th><?= __('Difficulty') ?></th>
                    <td><?= h($ndisGoal->difficulty) ?></td>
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
                <?= $this->Html->link(__('Back'), $backUrl, ['class' => 'button']) ?>
            </div>
        </div>
    </div>
</div>
