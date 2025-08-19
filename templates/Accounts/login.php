<?php
/**
 * templates/Accounts/login.php
 */
use Cake\Core\Configure;

$this->assign('title', 'Login');
$this->assign('isLoginPage', true);
$lang = (string)(Configure::read('Recaptcha.lang') ?? 'en');
?>

<div class="login-shell">
    <aside class="login-hero">
        <div class="login-hero__brand">
            <?= $this->Html->image('/img/core-logo-white.png', ['alt' => 'CORE Transitions', 'class' => 'brand']) ?>
        </div>

        <div class="login-hero__copy">
            <h1 class="hero-title">Welcome Back!</h1>
            <p class="hero-sub">You can login to access your account</p>
        </div>
        <!-- <?= $this->Html->image('/img/login-hero.jpg', ['alt' => '', 'class' => 'hero-bg', 'aria-hidden' => 'true']) ?> -->
    </aside>

    <section class="login-panel" role="form" aria-labelledby="login-heading">
        <h2 id="login-heading" class="panel-title">LOGIN</h2>

    <?= $this->Html->script(
        'https://www.google.com/recaptcha/api.js?hl=' . h($lang),
        ['async' => true, 'defer' => true],
    ) ?>

<?= $this->Form->create($loginEntity ?? null, [
    'class' => 'login-form',
    'templates' => [
        'inputContainer' => '{{content}}',
        'inputContainerError' => '{{content}}{{error}}',
        'input' => '<input type="{{type}}" name="{{name}}"{{attrs}} class="form-input">'
    ]
]) ?>


        <div class="field">
            <label for="email" class="field__label">
                <span class="field__icon">
                  <?= $this->Html->image('/img/user.png', ['alt' => '', 'aria-hidden' => 'true']) ?>
                </span>
                <span>Email*</span>
            </label>
            <?= $this->Form->control('email', [
                'type' => 'email',
                'label' => false,
                'required' => true,
                'autocomplete' => 'username',
                'maxlength' => 100,
                'placeholder' => 'Email Address',
            ]) ?>
        </div>

        <div class="field">
            <label for="password" class="field__label">
                <span class="field__icon">
                  <?= $this->Html->image('/img/lock.png', ['alt' => '', 'aria-hidden' => 'true']) ?>
                </span>
                    <span>Password*</span>
            </label>
            <?= $this->Form->control('password', [
                'type' => 'password',
                'label' => false,
                'required' => true,
                'autocomplete' => 'current-password',
                'maxlength' => 60,
                'placeholder' => 'Password',
            ]) ?>
        </div>

        <div class="row-between">
<!--            <label class="check">-->
<!--                <input type="checkbox" name="remember" class="check__input" />-->
<!--                <span class="check__box" aria-hidden="true"></span>-->
<!--                <span class="check__label">Remember Me</span>-->
<!--            </label>-->
            <?= $this->Html->link('Forgot Password?', '/forgot-password', ['class' => 'link']) ?>
        </div>



    <?php

    $this->Form->unlockField('g-recaptcha-response');
    ?>

    <?= $this->Recaptcha->display([
        'theme' => Configure::read('Recaptcha.theme') ?? 'light',
        'size'  => Configure::read('Recaptcha.size') ?? 'normal',
    ]) ?>

        <?= $this->Form->button(__('LOG IN'), ['class' => 'btn btn-primary btn-md btn-auto']) ?>
    <?= $this->Form->end() ?>
    </section>
</div>
