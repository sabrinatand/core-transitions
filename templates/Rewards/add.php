<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reward $reward
 * @var \Cake\Collection\CollectionInterface|string[] $milestones
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Rewards'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="rewards form content">
            <?= $this->Form->create($reward) ?>
            <fieldset>
                <legend><?= __('Add Reward') ?></legend>
                <?php
                    echo $this->Form->control('title');
                    echo $this->Form->control('type');
                    echo $this->Form->control('description');
                    echo $this->Form->control('milestone_id', ['options' => $milestones, 'empty' => true]);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
