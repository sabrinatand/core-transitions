<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Ndis Goals'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="ndisGoals form content">
            <?= $this->Form->create($ndisGoal) ?>
            <fieldset>
                <legend><?= __('Add Ndis Goal') ?></legend>
                <?php
                    echo $this->Form->control('participant_id', ['options' => $participants]);
                    echo $this->Form->control('title');
                    echo $this->Form->control('description');
                    echo $this->Form->control('status');
                    echo $this->Form->control('target_date', ['empty' => true]);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
