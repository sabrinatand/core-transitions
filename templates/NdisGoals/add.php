<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 * @var array $backUrl
 */
?>
<div class="row">
    <div class="column column-80">
        <div class="ndisGoals form content">
            <?= $this->Form->create($ndisGoal) ?>
            <fieldset>
                <legend><?= __('Add Ndis Goal') ?></legend>
                <?php
                if (!empty($lockedParticipant)) {
                    // show who we're adding for and lock the value
                    echo '<div class="input text"><label>Participant</label><div>'
                        . h($lockedParticipant->first_name . ' ' . $lockedParticipant->last_name)
                        . ' (#' . (int)$lockedParticipant->id . ')</div></div>';
                    echo $this->Form->hidden('participant_id', ['value' => $lockedParticipant->id]);
                } else {
                    echo $this->Form->control('participant_id', ['options' => $participants]);
                }

                echo $this->Form->control('title');
                echo $this->Form->control('description');
                echo $this->Form->control('status', [
                    'type' => 'select',
                    'label' => 'Status',
                    'options' => [
                        'Not Started' => 'Not Started',
                        'In Progress' => 'In Progress',
                        'Completed'   => 'Completed',
                    ],
                    'default' => 'Not Started',
                    'empty' => false,
                ]);
                echo $this->Form->control('target_date', ['empty' => true]);
                ?>
            </fieldset>

            <div style="margin-top: 20px;">
                <?= $this->Form->button(__('Submit')) ?>
                <?= $this->Html->link(__('Back'), $backUrl ?? ['action' => 'index'], ['class' => 'button']) ?>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
