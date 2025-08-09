<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantReward $participantReward
 * @var \Cake\Collection\CollectionInterface|string[] $rewards
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Participant Rewards'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="participantRewards form content">
            <?= $this->Form->create($participantReward) ?>
            <fieldset>
                <legend><?= __('Add Participant Reward') ?></legend>
                <?php
                    echo $this->Form->control('reward_id', ['options' => $rewards]);
                    echo $this->Form->control('participant_id', ['options' => $participants]);
                    echo $this->Form->control('date_awarded');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
