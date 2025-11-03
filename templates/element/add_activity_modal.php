<?php
/**
 * File: templates/element/add_activity_modal.php
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var array<int,string> $goals
 * @var array<int,string> $participants
 * @var array<int,string> $supportWorkers
 * @var \App\Model\Entity\NdisGoal|null $contextGoal
 * @var \App\Model\Entity\Account|null $contextParticipant
 * @var array|string|null $backUrl
 * @var array<int,int[]> $swParticipantsMap
 * @var array<int,int[]> $participantGoalsMap
 * @var string|null $maxDate
 */

$identity = $this->request->getAttribute('identity');
$role     = strtolower((string)($identity?->get('role') ?? ''));
$isSW     = $role === 'supportworker';
$isAdmin  = $role === 'admin';

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input {{class}}" type="{{type}}" name="{{name}}" id="{{id}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea {{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input {{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
    'hidden'              => '<input type="hidden" name="{{name}}" id="{{id}}" value="{{value}}"{{attrs}}/>',
    'hiddenBlock'         => '<input type="hidden" name="{{name}}" id="{{id}}" value="{{value}}"{{attrs}}/>',
]);

// expose these so JS can enable/disable correctly
$this->Form->unlockField('goal_id');

// Context locks
$lockedPid = $contextGoal
    ? (int)$contextGoal->participant_id
    : ($contextParticipant ? (int)$contextParticipant->id : 0);
$lockedPname = $contextGoal
    ? trim(($contextGoal->participant->first_name ?? '').' '.($contextGoal->participant->last_name ?? ''))
    : ($contextParticipant ? trim(($contextParticipant->first_name ?? '').' '.($contextParticipant->last_name ?? '')) : '');
$supportWorkerLocked = ($isSW && !empty($activity->account_id));

// Build action URL with ?modal=1 and pass context (+ redirect)
$actionUrl = [
    'controller' => 'Activities',
    'action'     => 'add',
    '?' => array_filter([
        'modal'          => 1,
        'goal_id'        => $contextGoal?->id,
        'participant_id' => $contextParticipant?->id,
        'back'           => $backUrl,
        'redirect'       => $backUrl,
    ], fn($v) => $v !== null && $v !== ''),
];
?>
<div id="activityAddModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="width: 980px !important; max-width: 96vw;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Add Activity') ?></h2>
            <button type="button" class="modal-close ico-btn" data-close-modal="activityAddModal" aria-label="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
            </button>
        </header>

        <div class="modal-body">
            <div id="activityAddTopMsg"
                 class="rf-error-summary"
                 style="display:none;color:#b91c1c;font-weight:600;background:transparent;border:0;padding:0;margin:0 0 12px;">
            </div>

            <?= $this->Form->create($activity, [
                'url'        => $actionUrl,
                'class'      => 'rf-form',
                'id'         => 'activityAddForm',
                'novalidate' => true,
            ]) ?>
            <?= $this->Form->hidden('_csrfToken', ['value' => $this->request->getAttribute('csrfToken')]) ?>

            <div class="rf-row rf-gap">
                <!-- Support Worker -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('account_id', __('Support Worker*')) ?>
                    <?php if ($supportWorkerLocked): ?>
                        <?= $this->Form->hidden('account_id', ['value' => (int)$activity->account_id]) ?>
                        <div class="rf-locked">
                            <strong><?= h(trim(($identity?->get('first_name') ?? '').' '.($identity?->get('last_name') ?? ''))) ?></strong>
                            <span class="muted"><?= __('(You)') ?></span>
                        </div>
                    <?php else: ?>
                        <div class="rf-select-wrapper">
                            <?= $this->Form->control('account_id', [
                                'type'     => 'select',
                                'label'    => false,
                                'options'  => $supportWorkers ?? [],
                                'empty'    => empty($supportWorkers) ? __('No available support workers') : __('Select support worker'),
                                'class'    => 'rf-input',
                                'required' => true,
                                'id'       => 'accountSelect',
                            ]) ?>
                            <span class="rf-select-icon" aria-hidden="true">▾</span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Participant -->
                <div class="rf-col rf-col-6">
                    <?php if ($lockedPid): ?>
                        <?= $this->Form->hidden('participant_id', ['value' => $lockedPid, 'id' => 'participantSelect']) ?>
                        <label class="rf-label"><?= __('Participant*') ?></label>
                        <div class="rf-locked"><strong><?= h($lockedPname) ?></strong></div>
                    <?php else: ?>
                        <?= $this->Form->label('participant_id', __('Participant*')) ?>
                        <div class="rf-select-wrapper">
                            <?= $this->Form->control('participant_id', [
                                'type'     => 'select',
                                'label'    => false,
                                'options'  => $participants ?? [],
                                'empty'    => __('Select participant'),
                                'class'    => 'rf-input',
                                'required' => true,
                                'id'       => 'participantSelect',
                            ]) ?>
                            <span class="rf-select-icon" aria-hidden="true">▾</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <!-- Goal -->
                <div class="rf-col rf-col-6">
                    <?php if ($contextGoal): ?>
                        <?= $this->Form->hidden('goal_id', ['value' => (int)$contextGoal->id, 'id' => 'goalSelect']) ?>
                        <label class="rf-label"><?= __('Goal*') ?></label>
                        <div class="rf-locked"><strong><?= h($contextGoal->title) ?></strong></div>
                    <?php else: ?>
                        <?= $this->Form->label('goal_id', __('Goal*')) ?>
                        <div class="rf-select-wrapper">
                            <?= $this->Form->control('goal_id', [
                                'type'     => 'select',
                                'label'    => false,
                                'options'  => $goals ?? [],
                                'empty'    => __('Select goal'),
                                'class'    => 'rf-input',
                                'required' => true,
                                'id'       => 'goalSelect',
                                'disabled' => !$lockedPid && empty($activity->participant_id),
                            ]) ?>
                            <span class="rf-select-icon" aria-hidden="true">▾</span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Title -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('title', __('Title*')) ?>
                    <?= $this->Form->control('title', [
                        'type'        => 'text',
                        'label'       => false,
                        'placeholder' => __('e.g., Swimming session with support worker'),
                        'class'       => 'rf-input',
                        'maxlength'   => 60,
                        'required'    => true,
                        'pattern'     => '^[^<>]*$',
                        'title'       => __('Angle brackets are not allowed.'),
                        'spellcheck'  => 'true',
                    ]) ?>
                    <small class="char-hint" data-for="title"></small>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <!-- Status (LOCKED to scheduled) -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->hidden('status', ['value' => 'scheduled', 'id' => 'statusHidden']) ?>
                    <label class="rf-label"><?= __('Status*') ?></label>
                    <div class="rf-locked" id="statusLockedView">
                        <strong><?= __('Scheduled') ?></strong>
                        <span class="muted" style="margin-left:6px;"><?= __('(Locked)') ?></span>
                    </div>
                </div>

                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('is_milestone', __('Is Milestone?')) ?>
                    <div class="rf-select-wrapper">
                        <?= $this->Form->control('is_milestone', [
                            'type'    => 'select',
                            'label'   => false,
                            'options' => [0 => __('No'), 1 => __('Yes')],
                            'empty'   => false,
                            'value'   => $activity->is_milestone ?? 0,
                            'class'   => 'rf-input',
                        ]) ?>
                        <span class="rf-select-icon" aria-hidden="true">▾</span>
                    </div>
                </div>
            </div>

            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('description', __('Description*')) ?>
                    <?= $this->Form->control('description', [
                        'type'      => 'textarea',
                        'label'     => false,
                        'rows'      => 4,
                        'maxlength' => 400,
                        'class'     => 'rf-textarea',
                        'required'  => true,
                    ]) ?>
                    <small class="char-hint" data-for="description"></small>
                </div>
            </div>

            <section class="rf-schedule-grid" style="display:grid;grid-template-columns:minmax(220px,1fr) minmax(160px,.8fr) minmax(160px,.8fr);gap:16px 20px;align-items:end;margin-top:12px;">
                <div>
                    <?= $this->Form->label('activity_date', __('Activity date*')) ?>
                    <?= $this->Form->control('activity_date', [
                        'type'     => 'date',
                        'label'    => false,
                        'required' => true,
                        'class'    => 'rf-input',
                        'min'      => (new \Cake\I18n\FrozenDate('today', new \DateTimeZone('Australia/Melbourne')))->format('Y-m-d'),
                        'max'      => $maxDate ?? '9999-12-31',
                    ]) ?>
                </div>
                <div>
                    <?= $this->Form->label('start_time', __('Start Time*')) ?>
                    <?= $this->Form->control('start_time', [
                        'type'      => 'time',
                        'label'     => false,
                        'class'     => 'time-input',
                        'step'      => 60,
                        'inputmode' => 'numeric',
                        'required'  => true,
                    ]) ?>
                </div>
                <div>
                    <?= $this->Form->label('finish_time', __('Finish Time*')) ?>
                    <?= $this->Form->control('finish_time', [
                        'type'      => 'time',
                        'label'     => false,
                        'class'     => 'time-input',
                        'step'      => 60,
                        'inputmode' => 'numeric',
                        'required'  => true,
                    ]) ?>
                </div>

                <div class="loc" style="grid-column:1 / -1 !important;">
                    <?= $this->Form->label('location', __('Location')) ?>
                    <?= $this->Form->control('location', [
                        'type'        => 'text',
                        'label'       => false,
                        'placeholder' => __('e.g., Community Pool, Home visit'),
                        'maxlength'   => 60,
                        'pattern'     => '^[^<>]*$',
                        'title'       => __('Angle brackets are not allowed.'),
                        'spellcheck'  => 'true',
                        'id'          => 'activity_location_input',
                        'templates'   => [
                            'inputContainer' => '<div class="rf-field rf-field--wide" style="max-width:none!important;width:100%!important;display:block!important;border:0;">{{content}}</div>'
                        ],
                        'style'       => 'width:100%;',
                    ]) ?>
                    <small class="char-hint" data-for="location"></small>
                </div>
            </section>

            <div class="rf-actions">
                <button type="button" class="btn rf-btn" data-close-modal="activityAddModal"><?= __('Cancel') ?></button>
                <button type="submit" class="btn rf-btn primary"><?= __('Create Activity') ?></button>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<script>
    (function(){
        const root = document.getElementById('activityAddModal');
        if (!root) return;

        const form   = root.querySelector('#activityAddForm');
        const topMsg = root.querySelector('#activityAddTopMsg');

        /* ===== NEW: hard-lock status to scheduled (double safety) ===== */
        function forceScheduled(){
            const hid = form.querySelector('#statusHidden');
            if (hid) hid.value = 'scheduled';
        }
        forceScheduled();

        /* ========== UI helpers ========== */
        function showSummary(msg, kind = 'error'){
            if (!topMsg) return;
            topMsg.className = 'rf-error-summary' + (kind === 'error' ? '' : ' toast--success');
            topMsg.style.display = 'block';
            topMsg.textContent = String(msg || '');
        }
        function hideSummary(){ if (topMsg){ topMsg.style.display = 'none'; topMsg.textContent = ''; } }
        function clearFieldError(el){
            const wrap = el?.closest?.('.rf-field') || el?.parentElement || null;
            wrap?.classList.remove('error');
            wrap?.querySelectorAll('.rf-error.__js').forEach(n => n.remove());
        }
        function addFieldError(inputEl, message){
            if (!inputEl) return;
            const wrap = inputEl.closest?.('.rf-field') || inputEl.parentElement || inputEl;
            wrap.classList.add('error');
            const div = document.createElement('div');
            div.className = 'rf-error __js';
            div.textContent = message || 'Please fix this field.';
            wrap.appendChild(div);
        }
        function flattenErrorMessages(msgs){
            if (msgs == null) return [];
            if (Array.isArray(msgs)) return msgs.flatMap(flattenErrorMessages);
            if (typeof msgs === 'object') return Object.values(msgs).flatMap(flattenErrorMessages);
            return [String(msgs)];
        }
        function applyServerErrors(errs){
            if (!errs) return;
            Object.entries(errs).forEach(([field, msgs]) => {
                const input = form.querySelector(`[name="${field}"]`) || form.querySelector(`#${field}`);
                const lines = flattenErrorMessages(msgs);
                addFieldError(input, lines.length ? lines.join(' ') : 'Please fix this field.');
            });
        }

        /* ========== Validation rules ========== */
        const V = {
            required(name, el, label){ const val = (el.value ?? '').trim(); if(!val) return `${label} is required.`; },
            noAngle(name, el, label){ const v = el.value || ''; if (/[<>]/.test(v)) return `${label} cannot contain “<” or “>”.`; },
            lengthMax(name, el, label, max){ const v = el.value || ''; if (v.length > max) return `${label} must be ${max} characters or fewer.`; },
            isYmd(v){ return /^\d{4}-\d{2}-\d{2}$/.test(v); },
            cmpYmd(a,b){ if(!this.isYmd(a)||!this.isYmd(b)) return 0; return a<b?-1:a>b?1:0; },
            toMinutesHHMM(v){
                if (!v) return null;
                const m = String(v).match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
                if (!m) return null;
                const h = +m[1], mi = +m[2];
                if (h<0||h>23||mi<0||mi>59) return null;
                return h*60+mi;
            }
        };
        const LABEL = new Map([
            ['account_id','Support Worker'],['participant_id','Participant'],['goal_id','Goal'],
            ['title','Title'],['status','Status'],['is_milestone','Is Milestone'],['description','Description'],
            ['activity_date','Activity date'],['start_time','Start Time'],['finish_time','Finish Time'],['location','Location'],
        ]);

        function validateField(el){
            if (!el || !el.name) return null;
            if (el.disabled) { clearFieldError(el); return null; }
            const name = el.name, label = LABEL.get(name) || name;
            switch (name){
                case 'account_id':
                case 'participant_id':
                case 'goal_id':
                case 'status': { // status 是隐藏字段，但保留必填校验，值我们已强制为 scheduled
                    const r = V.required(name, el, label); if (r) return r;
                    break;
                }
                case 'title': {
                    const r1 = V.required(name, el, label); if (r1) return r1;
                    const r2 = V.noAngle(name, el, label);  if (r2) return r2;
                    const r3 = V.lengthMax(name, el, label, 60); if (r3) return r3;
                    break;
                }
                case 'description': {
                    const r1 = V.required(name, el, label); if (r1) return r1;
                    const r3 = V.lengthMax(name, el, label, 400); if (r3) return r3;
                    break;
                }
                case 'location': {
                    const r2 = V.noAngle(name, el, label);  if (r2) return r2;
                    const r3 = V.lengthMax(name, el, label, 60); if (r3) return r3;
                    break;
                }
                case 'activity_date': {
                    const r1 = V.required(name, el, label); if (r1) return r1;
                    const v = (el.value || '').trim();
                    const minAttr = el.getAttribute('min') || '';
                    const maxAttr = el.getAttribute('max') || '';
                    if (v && !V.isYmd(v)) return `${label} must be a valid date.`;
                    if (V.isYmd(v) && V.isYmd(minAttr) && V.cmpYmd(v, minAttr) < 0) return `${label} must be today or later.`;
                    if (V.isYmd(v) && V.isYmd(maxAttr) && V.cmpYmd(v, maxAttr) > 0) return `${label} is too far in the future.`;
                    break;
                }
            }
            return null;
        }

        function repaint(el){
            if (!el) return;
            if (el.name === 'start_time' || el.name === 'finish_time') return;
            if (el.disabled) { clearFieldError(el); return; }
            clearFieldError(el);
            const msg = validateField(el);
            if (msg) addFieldError(el, msg);
        }

        /* ========== Time pair ("touched") validation ========== */
        const touched = { start_time: false, finish_time: false };
        function getStartErrorMsg(s){ return (s.value || '').trim() ? null : 'Start Time is required.'; }
        function getFinishErrorMsg(s, f){
            const fv = (f.value || '').trim();
            if (!fv) return 'Finish time is required.';
            const sm = V.toMinutesHHMM(s.value), fm = V.toMinutesHHMM(f.value);
            if (sm!=null && fm!=null && fm <= sm) return 'Finish time must be after start time.';
            return null;
        }
        function validateTimes(trigger){
            const s = form.querySelector('[name="start_time"]');
            const f = form.querySelector('[name="finish_time"]');
            if (!s || !f) return;
            if (trigger === 'submit') {
                clearFieldError(s); clearFieldError(f);
                const sMsg = getStartErrorMsg(s);
                const fMsg = getFinishErrorMsg(s, f);
                if (sMsg) addFieldError(s, sMsg);
                if (fMsg) addFieldError(f, fMsg);
                return;
            }
            if (trigger === 'start') {
                clearFieldError(s);
                const sMsg = getStartErrorMsg(s);
                if (sMsg) addFieldError(s, sMsg);
                if (touched.finish_time) {
                    clearFieldError(f);
                    const fMsg = getFinishErrorMsg(s, f);
                    if (fMsg) addFieldError(f, fMsg);
                }
                return;
            }
            if (trigger === 'finish') {
                clearFieldError(f);
                const fMsg = getFinishErrorMsg(s, f);
                if (fMsg) addFieldError(f, fMsg);
                if (touched.start_time) {
                    clearFieldError(s);
                    const sMsg = getStartErrorMsg(s);
                    if (sMsg) addFieldError(s, sMsg);
                }
            }
        }

        /* ========== Normalize time inputs (strip seconds) ========== */
        root.querySelectorAll('input[type="time"]').forEach((el)=>{
            el.setAttribute('step','60');
            const trim = ()=>{ if (/^\d{2}:\d{2}:\d{2}/.test(el.value)) el.value = el.value.slice(0,5); };
            trim(); el.addEventListener('change', trim); el.addEventListener('input', trim);
        });

    })();
</script>

<style>
    #activityAddModal .rf-error.__js{ display:block; margin-top:4px; color:#b91c1c; }
    #activityAddModal .rf-schedule-grid{
        display:grid!important; grid-template-columns:minmax(220px,1fr) minmax(160px,.8fr) minmax(160px,.8fr);
        gap:16px 20px; align-items:end; margin-top:12px;
    }
    #activityAddModal .rf-schedule-grid .loc{ grid-column:1 / -1; }
    #activityAddModal input[type="time"].time-input{
        width:100%; min-height:42px; padding:8px 12px; border:1px solid #e5e7eb; border-radius:10px; background:#fff; font-size:1rem; line-height:1.25;
    }
    #activityAddModal input[type="time"].time-input:hover{ border-color:#d1d5db; }
    #activityAddModal input[type="time"].time-input:focus{ outline:none; border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.15); }
    #activityAddModal .rf-actions .rf-btn[disabled]{ opacity:.5; cursor:not-allowed; pointer-events:none; }
    .rf-locked{ display:inline-flex; align-items:center; gap:6px; padding:10px 12px; background:#F6F2EA; border:1px solid #E6E0D6; border-radius:10px; min-height:42px; }
    @media (max-width:900px){ #activityAddModal .rf-schedule-grid{ grid-template-columns:1fr 1fr; } }
    @media (max-width:640px){ #activityAddModal .rf-schedule-grid{ grid-template-columns:1fr; } }
</style>

