<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Milestone $milestone
 * @var string[]|\Cake\Collection\CollectionInterface $goals
 */
?>
<div class="row">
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
            <div style="margin-top: 20px;">
                <?= $this->Form->button(__('Submit')) ?>
                <?= $this->Html->link(__('Back'), ['action' => 'index'], ['class' => 'button']) ?>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
