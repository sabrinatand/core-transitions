
<?php
/**
 * templates/Accounts/forgot_password.php
 * Same shell as login: left hero + right panel
 */
use Cake\Core\Configure;

$this->assign('title', 'Forgot Password');
$this->assign('isLoginPage', true);

$lang = (string)(Configure::read('Recaptcha.lang') ?? 'en');
?>

<div class="login-shell">
    <!-- LEFT: keep your existing hero exactly the same -->
    <aside class="login-hero">
        <div class="login-hero__brand">
            <?= $this->Html->image('/img/core-logo-white.png', ['alt' => 'CORE Transitions', 'class' => 'brand']) ?>
        </div>

        <div class="login-hero__copy">
            <h1 class="hero-title">WELCOME TO CORE TRANSITIONS PORTAL</h1>
            <p class="hero-sub">Reset your password in a few steps</p>
        </div>
        <!-- <?= $this->Html->image('/img/login-hero.jpg', ['alt' => '', 'class' => 'hero-bg', 'aria-hidden' => 'true']) ?> -->
    </aside>

    <!-- RIGHT: panel matches login styles -->
    <section class="login-panel" role="form" aria-labelledby="fp-heading">
        <h2 id="fp-heading" class="panel-title">Forgot password?</h2>
        <p class="panel-sub">Please enter your email address and we will email you a link to reset your password.</p>

        <?= $this->Html->script(
            'https://www.google.com/recaptcha/api.js?hl=' . h($lang),
            ['async' => true, 'defer' => true],
        ) ?>


        <?=
        $this->Form->create($forgotEntity ?? null, [
            'autocomplete' => 'off',
            'class' => 'login-form',
            'templates' => [
                'inputContainer'       => '{{content}}',
                'inputContainerError'  => '{{content}}{{error}}',
                'input'                => '<input type="{{type}}" name="{{name}}"{{attrs}} class="form-input">'
            ]
        ])
        ?>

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
                'inputmode' => 'email',
                'spellcheck' => 'false',
                'autocapitalize' => 'none',
                'autocorrect' => 'off',
                'pattern' => '^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$',
            ]) ?>
        </div>

        <?php
        // Honeypot (simple bot trap)
        echo $this->Form->hidden('website', ['value' => '']);

        // SecurityComponent: unlock fields that aren't in the form token
        $this->Form->unlockField('g-recaptcha-response');
        $this->Form->unlockField('website');
        ?>

        <?= $this->Recaptcha->display([
            'theme' => Configure::read('Recaptcha.theme') ?? 'light',
            'size'  => Configure::read('Recaptcha.size') ?? 'normal',
        ]) ?>

        <?= $this->Form->button(__('Reset password'), [
            'class' => 'btn btn-primary btn-login-full'
        ]) ?>

        <?= $this->Form->end() ?>

        <div class="login-footer-row">
            <?= $this->Html->link(
                '<span class="ico" aria-hidden="true">←</span><span> Back to log in</span>',
                ['controller' => 'Accounts', 'action' => 'login'],
                [
                    'escape' => false,
                    'class'  => 'link link-sm back-link'
                ]
            ) ?>
        </div>
    </section>
</div>

