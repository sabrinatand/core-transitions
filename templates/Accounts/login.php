<?php
/**
 * templates/Accounts/login.php
 */
use Cake\Core\Configure;

$this->assign('title', 'Login');
$lang = (string)(Configure::read('Recaptcha.lang') ?? 'en');
?>
<h1>LOGIN</h1>

<?= $this->Html->script(
    'https://www.google.com/recaptcha/api.js?hl=' . h($lang),
    ['async' => true, 'defer' => true]
) ?>

<?= $this->Form->create($loginEntity ?? null) ?>

<?= $this->Form->control('email', [
    'required' => true,
    'label' => __('Email*'),
    'autocomplete' => 'username',
]) ?>

<?= $this->Form->control('password', [
    'required' => true,
    'type' => 'password',
    'label' => __('Password*'),
    'autocomplete' => 'current-password',
]) ?>

<?= $this->Html->link(
    'Forgot your password?',
    '/forgot-password',
    ['class' => 'text-danger small']
) ?>


<?php

$this->Form->unlockField('g-recaptcha-response');
?>

<?= $this->Recaptcha->display([
    'theme' => Configure::read('Recaptcha.theme') ?? 'light',
    'size'  => Configure::read('Recaptcha.size') ?? 'normal',
]) ?>

<?= $this->Form->button(__('Login'), ['class' => 'btn btn-primary']) ?>
<?= $this->Form->end() ?>
