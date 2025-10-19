<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsEvent $newsEvent
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $newsEvent->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $newsEvent->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List News Events'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="newsEvents form content">
            <?= $this->Form->create($newsEvent) ?>
            <fieldset>
                <legend><?= __('Edit News Event') ?></legend>
                <?php
                    echo $this->Form->control('title');
                    echo $this->Form->control('slug');
                    echo $this->Form->control('body');
                    echo $this->Form->control('kind');
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
