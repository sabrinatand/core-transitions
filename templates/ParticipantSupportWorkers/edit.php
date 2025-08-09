<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantSupportWorker $participantSupportWorker
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 * @var string[]|\Cake\Collection\CollectionInterface $supportWorkers
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $participantSupportWorker->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $participantSupportWorker->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Participant Support Workers'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="participantSupportWorkers form content">
            <?= $this->Form->create($participantSupportWorker) ?>
            <fieldset>
                <legend><?= __('Edit Participant Support Worker') ?></legend>
                <?php
                    echo $this->Form->control('participant_id', ['options' => $participants]);
                    echo $this->Form->control('support_worker_id', ['options' => $supportWorkers]);
                    echo $this->Form->control('start_date');
                    echo $this->Form->control('end_date', ['empty' => true]);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
