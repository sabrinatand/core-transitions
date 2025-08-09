<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var string[]|\Cake\Collection\CollectionInterface $goals
 * @var string[]|\Cake\Collection\CollectionInterface $milestones
 * @var string[]|\Cake\Collection\CollectionInterface $supportWorkers
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $activity->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $activity->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Activities'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="activities form content">
            <?= $this->Form->create($activity) ?>
            <fieldset>
                <legend><?= __('Edit Activity') ?></legend>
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
