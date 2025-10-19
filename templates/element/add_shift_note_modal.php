<?php
/**
 * File: templates/element/add_shift_note_modal.php
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 * @var \Cake\Collection\CollectionInterface|string[]|array $participants
 * @var \Cake\Collection\CollectionInterface|string[]|array $accounts
 * @var \Cake\Collection\CollectionInterface|string[]|array $activities
 * @var \App\Model\Entity\Activity|null $activity
 * @var bool $locked
 * @var array|string|null $backUrl
 */

use Cake\I18n\FrozenTime;

$identity = $this->Identity->get();
$role = strtolower((string)($identity?->get('role') ?? ''));

// Copied from add.php helper
$toHms = function ($val): ?string {
    if ($val instanceof \DateTimeInterface) {
        return (new FrozenTime($val))->format('H:i:s');
    }
    $raw = trim((string)$val);
    if ($raw === '') return null;
    if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $raw)) {
        try { return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s'); } catch (\Throwable) { return null; }
    }
    if (preg_match('/^\d{1,2}:\d{2}\s*[ap]m$/i', $raw)) {
        try { return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s'); } catch (\Throwable) { return null; }
    }
    if (preg_match('/^\d{1,2}$/', $raw)) {
        try { return (new FrozenTime(sprintf('1970-01-01 %02d:00:00', (int)$raw)))->format('H:i:s'); } catch (\Throwable) { return null; }
    }
    try { return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s'); } catch (\Throwable) { return null; }
};

$startHidden = null;
$finishHidden = null;
if ($locked && $activity) {
    $startHidden  = $toHms($activity->start_time);
    $finishHidden = $toHms($activity->finish_time);
}

// Build action with ?modal=1 (+ back + activity context)
$actionUrl = [
    'controller' => 'ProgressUpdates',
    'action'     => 'add',
    '?' => array_filter([
        'modal'       => 1,
        'back'        => $backUrl ?? null,
        'activity_id' => $activity?->id
    ], fn($v) => $v !== null && $v !== ''),
];

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);

?>
<div id="shiftNoteAddModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="width: 980px !important; max-width: 96vw;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Add Shift Note') ?></h2>
            <button type="button" class="modal-close ico-btn" data-close-modal="shiftNoteAddModal" aria-label="<?= h(__('Close')) ?>">
                <?= $this->Html->image('close.png', ['alt' => '']) ?>
            </button>
        </header>

        <div class="modal-body">
            <div id="shiftNoteTopMsg"
                 class="rf-error-summary"
                 style="display:none;color:#b91c1c;font-weight:600;background:transparent;border:0;padding:0;margin:0 0 12px;">
            </div>

            <?= $this->Form->create($progressUpdate, [
                'url'        => $actionUrl,
                'class'      => 'rf-form',
                'id'         => 'shiftNoteAddForm',
                'novalidate' => true,
            ]) ?>

            <fieldset>
                <?php if ($locked && $activity): ?>
                    <p><strong><?= __('Activity:') ?></strong> <?= h($activity->title ?: 'ACT-'.$activity->id) ?></p>
                    <p><strong><?= __('Participant:') ?></strong> <?= h(($activity->participant?->first_name ?? '').' '.($activity->participant?->last_name ?? '')) ?></p>
                    <p><strong><?= __('Support Worker:') ?></strong> <?= h(($activity->support_worker?->first_name ?? '').' '.($activity->support_worker?->last_name ?? '')) ?></p>
                    <p><strong><?= __('Start Time:') ?></strong> <?= h((string)$activity->start_time) ?></p>
                    <p><strong><?= __('Finish Time:') ?></strong> <?= h((string)$activity->finish_time) ?></p>

                    <?= $this->Form->hidden('activity_id',   ['value' => (int)$activity->id]) ?>
                    <?= $this->Form->hidden('participant_id',['value' => (int)$activity->participant_id]) ?>
                    <?= $this->Form->hidden('account_id',    ['value' => (int)$activity->account_id]) ?>

                    <!-- Hidden TIME(H:i:s) -->
                    <?= $this->Form->hidden('start_time',  ['value' => $startHidden ?? '']) ?>
                    <?= $this->Form->hidden('finish_time', ['value' => $finishHidden ?? '']) ?>
                <?php else: ?>
                    <!-- Participant -->
                    <?= $this->Form->label('participant_id', __('Participant'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('participant_id', [
                        'options'  => $participants ?? [],
                        'empty'    => __('Select participant…'),
                        'label'    => false,
                        'required' => true,
                    ]) ?>
                    <small class="rf-error" data-error-for="participant_id" style="display:none;"></small>

                    <!-- Support Worker -->
                    <?php if ($role === 'supportworker'): ?>
                        <?= $this->Form->hidden('account_id', ['value' => $identity->get('id')]) ?>
                        <p><strong><?= __('Support Worker: ') ?></strong>
                            <?= h(($identity->get('first_name') ?? '').' '.($identity->get('last_name') ?? '')) ?>
                            (<?= h($identity->get('email')) ?>)
                        </p>
                    <?php else: ?>
                        <?= $this->Form->label('account_id', __('Support Worker'), ['class' => 'rf-label']) ?>
                        <?= $this->Form->control('account_id', [
                            'options'  => $accounts ?? [],
                            'empty'    => __('Select support worker…'),
                            'label'    => false,
                            'required' => true,
                        ]) ?>
                        <small class="rf-error" data-error-for="account_id" style="display:none;"></small>
                    <?php endif; ?>

                    <!-- Activity (optional) -->
                    <?= $this->Form->label('activity_id', __('Activity (optional)'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('activity_id', [
                    'options' => $activities ?? [],
                    'empty'   => __('(optional) Link an activity…'),
                    'label'   => false,
                ]) ?>
                    <small class="rf-error" data-error-for="activity_id" style="display:none;"></small>

                    <!-- Times -->
                    <?= $this->Form->label('start_time', __('Start Time'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('start_time', [
                    'type'     => 'time',
                    'label'    => false,
                    'empty'    => true,
                    'required' => true,
                    'second'   => false,
                ]) ?>
                    <small class="rf-error" data-error-for="start_time" style="display:none;"></small>

                    <?= $this->Form->label('finish_time', __('Finish Time'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('finish_time', [
                    'type'     => 'time',
                    'label'    => false,
                    'empty'    => true,
                    'required' => true,
                    'second'   => false,
                ]) ?>
                    <small id="timeError" class="rf-error" style="display:none;margin-top:4px;"></small>
                <?php endif; ?>

                <!-- The text fields (exactly as in add.php) -->
                <?= $this->Form->label('title', __('Title'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('title', [
                    'type'        => 'text','label'=>false,'placeholder'=>__('e.g., Summary of the session'),
                    'class'       => 'rf-input','maxlength'=>60,'pattern'=>'^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true','required'=>true,'data-min'=>5,'data-words'=>0,
                ]) ?>
                <small class="char-hint" data-for="title"></small>
                <small class="rf-error" data-error-for="title" style="display:none;"></small>

                <?= $this->Form->label('support_provided', __('Support provided'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('support_provided', [
                    'type'=>'textarea','label'=>false,'rows'=>4,'class'=>'rf-textarea','maxlength'=>400,
                    'pattern'=>'^[^<>]*$','title'=>__('Angle brackets are not allowed.'),'spellcheck'=>'true',
                    'required'=>true,'data-min'=>15,'data-words'=>3,
                ]) ?>
                <small class="char-hint" data-for="support_provided"></small>
                <small class="rf-error" data-error-for="support_provided" style="display:none;"></small>

                <?= $this->Form->label('overall_wellbeing', __('Overall wellbeing'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('overall_wellbeing', [
                    'type'=>'textarea','label'=>false,'rows'=>4,'class'=>'rf-textarea','maxlength'=>400,
                    'pattern'=>'^[^<>]*$','title'=>__('Angle brackets are not allowed.'),'spellcheck'=>'true',
                    'required'=>true,'data-min'=>15,'data-words'=>3,
                ]) ?>
                <small class="char-hint" data-for="overall_wellbeing"></small>
                <small class="rf-error" data-error-for="overall_wellbeing" style="display:none;"></small>

                <?= $this->Form->label('progress_toward_goals', __('Progress toward goals'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('progress_toward_goals', [
                    'type'=>'textarea','label'=>false,'rows'=>4,'class'=>'rf-textarea','maxlength'=>400,
                    'pattern'=>'^[^<>]*$','title'=>__('Angle brackets are not allowed.'),'spellcheck'=>'true',
                    'required'=>true,'data-min'=>15,'data-words'=>3,
                ]) ?>
                <small class="char-hint" data-for="progress_toward_goals"></small>
                <small class="rf-error" data-error-for="progress_toward_goals" style="display:none;"></small>

                <?= $this->Form->label('concerns', __('Concerns'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('concerns', [
                    'type'=>'textarea','label'=>false,'rows'=>4,'class'=>'rf-textarea','maxlength'=>400,
                    'pattern'=>'^[^<>]*$','title'=>__('Angle brackets are not allowed.'),'spellcheck'=>'true',
                    'required'=>true,'data-min'=>15,'data-words'=>3,
                ]) ?>
                <small class="char-hint" data-for="concerns"></small>
                <small class="rf-error" data-error-for="concerns" style="display:none;"></small>

                <?= $this->Form->label('action_taken', __('Action taken'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('action_taken', [
                    'type'=>'textarea','label'=>false,'rows'=>4,'class'=>'rf-textarea','maxlength'=>400,
                    'pattern'=>'^[^<>]*$','title'=>__('Angle brackets are not allowed.'),'spellcheck'=>'true',
                    'required'=>true,'data-min'=>15,'data-words'=>3,
                ]) ?>
                <small class="char-hint" data-for="action_taken"></small>
                <small class="rf-error" data-error-for="action_taken" style="display:none;"></small>

                <?= $this->Form->label('next_steps', __('Next steps'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('next_steps', [
                    'type'=>'textarea','label'=>false,'rows'=>4,'class'=>'rf-textarea','maxlength'=>400,
                    'pattern'=>'^[^<>]*$','title'=>__('Angle brackets are not allowed.'),'spellcheck'=>'true',
                    'required'=>true,'data-min'=>15,'data-words'=>3,
                ]) ?>
                <small class="char-hint" data-for="next_steps"></small>
                <small class="rf-error" data-error-for="next_steps" style="display:none;"></small>

            </fieldset>

            <div class="rf-actions" style="display:flex;gap:8px;justify-content:flex-end;margin-top:10px;">
                <button type="button" class="btn rf-btn" data-close-modal="shiftNoteAddModal"><?= __('Cancel') ?></button>
                <button type="submit" class="btn rf-btn primary" id="pu_submit"><?= __('Submit') ?></button>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<style>
    #shiftNoteAddModal .rf-error.__js{ display:block; margin-top:4px; color:#b91c1c; }
    #shiftNoteAddModal .rf-actions .rf-btn[disabled]{ opacity:.5; cursor:not-allowed; pointer-events:none; }
</style>

<script>
    (function () {
        const root = document.getElementById('shiftNoteAddModal');
        if (!root) return;

        const form      = root.querySelector('#shiftNoteAddForm');
        const topMsg    = root.querySelector('#shiftNoteTopMsg');
        const submitBtn = root.querySelector('#pu_submit');

        // --- i18n strings (same as page) ---
        const T_onlySpaces   = <?= json_encode(__('This field cannot be only spaces.')) ?>;
        const T_noHtml       = <?= json_encode(__('HTML is not allowed.')) ?>;
        const T_invalidChars = <?= json_encode(__('This field contains invalid characters.')) ?>;
        const T_angle        = <?= json_encode(__('Angle brackets are not allowed.')) ?>;
        const T_required     = <?= json_encode(__('This field is required.')) ?>;
        const T_minChars     = <?= json_encode(__('Please enter at least {0} characters.')) ?>;
        const T_minWords     = <?= json_encode(__('Please include at least {0} words.')) ?>;
        const T_timeOrder    = <?= json_encode(__('Finish time must be later than or equal to start time.')) ?>;
        const T_fixAll       = <?= json_encode(__('Please fix the highlighted fields.')) ?>;

        function showSummary(msg, kind='error'){
            if (!topMsg) return;
            topMsg.className = 'rf-error-summary' + (kind === 'error' ? '' : ' toast--success');
            topMsg.style.display = 'block';
            topMsg.textContent = String(msg || '');
        }
        function hideSummary(){ if (topMsg){ topMsg.style.display='none'; topMsg.textContent=''; } }

        // --- helpers shared with page ---
        const touched = new Set();
        let   submitting = false;

        function hasTags(v){ return /<[^>]+>/u.test(v); }
        function hasAngles(v){ return /[<>]/u.test(v); }
        function hasControl(v){ return /[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u.test(v); }
        function wordCount(v){ return (v.match(/[\p{L}\p{N}]+/gu)||[]).length; }

        function shouldShow(name){ return submitting || touched.has(name); }

        function setError(name, message, show){
            const el  = form.querySelector(`[name="${name}"]`);
            const msg = form.querySelector(`.rf-error[data-error-for="${name}"]`);
            const paint = !!show && !!message;
            if (el && el.setCustomValidity) el.setCustomValidity(message || '');
            if (el) el.classList.toggle('is-invalid', paint);
            if (msg) { msg.textContent = paint ? message : ''; msg.style.display = paint ? 'block' : 'none'; }
        }

        // Character counters (same behaviour)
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

        // --- validate text fields (identical thresholds) ---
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

        // --- time validation (modal uses <input type="time"> or hidden H:i:s when locked) ---
        function parseTimeFlexible(value){
            // Accept "HH:MM" or "HH:MM:SS" (24h)
            const m = String(value||'').trim().match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
            if (!m) return null;
            const h  = +m[1], mi = +m[2], s = m[3] ? +m[3] : 0;
            if (h<0 || h>23 || mi<0 || mi>59 || s<0 || s>59) return null;
            const d = new Date(); d.setHours(h, mi, s, 0);
            return d;
        }

        function validateTimes(){
            const s  = form.querySelector('[name="start_time"]');
            const f  = form.querySelector('[name="finish_time"]');
            const te = document.getElementById('timeError');

            const sv = s ? s.value : '';
            const fv = f ? f.value : '';

            let ok = true;

            if (s) {
                const v = String(sv||'').trim();
                const valid = !!v && !!parseTimeFlexible(v);
                setError('start_time', valid ? '' : T_required, shouldShow('start_time'));
                ok = valid && ok;
            }

            if (f) {
                const v = String(fv||'').trim();
                const valid = !!v && !!parseTimeFlexible(v);
                setError('finish_time', valid ? '' : T_required, shouldShow('finish_time'));
                ok = valid && ok;
            }
            if (s && f) {
                const sd = parseTimeFlexible(sv);
                const fd = parseTimeFlexible(fv);
                if (sd && fd && fd < sd) {
                    setError('finish_time', T_timeOrder, shouldShow('finish_time'));
                    if (te) {
                        te.textContent  = shouldShow('finish_time') ? T_timeOrder : '';
                        te.style.display = shouldShow('finish_time') ? 'block' : 'none';
                    }
                    ok = false;
                } else if (te) {
                    te.textContent = '';
                    te.style.display = 'none';
                }
            }
            return ok;
        }

        function validateRequiredSelect(name){
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return true;
            const valid = !!el.value;
            setError(name, valid ? '' : T_required, shouldShow(name));
            return valid;
        }

        function validateAll(){
            let ok = true;
            textNames.forEach(n => { ok = validateTextByName(n) && ok; });
            ok = validateTimes() && ok;

            // When not locked, these are visible and required
            ['participant_id','account_id'].forEach(n => { ok = validateRequiredSelect(n) && ok; });

            if (submitBtn) submitBtn.disabled = !ok;
            return ok;
        }

        function markTouched(name){ if (name) touched.add(name); }

        // Wire up touched + live checks
        textNames.forEach(n => {
            const el = form.querySelector(`[name="${n}"]`);
            if (!el) return;
            el.addEventListener('focus', ()=>{ markTouched(n); validateAll(); });
            ['input','change','blur','paste'].forEach(ev => el.addEventListener(ev, validateAll));
        });

        ['start_time','finish_time','participant_id','account_id','activity_id'].forEach(n=>{
            const el = form.querySelector(`[name="${n}"]`);
            if (!el) return;
            el.addEventListener('focus', ()=>{ markTouched(n); validateAll(); });
            ['input','change','blur'].forEach(ev => el.addEventListener(ev, validateAll));
        });

        // Initial pass disables submit until valid
        validateAll();

        // === NEW: apply server-side validation errors to fields ===
        function applyServerErrors(errors){
            if (!errors) return;
            Object.entries(errors).forEach(([name, msgs]) => {
                const message =
                    Array.isArray(msgs) ? msgs.join(' ')
                        : (msgs && typeof msgs === 'object') ? Object.values(msgs).flat().join(' ')
                            : (msgs ? String(msgs) : '<?= addslashes(__('Please fix this field.')) ?>');
                setError(name, message, true);
            });
            // Ensure button state reflects any server errors
            validateAll();
        }

        // === UPDATED submit handler (AJAX + close modal + reload/redirect) ===
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            submitting = true;
            hideSummary();

            if (!validateAll()) {
                showSummary(T_fixAll);
                submitting = false;
                return;
            }

            submitBtn?.setAttribute('disabled','disabled');

            const closeModal = () => {
                const MS = window.ModalStack || {};
                if (typeof MS.close === 'function') MS.close(root);
                else root.style.display = 'none';
            };

            const getBackFromAction = (uStr)=>{
                try { const u = new URL(uStr, window.location.origin); const b = u.searchParams.get('back'); return b ? decodeURIComponent(b) : null; }
                catch { return null; }
            };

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

                const ct   = (res.headers.get('content-type') || '').toLowerCase();
                const text = await res.text();

                if (res.status === 422) {
                    let data = {};
                    try { data = JSON.parse(text); } catch {}
                    if (data.errors) applyServerErrors(data.errors);
                    showSummary(data.message || T_fixAll);
                    return;
                }

                // JSON success
                if (ct.includes('application/json')) {
                    let data = {};
                    try { data = JSON.parse(text); } catch {}
                    if (data && (data.success || data.created)) {
                        closeModal();
                        // Prefer server redirect; otherwise "back" param from our action; otherwise reload
                        if (data.redirect) {
                            window.location.assign(data.redirect);
                        } else {
                            const back = getBackFromAction(form.action);
                            if (back) window.location.assign(back);
                            else window.location.reload();
                        }
                        return;
                    }
                }

                // Fallback: treat redirected/OK as success
                if (res.redirected || res.ok) {
                    closeModal();
                    if (res.url) window.location.assign(res.url);
                    else window.location.reload();
                    return;
                }

                showSummary('<?= addslashes(__('Could not save the shift note. Please, try again.')) ?>');
            } catch {
                showSummary('<?= addslashes(__('Network error. Please try again.')) ?>');
            } finally {
                submitBtn?.removeAttribute('disabled');
                submitting = false;
            }
        });
    })();
</script>


