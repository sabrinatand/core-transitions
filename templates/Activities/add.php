<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var \Cake\Collection\CollectionInterface|string[] $goals
 * @var \Cake\Collection\CollectionInterface|string[] $milestones
 * @var \Cake\Collection\CollectionInterface|string[] $supportWorkers
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\NdisGoal|null $contextGoal  <-- added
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
                <?php if (!empty($contextGoal)): ?>
                    <p class="muted">
                        <strong><?= __('Goal:') ?></strong> <?= h($contextGoal->title) ?><br>
                        <strong><?= __('Participant:') ?></strong>
                        <?= h(($contextGoal->participant->first_name ?? '') . ' ' . ($contextGoal->participant->last_name ?? '')) ?>
                    </p>
                    <?= $this->Form->hidden('goal_id', ['value' => $contextGoal->id]) ?>
                    <?= $this->Form->hidden('participant_id', ['value' => $contextGoal->participant_id]) ?>
                <?php else: ?>
                    <?= $this->Form->control('goal_id', ['options' => $goals, 'label' => __('Goal')]) ?>
                    <?= $this->Form->control('participant_id', ['options' => $participants, 'label' => __('Participant')]) ?>
                <?php endif; ?>

                <?= $this->Form->control('milestone_id', [
                    'options' => $milestones,
                    'empty'   => true,
                    'label'   => __('Milestone')
                ]) ?>

                <?= $this->Form->control('support_worker_id', [
                    'options' => $supportWorkers,
                    'empty'   => true,
                    'label'   => __('Support Worker')
                ]) ?>

                <?= $this->Form->control('description') ?>
                <?= $this->Form->control('location') ?>
                <?= $this->Form->control('activity_date', [
                    'type' => 'date',
                    'label' => __('Activity Date')
                ]) ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
