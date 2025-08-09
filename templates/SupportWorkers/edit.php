<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\SupportWorker $supportWorker
 * @var string[]|\Cake\Collection\CollectionInterface $accounts
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $supportWorker->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $supportWorker->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Support Workers'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="supportWorkers form content">
            <?= $this->Form->create($supportWorker) ?>
            <fieldset>
                <legend><?= __('Edit Support Worker') ?></legend>
                <?php
                    echo $this->Form->control('account_id', ['options' => $accounts]);
                    echo $this->Form->control('first_name');
                    echo $this->Form->control('last_name');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
