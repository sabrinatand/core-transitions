<?php
/**
 * File: templates/element/add_shift_note_modal.php
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate|null $progressUpdate
 * @var \App\Model\Entity\Activity|null $activity
 * @var iterable|array|null $participants
 * @var iterable|array|null $accounts
 * @var iterable|array|null $activities
 * @var bool $locked
 * @var string|array|null $backUrl
 */

use Cake\I18n\FrozenTime;
use Cake\ORM\TableRegistry;

/* ---------- SAFE DEFAULTS ---------- */
$locked    = isset($locked) ? (bool)$locked : false;
$activity  = $activity ?? null;
$backUrl   = $backUrl ?? null;
$isAjax    = $this->getRequest()->is('ajax');

if (!isset($progressUpdate) || !$progressUpdate instanceof \App\Model\Entity\ProgressUpdate) {
    $progressUpdate = TableRegistry::getTableLocator()->get('ProgressUpdates')->newEmptyEntity();
}

$participants = isset($participants) ? (is_array($participants) ? $participants : (array)$participants) : [];
$accounts     = isset($accounts)     ? (is_array($accounts)     ? $accounts     : (array)$accounts)     : [];
$activities   = isset($activities)   ? (is_array($activities)   ? $activities   : (array)$activities)   : [];

$identity = $this->Identity->get();
$role     = strtolower((string)($identity?->get('role') ?? ''));

$toHms = function ($val): ?string {
    if ($val instanceof \DateTimeInterface) return (new FrozenTime($val))->format('H:i:s');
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

/* ---------- Defaults from $activity ---------- */
$actId            = $activity?->id ? (int)$activity->id : null;
$defParticipantId = $activity?->participant_id ?? null;
$defAccountId     = $activity?->account_id ?? null;         // 注意：Accounts 关联 -> account_id
$defStartHms      = $toHms($activity?->start_time ?? null);
$defFinishHms     = $toHms($activity?->finish_time ?? null);

$prefillParticipantId = $locked ? $defParticipantId : ($progressUpdate->participant_id ?? $defParticipantId);
$prefillAccountId     = $locked ? $defAccountId     : ($progressUpdate->account_id     ?? $defAccountId);
$prefillActivityId    = $locked ? $actId            : ($progressUpdate->activity_id    ?? $actId);

$startHidden  = $locked ? ($defStartHms  ?? '') : null;
$finishHidden = $locked ? ($defFinishHms ?? '') : null;

/* ---------- Form action ---------- */
$actionUrl = [
    'controller' => 'ProgressUpdates',
    'action'     => 'add',
    '?' => array_filter([
        'modal'       => 1,
        'back'        => $backUrl ?? null,
        'activity_id' => $actId,
    ], fn($v) => $v !== null && $v !== ''),
];

/* ---------- Form templates ---------- */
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

<div id="shiftNoteAddModal" class="modal-overlay" style="display: <?= $isAjax ? 'none' : 'flex' ?>;">
    <div class="modal-content" style="width: 980px !important; max-width: 96vw;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Add Shift Note') ?></h2>
            <button type="button" class="modal-close ico-btn" data-close-modal="shiftNoteAddModal" aria-label="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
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
                    <p><strong><?= __('Activity:') ?></strong> <?= h($activity->title ?: 'ACT-' . $activity->id) ?></p>
                    <p><strong><?= __('Participant:') ?></strong>
                        <?= h(($activity->participant?->first_name ?? '') . ' ' . ($activity->participant?->last_name ?? '')) ?>
                        (ID: <?= (int)$activity->participant_id ?>)
                    </p>
                    <p><strong><?= __('Support Worker:') ?></strong>
                        <?php
                        $swFirst = $activity->account?->first_name ?? '';
                        $swLast  = $activity->account?->last_name ?? '';
                        ?>
                        <?= h(trim($swFirst . ' ' . $swLast)) ?> (ID: <?= (int)$activity->account_id ?>)
                    </p>
                    <p><strong><?= __('Start Time:') ?></strong> <?= h($defStartHms ?: (string)$activity->start_time ?: '—') ?></p>
                    <p><strong><?= __('Finish Time:') ?></strong> <?= h($defFinishHms ?: (string)$activity->finish_time ?: '—') ?></p>

                    <?= $this->Form->hidden('activity_id',    ['value' => (int)$activity->id]) ?>
                    <?= $this->Form->hidden('participant_id', ['value' => (int)$activity->participant_id]) ?>
                    <?php
                    $identityId = (int)($identity?->get('id') ?? 0);
                    $accountIdForHidden = (int)($activity->account_id ?: $identityId); // NEW: fallback to current user
                    ?>
                    <?= $this->Form->hidden('account_id', ['value' => $accountIdForHidden]) ?>
                    <!--                    --><?php //= $this->Form->hidden('account_id',     ['value' => (int)$activity->account_id]) ?>
                    <?= $this->Form->hidden('start_time',     ['value' => $startHidden  ?? '']) ?>
                    <?= $this->Form->hidden('finish_time',    ['value' => $finishHidden ?? '']) ?>

                <?php else: ?>
                    <?= $this->Form->label('participant_id', __('Participant'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('participant_id', [
                        'options'  => $participants,
                        'empty'    => __('Select participant…'),
                        'value'    => $prefillParticipantId,
                        'label'    => false,
                        'required' => true,
                    ]) ?>
                    <small class="rf-error" data-error-for="participant_id" style="display:none;"></small>

                    <?php if ($role === 'supportworker'): ?>
                        <?= $this->Form->hidden('account_id', ['value' => (int)$identity->get('id')]) ?>
                        <p><strong><?= __('Support Worker: ') ?></strong>
                            <?= h(($identity->get('first_name') ?? '') . ' ' . ($identity->get('last_name') ?? '')) ?>
                            (<?= h((string)$identity->get('email')) ?>)
                        </p>
                    <?php else: ?>
                        <?= $this->Form->label('account_id', __('Support Worker'), ['class' => 'rf-label']) ?>
                        <?= $this->Form->control('account_id', [
                            'options'  => $accounts,
                            'empty'    => __('Select support worker…'),
                            'value'    => $prefillAccountId,
                            'label'    => false,
                            'required' => true,
                        ]) ?>
                        <small class="rf-error" data-error-for="account_id" style="display:none;"></small>
                    <?php endif; ?>

                    <?= $this->Form->label('activity_id', __('Activity (optional)'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('activity_id', [
                    'options' => $activities,
                    'empty'   => __('(optional) Link an activity…'),
                    'value'   => $prefillActivityId,
                    'label'   => false,
                ]) ?>
                    <small class="rf-error" data-error-for="activity_id" style="display:none;"></small>

                    <?= $this->Form->label('start_time', __('Start Time'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('start_time', [
                    'type'     => 'time',
                    'label'    => false,
                    'empty'    => true,
                    'required' => true,
                    'second'   => false,
                    'value'    => $defStartHms,
                ]) ?>
                    <small class="rf-error" data-error-for="start_time" id="startTimeErr" style="display:none;"></small>

                    <?= $this->Form->label('finish_time', __('Finish Time'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('finish_time', [
                    'type'     => 'time',
                    'label'    => false,
                    'empty'    => true,
                    'required' => true,
                    'second'   => false,
                    'value'    => $defFinishHms,
                ]) ?>
                    <small id="timeError" class="rf-error" style="display:none;margin-top:4px;"></small>
                <?php endif; ?>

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

            <!-- bottom error specifically for hidden-activity-time errors -->
            <div id="shiftNoteBottomMsg"
                 class="rf-error-summary"
                 style="display:none;color:#b91c1c;font-weight:600;background:transparent;border:0;padding:0;margin:10px 0 0;">
            </div>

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
        const root  = document.getElementById('shiftNoteAddModal');
        if (!root) return;

        const form      = root.querySelector('#shiftNoteAddForm');
        const topMsg    = root.querySelector('#shiftNoteTopMsg');
        const bottomMsg = root.querySelector('#shiftNoteBottomMsg');
        const submitBtn = root.querySelector('#pu_submit');

        if (!form || form.__puBound) return; // avoid double-binding
        form.__puBound = true;

        const T_onlySpaces   = <?= json_encode(__('This field cannot be only spaces.')) ?>;
        const T_noHtml       = <?= json_encode(__('HTML is not allowed.')) ?>;
        const T_invalidChars = <?= json_encode(__('This field contains invalid characters.')) ?>;
        const T_angle        = <?= json_encode(__('Angle brackets are not allowed.')) ?>;
        const T_required     = <?= json_encode(__('This field is required.')) ?>;
        const T_minChars     = <?= json_encode(__('Please enter at least {0} characters.')) ?>;
        const T_minWords     = <?= json_encode(__('Please include at least {0} words.')) ?>;
        const T_timeOrder    = <?= json_encode(__('Finish time must be later than or equal to start time.')) ?>;
        const T_fixAll       = <?= json_encode(__('Please fix the highlighted fields.')) ?>;

        // make ALL summary messages show at the bottom, not the top
        function showSummary(msg, ok = false) {
            if (bottomMsg) {
                bottomMsg.className = ok ? 'rf-success-summary' : 'rf-error-summary';
                bottomMsg.style.display = 'block';
                bottomMsg.textContent = String(msg || '');
            }
            // always hide the top one so it never shows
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
        // robust word count: prefer Unicode, fallback to ASCII word split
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

        // live counter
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

        function parseTimeFlexible(value){
            const str = String(value||'').trim();
            if (!str) return null;
            // accept HH:MM or HH:MM:SS
            let m = str.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/);
            if (!m) return null;
            const h  = +m[1], mi = +m[2], s = m[3] ? +m[3] : 0;
            if (h<0 || h>23 || mi<0 || mi>59 || s<0 || s>59) return null;
            const d = new Date(); d.setHours(h, mi, s, 0);
            return d;
        }

        function validateTimes(){
            const s  = form.querySelector('[name="start_time"][type="time"]');
            const f  = form.querySelector('[name="finish_time"][type="time"]');
            const te = document.getElementById('timeError');

            // locked modal case: no visible time inputs => skip
            if (!s && !f) { if (te){ te.textContent=''; te.style.display='none'; } return true; }

            let ok = true;

            if (s) {
                const sv = String(s.value||'').trim();
                const v = !!sv && !!parseTimeFlexible(sv);
                setError('start_time', v ? '' : T_required, shouldShow('start_time'));
                ok = v && ok;
            }
            if (f) {
                const fv = String(f.value||'').trim();
                const v = !!fv && !!parseTimeFlexible(fv);
                setError('finish_time', v ? '' : T_required, shouldShow('finish_time'));
                ok = v && ok;
            }
            if (s && f) {
                const sd = parseTimeFlexible(s.value);
                const fd = parseTimeFlexible(f.value);
                if (sd && fd && fd < sd) {
                    setError('finish_time', T_timeOrder, shouldShow('finish_time'));
                    if (te) { te.textContent = shouldShow('finish_time') ? T_timeOrder : ''; te.style.display = shouldShow('finish_time') ? 'block' : 'none'; }
                    ok = false;
                } else if (te) { te.textContent = ''; te.style.display = 'none'; }
            }
            return ok;
        }

        function validateRequiredSelect(name){
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return true;
            // NEW: if hidden input, do not block on client (server already enforces)
            if (el.type === 'hidden') return true;
            const valid = !!String(el.value||'').trim();
            setError(name, valid ? '' : T_required, shouldShow(name));
            return valid;
        }


        function validateAll(){
            let ok = true;
            textNames.forEach(n => { ok = validateTextByName(n) && ok; });
            ok = validateTimes() && ok;
            ['participant_id','account_id'].forEach(n => { ok = validateRequiredSelect(n) && ok; });
            if (submitBtn) submitBtn.disabled = !ok;
            return ok;
        }

        function markTouched(name){ if (name) touched.add(name); }
        textNames.concat(['start_time','finish_time','participant_id','account_id','activity_id']).forEach(n=>{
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

        function applyShiftNoteSuccessToRow(activityId, viewUrl){
            const row = document.querySelector(`.act-row[data-activity-id="${activityId}"]`);
            if (!row) return false;
            const right = row.querySelector('.act-row__right');
            if (!right) return false;
            right.innerHTML = '';
            const a = document.createElement('a');
            a.className = 'btn rf-btn js-open-shift-view';
            a.href = viewUrl || '#';
            a.setAttribute('aria-haspopup','dialog');
            a.textContent = '<?= addslashes(__('View Shift Note')) ?>';
            right.appendChild(a);
            return true;
        }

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
                        'Accept': 'application/json',   // we request JSON
                        'X-CSRF-Token': csrfToken
                    },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });

                const text = await res.text();
                const ct   = (res.headers.get('content-type') || '').toLowerCase();

                // try to parse JSON no matter what
                let data = null;
                try { data = text ? JSON.parse(text) : null; } catch (_) {}

                // 422 validation from server
                if (res.status === 422) {
                    const errors = data && data.errors ? data.errors : null;

                    console.warn('[shift-note] 422 payload:', data || text);

                    if (errors) {
                        // 1) paint field-level errors like before
                        Object.entries(errors).forEach(([name, msgs]) => {
                            const message =
                                Array.isArray(msgs) ? msgs.join(' ')
                                    : (msgs && typeof msgs === 'object') ? Object.values(msgs).flat().join(' ')
                                        : (msgs ? String(msgs) : '<?= addslashes(__('Please fix this field.')) ?>');

                            const cleanName = name.includes('.') ? name.split('.').pop() : name;
                            setError(cleanName, message, true);
                        });

                        const errKeys = Object.keys(errors);

                        // 2) special case: activity has no times but form is locked
                        const hasStart  = errKeys.some(k => k === 'start_time'  || k.endsWith('.start_time'));
                        const hasFinish = errKeys.some(k => k === 'finish_time' || k.endsWith('.finish_time'));
                        const noVisibleStart  = !form.querySelector('[name="start_time"][type="time"]');
                        const noVisibleFinish = !form.querySelector('[name="finish_time"][type="time"]');

                        if ((hasStart || hasFinish) && (noVisibleStart || noVisibleFinish)) {
                            // your old message
                            hideSummary();
                            bottomMsg.style.display = 'block';
                            bottomMsg.textContent = <?= json_encode(__('This activity is missing times. Edit the activity to add start/finish time, then try again.')) ?>;
                            return;
                        }

                        // 3) special case: activity has no support worker / account_id is 0 or missing
                        const hasAccount = errKeys.some(k =>
                            k === 'account_id' ||
                            k.endsWith('.account_id') ||
                            k === 'account' ||
                            k.endsWith('.account')
                        );

                        if (hasAccount) {
                            // give a clear “what to do”
                            bottomMsg.style.display = 'block';
                            bottomMsg.textContent = <?= json_encode(__('This activity has no support worker assigned. Edit the activity and add a support worker, then add the shift note again.')) ?>;
                            return;
                        }

                        // fallback generic
                        showSummary((data && data.message) || T_fixAll);
                        return;
                    }

                    // no structured errors → generic
                    showSummary((data && data.message) || T_fixAll);
                    return;
                }

                // if we GOT JSON (either because header said so OR because we parsed it anyway)
                if (data && (data.success || data.created)) {
                    closeModal();

                    const detail = {
                        activityId:        data.activity_id ?? data.activityId ?? null,
                        activity_id:       data.activity_id ?? data.activityId ?? null,
                        progress_update_id:data.progress_update_id ?? data.id ?? null,
                        shift_note_id:     data.shift_note_id ?? null,
                        viewUrl:           data.view_url ?? data.viewUrl ?? null,
                        view_url:          data.view_url ?? data.viewUrl ?? null,
                        redirect:          data.redirect ?? null
                    };

                    // always fire these – participants modal relies on them
                    document.dispatchEvent(new CustomEvent('shift-note:created',   { detail }));
                    document.dispatchEvent(new CustomEvent('shiftNote:created',    { detail }));
                    document.dispatchEvent(new CustomEvent('progress-update:created', { detail }));
                    document.dispatchEvent(new CustomEvent('progressUpdate:created', { detail }));

                    // --- extra logic only for NDIS Goals index ---
                    // that page has .goals-shell on it
                    const inGoalsIndex = !!document.querySelector('.goals-shell');
                    if (inGoalsIndex) {
                        const activityId = detail.activity_id || detail.activityId || null;
                        if (activityId) {
                            // find the activity inside an open goal card, so we know which card to reopen
                            const anchor = document.querySelector(
                                `[data-activity-id="${activityId}"], [data-id="${activityId}"]`
                            );
                            const card = anchor ? anchor.closest('article.goal-card') : null;
                            const goalId = card ? card.getAttribute('data-goal-id') : null;
                            if (goalId) {
                                sessionStorage.setItem('ndisGoals.openGoalId', String(goalId));
                                sessionStorage.setItem('ndisGoals.scrollY', String(window.scrollY || 0));
                            }
                        }

                        // hard reload so Cake flash shows, restoreOpenCard() will do the rest
                        window.location.assign(window.location.href);
                        return;
                    }

                    // not on NDIS goals page → let the existing participant modal flow run
                    // (parent code will swap "Add shift notes" → "View shift note")
                    return;
                }

                // fallback: we didn’t get usable JSON, so do old behavior
                if (res.ok || res.redirected) {
                    closeModal();
                    if (res.url) window.location.assign(res.url);
                    else window.location.reload();
                    return;
                }

                showSummary(<?= json_encode(__('Could not save the shift note. Please, try again.')) ?>);
            } catch (err) {
                console.error('[shift-note] submit error:', err);
                showSummary(<?= json_encode(__('Network error. Please try again.')) ?>);
            } finally {
                submitBtn?.removeAttribute('disabled');
                submitting = false;
            }
        });
    })();
</script>
