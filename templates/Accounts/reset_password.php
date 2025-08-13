<?php
/**
 * @var \App\View\AppView $this
 * @var bool $expired
 */
?>
<div class="container" style="max-width:480px;margin:2rem auto;">
    <h1>Reset password</h1>

    <?= $this->Flash->render() ?>

    <?php if (!empty($expired)): ?>
        <div class="alert alert-danger">This reset link is invalid or has expired.</div>
        <p><?= $this->Html->link('Request a new link', ['controller' => 'Accounts', 'action' => 'forgotPassword']) ?></p>
    <?php else: ?>
        <?= $this->Form->create(null, ['autocomplete' => 'off']) ?>
        <?= $this->Form->control('password', [
            'label' => 'New password',
            'type' => 'password',
            'required' => true,
            'autocomplete' => 'new-password',
            'placeholder' => 'At least 8 characters',
        ]) ?>
        <?= $this->Form->control('confirm_password', [
            'label' => 'Confirm new password',
            'type' => 'password',
            'required' => true,
            'autocomplete' => 'new-password',
        ]) ?>
        <?= $this->Form->button('Reset password', ['class' => 'btn btn-primary']) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>

    <p style="margin-top:1rem;">
        <?= $this->Html->link('Back to sign in', ['controller' => 'Accounts', 'action' => 'login']) ?>
    </p>
</div>
