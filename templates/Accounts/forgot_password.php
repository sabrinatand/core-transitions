<?php
/**
 * @var \App\View\AppView $this
 */
use Cake\Core\Configure;
?>

<?php
// Hide navbar/footer
$this->assign('isLoginPage', true);
$this->assign('title', 'Reset password');
?>


<div class="container" style="max-width:480px;margin:2rem auto;">
    <h1>Forgot password</h1>


    <?= $this->Flash->render() ?>


    <?= $this->Form->create(null, [
        'method' => 'post',
        'autocomplete' => 'off',
        'novalidate' => true,
    ]) ?>


    <?= $this->Form->control('email', [
        'label' => 'Email address',
        'type' => 'text',
        'inputmode' => 'email',
        'required' => true,
        'maxlength' => 100,
        'autocomplete' => 'username',
        'placeholder' => 'you@example.com',
        'spellcheck' => 'false',
        'autocapitalize' => 'none',
        'autocorrect' => 'off',
        'pattern' => '^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\\.[a-zA-Z]{2,}$',
    ]) ?>


    <?php // Honeypot (hidden from users; simple bot trap)
    echo $this->Form->hidden('website', ['value' => '']);

    // reCAPTCHA field must be unlocked for SecurityComponent if enabled
    $this->Form->unlockField('g-recaptcha-response');
    ?>


    <?= $this->Recaptcha->display([
        'theme' => Configure::read('Recaptcha.theme') ?? 'light',
        'size' => Configure::read('Recaptcha.size') ?? 'normal',
    ]) ?>


    <?= $this->Form->button('Send reset link', ['class' => 'btn btn-primary']) ?>
    <?= $this->Form->end() ?>


    <p style="margin-top:1rem;">
        <?= $this->Html->link('Back to sign in', ['controller' => 'Accounts', 'action' => 'login']) ?>
    </p>
</div>
