<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
$this->assign('title', __('Edit Account'));

$backSafe = $this->request->referer(true) ?: ['action' => 'index'];
$role = strtolower((string)$account->role);
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            ['escape' => false, 'class' => 'rf-back-link', 'aria-label' => __('Back'),
                'onclick' => 'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>
        <h1 class="rf-title"><?= __('Edit Account') ?></h1>
        <button type="submit" form="accountForm" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($account, [
            'id' => 'accountForm',
            'novalidate' => true,
            'class' => 'rf-form',
            'url' => ['action' => 'edit', $account->id],
            'data-mode' => 'edit', // used by JS confirmation
        ]) ?>

        <!-- Email -->
        <?= $this->Form->control('email', [
            'label' => __('Email *'),
            'type' => 'email',
            'placeholder' => __('Please enter the email'),
            'autocomplete' => 'username',
            'maxlength' => 100,
            'class' => 'rf-input'
        ]) ?>

        <!-- Role (locked/greyed). Hidden field preserves value when disabled -->
        <div class="rf-field">
            <?= $this->Form->control('role', [
                'type' => 'select',
                'options' => [
                    'admin'         => __('Admin'),
                    'guardian'      => __('Guardian'),
                    'participant'   => __('Participant'),
                    'supportworker' => __('Support Worker'),
                ],
                'label' => __('Role'),
                'class' => 'rf-input',
                'id' => 'roleSelect',
                'disabled' => true,
                'empty' => false,
                'value' => $role,
            ]) ?>
            <?= $this->Form->hidden('role', ['value' => $role]) ?>
        </div>

        <!-- Active -->
        <div class="rf-field">
            <?= $this->Form->control('is_active', [
                'type' => 'checkbox',
                'label' => __('Active')
            ]) ?>
        </div>

        <!-- No password fields on EDIT -->

        <!-- Role-specific blocks -->

        <!-- Admin -->
        <div id="block-admin" class="role-block rf-card soft" style="display:none;">
            <h4 class="pul-subtitle" style="margin-bottom:8px;"><?= __('Admin Profile') ?></h4>
            <?= $this->Form->control('admin.first_name', [
                'label' => __('First name *'),
                'maxlength' => 30,
                'autocomplete' => 'given-name',
                'class' => 'rf-input',
                'placeholder' => __('Enter first name')
            ]) ?>
            <?= $this->Form->control('admin.last_name', [
                'label' => __('Last name *'),
                'maxlength' => 30,
                'autocomplete' => 'family-name',
                'class' => 'rf-input',
                'placeholder' => __('Enter last name')
            ]) ?>
        </div>

        <!-- Guardian (relationship removed) -->
        <div id="block-guardian" class="role-block rf-card soft" style="display:none;">
            <h4 class="pul-subtitle" style="margin-bottom:8px;"><?= __('Guardian Profile') ?></h4>
            <?= $this->Form->control('guardian.name', [
                'label' => __('Name *'),
                'maxlength' => 120,
                'class' => 'rf-input',
                'placeholder' => __('Enter guardian full name')
            ]) ?>
        </div>

        <!-- Participant -->
        <div id="block-participant" class="role-block rf-card soft" style="display:none;">
            <h4 class="pul-subtitle" style="margin-bottom:8px;"><?= __('Participant Profile') ?></h4>
            <?= $this->Form->control('participant.first_name', [
                'label' => __('First name *'),
                'maxlength' => 30,
                'autocomplete' => 'given-name',
                'class' => 'rf-input',
                'placeholder' => __('Enter first name')
            ]) ?>
            <?= $this->Form->control('participant.last_name', [
                'label' => __('Last name *'),
                'maxlength' => 30,
                'autocomplete' => 'family-name',
                'class' => 'rf-input',
                'placeholder' => __('Enter last name')
            ]) ?>
            <?= $this->Form->control('participant.date_of_birth', [
                'type' => 'date',
                'label' => __('Date of birth'),
                'min' => '1900-01-01',
                'max' => date('Y-m-d'),
                'placeholder' => 'YYYY-MM-DD',
                'class' => 'rf-input',
                'id' => 'participantDob'
            ]) ?>
            <?= $this->Form->control('participant.diagnosis', [
                'type' => 'textarea',
                'label' => __('Diagnosis'),
                'rows' => 3,
                'maxlength' => 300,
                'class' => 'rf-textarea',
                'name' => 'participant[diagnosis]',
                'placeholder' => __('Brief summary (optional)')
            ]) ?>
            <small class="char-hint" data-for="participant[diagnosis]"></small>

            <?= $this->Form->control('participant.notes', [
                'type' => 'textarea',
                'label' => __('Notes'),
                'rows' => 5,
                'maxlength' => 800,
                'class' => 'rf-textarea',
                'name' => 'participant[notes]',
                'placeholder' => __('Any extra notes (optional)')
            ]) ?>
            <small class="char-hint" data-for="participant[notes]"></small>
        </div>

        <!-- Support Worker -->
        <div id="block-supportworker" class="role-block rf-card soft" style="display:none;">
            <h4 class="pul-subtitle" style="margin-bottom:8px;"><?= __('Support Worker Profile') ?></h4>
            <?= $this->Form->control('support_worker.first_name', [
                'label' => __('First name *'),
                'maxlength' => 30,
                'autocomplete' => 'given-name',
                'class' => 'rf-input',
                'placeholder' => __('Enter first name')
            ]) ?>
            <?= $this->Form->control('support_worker.last_name', [
                'label' => __('Last name *'),
                'maxlength' => 30,
                'autocomplete' => 'family-name',
                'class' => 'rf-input',
                'placeholder' => __('Enter last name')
            ]) ?>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(
                __('Cancel'),
                $backSafe,
                ['class' => 'btn rf-btn', 'onclick' => 'if (window.history.length > 1) { history.back(); return false; }']
            ) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>

<script>
    (() => {
        const sel = document.getElementById('roleSelect');
        const blocks = {
            admin: document.getElementById('block-admin'),
            guardian: document.getElementById('block-guardian'),
            participant: document.getElementById('block-participant'),
            supportworker: document.getElementById('block-supportworker'),
        };
        function showRole(role){
            Object.values(blocks).forEach(b => b && (b.style.display = 'none'));
            if (role && blocks[role]) blocks[role].style.display = 'block';
        }
        if (sel){
            showRole((sel.value||'').toLowerCase());
            // role is locked on edit
        }

        // Character counters for textareas with maxlength
        function bindCounter(el){
            const max = parseInt(el.getAttribute('maxlength')||'0', 10);
            const hint = document.querySelector(`.char-hint[data-for="${el.name}"]`);
            if (!max || !hint) return;
            const update = () => {
                if (el.value.length > max) el.value = el.value.slice(0, max);
                hint.textContent = `${max - el.value.length} characters remaining`;
            };
            ['input','change','paste'].forEach(ev => el.addEventListener(ev, () => setTimeout(update,0)));
            update();
        }
        document.querySelectorAll('.rf-form textarea[maxlength]').forEach(bindCounter);

        // Clamp DOB year to 4 digits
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

        // --- Auto-capitalize name fields (Title Case) ---
        function titleCasePiece(piece){
            // Handle apostrophes and hyphens within a word: O'neill -> O'Neill, mary-jane -> Mary-Jane
            return piece.split(/([-'’])/).map(seg => {
                if (seg === '-' || seg === "'" || seg === "’") return seg;
                if (!seg) return seg;
                return seg.charAt(0).toUpperCase() + seg.slice(1).toLowerCase();
            }).join('');
        }
        function toTitleCaseName(v){
            return (v || '')
                .trim()
                .split(/\s+/)                // collapse extra spaces
                .map(titleCasePiece)
                .join(' ');
        }
        function bindAutoCap(selector){
            const el = document.querySelector(selector);
            if (!el) return;
            const apply = () => {
                const v  = el.value || '';
                const nv = toTitleCaseName(v);
                if (nv !== v) el.value = nv;
            };
            el.addEventListener('blur', apply);      // format when leaving the field
            // Ensure it’s applied when the form is submitted too
            const form = document.getElementById('accountForm');
            form && form.addEventListener('submit', apply);
        }

        // Admin
        bindAutoCap('input[name="admin[first_name]"]');
        bindAutoCap('input[name="admin[last_name]"]');

        // Guardian (single "name" field)
        bindAutoCap('input[name="guardian[name]"]');

        // Participant
        bindAutoCap('input[name="participant[first_name]"]');
        bindAutoCap('input[name="participant[last_name]"]');

        // Support Worker
        bindAutoCap('input[name="support_worker[first_name]"]');
        bindAutoCap('input[name="support_worker[last_name]"]');

        // Friendlier confirmation (Edit)
        const form = document.getElementById('accountForm');
        if (form){
            form.addEventListener('submit', function(e){
                const email = (form.querySelector('input[name="email"]')?.value || '').trim();
                let msg = email
                    ? `Save changes to "${email}"?`
                    : `Save your changes?`;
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
    .rf-form select { background-color:#fff; background-image:none; background-repeat:no-repeat; }
    .rf-form .rf-input,
    .rf-form .rf-textarea,
    .rf-form select {
        border:1px solid #e5e7eb; border-radius:10px; padding:8px 12px;
        font-size:1.5rem; color:#111827; width:100%; box-sizing:border-box;
    }
    .rf-form .rf-textarea { min-height:120px; resize:vertical; }
    .rf-field { margin-bottom:14px; }
    .rf-actions { display:flex; gap:10px; margin-top:16px; }
    .rf-form select { appearance:none; padding-right:2rem; }
    .rf-form select::-ms-expand { display:none; }
    .rf-form input:focus,
    .rf-form textarea:focus,
    .rf-form select:focus { outline:0; border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.15); }
    #roleSelect:disabled { background:#f3f4f6; color:#6b7280; cursor:not-allowed; }
</style>
