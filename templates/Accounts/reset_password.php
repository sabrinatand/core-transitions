<?php
/**
 * @var \App\View\AppView $this
 * @var bool $expired
 */
$this->Form->setValueSources(['data']);
?>

<?php
// Hide navbar/footer
$this->assign('isLoginPage', true);
$this->assign('title', 'Reset password');
?>

<div class="container" style="max-width:480px;margin:2rem auto;">
    <h1>Reset password</h1>


    <?= $this->Flash->render() ?>


    <?php if (!empty($expired)): ?>
        <div class="alert alert-danger">This reset link is invalid or has expired.</div>
        <p><?= $this->Html->link('Request a new link', ['controller' => 'Accounts', 'action' => 'forgotPassword']) ?></p>
    <?php else: ?>
        <?= $this->Form->create($account, ['autocomplete' => 'off', 'novalidate' => true]) ?>
        <?= $this->Form->control('password', [
            'label' => 'New password *',
            'type' => 'password',
            'required' => true,
            'autocomplete' => 'new-password',
            'placeholder' => 'At least 8 characters (max 20)',
            'maxlength' => 20,
            'value' => '', // force blank to avoid token/autofill
        ]) ?>
        <?= $this->Form->control('confirm_password', [
            'label' => 'Confirm new password *',
            'type' => 'password',
            'required' => true,
            'autocomplete' => 'new-password',
            'maxlength' => 20,
            'value' => '', // force blank
        ]) ?>
        <div id="countdown" style="margin:10px 0;font-weight:bold;"></div>
        <?= $this->Form->button('Reset password', ['class' => 'btn btn-primary']) ?>
        <?= $this->Form->end() ?>
    <?php endif; ?>


    <p style="margin-top:1rem;">
        <?= $this->Html->link('Back to sign in', ['controller' => 'Accounts', 'action' => 'login']) ?>
    </p>
</div>

<?php if (!empty($expiryTime)): ?>
    <script>
        (function(){
            const expiry = new Date("<?= h($expiryTime) ?>").getTime();
            const el = document.getElementById('countdown');
            const btn = document.querySelector('button[type="submit"]');
            function tick(){
                const now = Date.now();
                const diff = expiry - now;
                if(diff <= 0){
                    el.textContent = "This reset link has expired.";
                    if(btn) btn.disabled = true;
                    clearInterval(timer);
                    return;
                }
                const mins = Math.floor(diff/60000);
                const secs = Math.floor((diff%60000)/1000);
                el.textContent = `Link expires in ${mins}m ${secs}s`;
            }
            tick();
            const timer = setInterval(tick,1000);
        })();
    </script>
<?php endif; ?>
</div>
