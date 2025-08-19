<?php
# ======================================================================
# File: templates/GuardiansParticipants/index.php
# ======================================================================
/** @var \App\View\AppView $this */
/** @var \Cake\Collection\CollectionInterface|\App\Model\Entity\GuardiansParticipant[] $links */
/** @var string $q */
/** @var string $in */
?>
<div class="container" style="max-width: 1100px; margin: 2rem auto;">
    <h2><?= __('Guardian ⇄ Participant Links') ?></h2>

    <form method="get" class="form" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;margin:.75rem 0 1.25rem;">
        <div>
            <label for="q"><?= __('Search (name)') ?></label><br>
            <input id="q" name="q" type="text" value="<?= h($q ?? '') ?>" placeholder="<?= __('Type a name…') ?>" style="min-width:280px;">
        </div>
        <div>
            <label><?= __('In') ?></label><br>
            <label><input type="radio" name="in" value="both"       <?= ($in ?? 'both') === 'both' ? 'checked' : '' ?>> <?= __('Both') ?></label>
            <label style="margin-left:.75rem;"><input type="radio" name="in" value="guardian"    <?= ($in ?? '') === 'guardian' ? 'checked' : '' ?>> <?= __('Guardians') ?></label>
            <label style="margin-left:.75rem;"><input type="radio" name="in" value="participant" <?= ($in ?? '') === 'participant' ? 'checked' : '' ?>> <?= __('Participants') ?></label>
        </div>
        <div>
            <button class="button" type="submit"><?= __('Search') ?></button>
            <a class="button" href="<?= $this->Url->build(['action' => 'index']) ?>"><?= __('Reset') ?></a>
            <?= $this->Html->link(__('Add Link'), ['action' => 'add'], ['class' => 'button']) ?>
        </div>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
            <tr>
                <th><?= __('Guardian') ?></th>
                <th><?= __('Participant') ?></th>
                <th><?= __('Relationship') ?></th>
                <th><?= __('Created') ?></th>
                <th class="actions"><?= __('Actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($links as $link): ?>
                <tr>
                    <td>
                        <?= $link->has('guardian')
                            ? $this->Html->link(
                                h($link->guardian->name) . ' #' . (int)$link->guardian_id,
                                ['controller' => 'Guardians', 'action' => 'view', $link->guardian_id]
                            )
                            : h('#' . (int)$link->guardian_id) ?>
                    </td>
                    <td>
                        <?php
                        $pLabel = $link->has('participant')
                            ? ($link->participant->first_name . ' ' . $link->participant->last_name)
                            : ('#' . (int)$link->participant_id);
                        ?>
                        <?= $this->Html->link(
                            h($pLabel),
                            ['controller' => 'Participants', 'action' => 'view', $link->participant_id]
                        ) ?>
                    </td>
                    <td><?= h($link->relationship ?? '') ?></td>
                    <td><?= h($link->created) ?></td>
                    <td class="actions">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $link->guardian_id, $link->participant_id]) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $link->guardian_id, $link->participant_id]) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $link->guardian_id, $link->participant_id],
                            ['confirm' => __('Delete link {0} ⇄ {1}?', $link->guardian_id, $link->participant_id)]
                        ) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($links)): ?>
                <tr><td colspan="5"><em><?= __('No links found.') ?></em></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
