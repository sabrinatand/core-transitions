<?php
/**
 * File: templates/element/edit_shift_note_modal.php
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 * @var \App\Model\Entity\Activity|null $activity
 * @var string|null $backUrl
 */

use Cake\ORM\TableRegistry;

$activity = $activity ?? ($progressUpdate->activity ?? null);
$backUrl  = $backUrl ?? null;
$isAjax   = $this->getRequest()->is('ajax');

$identity = $this->Identity->get();

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);

$actionUrl = [
    'controller' => 'ProgressUpdates',
    'action'     => 'edit',
    $progressUpdate->id,
    '?' => array_filter([
        'modal' => 1,
        'back'  => $backUrl,
    ], fn($v) => $v !== null && $v !== ''),
];

$locked = (bool)$activity;
?>
<div id="shiftNoteEditModal" class="modal-overlay" style="display: <?= $isAjax ? 'none' : 'flex' ?>;">
    <div class="modal-content" style="width: 980px !important; max-width: 96vw;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Edit Shift Note') ?></h2>
            <button type="button" class="modal-close ico-btn" data-close-modal="shiftNoteEditModal" aria-label="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
            </button>
        </header>

        <div class="modal-body">
            <div id="shiftNoteEditTopMsg"
                 class="rf-error-summary"
                 style="display:none;color:#b91c1c;font-weight:600;background:transparent;border:0;padding:0;margin:0 0 12px;">
            </div>

            <?= $this->Form->create($progressUpdate, [
                'url'        => $actionUrl,
                'class'      => 'rf-form',
                'id'         => 'shiftNoteEditForm',
                'novalidate' => true,
            ]) ?>

            <?= $this->Form->hidden('back', ['value' => $backUrl]) ?>

            <fieldset>
                <?php if ($activity): ?>
                    <p><strong><?= __('Activity:') ?></strong> <?= h($activity->title ?: 'ACT-' . $activity->id) ?></p>

                    <p><strong><?= __('Participant:') ?></strong>
                        <?php
                        $p = $activity->participant ?? $progressUpdate->participant ?? null;
                        if ($p) {
                            echo h(trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''))) . ' (ID: ' . (int)$p->id . ')';
                        } else {
                            echo __('Not Available');
                        }
                        ?>
                    </p>

                    <p><strong><?= __('Support Worker:') ?></strong>
                        <?php
                        $sw = $activity->account ?? $progressUpdate->account ?? null;
                        if ($sw) {
                            echo h(trim(($sw->first_name ?? '') . ' ' . ($sw->last_name ?? ''))) . ' (ID: ' . (int)$sw->id . ')';
                        } else {
                            echo __('Not Available');
                        }
                        ?>
                    </p>

                    <p><strong><?= __('Start Time:') ?></strong>
                        <?= h((string)($activity->start_time ?? $progressUpdate->start_time ?? '—')) ?>
                    </p>
                    <p><strong><?= __('Finish Time:') ?></strong>
                        <?= h((string)($activity->finish_time ?? $progressUpdate->finish_time ?? '—')) ?>
                    </p>

                    <hr style="margin:12px 0;">
                <?php endif; ?>

                <?= $this->Form->label('title', __('Title'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('title', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('e.g., Summary of the session'),
                    'class'       => 'rf-input',
                    'maxlength'   => 60,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                    'required'    => true,
                    'data-min'    => 5,
                    'data-words'  => 0,
                ]) ?>
                <small class="char-hint" data-for="title"></small>
                <small class="rf-error" data-error-for="title" style="display:none;"></small>

                <?= $this->Form->label('support_provided', __('Support provided'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('support_provided', [
                    'type'       => 'textarea',
                    'label'      => false,
                    'rows'       => 4,
                    'class'      => 'rf-textarea',
                    'maxlength'  => 400,
                    'pattern'    => '^[^<>]*$',
                    'title'      => __('Angle brackets are not allowed.'),
                    'spellcheck' => 'true',
                    'required'   => true,
                    'data-min'   => 15,
                    'data-words' => 0,
                ]) ?>
                <small class="char-hint" data-for="support_provided"></small>
                <small class="rf-error" data-error-for="support_provided" style="display:none;"></small>

                <?= $this->Form->label('overall_wellbeing', __('Overall wellbeing'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('overall_wellbeing', [
                    'type'       => 'textarea',
                    'label'      => false,
                    'rows'       => 4,
                    'class'      => 'rf-textarea',
                    'maxlength'  => 400,
                    'pattern'    => '^[^<>]*$',
                    'title'      => __('Angle brackets are not allowed.'),
                    'spellcheck' => 'true',
                    'required'   => true,
                    'data-min'   => 15,
                    'data-words' => 0,
                ]) ?>
                <small class="char-hint" data-for="overall_wellbeing"></small>
                <small class="rf-error" data-error-for="overall_wellbeing" style="display:none;"></small>

                <?= $this->Form->label('progress_toward_goals', __('Progress toward goals'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('progress_toward_goals', [
                    'type'       => 'textarea',
                    'label'      => false,
                    'rows'       => 4,
                    'class'      => 'rf-textarea',
                    'maxlength'  => 400,
                    'pattern'    => '^[^<>]*$',
                    'title'      => __('Angle brackets are not allowed.'),
                    'spellcheck' => 'true',
                    'required'   => true,
                    'data-min'   => 15,
                    'data-words' => 0,
                ]) ?>
                <small class="char-hint" data-for="progress_toward_goals"></small>
                <small class="rf-error" data-error-for="progress_toward_goals" style="display:none;"></small>

                <?= $this->Form->label('concerns', __('Concerns'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('concerns', [
                    'type'       => 'textarea',
                    'label'      => false,
                    'rows'       => 4,
                    'class'      => 'rf-textarea',
                    'maxlength'  => 400,
                    'pattern'    => '^[^<>]*$',
                    'title'      => __('Angle brackets are not allowed.'),
                    'spellcheck' => 'true',
                    'required'   => true,
                    'data-min'   => 15,
                    'data-words' => 0,
                ]) ?>
                <small class="char-hint" data-for="concerns"></small>
                <small class="rf-error" data-error-for="concerns" style="display:none;"></small>

                <?= $this->Form->label('action_taken', __('Action taken'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('action_taken', [
                    'type'       => 'textarea',
                    'label'      => false,
                    'rows'       => 4,
                    'class'      => 'rf-textarea',
                    'maxlength'  => 400,
                    'pattern'    => '^[^<>]*$',
                    'title'      => __('Angle brackets are not allowed.'),
                    'spellcheck' => 'true',
                    'required'   => true,
                    'data-min'   => 15,
                    'data-words' => 0,
                ]) ?>
                <small class="char-hint" data-for="action_taken"></small>
                <small class="rf-error" data-error-for="action_taken" style="display:none;"></small>

                <?= $this->Form->label('next_steps', __('Next steps'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('next_steps', [
                    'type'       => 'textarea',
                    'label'      => false,
                    'rows'       => 4,
                    'class'      => 'rf-textarea',
                    'maxlength'  => 400,
                    'pattern'    => '^[^<>]*$',
                    'title'      => __('Angle brackets are not allowed.'),
                    'spellcheck' => 'true',
                    'required'   => true,
                    'data-min'   => 15,
                    'data-words' => 0,
                ]) ?>
                <small class="char-hint" data-for="next_steps"></small>
                <small class="rf-error" data-error-for="next_steps" style="display:none;"></small>
            </fieldset>

            <div id="shiftNoteEditBottomMsg"
                 class="rf-error-summary"
                 style="display:none;color:#b91c1c;font-weight:600;background:transparent;border:0;padding:0;margin:10px 0 0;">
            </div>

            <div class="rf-actions" style="display:flex;gap:8px;justify-content:flex-end;margin-top:10px;">
                <button type="button" class="btn rf-btn" data-close-modal="shiftNoteEditModal"><?= __('Cancel') ?></button>
                <button type="submit" class="btn rf-btn primary" id="pu_edit_submit"><?= __('Save changes') ?></button>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<style>
    #shiftNoteEditModal input[type="time"].rf-input,
    #shiftNoteEditModal select.rf-input,
    #shiftNoteEditModal textarea.rf-textarea {
        min-height:42px;
    }
    #shiftNoteEditModal .rf-actions .rf-btn[disabled]{
        opacity:.5;
        cursor:not-allowed;
        pointer-events:none;
    }
</style>

<script>
    (function () {
        const root  = document.getElementById('shiftNoteEditModal');
        if (!root) return;

        const form      = root.querySelector('#shiftNoteEditForm');
        const topMsg    = root.querySelector('#shiftNoteEditTopMsg');
        const bottomMsg = root.querySelector('#shiftNoteEditBottomMsg');
        const submitBtn = root.querySelector('#pu_edit_submit');

        if (!form || form.__puEditBound) return;
        form.__puEditBound = true;

        const T_onlySpaces   = <?= json_encode(__('This field cannot be only spaces.')) ?>;
        const T_noHtml       = <?= json_encode(__('HTML is not allowed.')) ?>;
        const T_invalidChars = <?= json_encode(__('This field contains invalid characters.')) ?>;
        const T_angle        = <?= json_encode(__('Angle brackets are not allowed.')) ?>;
        const T_required     = <?= json_encode(__('This field is required.')) ?>;
        const T_minChars     = <?= json_encode(__('Please enter at least {0} characters.')) ?>;
        const T_minWords     = <?= json_encode(__('Please include at least {0} words.')) ?>;
        const T_fixAll       = <?= json_encode(__('Please fix the highlighted fields.')) ?>;

        function showSummary(msg, ok = false) {
            if (bottomMsg) {
                bottomMsg.className = ok ? 'rf-success-summary' : 'rf-error-summary';
                bottomMsg.style.display = 'block';
                bottomMsg.textContent = String(msg || '');
            }
            if (topMsg) {
                topMsg.style.display = 'none';
                topMsg.textContent = '';
            }
        }
        function hideSummary() {
            if (bottomMsg) {
                bottomMsg.style.display = 'none';
                bottomMsg.textContent = '';
            }
            if (topMsg) {
                topMsg.style.display = 'none';
                topMsg.textContent = '';
            }
        }

        const touched = new Set();
        let submitting = false;

        function hasTags(v){ return /<[^>]+>/u.test(v); }
        function hasAngles(v){ return /[<>]/u.test(v); }
        function hasControl(v){ return /[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u.test(v); }
        function wordCount(v){
            try {
                const m = v.match(/[\p{L}\p{N}]+/gu);
                return m ? m.length : 0;
            } catch {
                const m2 = v.match(/[A-Za-z0-9]+/g);
                return m2 ? m2.length : 0;
            }
        }
        function shouldShow(name){ return submitting || touched.has(name); }

        function setError(name, message, show){
            const el  = form.querySelector(`[name="${name}"]`);
            const msg = form.querySelector(`.rf-error[data-error-for="${name}"]`);
            const paint = !!show && !!message;
            if (el && el.setCustomValidity) el.setCustomValidity(message || '');
            if (el) el.classList.toggle('is-invalid', paint);
            if (msg) { msg.textContent = paint ? message : ''; msg.style.display = paint ? 'block' : 'none'; }
        }

        function updateCharHint(el){
            const max = parseInt(el.getAttribute('maxlength') || '0', 10);
            if (!max) return;
            const name = el.getAttribute('name');
            const hint = root.querySelector(`.char-hint[data-for="${name}"]`);
            if (!hint) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            hint.textContent = `${max - el.value.length} <?= h(__('characters remaining')) ?>`;
        }
        root.querySelectorAll('input[maxlength], textarea[maxlength]').forEach((el)=>{
            ['input','paste','change'].forEach(evt => el.addEventListener(evt, ()=>updateCharHint(el)));
            updateCharHint(el);
        });

        const textNames = [
            'title',
            'support_provided',
            'overall_wellbeing',
            'progress_toward_goals',
            'concerns',
            'action_taken',
            'next_steps'
        ];

        function checkText(el){
            const v        = el.value || '';
            const minChars = parseInt(el.dataset.min || '0', 10) || 0;
            const minWords = parseInt(el.dataset.words || '0', 10) || 0;

            if (v === '') return { valid:false, message:T_required };
            if (v.trim() === '') return { valid:false, message:T_onlySpaces };
            if (hasAngles(v)) return { valid:false, message:T_angle };
            if (hasTags(v))   return { valid:false, message:T_noHtml };
            if (hasControl(v))return { valid:false, message:T_invalidChars };
            if (minChars > 0 && v.trim().length < minChars) {
                return { valid:false, message: T_minChars.replace('{0}', String(minChars)) };
            }
            if (minWords > 0 && wordCount(v) < minWords) {
                return { valid:false, message: T_minWords.replace('{0}', String(minWords)) };
            }
            return { valid:true, message:'' };
        }
        function validateTextByName(name){
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return true;
            const { valid, message } = checkText(el);
            setError(name, message, shouldShow(name));
            return valid;
        }

        // --- dirty-check helpers: compare current values to initial snapshot ---
        function getCurrentValues() {
            const out = {};
            textNames.forEach((name) => {
                const el = form.querySelector(`[name="${name}"]`);
                out[name] = (el && typeof el.value === 'string') ? el.value : '';
            });
            return out;
        }

        const initialValues = getCurrentValues();
        let allValid = false;

        function hasChanges() {
            const now = getCurrentValues();
            return textNames.some((name) => (initialValues[name] ?? '') !== (now[name] ?? ''));
        }

        function updateSubmitState() {
            if (!submitBtn) return;
            const dirty = hasChanges();
            // Enable only when all fields are valid AND at least one has changed
            submitBtn.disabled = !(allValid && dirty);
        }

        function validateAll(){
            let ok = true;
            textNames.forEach((n) => { ok = validateTextByName(n) && ok; });
            allValid = ok;
            updateSubmitState();
            return ok;
        }

        function markTouched(name){ if (name) touched.add(name); }
        textNames.forEach(n=>{
            const el = form.querySelector(`[name="${n}"]`);
            if (!el) return;
            el.addEventListener('focus', ()=>{ markTouched(n); validateAll(); });
            ['input','change','blur','paste'].forEach(ev => el.addEventListener(ev, validateAll));
        });

        validateAll();

        function closeModal() {
            const MS = window.ModalStack || {};
            if (typeof MS.close === 'function') MS.close(root);
            else root.style.display = 'none';
        }

        root.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal="shiftNoteEditModal"]');
            if (closeBtn && e.button === 0) {
                e.preventDefault();
                closeModal();
            }
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideSummary();
            submitting = true;

            if (!validateAll()) {
                showSummary(T_fixAll);
                submitting = false;
                return;
            }

            submitBtn?.setAttribute('disabled', 'disabled');

            try {
                const csrfToken = document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });

                const text = await res.text();
                let data = null;
                try { data = text ? JSON.parse(text) : null; } catch (_) {}

                if (res.status === 422) {
                    const errors = data && data.errors ? data.errors : null;

                    if (errors) {
                        Object.entries(errors).forEach(([name, msgs]) => {
                            const message =
                                Array.isArray(msgs) ? msgs.join(' ')
                                    : (msgs && typeof msgs === 'object') ? Object.values(msgs).flat().join(' ')
                                        : (msgs ? String(msgs) : '<?= addslashes(__('Please fix this field.')) ?>');

                            const cleanName = name.includes('.') ? name.split('.').pop() : name;
                            setError(cleanName, message, true);
                        });

                        showSummary((data && data.message) || T_fixAll);
                        return;
                    }

                    showSummary((data && data.message) || T_fixAll);
                    return;
                }

                if (data && data.success) {
                    closeModal();
                    if (data.redirect) {
                        window.location.assign(data.redirect);
                    } else {
                        window.location.reload();
                    }
                    return;
                }

                if (res.ok || res.redirected) {
                    closeModal();
                    if (res.url) window.location.assign(res.url);
                    else window.location.reload();
                    return;
                }

                showSummary(<?= json_encode(__('The shift note could not be saved. Please, try again.')) ?>);
            } catch (err) {
                console.error('[shift-note-edit] submit error:', err);
                showSummary(<?= json_encode(__('Network error. Please try again.')) ?>);
            } finally {
                submitting = false;
                // Re-compute whether the button should be enabled after an error
                updateSubmitState();
            }
        });
    })();
</script>

