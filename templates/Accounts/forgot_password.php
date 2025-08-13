<?php
/**
 * @var \App\View\AppView $this
 */
use Cake\Core\Configure;
?>
<div class="container" style="max-width:480px;margin:2rem auto;">
    <h1>Forgot password</h1>

    <?= $this->Flash->render() ?>

    <?= $this->Form->create(null, ['autocomplete' => 'off']) ?>
    <?= $this->Form->control('email', [
        'label' => 'Email address',
        'type' => 'email',
        'required' => true,
        'autocomplete' => 'email',
        'placeholder' => 'you@example.com',
    ]) ?>
    <?php

    $this->Form->unlockField('g-recaptcha-response');
    ?>

    <?= $this->Recaptcha->display([
        'theme' => Configure::read('Recaptcha.theme') ?? 'light',
        'size'  => Configure::read('Recaptcha.size') ?? 'normal',
    ]) ?>
    <?= $this->Form->button('Send reset link', ['class' => 'btn btn-primary']) ?>
    <?= $this->Form->end() ?>


    <p style="margin-top:1rem;">
        <?= $this->Html->link('Back to sign in', ['controller' => 'Accounts', 'action' => 'login']) ?>
    </p>
</div>
