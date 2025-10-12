<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
$this->assign('title', __('Edit Account'));

$backSafe = $this->request->referer(true) ?: ['action' => 'index'];
$role = strtolower((string)($account->role ?? ''));
$isSuper = !empty($account->is_super_admin); // ← add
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
        <div style="display:flex;gap:10px;align-items:center;">
            <?php if (!$isSuper):?>
                <?= $this->Form->postLink(
                    __('Delete'),
                    ['action' => 'delete', $account->id],
                    [
                        'id'      => 'deleteBtn',
                        'class'   => 'btn rf-btn danger',
                        'confirm' => __('Are you sure you want to delete "{0}" ?', $account->email),
                    ]
                ) ?>
            <?php endif; ?>
            <button type="submit" form="accountForm" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
        </div>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($account, [
            'id' => 'accountForm',
            'novalidate' => true,
            'class' => 'rf-form',
            'url' => ['action' => 'edit', $account->id],
            'data-mode' => 'edit',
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
                'label' => __('Role*'),
                'class' => 'rf-input',
                'id' => 'roleSelect',
                'disabled' => true,
                'empty' => false,
                'value' => $role,
            ]) ?>
            <?= $this->Form->hidden('role', ['value' => $role]) ?>
        </div>

        <!-- Name (now stored directly on accounts) -->
        <?= $this->Form->control('first_name', [
            'label' => __('First name *'),
            'maxlength' => 30,
            'autocomplete' => 'given-name',
            'class' => 'rf-input',
            'placeholder' => __('Enter first name'),
            'required' => true
        ]) ?>

        <?= $this->Form->control('last_name', [
            'label' => __('Last name *'),
            'maxlength' => 30,
            'autocomplete' => 'family-name',
            'class' => 'rf-input',
            'placeholder' => __('Enter last name'),
            'required' => true
        ]) ?>

        <!-- Active -->
        <div class="rf-field">
            <?= $this->Form->control('is_active', [
                'type' => 'checkbox',
                'label' => __('Active')
            ]) ?>
        </div>

        <!-- Participant-only extras now live on accounts as top-level fields -->
        <div id="block-participant" class="role-block rf-card soft" style="display:none;">
            <h4 class="pul-subtitle" style="margin-bottom:8px;"><?= __('Participant Profile') ?></h4>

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
            <button type="submit" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
        </div>

        <?= $this->Form->end() ?>
        <?= $this->element('confirm_modal') ?>
    </div>
</section>

<script>
    (() => {
        const sel = document.getElementById('roleSelect');
        const blockParticipant = document.getElementById('block-participant');

        function showRole(role){
            if (blockParticipant) blockParticipant.style.display = (role === 'participant') ? 'block' : 'none';
        }
        if (sel){
            showRole((sel.value||'').toLowerCase());
        }

        // Character counters for textareas with maxlength
        function bindCounter(el){
            const max = parseInt(el.getAttribute('maxlength')||'0', 10);
            const hint = document.querySelector(`.char-hint[data-for="${el.getAttribute('name')}"]`);
            if (!max || !hint) return;
            const update = () => {
                if (el.value.length > max) el.value = el.value.slice(0, max);
                hint.textContent = `${max - el.value.length} <?= __('characters remaining') ?>`;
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

        // Auto-capitalize top-level name fields
        function titleCasePiece(piece){
            return piece.split(/([-'’])/).map(seg => {
                if (seg === '-' || seg === "'" || seg === "’") return seg;
                if (!seg) return seg;
                return seg.charAt(0).toUpperCase() + seg.slice(1).toLowerCase();
            }).join('');
        }
        function toTitleCaseName(v){
            return (v || '').trim().split(/\s+/).map(titleCasePiece).join(' ');
        }
        function bindAutoCap(selector){
            const el = document.querySelector(selector);
            if (!el) return;
            const apply = () => {
                const v  = el.value || '';
                const nv = toTitleCaseName(v);
                if (nv !== v) el.value = nv;
            };
            el.addEventListener('blur', apply);
            const form = document.getElementById('accountForm');
            form && form.addEventListener('submit', apply);
        }
        bindAutoCap('input[name="first_name"]');
        bindAutoCap('input[name="last_name"]');

        // Hide delete when role is Admin (if the select is ever enabled)
        const delBtn = document.getElementById('deleteBtn');
        function toggleDeleteByRole(){
            if (!delBtn || !sel) return;
            delBtn.style.display = (String(sel.value).toLowerCase() === 'admin') ? 'none' : '';
        }
        toggleDeleteByRole();
        sel?.addEventListener('change', toggleDeleteByRole);

        // Use shared confirm_modal.php instead of window.confirm
        (() => {
            const form        = document.getElementById('accountForm');
            const modal       = document.getElementById('appConfirmModal');
            const msgEl       = document.getElementById('appConfirmText');
            const okBtn       = document.getElementById('appConfirmOk');
            let pendingSubmit = false;

            if (!form) return;

            function openConfirm(message) {
                if (!modal || !msgEl) return true; // fallback: allow submit
                msgEl.textContent = message;
                modal.style.display = 'flex';
                return false;
            }
            function closeConfirm() {
                if (!modal) return;
                modal.style.display = 'none';
            }

            // Close via [x], Cancel, overlay click, Esc (handled by data-close-modal in your element)
            document.addEventListener('click', (e) => {
                if (e.target.closest('[data-close-modal="appConfirmModal"]')) { e.preventDefault(); closeConfirm(); }
                if (e.target === modal) closeConfirm();
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeConfirm(); });

            // Intercept submit -> open shared confirm with better wording
            form.addEventListener('submit', (e) => {
                if (pendingSubmit) return; // already confirmed
                e.preventDefault();

                const fn    = (form.querySelector('input[name="first_name"]')?.value || '').trim();
                const ln    = (form.querySelector('input[name="last_name"]')?.value  || '').trim();
                const email = (form.querySelector('input[name="email"]')?.value      || '').trim();

                const name = [fn, ln].filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
                const who  = (name && email)
                    ? `${name} (${email})`
                    : (name || email || '<?= addslashes(__('this account')) ?>');

                const titleEl   = modal?.querySelector('.modal-header h3');
                const prevTitle = titleEl?.textContent;
                if (titleEl) titleEl.textContent = '<?= addslashes(__('Confirm account update')) ?>';

                const prevOkTxt = okBtn?.textContent;
                if (okBtn) okBtn.textContent = '<?= addslashes(__('Save Changes')) ?>';

                const message = `<?= addslashes(__('Update account for')) ?> ${who}?`;
                openConfirm(message);

                // Restore labels when modal is closed by any means
                const restoreLabels = () => {
                    if (titleEl && typeof prevTitle === 'string') titleEl.textContent = prevTitle;
                    if (okBtn && typeof prevOkTxt === 'string') okBtn.textContent = prevOkTxt;
                    document.removeEventListener('click', onCloseHandlers);
                    document.removeEventListener('keydown', onEscHandler);
                };

                // Wire once for this open
                const onCloseHandlers = (ev) => {
                    if (ev.target === modal || ev.target.closest?.('[data-close-modal="appConfirmModal"]')) {
                        restoreLabels();
                    }
                };
                const onEscHandler = (ev) => { if (ev.key === 'Escape') restoreLabels(); };

                document.addEventListener('click', onCloseHandlers);
                document.addEventListener('keydown', onEscHandler);
            });

            // OK in modal -> proceed
            okBtn?.addEventListener('click', () => {
                pendingSubmit = true;
                // Close first to ensure labels are restored (click handler above handles it)
                modal && (modal.style.display = 'none');
                form.submit();
            });
        })();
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
