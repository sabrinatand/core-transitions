<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 * @var bool $fromParticipants
 */
$this->assign('title', $fromParticipants ? __('Add Participant') : __('Add Account'));
$this->Html->css('forms.css', ['block' => true]);
$this->Html->script('show-password.js', ['block' => true]);

// Error under fields, red, same rf-* style as other forms
$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);

$fromParticipants = $fromParticipants ?? false;
$backSafe = $this->request->referer(true) ?: ['action' => 'index'];
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            [
                'escape' => false,
                'class' => 'rf-back-link',
                'aria-label' => __('Back'),
                'onclick' => 'if (window.history.length > 1) { history.back(); return false; }'
            ]
        ) ?>
        <h1 class="rf-title"><?= $fromParticipants ? __('Add Participant') : __('Add Account') ?></h1>
        <button type="submit"
                form="accountForm"
                class="btn rf-btn primary"
                data-role="submit-account"
                disabled><?= __('Create') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($account, [
            'id' => 'accountForm',
            'novalidate' => false,
            'class' => 'rf-form',
            'data-mode' => 'add',
        ]) ?>

        <!-- Core account fields -->
        <?= $this->Form->control('first_name', [
            'label' => __('First name *'),
            'maxlength' => 30,
            'autocomplete' => 'given-name',
            'class' => 'rf-input',
            'placeholder' => __('Enter first name')
        ]) ?>

        <?= $this->Form->control('last_name', [
            'label' => __('Last name *'),
            'maxlength' => 30,
            'autocomplete' => 'family-name',
            'class' => 'rf-input',
            'placeholder' => __('Enter last name')
        ]) ?>

        <?= $this->Form->control('email', [
            'label' => __('Email *'),
            'type' => 'email',
            'placeholder' => __('Please enter your email'),
            'autocomplete' => 'username',
            'maxlength' => 100,
            'class' => 'rf-input'
        ]) ?>

        <?= $this->Form->control('password', [
            'label' => __('Password *'),
            'type' => 'password',
            'placeholder' => __('At least 8 characters'),
            'autocomplete' => 'new-password',
            'maxlength' => 100,
            'class' => 'rf-input',
            'id' => 'pw1'
        ]) ?>
        <div id="pwStrength" class="pw-box is-hidden" aria-live="polite">
            <div class="pw-meter" aria-hidden="true">
                <div class="pw-meter-fill"></div>
            </div>
            <ul class="pw-reqs">
                <li data-req="len"><?= __('At least 8 characters') ?></li>
                <li data-req="upper"><?= __('Contains an uppercase letter') ?></li>
                <li data-req="lower"><?= __('Contains a lowercase letter') ?></li>
                <li data-req="num"><?= __('Contains a number') ?></li>
                <li data-req="spec"><?= __('Contains a special character') ?></li>
                <li data-req="space"><?= __('No spaces') ?></li>
            </ul>
            <div class="pw-label muted"></div>
        </div>

        <?= $this->Form->control('confirm_password', [
            'label' => __('Confirm Password *'),
            'type' => 'password',
            'placeholder' => __('Re-enter your password'),
            'autocomplete' => 'new-password',
            'maxlength' => 100,
            'class' => 'rf-input',
            'id' => 'pw2'
        ]) ?>
        <div id="pwMatch" class="pw-match muted is-hidden" aria-live="polite"></div>

        <?php if ($fromParticipants): ?>
            <?= $this->Form->hidden('role', ['value' => 'participant', 'id' => 'roleHidden']) ?>
            <div class="rf-field">
                <label class="rf-label"><?= __('Role *') ?></label>
                <div class="rf-locked" aria-live="polite">
                    <strong><?= __('Participant') ?></strong>
                </div>
            </div>
        <?php else: ?>
            <?= $this->Form->control('role', [
                'id' => 'roleSelect',
                'type' => 'select',
                'label' => __('Role *'),
                'empty' => __('-- Select role --'),
                'options' => [
                    'participant' => __('Participant'),
                    'guardian' => __('Guardian'),
                    'supportworker' => __('Support Worker'),
                    'admin' => __('Admin'),
                ],
                'class' => 'rf-input'
            ]) ?>
        <?php endif; ?>

        <div class="rf-field">
            <?= $this->Form->control('is_active', [
                'label' => __('Active'),
                'type'  => 'checkbox'
            ]) ?>
        </div>

        <!-- Participant-specific fields -->
        <div id="block-participant" class="role-block rf-card soft"
             style="display: <?= $fromParticipants ? 'block' : 'none' ?>">
            <h4 class="pul-subtitle"><?= __('Participant Profile') ?></h4>
            <?= $this->Form->control('date_of_birth', [
                'type' => 'date',
                'label' => __('Date of birth'),
                'min' => '1900-01-01',
                'max' => date('Y-m-d'),
                'placeholder' => 'YYYY-MM-DD',
                'class' => 'rf-input',
                'id' => 'participantDob'
            ]) ?>
            <small id="dobError" class="rf-error" style="display:none;color:#b91c1c;"></small>

            <?= $this->Form->control('diagnosis', [
                'type' => 'textarea',
                'label' => __('Diagnosis'),
                'rows' => 3,
                'maxlength' => 300,
                'class' => 'rf-textarea',
                'placeholder' => __('Brief summary (optional)')
            ]) ?>
            <small class="char-hint" data-for="diagnosis"></small>

            <?= $this->Form->control('notes', [
                'type' => 'textarea',
                'label' => __('Notes'),
                'rows' => 5,
                'maxlength' => 800,
                'class' => 'rf-textarea',
                'placeholder' => __('Any extra notes (optional)')
            ]) ?>
            <small class="char-hint" data-for="notes"></small>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(
                __('Cancel'),
                $backSafe,
                ['class' => 'btn rf-btn', 'onclick' => 'if (window.history.length > 1) { history.back(); return false; }']
            ) ?>
            <button type="submit"
                    class="btn rf-btn primary"
                    data-role="submit-account"
                    disabled><?= __('Create') ?></button>
        </div>

        <?= $this->Form->end() ?>

        <!-- Confirm modal -->
        <div id="confirmModal" class="modal-overlay" style="display:none;">
            <div class="modal-content modal-sm">
                <header class="modal-header">
                    <h3 style="margin:0;"><?= __('Confirm Account Creation') ?></h3>
                    <button type="button" class="modal-close" data-close-modal="confirmModal">×</button>
                </header>
                <div class="modal-body">
                    <p id="confirmText" style="margin:0;"></p>
                </div>
                <footer class="modal-footer" style="display:flex;gap:10px;justify-content:flex-end;">
                    <button type="button" class="btn rf-btn" data-close-modal="confirmModal"><?= __('Cancel') ?></button>
                    <button type="button" class="btn rf-btn primary" id="confirmCreateBtn"><?= __('Create') ?></button>
                </footer>
            </div>
        </div>
    </div>
</section>

<script>
    (() => {
        const roleSel = document.getElementById('roleSelect');
        const participantBlock = document.getElementById('block-participant');
        const fromParticipants = <?= $fromParticipants ? 'true' : 'false' ?>;
        const form = document.getElementById('accountForm');
        const dobEl = document.getElementById('participantDob');
        const dobErr = document.getElementById('dobError');
        const modal = document.getElementById('confirmModal');
        const confirmText = document.getElementById('confirmText');
        let pendingSubmit = false;

        function showRole(role){
            if (!participantBlock) return;
            participantBlock.style.display = (role === 'participant') ? 'block' : 'none';
        }

        if (fromParticipants) {
            showRole('participant');
        } else if (roleSel) {
            showRole((roleSel.value||'').toLowerCase());
            roleSel.addEventListener('change', e => showRole(e.target.value.toLowerCase()));
        }

        function bindCounter(el){
            const max = parseInt(el.getAttribute('maxlength')||'0', 10);
            const hint = document.querySelector(`.char-hint[data-for="${el.getAttribute('name')}"]`);
            if (!max || !hint) return;
            const update = () => {
                if (el.value.length > max) el.value = el.value.slice(0, max);
                hint.textContent = `${max - el.value.length} <?= addslashes(__('characters remaining')) ?>`;
            };
            ['input','change','paste'].forEach(ev => el.addEventListener(ev, () => setTimeout(update,0)));
            update();
        }
        document.querySelectorAll('.rf-form textarea[maxlength]').forEach(bindCounter);

        // ===== Password widgets =====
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

        function showEl(el, on) { if (!el) return; el.classList.toggle('is-hidden', !on); }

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

            let score = 0;
            if (tests.len)   score++;
            if (tests.upper) score++;
            if (tests.lower) score++;
            if (tests.num)   score++;
            if (tests.spec)  score++;
            if (tests.space) score++;

            const pct = Math.round((score / 6) * 100);

            let txt = '<?= addslashes(__('Very weak')) ?>';
            if (score <= 1) txt = '<?= addslashes(__('Very weak')) ?>';
            else if (score === 2) txt = '<?= addslashes(__('Weak')) ?>';
            else if (score === 3 || score === 4) txt = '<?= addslashes(__('Fair')) ?>';
            else if (score === 5) txt = '<?= addslashes(__('Almost there')) ?>';
            else if (score === 6) txt = '<?= addslashes(__('Good')) ?>';

            if (fill) {
                fill.style.width = pct + '%';
                fill.style.background = (score === 6) ? '#16a34a' : (score >= 3 ? '#f59e0b' : '#ef4444');
            }
            if (label) label.textContent = txt;

            return { tests, score };
        }

        function showMatch() {
            const a = p1?.value || '';
            const b = p2?.value || '';

            if (!b.length) {
                if (matchEl) { matchEl.textContent = ''; matchEl.classList.remove('ok','fail'); }
                return false;
            }
            const ok = b.length > 0 && a === b;

            if (matchEl) {
                matchEl.textContent = ok
                    ? '<?= addslashes(__('Passwords match')) ?>'
                    : (b ? '<?= addslashes(__('Passwords do not match')) ?>' : '');
                matchEl.classList.toggle('ok', ok);
                matchEl.classList.toggle('fail', !ok && b.length > 0);
            }
            return ok;
        }

        function validatePasswords(opts) {
            const enforce = (opts && opts.enforce) || false;
            const { score } = scorePassword(p1?.value || '');
            const strongEnough = (score === 6);
            const okMatch = showMatch();

            if (!enforce) {
                return strongEnough && okMatch;
            }

            if (!strongEnough) { p1?.focus(); return false; }
            if (!okMatch)      { p2?.focus(); return false; }
            return true;
        }

        p1?.addEventListener('input', () => {
            const hasValue = (p1.value || '').length > 0;
            showEl(box, hasValue);
            validatePasswords();
            recomputeButtonState();
        });

        p2?.addEventListener('input', () => {
            const hasValue = (p2.value || '').length > 0;
            showEl(matchEl, hasValue);
            validatePasswords();
            recomputeButtonState();
        });
        p2?.addEventListener('change', () => {
            if (!(p2.value || '').length) showEl(matchEl, false);
        });

        // ===== DOB =====
        function validateDob(){
            if (!dobEl || !dobEl.value) { if (dobErr) dobErr.style.display='none'; return true; }
            const today = new Date(); today.setHours(0,0,0,0);
            const picked = new Date(dobEl.value + 'T00:00:00');
            const ok = picked <= today;
            if (!ok){
                if (dobErr){
                    dobErr.textContent = '<?= addslashes(__('Date of birth must be today or earlier.')) ?>';
                    dobErr.style.display='inline';
                }
            } else if (dobErr) {
                dobErr.style.display='none';
            }
            return ok;
        }
        dobEl?.addEventListener('change', () => {
            validateDob();
            recomputeButtonState();
        });

        // ===== Modal helpers =====
        function openModal(msg){ confirmText.textContent = msg; modal.style.display = 'flex'; }
        function closeModal(){ modal.style.display = 'none'; }
        document.addEventListener('click', e => {
            if (e.target.closest('[data-close-modal="confirmModal"]')) { e.preventDefault(); closeModal(); }
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        // ===== Submit buttons (header + footer) =====
        const submitButtons = document.querySelectorAll('[data-role="submit-account"]');

        function setSubmitEnabled(on) {
            submitButtons.forEach(btn => {
                if (on) btn.removeAttribute('disabled');
                else btn.setAttribute('disabled', 'disabled');
            });
        }

        function closestField(el) {
            let node = el;
            while (node && node !== document) {
                if (node.classList && node.classList.contains('rf-field')) return node;
                node = node.parentElement;
            }
            return el && el.parentElement ? el.parentParent : null;
        }

        function clearAllJsErrors() {
            if (!form) return;
            const wraps = form.querySelectorAll('.rf-field.error');
            wraps.forEach(w => w.classList.remove('error'));
            const jsErrs = form.querySelectorAll('.rf-error.__js');
            jsErrs.forEach(n => n.parentNode && n.parentNode.removeChild(n));
        }

        function addJsError(el, message) {
            if (!el) return;
            const wrap = closestField(el) || el;
            wrap.classList.add('error');
            const div = document.createElement('div');
            div.className = 'rf-error __js';
            div.textContent = message || 'Please fix this field.';
            wrap.appendChild(div);
        }

        function getLabelTextFor(el) {
            if (!form || !el) return el.name || '';
            const id = el.id;
            if (id) {
                const lbl = form.querySelector('label[for="' + id + '"]');
                if (lbl && lbl.textContent.trim()) return lbl.textContent.replace('*', '').trim();
            }
            if (el.placeholder) return el.placeholder;
            return el.name || '';
        }

        function basicEmailValid(v) {
            if (!v) return false;
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
        }

        function validateRequiredField(el) {
            if (!el || !el.name) return null;
            const name = el.name;
            const labelText = getLabelTextFor(el) || name;
            const value = (el.value || '').trim();

            if (!value) {
                return labelText + ' is required.';
            }
            if (name === 'email' && !basicEmailValid(value)) {
                return 'Please enter a valid email address.';
            }
            return null;
        }

        function isFieldFilledForButton(name, el) {
            if (!el) return false;
            const v = (el.value || '').trim();
            if (!v) return false;
            if (name === 'role' && fromParticipants) return true;
            return true;
        }

        function recomputeButtonState() {
            if (!form) { setSubmitEnabled(false); return; }

            const requiredNames = ['first_name', 'last_name', 'email', 'password', 'confirm_password'];
            if (!fromParticipants) requiredNames.push('role');

            let ok = true;
            for (let i = 0; i < requiredNames.length; i++) {
                const name = requiredNames[i];
                const el = form.querySelector('[name="' + name + '"]');
                if (!isFieldFilledForButton(name, el)) {
                    ok = false;
                    break;
                }
            }
            setSubmitEnabled(ok);
        }

        if (form) {
            const requiredSelector = [
                'input[name="first_name"]',
                'input[name="last_name"]',
                'input[name="email"]',
                'input[name="password"]',
                'input[name="confirm_password"]',
                'select[name="role"]'
            ].join(',');

            form.querySelectorAll(requiredSelector).forEach(el => {
                el.addEventListener('input', recomputeButtonState);
                el.addEventListener('change', recomputeButtonState);
            });
        }
        roleSel?.addEventListener('change', recomputeButtonState);
        recomputeButtonState();

        function runFullValidationOnSubmit() {
            if (!form) return false;
            clearAllJsErrors();

            let hasError = false;
            const requiredNames = ['first_name', 'last_name', 'email', 'password', 'confirm_password'];
            if (!fromParticipants) requiredNames.push('role');

            requiredNames.forEach(name => {
                const el = form.querySelector('[name="' + name + '"]');
                if (!el) return;
                const msg = validateRequiredField(el);
                if (msg) {
                    hasError = true;
                    addJsError(el, msg);
                }
            });

            const pwdOk = validatePasswords({ enforce: true });
            if (!pwdOk) hasError = true;

            if (participantBlock && participantBlock.style.display !== 'none' && dobEl && dobEl.value) {
                if (!validateDob()) {
                    hasError = true;
                }
            }

            return !hasError;
        }

        form?.addEventListener('submit', function(e){
            if (pendingSubmit) return;
            e.preventDefault();

            if (!runFullValidationOnSubmit()) {
                return;
            }

            const email = (form.querySelector('input[name="email"]')?.value || '').trim();
            const roleText = fromParticipants
                ? '<?= addslashes(__('Participant')) ?>'
                : (() => {
                    const sel = document.getElementById('roleSelect');
                    if (!sel) return '<?= addslashes(__('Account')) ?>';
                    return (sel.options[sel.selectedIndex]?.text || '<?= addslashes(__('Account')) ?>').trim();
                })();
            const msg = email
                ? `<?= addslashes(__('Create account for')) ?> "${email}" <?= addslashes(__('as')) ?> ${roleText}?`
                : `<?= addslashes(__('Create this account now?')) ?>`;
            openModal(msg);
        });

        document.getElementById('confirmCreateBtn')?.addEventListener('click', function(){
            pendingSubmit = true;
            closeModal();
            form?.submit();
        });
    })();
</script>





