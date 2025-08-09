<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Guardian $guardian
 * @var string[]|\Cake\Collection\CollectionInterface $accounts
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $guardian->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $guardian->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Guardians'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="guardians form content">
            <?= $this->Form->create($guardian) ?>
            <fieldset>
                <legend><?= __('Edit Guardian') ?></legend>
                <?php
                    echo $this->Form->control('account_id', ['options' => $accounts]);
                    echo $this->Form->control('name');
                    echo $this->Form->control('relationship_with_participant');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
