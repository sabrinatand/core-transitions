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
            'id' => 'pw1',
            'value' => '',
        ]) ?>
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
        <?= $this->Form->control('confirm_password', [
            'label' => 'Confirm new password *',
            'type' => 'password',
            'required' => true,
            'autocomplete' => 'new-password',
            'maxlength' => 20,
            'id' => 'pw2',
            'value' => '',
        ]) ?>
        <div id="pwMatch" class="pw-match muted is-hidden" aria-live="polite"></div>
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

<style>
    .is-hidden { display: none; }
    .pw-box{margin:.35rem 0 0}
    .pw-meter{height:6px;background:#e5e7eb;border-radius:999px;overflow:hidden}
    .pw-meter-fill{height:100%;width:0%;background:#ef4444;transition:width .2s ease}
    .pw-reqs{list-style:none;margin:.35rem 0 0;padding:0;display:grid;gap:4px}
    .pw-reqs li{font-size:.9rem;color:#6b7280}
    .pw-reqs li.ok{color:#16a34a}
    .pw-reqs li.fail{color:#b91c1c}
    .pw-label{margin-top:.25rem;font-size:.9rem}
    .pw-match{margin-top:.25rem;font-size:.95rem}
    .pw-match.ok{color:#16a34a}
    .pw-match.fail{color:#b91c1c}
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
        const form = document.querySelector('form'); // this page only has the reset form when not expired

        function show(el, on){ if (!el) return; el.classList.toggle('is-hidden', !on); }
        function reqClass(ok, el){ if (!el) return; el.classList.toggle('ok', ok); el.classList.toggle('fail', !ok); }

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

            // 6/6 policy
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
                fill.style.background = (score === 6) ? '#16a34a' : (score >= 3 ? '#f59e0b' : '#ef4444');
            }
            if (label) label.textContent = txt;

            return { score };
        }

        function showMatch() {
            const a = p1?.value || '';
            const b = p2?.value || '';

            // Hide until user types in confirm
            if (!b.length) {
                if (matchEl) { matchEl.textContent = ''; matchEl.classList.remove('ok','fail'); }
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

        // Reveal/hide widgets only after user starts typing
        p1?.addEventListener('input', () => {
            show(box, (p1.value || '').length > 0);
            validatePasswords();
        });
        p2?.addEventListener('input', () => {
            show(matchEl, (p2.value || '').length > 0);
            validatePasswords();
        });

        // Block submit unless 6/6 + match
        form?.addEventListener('submit', (e) => {
            if (!validatePasswords()){
                e.preventDefault();
                // gentle focus preference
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
