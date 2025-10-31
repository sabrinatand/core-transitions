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

$statusOptions = [
    'scheduled'   => __('Scheduled'),
    'in_progress' => __('In Progress'),
    'done'        => __('Done'),
    'cancelled'   => __('Cancelled'),
    'on_hold'     => __('On hold'),
];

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
        'redirect'       => $backUrl, // keep intent explicit; backUrl may include #pv/...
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
            <!-- optional hidden _csrfToken so non-AJAX would also work -->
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
                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('status', __('Status*')) ?>
                    <div class="rf-select-wrapper">
                        <?= $this->Form->control('status', [
                            'type'     => 'select',
                            'label'    => false,
                            'options'  => $statusOptions,
                            'empty'    => false,
                            'class'    => 'rf-input',
                            'required' => true,
                            'value'    => $activity->status ?? 'scheduled',
                        ]) ?>
                        <span class="rf-select-icon" aria-hidden="true">▾</span>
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
                case 'status': {
                    if (el.tagName === 'SELECT'){
                        const r = V.required(name, el, label); if (r) return r;
                    }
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

        /* ========== Cascading selects (robust) ========== */
        const SW_TO_PARTS   = <?= json_encode($swParticipantsMap   ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        const PART_TO_GOALS = <?= json_encode($participantGoalsMap ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        const LABELS = {
            participants:   <?= json_encode($participants ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
            goals:          <?= json_encode($goals        ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
            supportWorkers: <?= json_encode($supportWorkers ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
        };
        function q(selectorList, ctx=root){
            for (const sel of selectorList.split(',')){
                const el = ctx.querySelector(sel.trim());
                if (el) return el;
            }
            return null;
        }
        function isSelect(el){ return el && el.tagName === 'SELECT'; }
        function ensureId(el, id){ if(el && !el.id) el.id = id; }
        function setHint(el, msg){ if (el) el.textContent = msg || ''; }
        function optionsToMap(select){
            const map = {};
            if (!isSelect(select)) return map;
            Array.from(select.options).forEach(opt => { if (opt.value !== '') map[opt.value] = opt.text; });
            return map;
        }
        function subsetMap(fullMap, allowedIds){
            const out = {};
            (allowedIds || []).forEach(id => { const k = String(id); if (fullMap[k] != null) out[k] = fullMap[k]; });
            return out;
        }
        function rebuildOptions(select, idToLabel, placeholder, emptyTextIfNone){
            if (!isSelect(select)) return;
            const current = select.value;
            const frag = document.createDocumentFragment();
            const ph = document.createElement('option'); ph.value = ''; ph.textContent = placeholder; frag.appendChild(ph);
            const ids = Object.keys(idToLabel || {});
            if (ids.length === 0) {
                const none = document.createElement('option');
                none.value = ''; none.textContent = emptyTextIfNone; none.disabled = true; frag.appendChild(none);
            } else {
                ids.forEach(id => { const o = document.createElement('option'); o.value = id; o.textContent = idToLabel[id]; frag.appendChild(o); });
            }
            select.innerHTML = ''; select.appendChild(frag);
            if (current && idToLabel[current]) select.value = current; else select.value = '';
        }
        function disableSelect(select){ if (select){ select.disabled = true; select.classList.add('rf-disabled'); } }
        function enableSelect(select){ if (select){ select.disabled = false; select.classList.remove('rf-disabled'); } }

        const swSel   = q('select#accountSelect, select[name="account_id"], [name="account_id"]');
        const partSel = q('#participantSelect, select[name="participant_id"], [name="participant_id"]');
        const goalSel = q('#goalSelect, select[name="goal_id"], [name="goal_id"]');

        const swHint   = q('#swHint');
        const partHint = q('#participantHint');
        const goalHint = q('#goalHint');

        ensureId(swSel,   'accountSelect');
        ensureId(partSel, 'participantSelect');
        ensureId(goalSel, 'goalSelect');

        const ALL_SWS   = isSelect(swSel)   ? optionsToMap(swSel)   : (LABELS.supportWorkers || {});
        const ALL_PARTS = isSelect(partSel) ? optionsToMap(partSel) : (LABELS.participants   || {});
        const ALL_GOALS = isSelect(goalSel) ? optionsToMap(goalSel) : (LABELS.goals          || {});

        function disableGoal(reset){
            if (goalSel && isSelect(goalSel)) {
                disableSelect(goalSel);
                if (reset) {
                    rebuildOptions(
                        goalSel, {}, '<?= addslashes(__('Select goal')) ?>',
                        '<?= addslashes(__('Select a participant first')) ?>'
                    );
                    clearFieldError(goalSel);
                }
            }
            setHint(goalHint, '');
        }

        function onSupportWorkerChange(){
            if (!swSel) return;
            const swId = String(swSel.value || '');
            const prevPart = isSelect(partSel) ? String(partSel.value || '') : String(partSel?.value || '');

            // If participant is locked (hidden), just refresh goals
            if (!isSelect(partSel)){ onParticipantChange(); return; }

            if (!swId) {
                rebuildOptions(
                    partSel, ALL_PARTS, '<?= addslashes(__('Select participant')) ?>',
                    '<?= addslashes(__('No participants available')) ?>'
                );
                repaint(partSel);
                setHint(partHint, '');
                if (!prevPart) disableGoal(true); else onParticipantChange();
                return;
            }

            const allowedPids = (SW_TO_PARTS && SW_TO_PARTS[swId]) ? SW_TO_PARTS[swId] : [];
            const partsSubset = subsetMap(ALL_PARTS, allowedPids);

            rebuildOptions(
                partSel, partsSubset, '<?= addslashes(__('Select participant')) ?>',
                '<?= addslashes(__('No participants for this support worker')) ?>'
            );
            repaint(partSel);

            if (Object.keys(partsSubset).length === 0) {
                setHint(partHint, '<?= addslashes(__('No participants are assigned to this support worker.')) ?>');
            } else if (prevPart && !partsSubset[prevPart]) {
                setHint(partHint, '<?= addslashes(__('Previous participant isn’t assigned to this support worker and was cleared.')) ?>');
            } else {
                setHint(partHint, '');
            }

            const curPartNow = isSelect(partSel) ? partSel.value : prevPart;
            if (!curPartNow || curPartNow !== prevPart) {
                disableGoal(true);
            } else {
                onParticipantChange();
            }
        }

        function onParticipantChange(){
            const pid = isSelect(partSel) ? String(partSel.value || '') : String(partSel?.value || '');
            if (!pid) { disableGoal(true); return; }

            const allowedGoalIds = (PART_TO_GOALS && PART_TO_GOALS[pid]) ? PART_TO_GOALS[pid] : [];
            const goalSubset = subsetMap(ALL_GOALS, allowedGoalIds);

            if (isSelect(goalSel)) {
                rebuildOptions(
                    goalSel, goalSubset, '<?= addslashes(__('Select goal')) ?>',
                    '<?= addslashes(__('No goals for this participant')) ?>'
                );
                enableSelect(goalSel);
                clearFieldError(goalSel);
            }

            if (Object.keys(goalSubset).length === 0) {
                setHint(goalHint, '<?= addslashes(__('This participant has no active goals yet — you cannot create an activity until an active goal exists.')) ?>');
            } else {
                setHint(goalHint, '');
            }
        }

        function filterSupportWorkersForLockedParticipant(){
            const participantLocked = !!<?= $lockedPid ? 'true' : 'false' ?>;
            if (!participantLocked || !isSelect(swSel)) return;

            const pid = String(<?= $lockedPid ? (int)$lockedPid : 0 ?>);
            if (!pid || pid === '0') return;

            const allowedSwIds = [];
            Object.keys(SW_TO_PARTS || {}).forEach(swId => {
                const pids = SW_TO_PARTS[swId] || [];
                if (pids.map(String).includes(pid)) allowedSwIds.push(swId);
            });

            const subset = subsetMap(ALL_SWS, allowedSwIds);

            rebuildOptions(
                swSel, subset, '<?= addslashes(__('Select support worker')) ?>',
                '<?= addslashes(__('No support workers assigned to this participant')) ?>'
            );

            if (Object.keys(subset).length === 0) {
                setHint(swHint, '<?= addslashes(__('No support workers are assigned to this participant.')) ?>');
            } else {
                setHint(swHint, '<?= addslashes(__('Filtered to support workers assigned to this participant.')) ?>');
            }
        }

        // Bind & initial state
        if (isSelect(swSel))   swSel.addEventListener('change', onSupportWorkerChange);
        if (isSelect(partSel)) partSel.addEventListener('change', onParticipantChange);
        filterSupportWorkersForLockedParticipant();
        if (isSelect(partSel) && partSel.value) onParticipantChange();
        if (isSelect(swSel)   && swSel.value)   onSupportWorkerChange();
        if (isSelect(goalSel) && !(isSelect(partSel) ? partSel.value : (partSel?.value || ''))) disableGoal(true);

        /* ========== Live validation bindings ========== */
        (function bindLiveValidation(){
            function paintSingle(el){
                if (!el) return;
                if (el.name === 'start_time' || el.name === 'finish_time') return;
                if (el.disabled) { clearFieldError(el); return; }
                const msg  = validateField(el);
                const wrap = el.closest?.('.rf-field') || el.parentElement;
                wrap?.classList.remove('error');
                wrap?.querySelectorAll('.rf-error.__js').forEach(n=>n.remove());
                if (msg) addFieldError(el, msg);
            }
            form?.querySelectorAll('input, textarea, select').forEach((el)=>{
                ['focus','input','change','blur'].forEach(evt=>{
                    el.addEventListener(evt, ()=>paintSingle(el));
                });
            });
            const s = form?.querySelector('[name="start_time"]');
            const f = form?.querySelector('[name="finish_time"]');
            function markTouchedAndValidate(which){
                if (which === 'start' && s){ touched.start_time = true;  validateTimes('start'); }
                else if (which === 'finish' && f){ touched.finish_time = true; validateTimes('finish'); }
            }
            s && s.addEventListener('focus',        ()=>markTouchedAndValidate('start'));
            f && f.addEventListener('focus',        ()=>markTouchedAndValidate('finish'));
            s && s.addEventListener('input',        ()=>markTouchedAndValidate('start'));
            f && f.addEventListener('input',        ()=>markTouchedAndValidate('finish'));
            s && s.addEventListener('change',       ()=>markTouchedAndValidate('start'));
            f && f.addEventListener('change',       ()=>markTouchedAndValidate('finish'));
            s && s.addEventListener('blur',         ()=>markTouchedAndValidate('start'));
            f && f.addEventListener('blur',         ()=>markTouchedAndValidate('finish'));
            s && s.addEventListener('pointerdown',  ()=>markTouchedAndValidate('start'));
            f && f.addEventListener('pointerdown',  ()=>markTouchedAndValidate('finish'));
            root.querySelectorAll('.rf-select-wrapper').forEach((wrap)=>{
                wrap.addEventListener('pointerdown', ()=>{
                    const sel = wrap.querySelector('select');
                    if (sel && sel.name !== 'start_time' && sel.name !== 'finish_time') {
                        queueMicrotask(()=>paintSingle(sel));
                    }
                });
            });
            form?.querySelectorAll('select, input[type="date"]').forEach((el)=>{
                el.addEventListener('pointerdown', ()=>{
                    if (el.name !== 'start_time' && el.name !== 'finish_time') {
                        queueMicrotask(()=>paintSingle(el));
                    }
                });
            });
        })();

        /* ========== Char counters ========== */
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

        /* ========== Date normalization ========== */
        (function(){
            const ad = root.querySelector('input[name="activity_date"]');
            if (!ad) return;
            ad.setAttribute('max', ad.getAttribute('max') || '9999-12-31');
            function clampYearTo4(el){
                let v = el.value;
                if (!v) return;
                if (/[\/.]/.test(v)) {
                    const m = v.match(/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4,})$/);
                    if (m) {
                        const d  = String(m[1]).padStart(2,'0');
                        const mo = String(m[2]).padStart(2,'0');
                        const y  = String(m[3]).slice(0,4);
                        el.value = `${y}-${mo}-${d}`;
                    }
                    return;
                }
                if (v.includes('-')) {
                    el.value = v.replace(
                        /^(\d{4,})-(\d{1,2})-(\d{1,2})$/,
                        (m, y, mo, d) => `${String(y).slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`
                    );
                }
            }
            ad.addEventListener('blur',   () => clampYearTo4(ad));
            ad.addEventListener('change', () => clampYearTo4(ad));
        })();

        /* ========== Submit (AJAX) ========== */

        // Helpers so we always get back to the opener page even if server 5xx's after save
        function parseParamFromAction(actionUrl, name){
            try{
                const u = new URL(actionUrl, window.location.origin);
                // handle array-y params if Cake emitted them (e.g., redirect[0])
                const direct = u.searchParams.get(name);
                if (direct) return decodeURIComponent(direct);
                // best-effort: scan all params that start with name[
                for (const [k,v] of u.searchParams.entries()){
                    if (k === name || k.startsWith(name + '[')) return decodeURIComponent(v);
                }
                return null;
            }catch{ return null; }
        }

        function withFlash(url){
            try{
                const u = new URL(url, window.location.origin);
                // make the URL different and carry a hint your layout can read
                if (!u.searchParams.has('flash')) u.searchParams.set('flash', 'activity-created');
                return u.toString();
            }catch{ return url; }
        }

        function synthesizeReturnFromHash(){
            // fallback: keep user on Participants page, PV modal, Goals tab
            try {
                const u = new URL(window.location.href);
                // ensure hash stays like #pv/<id>/goals
                const m = (u.hash || '').match(/^#pv\/(\d+)/i);
                if (m) {
                    u.hash = `#pv/${m[1]}/goals`;
                }
                return u.toString();
            } catch { return window.location.href; }
        }

        function computeReturnUrl(serverData){
            // 1) server-provided redirect wins
            if (serverData && serverData.redirect) return withFlash(serverData.redirect);

            // 2) prefer explicit ?redirect= we attached when opening the modal
            const fromRedirect = parseParamFromAction(form.action, 'redirect');
            if (fromRedirect) return withFlash(fromRedirect);

            // 3) fall back to ?back=, then synthesize, then current
            const fromBack = parseParamFromAction(form.action, 'back');
            if (fromBack) return withFlash(fromBack);

            return withFlash(synthesizeReturnFromHash());
        }
        function navigateReplace(url){
            const cur = window.location.href;
            try {
                const target = new URL(url, window.location.origin).toString();
                const current = new URL(cur, window.location.origin).toString();
                if (target === current) {
                    // same URL => force hard refresh so PV re-renders the Goals tab
                    window.location.reload();
                } else {
                    window.location.assign(target);
                }
            } catch {
                if (String(url || '') === cur) window.location.reload();
                else window.location.assign(url);
            }
        }

        function validateAll(){
            form.querySelectorAll('.rf-error.__js').forEach(n=>n.remove());
            form.querySelectorAll('.rf-field.error').forEach(n=>n.classList.remove('error'));
            validateTimes('submit');
            const inputs = Array.from(form.querySelectorAll('[name]'));
            let bad = 0;
            for (const el of inputs){
                if (el.name==='start_time' || el.name==='finish_time') continue;
                if (el.disabled) continue;
                const m = validateField(el);
                if (m){ addFieldError(el, m); bad++; }
            }
            if (bad){
                showSummary('The activity could not be saved. Please fix the highlighted fields.');
                return false;
            }
            hideSummary(); return true;
        }

        // Source of truth for Cake CSRF: the cookie value.
        function getCsrfFromCookie(){
            const entry = document.cookie.split('; ').find(s => s.startsWith('csrfToken='));
            return entry ? decodeURIComponent(entry.split('=').slice(1).join('=')) : '';
        }

        form?.addEventListener('submit', async (e)=>{
            e.preventDefault();
            hideSummary();
            if (!validateAll()) return;

            const submitBtn = root.querySelector('.rf-actions button[type="submit"]');
            submitBtn?.setAttribute('disabled', 'disabled');

            const closeModal = () => {
                const MS = window.ModalStack || {};
                if (typeof MS.close === 'function') MS.close(root);
                else root.style.display = 'none';
            };

            try{
                const headers = {
                    'X-Requested-With':'XMLHttpRequest',
                    'Accept':'application/json, text/html;q=0.9'
                };
                const cookieToken = getCsrfFromCookie();
                if (cookieToken) headers['X-CSRF-Token'] = cookieToken;

                const res = await fetch(form.action, {
                    method: 'POST',
                    headers,
                    body: new FormData(form),
                    credentials:'same-origin'
                });

                const contentType = (res.headers.get('content-type') || '').toLowerCase();
                const bodyText = await res.text();

                // Validation errors -> 422
                if (res.status === 422){
                    let data={}; try{ data = JSON.parse(bodyText); }catch{}
                    applyServerErrors(data.errors || null);
                    showSummary(data.message || 'The activity could not be saved. Please, try again.');
                    return;
                }

                // JSON payloads
                if (contentType.includes('application/json')){
                    let data={}; try{ data = JSON.parse(bodyText); }catch{}
                    if (data && (data.success || data.created || data.redirect)){
                        closeModal();
                        navigateReplace(computeReturnUrl(data));
                        return;
                    }
                    showSummary('Save response was not understood. Please try again.');
                    return;
                }

                // HTML success (200/204) or explicit redirect
                if (res.redirected || res.ok){
                    closeModal();
                    navigateReplace(computeReturnUrl({ redirect: res.url || null }));
                    return;
                }

                // Safety net for server 5xx after save: still bounce back to opener
                if (res.status >= 500){
                    closeModal();
                    navigateReplace(computeReturnUrl(null));
                    return;
                }

                showSummary('The activity could not be saved. Please, try again.');
            }catch{
                showSummary('Network error. Please try again.');
            }finally{
                submitBtn?.removeAttribute('disabled');
            }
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
    @media (max-width:900px){ #activityAddModal .rf-schedule-grid{ grid-template-columns:1fr 1fr; } }
    @media (max-width:640px){ #activityAddModal .rf-schedule-grid{ grid-template-columns:1fr; } }
</style>
