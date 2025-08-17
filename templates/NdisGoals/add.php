<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 * @var array $backUrl
 */
?>
<?php
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();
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
                    'type'    => 'select',
                    'label'   => __('Status'),
                    'options' => [
                        'planned'     => __('Not Started'),
                        'in_progress' => __('In Progress'),
                        'on_hold'     => __('On Hold'),
                        'completed'   => __('Completed'),
                    ],
                    'empty' => false,
                ]);

                echo $this->Form->control('target_date', [
                    'type' => 'date',
                    'label' => 'Target Date',
                    'empty' => true,
                    'min' => $today->format('Y-m-d'),
                ]);
                echo $this->Form->control('difficulty', [
                    'type' => 'select',
                    'label' => __('Difficulty'),
                    'options' => [
                        'easy'   => __('Easy'),
                        'medium' => __('Medium'),
                        'hard'   => __('Hard'),
                    ],
                    'empty' => false,
                ])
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
