<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */
?>
<div class="row">
    <div class="column column-80">
        <div class="progressUpdates form content">
            <?= $this->Form->create($progressUpdate) ?>
            <fieldset>
                <legend><?= __('Edit Shift Note') ?></legend>
                <?php
                echo $this->Form->control('activity_id', [
                    'value' => $progressUpdate->activity_id,
                    'disabled' => true,
                    'label' => __('Activity ID')
                ]);
                echo $this->Form->control('participant_id', [
                    'value' => $progressUpdate->participant?->first_name . ' ' . $progressUpdate->participant?->last_name,
                    'disabled' => true,
                    'label' => __('Participant')
                ]);
                echo $this->Form->control('account_id', [
                    'value' => $progressUpdate->account?->first_name . ' ' . $progressUpdate->account?->last_name,
                    'disabled' => true,
                    'label' => __('Account')
                ]);

                echo $this->Form->control('title');
                echo $this->Form->control('support_provided', ['type' => 'textarea']);
                echo $this->Form->control('overall_wellbeing', ['type' => 'textarea']);
                echo $this->Form->control('progress_toward_goals', ['type' => 'textarea']);
                echo $this->Form->control('concerns', ['type' => 'textarea']);
                echo $this->Form->control('action_taken', ['type' => 'textarea']);
                echo $this->Form->control('next_steps', ['type' => 'textarea']);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Save Changes')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
