<?php
# ======================================================================
# File: templates/GuardiansParticipants/edit.php
# ======================================================================
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\GuardiansParticipant $link */
/** @var array $guardianOptions */
/** @var array $participantOptions */
?>
<div class="container" style="max-width: 640px; margin: 2rem auto;">
    <h2><?= __('Edit Link') ?></h2>

    <?= $this->Form->create($link) ?>
    <fieldset>
        <legend><?= __('Update link') ?></legend>

        <div class="input text">
            <label><?= __('Guardian') ?></label>
            <div><?= h($guardianOptions[(int)$link->guardian_id] ?? ('#' . (int)$link->guardian_id)) ?></div>
        </div>
        <div class="input text">
            <label><?= __('Participant') ?></label>
            <div><?= h($participantOptions[(int)$link->participant_id] ?? ('#' . (int)$link->participant_id)) ?></div>
        </div>
        <?= $this->Form->hidden('guardian_id') ?>
        <?= $this->Form->hidden('participant_id') ?>

    </fieldset>

    <div style="margin-top: 1rem;">
        <?= $this->Form->button(__('Save')) ?>
        <?= $this->Html->link(__('Back'), ['action' => 'view', $link->guardian_id, $link->participant_id], ['class' => 'button']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
