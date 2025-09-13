<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
?>
<section class="pul-shell container">
    <header class="pul-head">
        <h1 class="pul-title"><?= __('Account') ?></h1>
        <div class="pul-actions">
            <?= $this->Html->link(
                __('Back'),
                $this->request->referer(true),
                ['class' => 'btn rf-btn']
            ) ?>
            <?php if ($this->Identity->get('role') === 'admin'): ?>
                <?= $this->Html->link(__('Edit'), ['action' => 'edit', $account->id], ['class' => 'btn rf-btn']) ?>
                <?= $this->Form->postLink(
                    __('Delete'),
                    ['action' => 'delete', $account->id],
                    [
                        'confirm' => __('Are you sure you want to delete # {0}?', $account->id),
                        'class'   => 'btn rf-btn danger'
                    ]
                ) ?>
            <?php endif; ?>
        </div>
    </header>

    <style>.pul-grid.pul-one{grid-template-columns:1fr;}</style>

    <div class="pul-grid pul-one">
        <div class="pul-card">
            <div class="pul-info">
                <h4 class="pul-subtitle"><?= __('Details') ?></h4>

                <p><strong><?= __('Email: ') ?></strong><?= h($account->email) ?></p>
                <p><strong><?= __('Role: ') ?></strong><?= h($account->role) ?></p>
                <p><strong><?= __('Active: ') ?></strong><?= $account->is_active ? __('Yes') : __('No') ?></p>

                <?php if (!empty($account->first_name) || !empty($account->last_name)): ?>
                    <p><strong><?= __('Name: ') ?></strong><?= h(trim(($account->first_name ?? '').' '.($account->last_name ?? ''))) ?></p>
                <?php endif; ?>

                <?php if (!empty($account->date_of_birth)): ?>
                    <p><strong><?= __('Date of Birth: ') ?></strong><?= h($account->date_of_birth instanceof \Cake\I18n\DateInterface ? $account->date_of_birth->format('Y-m-d') : $account->date_of_birth) ?></p>
                <?php endif; ?>

                <?php if (!empty($account->diagnosis)): ?>
                    <p><strong><?= __('Diagnosis: ') ?></strong></p>
                    <blockquote class="pul-notes" style="margin-top:4px;">
                        <?= $this->Text->autoParagraph(h($account->diagnosis)); ?>
                    </blockquote>
                <?php endif; ?>

                <p><strong><?= __('Created: ') ?></strong><?= h($account->created) ?></p>
                <p><strong><?= __('Modified: ') ?></strong><?= h($account->modified) ?></p>
            </div>
        </div>

        <?php if (!empty($account->notes)): ?>
            <div class="pul-card">
                <h4 class="pul-subtitle"><?= __('Notes') ?></h4>
                <blockquote class="pul-notes">
                    <?= $this->Text->autoParagraph(h($account->notes)); ?>
                </blockquote>
            </div>
        <?php endif; ?>
    </div>
</section>
