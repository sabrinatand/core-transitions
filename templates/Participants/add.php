<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Participant $participant
 * @var \Cake\Collection\CollectionInterface|string[] $accounts
 */
?>
<div class="row">
    <div class="column column-80">
        <div class="participants form content">
            <?= $this->Form->create($participant) ?>
            <fieldset>
                <legend><?= __('Add Participant') ?></legend>
                <?php
                    echo $this->Form->control('account_id', ['options' => $accounts]);
                    echo $this->Form->control('first_name');
                    echo $this->Form->control('last_name');
                    echo $this->Form->control('date_of_birth', ['empty' => true]);
                    echo $this->Form->control('diagnosis');
                    echo $this->Form->control('notes');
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
