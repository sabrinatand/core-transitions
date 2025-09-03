<?php
# templates/GuardiansParticipants/edit.php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\GuardiansParticipant $link */
/** @var array $accountOptions */
/** @var array $participantOptions */
?>
<div class="container" style="max-width: 640px; margin: 2rem auto;">
    <h2><?= __('Edit Guardian ⇆ Participant Link') ?></h2>

    <?= $this->Form->create($link) ?>
    <fieldset>
        <legend><?= __('Update link') ?></legend>

        <div class="input text">
            <label><?= __('Guardian (Account)') ?></label>
            <div><?= h($accountOptions[(int)$link->account_id] ?? ('#' . (int)$link->account_id)) ?></div>
        </div>
        <div class="input text">
            <label><?= __('Participant') ?></label>
            <div><?= h($participantOptions[(int)$link->participant_id] ?? ('#' . (int)$link->participant_id)) ?></div>
        </div>

        <?= $this->Form->hidden('account_id') ?>
        <?= $this->Form->hidden('participant_id') ?>

        <?= $this->Form->control('relationship', [
            'label' => __('Relationship (optional)'),
            'maxlength' => 32
        ]) ?>
    </fieldset>

    <div style="margin-top: 1rem;">
        <?= $this->Form->button(__('Save')) ?>
        <?= $this->Html->link(
            __('Back'),
            ['action' => 'view', $link->account_id, $link->participant_id],
            ['class' => 'button']
        ) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
