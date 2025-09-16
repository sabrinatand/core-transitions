<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 * @var bool $fromParticipants
 */
$this->assign('title', __('Add Account'));
$fromParticipants = $fromParticipants ?? false;
$backSafe = $this->request->referer(true) ?: ['action' => 'index'];
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            ['escape' => false, 'class' => 'rf-back-link', 'aria-label' => __('Back'),
                'onclick' => 'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>
        <h1 class="rf-title"><?= $fromParticipants ? __('Add Participant') : __('Add Account') ?></h1>
        <button type="submit" form="accountForm" class="btn rf-btn primary"><?= __('Create') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($account, [
            'id' => 'accountForm',
            'novalidate' => true,
            'class' => 'rf-form',
            'data-mode' => 'add',
        ]) ?>

        <!-- Core account fields -->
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
            'class' => 'rf-input'
        ]) ?>

        <?= $this->Form->control('confirm_password', [
            'label' => __('Confirm Password *'),
            'type' => 'password',
            'placeholder' => __('Re-enter your password'),
            'autocomplete' => 'new-password',
            'maxlength' => 100,
            'class' => 'rf-input'
        ]) ?>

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
        <?php if ($fromParticipants): ?>
            <?= $this->Form->hidden('role', ['value' => 'participant']) ?>
            <div class="rf-field">
                <label><?= __('Role') ?></label>
                <input type="text" value="<?= __('Participant') ?>" class="rf-input" readonly />
            </div>
        <?php else: ?>
            <?= $this->Form->control('role', [
                'id' => 'roleSelect',
                'type' => 'select',
                'label' => __('Role *'),
                'empty' => __('-- Select role --'),
                'options' => [
                    'admin' => __('Admin'),
                    'guardian' => __('Guardian'),
                    'participant' => __('Participant'),
                    'supportworker' => __('Support Worker'),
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
            <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>

<script>
    (() => {
        const sel = document.getElementById('roleSelect');
        const participantBlock = document.getElementById('block-participant');

        function showRole(role){
            if (participantBlock) {
                participantBlock.style.display = (role === 'participant') ? 'block' : 'none';
            }
        }

        if (sel){
            showRole((sel.value||'').toLowerCase());
            sel.addEventListener('change', e => showRole(e.target.value.toLowerCase()));
        }

        // Char counter
        function bindCounter(el){
            const max = parseInt(el.getAttribute('maxlength')||'0', 10);
            const hint = document.querySelector(`.char-hint[data-for="${el.getAttribute('name')}"]`);
            if (!max || !hint) return;
            const update = () => {
                if (el.value.length > max) el.value = el.value.slice(0, max);
                hint.textContent = `${max - el.value.length} characters remaining`;
            };
            ['input','change','paste'].forEach(ev => el.addEventListener(ev, () => setTimeout(update,0)));
            update();
        }
        document.querySelectorAll('.rf-form textarea[maxlength]').forEach(bindCounter);

        // Clamp DOB year
        const dob = document.getElementById('participantDob');
        if (dob){
            dob.addEventListener('input', e => {
                const parts = e.target.value.split('-');
                if (parts[0] && parts[0].length > 4){
                    parts[0] = parts[0].slice(0,4);
                    e.target.value = parts.join('-');
                }
            });
        }

        // Confirm dialog
        const form = document.getElementById('accountForm');
        if (form){
            form.addEventListener('submit', function(e){
                const email = (form.querySelector('input[name="email"]')?.value || '').trim();
                const roleSelect = document.getElementById('roleSelect');
                const roleText = (roleSelect && roleSelect.value)
                    ? roleSelect.options[roleSelect.selectedIndex].text.trim()
                    : '';
                let msg = email
                    ? `Create account for "${email}"${roleText ? ` as ${roleText}` : ''}?`
                    : `Create this account now?`;
                if (!window.confirm(msg)) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        }
    })();
</script>

<style>
    .rf-form input,
    .rf-form textarea,
    .rf-form select { background:#fff; }
    .rf-form .rf-input,
    .rf-form .rf-textarea,
    .rf-form select {
        border:1px solid #e5e7eb; border-radius:10px; padding:8px 12px;
        font-size:1.5rem; color:#111827; width:100%; box-sizing:border-box;
    }
    .rf-form .rf-textarea { min-height:120px; resize:vertical; }
    .rf-field { margin-bottom:14px; }
    .rf-actions { display:flex; gap:10px; margin-top:16px; }
</style>
