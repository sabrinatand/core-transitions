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
            <th><?= __('Guardian Account') ?></th>
            <td>
                <?php
                $accName = trim(($link->account->first_name ?? '') . ' ' . ($link->account->last_name ?? ''));
                $accLabel = $accName !== '' ? $accName : $link->account->email;
                ?>
                <?= $this->Html->link(
                    h($accLabel) . ' #' . (int)$link->account_id,
                    ['controller' => 'Accounts', 'action' => 'view', $link->account_id]
                ) ?>
            </td>
        </tr>
        <tr>
            <th><?= __('Participant') ?></th>
            <td>
                <?= $this->Html->link(
                    h(trim(($link->participant->first_name ?? '') . ' ' . ($link->participant->last_name ?? ''))) . ' #' . (int)$link->participant_id,
                    ['controller' => 'Participants', 'action' => 'view', $link->participant_id]
                ) ?>
            </td>
        </tr>
        <?php if (!empty($link->relationship)): ?>
            <tr><th><?= __('Relationship') ?></th><td><?= h($link->relationship) ?></td></tr>
        <?php endif; ?>
        <tr><th><?= __('Created') ?></th><td><?= h($link->created) ?></td></tr>
        <tr><th><?= __('Modified') ?></th><td><?= h($link->modified) ?></td></tr>
    </table>

    <div style="margin-top: 1rem;">
        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $link->account_id, $link->participant_id], ['class' => 'button']) ?>
        <?= $this->Form->postLink(__('Delete'), ['action' => 'delete', $link->account_id, $link->participant_id], ['confirm' => __('Delete this link?'), 'class' => 'button']) ?>
        <?= $this->Html->link(__('Back to list'), ['action' => 'index'], ['class' => 'button']) ?>
    </div>
</div>
