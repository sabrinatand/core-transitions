<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
?>

<?= $this->Form->create($account, [
    'url' => ['action' => 'edit', $account->id],
    'class' => 'rf-form'
]) ?>

<div class="rf-field">
    <?= $this->Form->control('email', [
        'label' => __('Email'),
        'class' => 'rf-input'
    ]) ?>
</div>

<div class="rf-field">
    <?= $this->Form->control('password', [
        'label' => __('Password'),
        'autocomplete' => 'new-password',
        'value' => '',
        'class' => 'rf-input'
    ]) ?>
</div>

<div class="rf-field">
    <?= $this->Form->control('role', [
        'type' => 'select',
        'options' => [
            'admin'         => __('Admin'),
            'guardian'      => __('Guardian'),
            'participant'   => __('Participant'),
            'supportworker' => __('Support Worker'),
        ],
        'label' => __('Role'),
        'class' => 'rf-input',
        'empty' => __('-- Select role --'),
    ]) ?>
</div>

<div class="rf-field">
    <?= $this->Form->control('is_active', [
        'type' => 'checkbox',
        'label' => __('Active')
    ]) ?>
</div>

<div class="rf-actions">
    <button type="submit" class="btn rf-btn primary"><?= __('Save Changes') ?></button>

    <?php
    // Back/Cancel target (same pattern you used)
    $current = $this->request->getRequestTarget();
    $backUrl = null;

    $redir = $this->request->getQuery('redirect');
    if (is_string($redir) && $redir !== '' && $redir !== $current) {
        $backUrl = $redir;
    }
    if ($backUrl === null) {
        $ref = $this->request->referer(true);
        if (is_string($ref) && $ref !== '' && $ref !== $current) {
            $backUrl = $ref;
        }
    }
    if ($backUrl === null) {
        $backUrl = ['controller' => 'Accounts', 'action' => 'index'];
    }
    ?>

    <?= $this->Html->link(__('Cancel'), $backUrl, ['class' => 'btn rf-btn']) ?>
</div>

<?= $this->Form->end() ?>

<style>
    .rf-form input,
    .rf-form textarea,
    .rf-form select {
        background-color:#fff;
        background-image:none;
        background-repeat:no-repeat;
    }
    .rf-form .rf-input,
    .rf-form .rf-textarea,
    .rf-form select {
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:8px 12px;
        font-size:1.5rem;
        color:#111827;
        width:100%;
        box-sizing:border-box;
    }
    .rf-form .rf-textarea { min-height:120px; resize:vertical; }
    .rf-field { margin-bottom:14px; }
    .rf-actions { display:flex; gap:10px; margin-top:16px; }
    .rf-form select {
        -webkit-appearance:none;
        -moz-appearance:none;
        appearance:none;
        padding-right:2rem;
    }
    .rf-form select::-ms-expand { display:none; }
    .rf-form input:focus,
    .rf-form textarea:focus,
    .rf-form select:focus {
        outline:0;
        border-color:#7c3aed;
        box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }
</style>
