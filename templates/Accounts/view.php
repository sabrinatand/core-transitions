<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */

$this->assign('title', __('Account'));

$displayName = trim((string)($account->first_name ?? '') . ' ' . (string)($account->last_name ?? ''));
if ($displayName === '') {
    // fallback: part before "@"
    $displayName = ucfirst((string)strtok((string)$account->email, '@'));
}

$initial = strtoupper(mb_substr($displayName !== '' ? $displayName : (string)$account->email, 0, 1));
$roleLabels = [
    'admin'         => __('Admin'),
    'guardian'      => __('Guardian'),
    'participant'   => __('Participant'),
    'supportworker' => __('Support Worker'),
];
$roleChipClass = match ($account->role) {
    'admin'         => 'chip chip-red',
    'supportworker' => 'chip chip-blue',
    'participant'   => 'chip chip-green',
    'guardian'      => 'chip chip-grey',
    default         => 'chip',
};
?>

<link rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,600,0,0" />

<section class="accv-shell container">
    <header class="accv-head">
        <div class="accv-left">
            <?= $this->Html->link(
                '<span class="material-symbols-outlined" aria-hidden="true">arrow_back</span><span>' . h(__('Back')) . '</span>',
                $this->request->referer(true),
                ['class' => 'btn back-btn', 'escape' => false]
            ) ?>
        </div>

        <div class="accv-right">
            <?php if ($this->Identity->get('role') === 'admin'): ?>
                <?= $this->Html->link(
                    '<span class="material-symbols-outlined" aria-hidden="true">edit</span><span>' . h(__('Edit')) . '</span>',
                    ['action' => 'edit', $account->id],
                    ['class' => 'btn act-btn', 'escape' => false]
                ) ?>

                <?php if (empty($account->is_super_admin)): // Hide delete if viewing a super admin ?>
                    <?= $this->Form->postLink(
                        '<span class="material-symbols-outlined" aria-hidden="true">delete</span><span>' . h(__('Delete')) . '</span>',
                        ['action' => 'delete', $account->id],
                        [
                            'class'   => 'btn danger-btn',
                            'escape'  => false,
                            'confirm' => __('Are you sure you want to delete # {0}?', $account->id),
                        ]
                    ) ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </header>

    <div class="accv-hero" aria-hidden="true"></div>

    <article class="accv-card">
        <div class="accv-avatar" aria-hidden="true"><?= h($initial) ?></div>

        <div class="accv-header">
            <h2 class="accv-name">
                <?= h($displayName) ?>
                <span class="status-dot <?= $account->is_active ? 'on' : 'off' ?>"
                      title="<?= $account->is_active ? h(__('Active')) : h(__('Inactive')) ?>"></span>
            </h2>
            <div class="accv-sub">
                <span class="<?= $roleChipClass ?>"><?= h($roleLabels[$account->role] ?? $account->role) ?></span>
            </div>
        </div>

        <div class="accv-body">
            <div class="field-grid">
                <div class="field">
                    <div class="label"><?= __('Email address') ?></div>
                    <div class="value wrap-ellipsis"><?= h($account->email) ?></div>
                </div>

                <div class="field">
                    <div class="label"><?= __('Status') ?></div>
                    <div class="value"><?= $account->is_active ? __('Active') : __('Inactive') ?></div>
                </div>

                <?php if (!empty($account->date_of_birth)): ?>
                    <div class="field">
                        <div class="label"><?= __('Date of Birth') ?></div>
                        <div class="value">
                            <?= h($account->date_of_birth instanceof \Cake\I18n\DateInterface
                                ? $account->date_of_birth->format('Y-m-d')
                                : $account->date_of_birth) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($displayName !== ''): ?>
                    <div class="field">
                        <div class="label"><?= __('Name') ?></div>
                        <div class="value"><?= h($displayName) ?></div>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <div class="label"><?= __('Created') ?></div>
                    <div class="value"><?= h($account->created) ?></div>
                </div>

                <div class="field">
                    <div class="label"><?= __('Modified') ?></div>
                    <div class="value"><?= h($account->modified) ?></div>
                </div>
            </div>

            <?php if (!empty($account->diagnosis)): ?>
                <hr class="accv-sep" />
                <div class="block">
                    <div class="block-title"><?= __('Diagnosis') ?></div>
                    <blockquote class="accv-note">
                        <?= $this->Text->autoParagraph(h($account->diagnosis)); ?>
                    </blockquote>
                </div>
            <?php endif; ?>

            <?php if (!empty($account->notes)): ?>
                <hr class="accv-sep" />
                <div class="block">
                    <div class="block-title"><?= __('Notes') ?></div>
                    <blockquote class="accv-note">
                        <?= $this->Text->autoParagraph(h($account->notes)); ?>
                    </blockquote>
                </div>
            <?php endif; ?>
        </div>
    </article>
</section>

<style>
    /* your styles */
</style>
