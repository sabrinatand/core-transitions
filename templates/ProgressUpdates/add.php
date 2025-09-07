<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\ProgressUpdate $progressUpdate */
/** @var \Cake\Collection\CollectionInterface|string[]|array $participants */
/** @var \Cake\Collection\CollectionInterface|string[]|array $accounts */
/** @var \Cake\Collection\CollectionInterface|string[]|array $activities */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Progress Updates'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="progressUpdates form content">
            <?= $this->Form->create($progressUpdate) ?>
            <fieldset>
                <legend><?= __('Add Progress Update') ?></legend>
                <?php
                echo $this->Form->control('participant_id', [
                    'options' => $participants ?? [],
                    'empty' => __('Select participant…'),
                    'label' => __('Participant'),
                ]);
                echo $this->Form->control('account_id', [
                    'options' => $accounts ?? [],
                    'empty' => __('Select support worker…'),
                    'label' => __('Support Worker'),
                ]);
                echo $this->Form->control('activity_id', [
                    'options' => $activities ?? [],
                    'empty' => __('(optional) Link an activity…'),
                    'label' => __('Activity (optional)'),
                ]);
                echo $this->Form->control('start_time', [
                    'type' => 'datetime',
                    'label' => __('Start Time'),
                    'empty' => true,
                ]);
                echo $this->Form->control('finish_time', [
                    'type' => 'datetime',
                    'label' => __('Finish Time'),
                    'empty' => true,
                ]);
                echo $this->Form->control('title');
                echo $this->Form->control('support_provided', ['type' => 'textarea', 'rows' => 4]);
                echo $this->Form->control('overall_wellbeing', ['type' => 'textarea', 'rows' => 4]);
                echo $this->Form->control('progress_toward_goals', ['type' => 'textarea', 'rows' => 4]);
                echo $this->Form->control('concerns', ['type' => 'textarea', 'rows' => 4]);
                echo $this->Form->control('action_taken', ['type' => 'textarea', 'rows' => 4]);
                echo $this->Form->control('next_steps', ['type' => 'textarea', 'rows' => 4]);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
