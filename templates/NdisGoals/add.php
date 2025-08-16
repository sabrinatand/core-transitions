<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 */
?>
<div class="row">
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

            <div style="margin-top: 20px;">
                <?= $this->Form->button(__('Submit')) ?>
                <?= $this->Html->link(__('Back'), ['action' => 'index'], ['class' => 'button']) ?>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
