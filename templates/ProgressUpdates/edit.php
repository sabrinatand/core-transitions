<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */

use Cake\I18n\FrozenTime;

$backParam     = (string)($this->getRequest()->getQuery('back') ?? '');
$backArray     = ['controller'=>'Activities','action'=>'index'];
$backResolved  = $backParam !== '' ? $backParam : ($this->request->referer(true) ?: $this->Url->build($backArray));

$selfUrl = $this->Url->build(['action'=>'edit', $progressUpdate->id, '?' => array_filter(['back'=>$backParam])]);

$activity   = $progressUpdate->activity ?? null;

/** Format "H:i" from TIME/string; falls back gracefully */
$fmtTime = function($t): string {
    if ($t instanceof \DateTimeInterface) {
        return (new FrozenTime($t))->i18nFormat('HH:mm');
    }
    $raw = trim((string)$t);
    if ($raw === '') return '—';
    try {
        return (new FrozenTime('1970-01-01 ' . $raw))->i18nFormat('HH:mm');
    } catch (\Throwable) {
        return $raw;
    }
};

$activityCode  = $activity ? ('ACT-' . $activity->id) : '—';
$activityName  = $activity?->title ?? '—';
$activityLabel = $activity ? sprintf('%s: %s', $activityCode, $activityName) : '—';

/** Prefer activity participant/support worker; fall back to PU associations */
$participantName = trim(
    ($activity?->participant?->first_name ?? $progressUpdate->participant?->first_name ?? '') . ' ' .
    ($activity?->participant?->last_name  ?? $progressUpdate->participant?->last_name  ?? '')
) ?: '—';

$supportWorkerName = trim(
    ($activity?->support_worker?->first_name ?? $progressUpdate->account?->first_name ?? '') . ' ' .
    ($activity?->support_worker?->last_name  ?? $progressUpdate->account?->last_name  ?? '')
) ?: '—';

/** Start/Finish: prefer PU stored times, else activity times */
$startTimeText  = $progressUpdate->start_time  ? $fmtTime($progressUpdate->start_time)  : $fmtTime($activity?->start_time);
$finishTimeText = $progressUpdate->finish_time ? $fmtTime($progressUpdate->finish_time) : $fmtTime($activity?->finish_time);
?>
<div class="row">
    <div class="column column-80">
        <div class="progressUpdates form content" data-edit="1">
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
                <legend><?= __('Edit Shift Note') ?></legend>

                <!-- Readonly context (corrected values) -->
                <div class="rf-field">
                    <label class="rf-label"><?= __('Activity') ?></label>
                    <div><?= h($activityLabel) ?></div>
                </div>
                <div class="rf-field">
                    <label class="rf-label"><?= __('Participant') ?></label>
                    <div><?= h($participantName) ?></div>
                </div>
                <div class="rf-field">
                    <label class="rf-label"><?= __('Support Worker') ?></label>
                    <div><?= h($supportWorkerName) ?></div>
                </div>
                <div class="rf-field">
                    <label class="rf-label"><?= __('Start Time') ?></label>
                    <div><?= h($startTimeText) ?></div>
                </div>
                <div class="rf-field">
                    <label class="rf-label"><?= __('Finish Time') ?></label>
                    <div><?= h($finishTimeText) ?></div>
                </div>

                <!-- Editable fields (same rules/UX as add.php) -->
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
                <?= $this->Form->button(__('Save Changes'), ['class' => 'btn rf-btn primary', 'id' => 'pu_submit', 'disabled' => true]) ?>
                <a href="<?= h($backResolved) ?>" class="button btn rf-btn" data-replace-back="1"><?= __('Back') ?></a>
            </div>

            <style>
                .progressUpdates.form.content .rf-field { margin: 0 !important; padding: 0 !important; }
                .progressUpdates.form.content .rf-input,
                .progressUpdates.form.content .rf-textarea { margin: 0 !important; width: 100% !important; }
                .progressUpdates.form.content label.rf-label {
                    display: block; font-weight: 600; margin: 0 0 6px !important; padding: 0 !important;
                }
                .progressUpdates.form.content .rf-field .char-hint {
                    display: block; color: #6b7280; margin: 6px 0 0 0 !important; line-height: 1.25 !important;
                }
                .progressUpdates.form.content .rf-field .char-hint + label.rf-label,
                .progressUpdates.form.content .rf-field + label.rf-label { margin-top: 26px !important; }
                .progressUpdates.form.content .rf-error {
                    color: #b91c1c !important; font-size: 0.9em !important; margin-top: 6px !important; margin-bottom: 0 !important; display: block;
                }
                .progressUpdates.form.content input.rf-input.is-invalid,
                .progressUpdates.form.content select.rf-input.is-invalid,
                .progressUpdates.form.content textarea.rf-textarea.is-invalid {
                    border-color: #ef4444 !important; box-shadow: 0 0 0 3px rgba(239, 68, 68, .12) !important; outline: none !important;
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

            <!-- Live validation + only enable submit when changed -->
            <script>
                (function(){
                    const root = document.querySelector('.progressUpdates.form.content');
                    const $  = (s, r=document)=>r.querySelector(s);

                    const T_onlySpaces   = <?= json_encode(__('This field cannot be only spaces.')) ?>;
                    const T_noHtml       = <?= json_encode(__('HTML is not allowed.')) ?>;
                    const T_invalidChars = <?= json_encode(__('This field contains invalid characters.')) ?>;
                    const T_angle        = <?= json_encode(__('Angle brackets are not allowed.')) ?>;
                    const T_required     = <?= json_encode(__('This field is required.')) ?>;
                    const T_minChars     = <?= json_encode(__('Please enter at least {0} characters.')) ?>;
                    const T_minWords     = <?= json_encode(__('Please include at least {0} words.')) ?>;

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

                    const names = ['title','support_provided','overall_wellbeing','progress_toward_goals','concerns','action_taken','next_steps'];

                    const initial = {};
                    names.forEach(n=>{
                        const el = document.querySelector(`[name="${n}"]`);
                        if (el) initial[n] = el.value;
                    });

                    function isChanged(){
                        return names.some(n=>{
                            const el = document.querySelector(`[name="${n}"]`);
                            return !!el && el.value !== initial[n];
                        });
                    }

                    function validateAll(){
                        let ok = true;
                        names.forEach(n => {
                            const el = document.querySelector(`[name="${n}"]`);
                            if (!el) return;
                            const { valid, message } = checkText(el);
                            setError(n, message, shouldShow(n));
                            ok = valid && ok;
                        });

                        const submit = document.getElementById('pu_submit');
                        const changed = isChanged();
                        if (submit) submit.disabled = !(ok && changed);
                        return ok && changed;
                    }

                    function markTouched(name){ if (name) touched.add(name); }

                    names.forEach(n => {
                        const el = document.querySelector(`[name="${n}"]`);
                        if (!el) return;
                        el.addEventListener('focus', () => { markTouched(n); validateAll(); });
                        ['input','change','blur','paste'].forEach(ev=> el.addEventListener(ev, () => { validateAll(); }));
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

<script>
    // Match add.php behavior for Back navigation
    document.addEventListener('click', function(e){
        const a = e.target.closest('a[data-replace-back="1"]');
        if (!a) return;
        e.preventDefault();
        const href = a.getAttribute('href') || '/';
        location.replace(href);
    });
</script>
