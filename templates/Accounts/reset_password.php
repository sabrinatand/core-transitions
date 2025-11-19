<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 * @var bool $expired
 * @var string|null $expiryTime
 */

use Cake\Core\Configure;

$this->Form->setValueSources(['data']);

$this->assign('title', 'Reset password');
$this->assign('isLoginPage', true);
?>

<div class="login-shell">
    <!-- LEFT: same hero structure as login/forgot -->
    <aside class="login-hero">
        <div class="login-hero__brand">
            <?= $this->Html->image('/img/core-logo-white.png', [
                'alt'   => 'CORE Transitions',
                'class' => 'brand'
            ]) ?>
        </div>

        <div class="login-hero__copy">
            <h1 class="hero-title">WELCOME TO CORE TRANSITIONS PORTAL</h1>
            <p class="hero-sub">
                <?= $expired
                    ? 'Your reset link is no longer valid.'
                    : 'Create a new password in a few simple steps.' ?>
            </p>
        </div>
        <!-- Optional hero image -->
        <!-- <?= $this->Html->image('/img/login-hero.jpg', ['alt' => '', 'class' => 'hero-bg', 'aria-hidden' => 'true']) ?> -->
    </aside>

    <!-- RIGHT: panel consistent with login/forgot password -->
    <section class="login-panel" role="form" aria-labelledby="rp-heading">
        <h2 id="rp-heading" class="panel-title">Reset password</h2>

        <?php if (!empty($expired)): ?>
            <p class="panel-sub">
                This reset link is invalid or has expired. You can request a new link below.
            </p>

            <?= $this->Flash->render() ?>

            <div class="login-footer-row" style="margin-top: 1.25rem;">
                <?= $this->Html->link(
                    '<span class="ico" aria-hidden="true">←</span><span> Request a new reset link</span>',
                    ['controller' => 'Accounts', 'action' => 'forgotPassword'],
                    [
                        'escape' => false,
                        'class'  => 'link link-sm back-link'
                    ]
                ) ?>
            </div>

        <?php else: ?>
            <p class="panel-sub">
                Please enter and confirm your new password for your CORE Transitions account.
            </p>

            <?= $this->Flash->render() ?>

            <?= $this->Form->create($account, [
            'autocomplete' => 'off',
            'novalidate'   => true,
            'class'        => 'login-form',
            'templates'    => [
                'inputContainer'      => '{{content}}',
                'inputContainerError' => '{{content}}{{error}}',
                'input'               => '<input type="{{type}}" name="{{name}}"{{attrs}} class="form-input">'
            ]
        ]) ?>

            <!-- New password -->
            <div class="field">
                <label for="pw1" class="field__label">
                    <span class="field__icon">
                        <?= $this->Html->image('/img/lock.png', ['alt' => '', 'aria-hidden' => 'true']) ?>
                    </span>
                    <span>New password*</span>
                </label>

                <?= $this->Form->control('password', [
                    'label'       => false,
                    'type'        => 'password',
                    'required'    => true,
                    'autocomplete'=> 'new-password',
                    'placeholder' => 'At least 8 characters (max 20)',
                    'maxlength'   => 20,
                    'id'          => 'pw1',
                    'value'       => '',
                ]) ?>
            </div>

            <!-- Strength meter -->
            <div id="pwStrength" class="pw-box is-hidden" aria-live="polite">
                <div class="pw-meter" aria-hidden="true">
                    <div class="pw-meter-fill"></div>
                </div>
                <ul class="pw-reqs">
                    <li data-req="len">At least 8 characters</li>
                    <li data-req="upper">Contains an uppercase letter</li>
                    <li data-req="lower">Contains a lowercase letter</li>
                    <li data-req="num">Contains a number</li>
                    <li data-req="spec">Contains a special character</li>
                    <li data-req="space">No spaces</li>
                </ul>
                <div class="pw-label muted"></div>
            </div>

            <!-- Confirm password -->
            <div class="field" style="margin-top: 0.75rem;">
                <label for="pw2" class="field__label">
                    <span class="field__icon">
                        <?= $this->Html->image('/img/lock.png', ['alt' => '', 'aria-hidden' => 'true']) ?>
                    </span>
                    <span>Confirm new password*</span>
                </label>

                <?= $this->Form->control('confirm_password', [
                    'label'       => false,
                    'type'        => 'password',
                    'required'    => true,
                    'autocomplete'=> 'new-password',
                    'maxlength'   => 20,
                    'id'          => 'pw2',
                    'value'       => '',
                ]) ?>
            </div>

            <div id="pwMatch" class="pw-match muted is-hidden" aria-live="polite"></div>

            <?php if (!empty($expiryTime)): ?>
                <div id="countdown" class="muted" style="margin: 10px 0; font-weight: 500;"></div>
            <?php endif; ?>

            <?= $this->Form->button('Reset password', [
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
        <?php endif; ?>
    </section>
</div>

<?php if (!empty($expiryTime) && empty($expired)): ?>
    <script>
        (function(){
            const expiry = new Date("<?= h($expiryTime) ?>").getTime();
            const el = document.getElementById('countdown');
            const btn = document.querySelector('.login-form button[type="submit"]');

            function tick(){
                if (!el) return;
                const now = Date.now();
                const diff = expiry - now;
                if (diff <= 0){
                    el.textContent = "This reset link has expired.";
                    if (btn) btn.disabled = true;
                    clearInterval(timer);
                    return;
                }
                const mins = Math.floor(diff / 60000);
                const secs = Math.floor((diff % 60000) / 1000);
                el.textContent = `Link expires in ${mins}m ${secs}s`;
            }
            tick();
            const timer = setInterval(tick, 1000);
        })();
    </script>
<?php endif; ?>

<style>
    .is-hidden { display: none; }
    .pw-box { margin: .35rem 0 0; }
    .pw-meter {
        height: 6px;
        background: #e5e7eb;
        border-radius: 999px;
        overflow: hidden;
    }
    .pw-meter-fill {
        height: 100%;
        width: 0%;
        background: #ef4444;
        transition: width .2s ease;
    }
    .pw-reqs {
        list-style: none;
        margin: .35rem 0 0;
        padding: 0;
        display: grid;
        gap: 4px;
    }
    .pw-reqs li {
        font-size: .85rem;
        color: #6b7280;
    }
    .pw-reqs li.ok { color: #16a34a; }
    .pw-reqs li.fail { color: #b91c1c; }
    .pw-label {
        margin-top: .25rem;
        font-size: .9rem;
    }
    .pw-match {
        margin-top: .35rem;
        font-size: .9rem;
    }
    .pw-match.ok { color: #16a34a; }
    .pw-match.fail { color: #b91c1c; }
</style>

<script>
    (function(){
        const p1 = document.getElementById('pw1');
        const p2 = document.getElementById('pw2');
        const box = document.getElementById('pwStrength');
        const fill = box?.querySelector('.pw-meter-fill');
        const label = box?.querySelector('.pw-label');
        const reqEls = box ? {
            len:   box.querySelector('[data-req="len"]'),
            upper: box.querySelector('[data-req="upper"]'),
            lower: box.querySelector('[data-req="lower"]'),
            num:   box.querySelector('[data-req="num"]'),
            spec:  box.querySelector('[data-req="spec"]'),
            space: box.querySelector('[data-req="space"]'),
        } : {};
        const matchEl = document.getElementById('pwMatch');
        const form = document.querySelector('.login-form');

        function show(el, on){ if (!el) return; el.classList.toggle('is-hidden', !on); }
        function reqClass(ok, el){
            if (!el) return;
            el.classList.toggle('ok', ok);
            el.classList.toggle('fail', !ok);
        }

        function scorePassword(s) {
            const tests = {
                len:   s.length >= 8,
                upper: /[A-Z]/.test(s),
                lower: /[a-z]/.test(s),
                num:   /\d/.test(s),
                spec:  /[^A-Za-z0-9]/.test(s),
                space: !/\s/.test(s),
            };

            Object.keys(tests).forEach(k => reqClass(tests[k], reqEls[k]));

            let score = 0;
            if (tests.len) score++;
            if (tests.upper) score++;
            if (tests.lower) score++;
            if (tests.num) score++;
            if (tests.spec) score++;
            if (tests.space) score++;

            const pct = Math.round((score / 6) * 100);
            let txt = 'Very weak';
            if (score === 2) txt = 'Weak';
            else if (score === 3 || score === 4) txt = 'Fair';
            else if (score === 5) txt = 'Almost there';
            else if (score === 6) txt = 'Good';

            if (fill){
                fill.style.width = pct + '%';
                fill.style.background =
                    (score === 6) ? '#16a34a' :
                        (score >= 3 ? '#f59e0b' : '#ef4444');
            }
            if (label) label.textContent = txt;

            return { score };
        }

        function showMatch() {
            const a = p1?.value || '';
            const b = p2?.value || '';

            if (!b.length) {
                if (matchEl) {
                    matchEl.textContent = '';
                    matchEl.classList.remove('ok','fail');
                }
                return false;
            }

            const ok = a === b;
            if (matchEl) {
                matchEl.textContent = ok ? 'Passwords match' : 'Passwords do not match';
                matchEl.classList.toggle('ok', ok);
                matchEl.classList.toggle('fail', !ok);
            }
            return ok;
        }

        function validatePasswords() {
            const { score } = scorePassword(p1?.value || '');
            const strongEnough = (score === 6);
            const matchOK = showMatch();
            return strongEnough && matchOK;
        }

        p1?.addEventListener('input', () => {
            show(box, (p1.value || '').length > 0);
            validatePasswords();
        });

        p2?.addEventListener('input', () => {
            show(matchEl, (p2.value || '').length > 0);
            validatePasswords();
        });

        form?.addEventListener('submit', (e) => {
            if (!validatePasswords()){
                e.preventDefault();
                if ((p1.value || '').length < 8) p1.focus();
                else if (!/[A-Z]/.test(p1.value)) p1.focus();
                else if (!/[a-z]/.test(p1.value)) p1.focus();
                else if (!/\d/.test(p1.value)) p1.focus();
                else if (!/[^A-Za-z0-9]/.test(p1.value)) p1.focus();
                else if (/\s/.test(p1.value)) p1.focus();
                else p2.focus();
            }
        });
    })();
</script>
