<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var \Cake\Collection\CollectionInterface|string[] $goals
 * @var \Cake\Collection\CollectionInterface|string[] $milestones
 * @var \Cake\Collection\CollectionInterface|string[] $supportWorkers
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Activities'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activities form content">
            <?= $this->Form->create($activity) ?>
            <fieldset>
                <legend><?= __('Add Activity') ?></legend>
                <?php
                    echo $this->Form->control('goal_id', ['options' => $goals]);
                    echo $this->Form->control('milestone_id', ['options' => $milestones, 'empty' => true]);
                    echo $this->Form->control('support_worker_id', ['options' => $supportWorkers, 'empty' => true]);
                    echo $this->Form->control('participant_id', ['options' => $participants]);
                    echo $this->Form->control('description');
                    echo $this->Form->control('location');
                    echo $this->Form->control('activity_date');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
