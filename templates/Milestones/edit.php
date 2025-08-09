<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Milestone $milestone
 * @var string[]|\Cake\Collection\CollectionInterface $goals
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $milestone->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $milestone->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Milestones'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="milestones form content">
            <?= $this->Form->create($milestone) ?>
            <fieldset>
                <legend><?= __('Edit Milestone') ?></legend>
                <?php
                    echo $this->Form->control('goal_id', ['options' => $goals]);
                    echo $this->Form->control('title');
                    echo $this->Form->control('description');
                    echo $this->Form->control('is_completed');
                    echo $this->Form->control('due_date', ['empty' => true]);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
