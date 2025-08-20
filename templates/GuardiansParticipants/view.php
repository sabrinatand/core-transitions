<?php
# ======================================================================
# File: templates/GuardiansParticipants/view.php
# ======================================================================
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\GuardiansParticipant $link */
?>
<div class="container" style="max-width: 720px; margin: 2rem auto;">
    <h2><?= __('Link Details') ?></h2>

    <table>
        <tr>
            <th><?= __('Guardian') ?></th>
            <td><?= $this->Html->link(h($link->guardian->name) . ' #' . (int)$link->guardian_id, ['controller' => 'Guardians', 'action' => 'view', $link->guardian_id]) ?></td>
        </tr>
        <tr>
            <th><?= __('Participant') ?></th>
            <td><?= $this->Html->link(h($link->participant->first_name . ' ' . $link->participant->last_name) . ' #' . (int)$link->participant_id, ['controller' => 'Participants', 'action' => 'view', $link->participant_id]) ?></td>
        </tr>
        <tr><th><?= __('Created') ?></th><td><?= h($link->created) ?></td></tr>
    </table>

    <div style="margin-top: 1rem;">
        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $link->guardian_id, $link->participant_id], ['class' => 'button']) ?>
        <?= $this->Form->postLink(__('Delete'), ['action' => 'delete', $link->guardian_id, $link->participant_id], ['confirm' => __('Delete this link?'), 'class' => 'button']) ?>
        <?= $this->Html->link(__('Back to list'), ['action' => 'index'], ['class' => 'button']) ?>
    </div>
</div>
