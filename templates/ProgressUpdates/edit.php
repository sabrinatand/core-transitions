<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 * @var string[]|\Cake\Collection\CollectionInterface $milestones
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 * @var string[]|\Cake\Collection\CollectionInterface $goals
 * @var string[]|\Cake\Collection\CollectionInterface $accounts
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $progressUpdate->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $progressUpdate->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Progress Updates'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="progressUpdates form content">
            <?= $this->Form->create($progressUpdate) ?>
            <fieldset>
                <legend><?= __('Edit Progress Update') ?></legend>
                <?php
                    echo $this->Form->control('milestone_id', ['options' => $milestones, 'empty' => true]);
                    echo $this->Form->control('participant_id', ['options' => $participants]);
                    echo $this->Form->control('goal_id', ['options' => $goals, 'empty' => true]);
                    echo $this->Form->control('account_id', ['options' => $accounts]);
                    echo $this->Form->control('notes');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
