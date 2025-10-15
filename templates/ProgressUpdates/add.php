<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 * @var \Cake\Collection\CollectionInterface|string[]|array $participants
 * @var \Cake\Collection\CollectionInterface|string[]|array $accounts
 * @var \Cake\Collection\CollectionInterface|string[]|array $activities
 * @var \App\Model\Entity\Activity|null $activity
 * @var bool $locked
 */

use Cake\I18n\FrozenTime;

$identity = $this->Identity->get();
$role = strtolower((string)($identity?->get('role') ?? ''));

/**
 * Build a clean H:i:s time string from various inputs (including "7:08 am").
 */
$toHms = function ($val): ?string {
    if ($val instanceof \DateTimeInterface) {
        return (new FrozenTime($val))->format('H:i:s');
    }
    $raw = trim((string)$val);
    if ($raw === '') return null;

    // If already looks like H:i(:s)
    if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $raw)) {
        try { return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s'); } catch (\Throwable) { return null; }
    }
    // "7:08 am" / "5:08 pm"
    if (preg_match('/^\d{1,2}:\d{2}\s*[ap]m$/i', $raw)) {
        try { return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s'); } catch (\Throwable) { return null; }
    }
    // Bare hour, assume :00
    if (preg_match('/^\d{1,2}$/', $raw)) {
        try { return (new FrozenTime(sprintf('1970-01-01 %02d:00:00', (int)$raw)))->format('H:i:s'); } catch (\Throwable) { return null; }
    }
    // Last attempt
    try { return (new FrozenTime('1970-01-01 ' . $raw))->format('H:i:s'); } catch (\Throwable) { return null; }
};

$startHidden = null;
$finishHidden = null;

if ($locked && $activity) {
    $startHidden  = $toHms($activity->start_time);
    $finishHidden = $toHms($activity->finish_time);
}
?>

<div class="row">
    <div class="column column-80">
        <div class="progressUpdates form content" data-locked="<?= $locked ? '1' : '0' ?>">

            <?= $this->Form->create($progressUpdate, ['novalidate' => true]) ?>

            <?php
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

            <fieldset>
                <legend><?= __('Add Shift Note') ?></legend>

                <?php if ($locked && $activity): ?>
                    <p><strong><?= __('Activity:') ?></strong> <?= h($activity->title ?: 'ACT-' . $activity->id) ?></p>
                    <p><strong><?= __('Participant:') ?></strong> <?= h(($activity->participant?->first_name ?? '') . ' ' . ($activity->participant?->last_name ?? '')) ?></p>
                    <p><strong><?= __('Support Worker:') ?></strong> <?= h(($activity->support_worker?->first_name ?? '') . ' ' . ($activity->support_worker?->last_name ?? '')) ?></p>
                    <p><strong><?= __('Start Time:') ?></strong> <?= h((string)$activity->start_time) ?></p>
                    <p><strong><?= __('Finish Time:') ?></strong> <?= h((string)$activity->finish_time) ?></p>

                    <?= $this->Form->hidden('activity_id', ['value' => $activity->id]) ?>
                    <?= $this->Form->hidden('participant_id', ['value' => $activity->participant_id]) ?>
                    <?= $this->Form->hidden('account_id', ['value' => $activity->account_id]) ?>

                    <!-- Hidden plain times (H:i:s) to match DB schema -->
                    <?= $this->Form->hidden('start_time', ['value' => $startHidden ?? '']) ?>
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
                            <?= h(($identity->get('first_name') ?? '') . ' ' . ($identity->get('last_name') ?? '')) ?>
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

                    <!-- Times (TIME only: use type=time so Cake renders hour/minute selects) -->
                    <?= $this->Form->label('start_time', __('Start Time'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('start_time', [
                    'type'     => 'time',
                    'label'    => false,
                    'empty'    => true,
                    'required' => true,
                    // ensure we stick to 24h H:i:s server-side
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

                <!-- Title (required, min 5 chars) -->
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

                <!-- Support provided -->
                <?= $this->Form->label('support_provided', __('Support provided'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('support_provided', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'class'       => 'rf-textarea',
                    'maxlength'   => 400,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                    'required'    => true,
                    'data-min'    => 15,
                    'data-words'  => 3,
                ]) ?>
                <small class="char-hint" data-for="support_provided"></small>
                <small class="rf-error" data-error-for="support_provided" style="display:none;"></small>

                <!-- Overall wellbeing -->
                <?= $this->Form->label('overall_wellbeing', __('Overall wellbeing'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('overall_wellbeing', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'class'       => 'rf-textarea',
                    'maxlength'   => 400,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                    'required'    => true,
                    'data-min'    => 15,
                    'data-words'  => 3,
                ]) ?>
                <small class="char-hint" data-for="overall_wellbeing"></small>
                <small class="rf-error" data-error-for="overall_wellbeing" style="display:none;"></small>

                <!-- Progress toward goals -->
                <?= $this->Form->label('progress_toward_goals', __('Progress toward goals'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('progress_toward_goals', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'class'       => 'rf-textarea',
                    'maxlength'   => 400,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                    'required'    => true,
                    'data-min'    => 15,
                    'data-words'  => 3,
                ]) ?>
                <small class="char-hint" data-for="progress_toward_goals"></small>
                <small class="rf-error" data-error-for="progress_toward_goals" style="display:none;"></small>

                <!-- Concerns -->
                <?= $this->Form->label('concerns', __('Concerns'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('concerns', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'class'       => 'rf-textarea',
                    'maxlength'   => 400,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                    'required'    => true,
                    'data-min'    => 15,
                    'data-words'  => 3,
                ]) ?>
                <small class="char-hint" data-for="concerns"></small>
                <small class="rf-error" data-error-for="concerns" style="display:none;"></small>

                <!-- Action taken -->
                <?= $this->Form->label('action_taken', __('Action taken'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('action_taken', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'class'       => 'rf-textarea',
                    'maxlength'   => 400,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                    'required'    => true,
                    'data-min'    => 15,
                    'data-words'  => 3,
                ]) ?>
                <small class="char-hint" data-for="action_taken"></small>
                <small class="rf-error" data-error-for="action_taken" style="display:none;"></small>

                <!-- Next steps -->
                <?= $this->Form->label('next_steps', __('Next steps'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('next_steps', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'class'       => 'rf-textarea',
                    'maxlength'   => 400,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                    'required'    => true,
                    'data-min'    => 15,
                    'data-words'  => 3,
                ]) ?>
                <small class="char-hint" data-for="next_steps"></small>
                <small class="rf-error" data-error-for="next_steps" style="display:none;"></small>
            </fieldset>

            <div class="form-actions" style="display:flex;gap:8px;align-items:center;">
                <?= $this->Form->button(__('Submit'), ['class' => 'btn rf-btn primary', 'id' => 'pu_submit']) ?>
                <?= $this->Html->link(
                    __('Back'),
                    $this->request->referer(true) ?: ['action' => 'index'],
                    ['class' => 'button btn rf-btn']
                ) ?>
            </div>

            <style>
                .progressUpdates.form.content {}

                .progressUpdates.form.content .rf-field { margin: 0 !important; padding: 0 !important; }
                .progressUpdates.form.content .rf-input,
                .progressUpdates.form.content .rf-textarea { margin: 0 !important; width: 100% !important; }
                .progressUpdates.form.content label.rf-label {
                    display: block;
                    font-weight: 600;
                    margin: 0 0 6px !important;
                    padding: 0 !important;
                }

                .progressUpdates.form.content .rf-field .char-hint {
                    display: block;
                    color: #6b7280;
                    margin: 6px 0 0 0 !important;
                    line-height: 1.25 !important;
                }
                .progressUpdates.form.content .rf-field .char-hint + label.rf-label,
                .progressUpdates.form.content .rf-field + label.rf-label {
                    margin-top: 26px !important;
                }

                .progressUpdates.form.content .rf-error {
                    color: #b91c1c !important;
                    font-size: 0.9em !important;
                    margin-top: 6px !important;
                    margin-bottom: 0 !important;
                    display: block;
                }

                .progressUpdates.form.content input.rf-input.is-invalid,
                .progressUpdates.form.content select.rf-input.is-invalid,
                .progressUpdates.form.content textarea.rf-textarea.is-invalid {
                    border-color: #ef4444 !important;
                    box-shadow: 0 0 0 3px rgba(239, 68, 68, .12) !important;
                    outline: none !important;
                }
            </style>

            <!-- Character counters -->
            <script>
                (function(){
                    function updateCharHint(el){
                        const name = el.getAttribute('name');
                        const max  = parseInt(el.getAttribute('maxlength') || '0', 10);
                        const hint = document.querySelector(`.char-hint[data-for="${name}"]`);
                        if (!hint || !max) return;
                        if (el.value.length > max) el.value = el.value.slice(0, max);
                        const remaining = max - el.value.length;
                        hint.textContent = `${remaining} <?= __('characters remaining') ?>`;
                    }
                    document.querySelectorAll('input[maxlength], textarea[maxlength]').forEach(el=>{
                        ['input','paste','change'].forEach(evt => el.addEventListener(evt, () => updateCharHint(el)));
                        updateCharHint(el);
                    });
                })();
            </script>

            <!-- Live validation with "touched" gating" (supports time-only selects) -->
            <script>
                (function(){
                    const root = document.querySelector('.progressUpdates.form.content');
                    const isLocked = root?.dataset.locked === '1';

                    const $  = (s, r=document)=>r.querySelector(s);
                    const $$ = (s, r=document)=>Array.from(r.querySelectorAll(s));

                    const T_onlySpaces   = <?= json_encode(__('This field cannot be only spaces.')) ?>;
                    const T_noHtml       = <?= json_encode(__('HTML is not allowed.')) ?>;
                    const T_invalidChars = <?= json_encode(__('This field contains invalid characters.')) ?>;
                    const T_angle        = <?= json_encode(__('Angle brackets are not allowed.')) ?>;
                    const T_required     = <?= json_encode(__('This field is required.')) ?>;
                    const T_minChars     = <?= json_encode(__('Please enter at least {0} characters.')) ?>;
                    const T_minWords     = <?= json_encode(__('Please include at least {0} words.')) ?>;
                    const T_timeOrder    = <?= json_encode(__('Finish time must be later than or equal to start time.')) ?>;

                    const touched = new Set();
                    let submitting = false;

                    function hasTags(v){ return /<[^>]+>/u.test(v); }
                    function hasAngles(v){ return /[<>]/u.test(v); }
                    function hasControl(v){ return /[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u.test(v); }
                    function wordCount(v){ return (v.match(/[\p{L}\p{N}]+/gu)||[]).length; }

                    function shouldShow(name){ return submitting || touched.has(name); }

                    function setError(name, message, show){
                        const el  = document.querySelector(`[name="${name}"]`);
                        const msg = document.querySelector(`.rf-error[data-error-for="${name}"]`);
                        if (el) el.setCustomValidity?.(message || '');
                        const paint = !!show && !!message;
                        if (el) el.classList.toggle('is-invalid', paint);
                        if (msg) { msg.textContent = paint ? message : ''; msg.style.display = paint ? 'block' : 'none'; }
                    }

                    function timeParts(prefix){
                        // try to discover parts from DOM
                        const parts = [];
                        ['hour','minute','second','meridian'].forEach(p=>{
                            const sel = document.querySelector(`select[name="${prefix}[${p}]"]`);
                            if (sel) parts.push(p);
                        });
                        return parts;
                    }

                    function setGroupError(prefix, message, show){
                        const parts = timeParts(prefix);
                        let foundAny = false;
                        parts.forEach(p=>{
                            $$(`select[name="${prefix}[${p}]"]`).forEach(sel=>{
                                foundAny = true;
                                sel.setCustomValidity?.(message || '');
                                sel.classList.toggle('is-invalid', !!show && !!message);
                            });
                        });
                        setError(prefix, message, show && foundAny);
                        return foundAny;
                    }

                    function readCakeTime(prefix){
                        const get = p => (document.querySelector(`select[name="${prefix}[${p}]"]`)?.value || '');
                        const parts = timeParts(prefix);
                        if (!parts.length) return null;

                        let h = get('hour'), m = get('minute') || '0', s = get('second') || '0';
                        const mer = (get('meridian') || '').toLowerCase();

                        if (!h || !m) return null;
                        let hour = parseInt(h, 10);
                        if (Number.isNaN(hour)) return null;

                        // If meridian present, convert to 24h
                        if (mer === 'pm' && hour < 12) hour += 12;
                        if (mer === 'am' && hour === 12) hour = 0;

                        const minute = parseInt(m, 10);
                        const second = parseInt(s, 10) || 0;
                        if ([hour, minute].some(Number.isNaN)) return null;

                        // Compare using today’s date
                        const d = new Date();
                        d.setHours(hour, minute, second, 0);
                        return d;
                    }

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

                    const textNames = [
                        'title',
                        'support_provided',
                        'overall_wellbeing',
                        'progress_toward_goals',
                        'concerns',
                        'action_taken',
                        'next_steps'
                    ];

                    function validateTextFieldByName(name){
                        const el = document.querySelector(`[name="${name}"]`);
                        if (!el) return true;
                        const { valid, message } = checkText(el);
                        setError(name, message, shouldShow(name));
                        return valid;
                    }

                    function validateTimes(){
                        const hasStart = setGroupError('start_time', '', false);
                        const hasFinish= setGroupError('finish_time','', false);
                        const showStart  = submitting || touched.has('start_time');
                        const showFinish = submitting || touched.has('finish_time');

                        if (!hasStart && !hasFinish) return true;

                        let ok = true;
                        const s = readCakeTime('start_time');
                        const f = readCakeTime('finish_time');

                        if (!s) { setGroupError('start_time', T_required, showStart); ok = false; }
                        if (!f) { setGroupError('finish_time', T_required, showFinish); ok = false; }

                        const te = document.getElementById('timeError');

                        if (s && f && f < s) {
                            setGroupError('finish_time', T_timeOrder, showFinish);
                            if (te) { te.textContent = showFinish ? T_timeOrder : ''; te.style.display = showFinish ? 'block' : 'none'; }
                            ok = false;
                        } else {
                            if (te) { te.textContent = ''; te.style.display = 'none'; }
                        }
                        return ok;
                    }

                    function validateRequiredSelect(name){
                        const el = document.querySelector(`[name="${name}"]`);
                        if (!el) return true;
                        const valid = !!el.value;
                        setError(name, valid ? '' : T_required, shouldShow(name));
                        return valid;
                    }

                    function validateAll(){
                        let ok = true;
                        textNames.forEach(n => { ok = validateTextFieldByName(n) && ok; });
                        ok = validateTimes() && ok;
                        ['participant_id','account_id'].forEach(n => { ok = validateRequiredSelect(n) && ok; });

                        const submit = document.getElementById('pu_submit');
                        if (submit) submit.disabled = !ok;
                        return ok;
                    }

                    function markTouched(name){ if (name) touched.add(name); }

                    textNames.forEach(n => {
                        const el = document.querySelector(`[name="${n}"]`);
                        if (!el) return;
                        el.addEventListener('focus', () => { markTouched(n); validateAll(); });
                        ['input','change','blur','paste'].forEach(ev=>{
                            el.addEventListener(ev, () => { validateAll(); });
                        });
                    });

                    ['start_time','finish_time'].forEach(prefix=>{
                        ['hour','minute','second','meridian'].forEach(part=>{
                            $$(`select[name="${prefix}[${part}]"]`).forEach(sel=>{
                                sel.addEventListener('focus', () => { markTouched(prefix); validateAll(); });
                                ['change','input','blur'].forEach(ev=>{
                                    sel.addEventListener(ev, () => { validateAll(); });
                                });
                            });
                        });
                    });

                    ['participant_id','account_id','activity_id'].forEach(n=>{
                        const el = document.querySelector(`[name="${n}"]`);
                        if (!el) return;
                        el.addEventListener('focus', () => { markTouched(n); validateAll(); });
                        el.addEventListener('change', () => { validateAll(); });
                    });

                    const form = root?.querySelector('form');
                    form?.addEventListener('submit', e => {
                        submitting = true;
                        if (!validateAll()) { e.preventDefault(); e.stopPropagation(); }
                    });

                    validateAll();
                })();
            </script>

            <?= $this->Form->end() ?>

        </div>
    </div>
</div>
