<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 * @var bool $fromParticipants
 */
$this->assign('title', $fromParticipants ? __('Add Participant') : __('Add Account'));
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

        <?php if ($fromParticipants): ?>
            <!-- LOCKED ROLE (Participant) when coming from Participants index -->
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
            <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
        </div>

        <?= $this->Form->end() ?>

        <!-- Confirm modal (unchanged) -->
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

        function showRole(role){
            if (!participantBlock) return;
            participantBlock.style.display = (role === 'participant') ? 'block' : 'none';
        }

        // If adding from Participants page, force participant block visible even without a select
        if (fromParticipants) {
            showRole('participant');
        } else if (roleSel) {
            showRole((roleSel.value||'').toLowerCase());
            roleSel.addEventListener('change', e => showRole(e.target.value.toLowerCase()));
        }

        // Char counter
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

        // Clean in-UI confirm + DOB check
        const form = document.getElementById('accountForm');
        const dobEl = document.getElementById('participantDob');
        const dobErr = document.getElementById('dobError');
        const modal = document.getElementById('confirmModal');
        const confirmBtn = document.getElementById('confirmCreateBtn');
        const confirmText = document.getElementById('confirmText');
        let pendingSubmit = false;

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
        dobEl?.addEventListener('change', validateDob);

        function openModal(msg){ confirmText.textContent = msg; modal.style.display = 'flex'; }
        function closeModal(){ modal.style.display = 'none'; }
        document.addEventListener('click', e => {
            if (e.target.closest('[data-close-modal="confirmModal"]')) { e.preventDefault(); closeModal(); }
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        form?.addEventListener('submit', function(e){
            if (pendingSubmit) return;
            e.preventDefault();
            if (!validateDob()) return;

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
            pendingSubmit = true; closeModal(); form?.submit();
        });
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

    .modal-overlay{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.35);z-index:1000;}
    .modal-content{background:#fff;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.15);padding:16px;width:min(520px,92vw);}
    .modal-sm{width:min(420px,92vw);}
    .modal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;}
    .modal-close{background:transparent;border:0;font-size:20px;line-height:1;cursor:pointer;}
    .modal-footer{margin-top:12px;}

    /* Display-only/locked look */
    .rf-input[disabled],
    .rf-input[readonly],
    .rf-input.rf-readonly {
        background: #f3f4f6; /* gray-100 */
        color: #6b7280;      /* gray-500 */
        border-color: #e5e7eb;
        cursor: not-allowed;
    }
    .rf-locked{
        display:flex; align-items:center; gap:8px;
        background:#f3f4f6; border:1px solid #e5e7eb; border-radius:10px;
        padding:8px 12px; color:#374151;
    }
    .rf-locked .muted{ color:#6b7280; font-size:.95rem; }
</style>
