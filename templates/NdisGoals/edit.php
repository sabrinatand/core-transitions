<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $ndisGoal->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $ndisGoal->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Ndis Goals'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="ndisGoals form content">
            <?= $this->Form->create($ndisGoal) ?>
            <fieldset>
                <legend><?= __('Edit Ndis Goal') ?></legend>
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
                <?php
                $backUrl = $this->request->getQuery('redirect')
                    ?: $this->request->referer(true)
                        ?: ['action' => 'index'];
                ?>
                <?= $this->Html->link(__('Back'), $backUrl, ['class' => 'button']) ?>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
