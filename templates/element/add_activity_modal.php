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
$role     = strtolower((string)($identity ? $identity->get('role') : ''));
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
    ? trim(($contextGoal->participant->first_name ?? '') . ' ' . ($contextGoal->participant->last_name ?? ''))
    : ($contextParticipant ? trim(($contextParticipant->first_name ?? '') . ' ' . ($contextParticipant->last_name ?? '')) : '');
$supportWorkerLocked = ($isSW && !empty($activity->account_id));

// Build action URL with ?modal=1 and pass context
$actionUrl = [
    'controller' => 'Activities',
    'action'     => 'add',
    '?' => array_filter([
        'modal'          => 1,
        'goal_id'        => $contextGoal ? $contextGoal->id : null,
        'participant_id' => $contextParticipant ? $contextParticipant->id : null,
        'back'           => $backUrl,
    ], function ($v) { return $v !== null && $v !== ''; }),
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

            <div class="rf-row rf-gap">
                <!-- Support Worker -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('account_id', __('Support Worker*')) ?>
                    <?php if ($supportWorkerLocked): ?>
                        <?= $this->Form->hidden('account_id', ['value' => (int)$activity->account_id]) ?>
                        <div class="rf-locked">
                            <strong><?= h(trim(($identity?->get('first_name') ?? '') . ' ' . ($identity?->get('last_name') ?? ''))) ?></strong>
                            <span class="muted"><?= __('Locked to your account') ?></span>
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
                    <!-- force status to scheduled on create -->
                    <?= $this->Form->hidden('status', ['value' => 'scheduled', 'id' => 'status']) ?>
                    <?= $this->Form->label('status', __('Status*')) ?>
                    <div class="rf-locked">
                        <strong><?= __('Scheduled') ?></strong>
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
        var root = document.getElementById('activityAddModal');
        if (!root) return;

        var form   = root.querySelector('#activityAddForm');
        var topMsg = root.querySelector('#activityAddTopMsg');

        // ----- generic helpers (no optional chaining) -----
        function closestEl(el, selector) {
            while (el && el.nodeType === 1) {
                if (el.matches(selector)) return el;
                el = el.parentElement;
            }
            return null;
        }
        function removeAll(nodes) {
            if (!nodes) return;
            for (var i = nodes.length - 1; i >= 0; i--) {
                var n = nodes[i];
                if (n && n.parentNode) n.parentNode.removeChild(n);
            }
        }

        function showSummary(msg, kind) {
            if (!topMsg) return;
            topMsg.className = 'rf-error-summary' + (kind === 'error' ? '' : ' toast--success');
            topMsg.style.display = 'block';
            topMsg.textContent = String(msg || '');
        }
        function hideSummary() {
            if (topMsg) {
                topMsg.style.display = 'none';
                topMsg.textContent = '';
            }
        }
        function clearFieldError(el) {
            if (!el) return;
            var wrap = closestEl(el, '.rf-field');
            if (!wrap) wrap = el.parentElement;
            if (!wrap) return;
            wrap.classList.remove('error');
            var jsErrs = wrap.querySelectorAll('.rf-error.__js');
            removeAll(jsErrs);
        }
        function addFieldError(el, message) {
            if (!el) return;
            var wrap = closestEl(el, '.rf-field');
            if (!wrap) wrap = el.parentElement || el;
            wrap.classList.add('error');
            var div = document.createElement('div');
            div.className = 'rf-error __js';
            div.textContent = message || 'Please fix this field.';
            wrap.appendChild(div);
        }
        function flattenErrorMessages(msgs) {
            var out = [];
            if (msgs == null) return out;
            if (Object.prototype.toString.call(msgs) === '[object Array]') {
                for (var i = 0; i < msgs.length; i++) {
                    out = out.concat(flattenErrorMessages(msgs[i]));
                }
                return out;
            }
            if (typeof msgs === 'object') {
                for (var k in msgs) {
                    if (!Object.prototype.hasOwnProperty.call(msgs, k)) continue;
                    out = out.concat(flattenErrorMessages(msgs[k]));
                }
                return out;
            }
            out.push(String(msgs));
            return out;
        }
        function applyServerErrors(errs) {
            if (!errs) return;
            for (var field in errs) {
                if (!Object.prototype.hasOwnProperty.call(errs, field)) continue;
                var input = form.querySelector('[name="' + field + '"]') || form.querySelector('#' + field);
                var lines = flattenErrorMessages(errs[field]);
                addFieldError(input, lines.length ? lines.join(' ') : 'Please fix this field.');
            }
        }

        // ---------- validation ----------
        var V = {
            required: function(name, el, label){ var val = (el.value || '').trim(); if (!val) return label + ' is required.'; },
            noAngle: function(name, el, label){ var v = el.value || ''; if (/[<>]/.test(v)) return label + ' cannot contain “<” or “>”.'; },
            lengthMax: function(name, el, label, max){ var v = el.value || ''; if (v.length > max) return label + ' must be ' + max + ' characters or fewer.'; },
            isYmd: function(v){ return /^\d{4}-\d{2}-\d{2}$/.test(v); },
            cmpYmd: function(a,b){ if (!this.isYmd(a) || !this.isYmd(b)) return 0; return a < b ? -1 : (a > b ? 1 : 0); },
            toMinutesHHMM: function(v){
                if (!v) return null;
                var m = String(v).match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
                if (!m) return null;
                var h = +m[1], mi = +m[2];
                if (h < 0 || h > 23 || mi < 0 || mi > 59) return null;
                return h*60 + mi;
            }
        };
        var LABEL = {
            'account_id':'Support Worker',
            'participant_id':'Participant',
            'goal_id':'Goal',
            'title':'Title',
            'status':'Status',
            'is_milestone':'Is Milestone',
            'description':'Description',
            'activity_date':'Activity date',
            'start_time':'Start Time',
            'finish_time':'Finish Time',
            'location':'Location'
        };

        function validateField(el){
            if (!el || !el.name) return null;
            if (el.disabled) { clearFieldError(el); return null; }
            var name = el.name;
            var label = LABEL[name] || name;

            if (name === 'account_id' || name === 'participant_id' || name === 'goal_id' || name === 'status') {
                if (el.tagName === 'SELECT') {
                    var r = V.required(name, el, label); if (r) return r;
                }
            } else if (name === 'title') {
                var r1 = V.required(name, el, label); if (r1) return r1;
                var r2 = V.noAngle(name, el, label); if (r2) return r2;
                var r3 = V.lengthMax(name, el, label, 60); if (r3) return r3;
            } else if (name === 'description') {
                var r4 = V.required(name, el, label); if (r4) return r4;
                var r5 = V.lengthMax(name, el, label, 400); if (r5) return r5;
            } else if (name === 'location') {
                var r6 = V.noAngle(name, el, label); if (r6) return r6;
                var r7 = V.lengthMax(name, el, label, 60); if (r7) return r7;
            } else if (name === 'activity_date') {
                var r8 = V.required(name, el, label); if (r8) return r8;
                var v = (el.value || '').trim();
                var minAttr = el.getAttribute('min') || '';
                var maxAttr = el.getAttribute('max') || '';
                if (v && !V.isYmd(v)) return label + ' must be a valid date.';
                if (V.isYmd(v) && V.isYmd(minAttr) && V.cmpYmd(v, minAttr) < 0) return label + ' must be today or later.';
                if (V.isYmd(v) && V.isYmd(maxAttr) && V.cmpYmd(v, maxAttr) > 0) return label + ' is too far in the future.';
            }
            return null;
        }

        // ------ time pair ------
        var touched = { start_time:false, finish_time:false };
        function getStartErrorMsg(s){ return (s.value || '').trim() ? null : 'Start Time is required.'; }
        function getFinishErrorMsg(s, f){
            var fv = (f.value || '').trim();
            if (!fv) return 'Finish time is required.';
            var sm = V.toMinutesHHMM(s.value), fm = V.toMinutesHHMM(f.value);
            if (sm != null && fm != null && fm <= sm) return 'Finish time must be after start time.';
            return null;
        }
        function validateTimes(trigger){
            var s = form.querySelector('[name="start_time"]');
            var f = form.querySelector('[name="finish_time"]');
            if (!s || !f) return;
            if (trigger === 'submit') {
                clearFieldError(s); clearFieldError(f);
                var sMsg = getStartErrorMsg(s);
                var fMsg = getFinishErrorMsg(s, f);
                if (sMsg) addFieldError(s, sMsg);
                if (fMsg) addFieldError(f, fMsg);
                return;
            }
            if (trigger === 'start') {
                clearFieldError(s);
                var sMsg2 = getStartErrorMsg(s);
                if (sMsg2) addFieldError(s, sMsg2);
                if (touched.finish_time) {
                    clearFieldError(f);
                    var fMsg2 = getFinishErrorMsg(s, f);
                    if (fMsg2) addFieldError(f, fMsg2);
                }
                return;
            }
            if (trigger === 'finish') {
                clearFieldError(f);
                var fMsg3 = getFinishErrorMsg(s, f);
                if (fMsg3) addFieldError(f, fMsg3);
                if (touched.start_time) {
                    clearFieldError(s);
                    var sMsg3 = getStartErrorMsg(s);
                    if (sMsg3) addFieldError(s, sMsg3);
                }
            }
        }

        // strip seconds
        var timeInputs = root.querySelectorAll('input[type="time"]');
        for (var t = 0; t < timeInputs.length; t++) {
            (function(el){
                el.setAttribute('step','60');
                function trim(){
                    if (/^\d{2}:\d{2}:\d{2}/.test(el.value)) el.value = el.value.slice(0,5);
                }
                trim();
                el.addEventListener('change', trim);
                el.addEventListener('input', trim);
            })(timeInputs[t]);
        }

        // ---------- cascading selects ----------
        var SW_TO_PARTS   = <?= json_encode($swParticipantsMap   ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        var PART_TO_GOALS = <?= json_encode($participantGoalsMap ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        var LABELS = {
            participants:   <?= json_encode($participants ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
            goals:          <?= json_encode($goals        ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
            supportWorkers: <?= json_encode($supportWorkers ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
        };

        function isSelect(el){ return el && el.tagName === 'SELECT'; }
        function ensureId(el, id){ if (el && !el.id) el.id = id; }

        var swSel   = root.querySelector('#accountSelect')    || root.querySelector('select[name="account_id"]')    || root.querySelector('[name="account_id"]');
        var partSel = root.querySelector('#participantSelect')|| root.querySelector('select[name="participant_id"]')|| root.querySelector('[name="participant_id"]');
        var goalSel = root.querySelector('#goalSelect')       || root.querySelector('select[name="goal_id"]')       || root.querySelector('[name="goal_id"]');

        ensureId(swSel,   'accountSelect');
        ensureId(partSel, 'participantSelect');
        ensureId(goalSel, 'goalSelect');

        function optionsToMap(select){
            var map = {};
            if (!isSelect(select)) return map;
            var opts = select.options;
            for (var i = 0; i < opts.length; i++) {
                var opt = opts[i];
                if (opt.value !== '') map[opt.value] = opt.text;
            }
            return map;
        }
        function subsetMap(fullMap, allowedIds){
            var out = {};
            if (!allowedIds) return out;
            for (var i = 0; i < allowedIds.length; i++) {
                var k = String(allowedIds[i]);
                if (fullMap[k] != null) out[k] = fullMap[k];
            }
            return out;
        }
        function rebuildOptions(select, idToLabel, placeholder, emptyTextIfNone){
            if (!isSelect(select)) return;
            var current = select.value;
            var frag = document.createDocumentFragment();
            var ph = document.createElement('option');
            ph.value = '';
            ph.textContent = placeholder;
            frag.appendChild(ph);

            var keys = [];
            for (var k in idToLabel) {
                if (Object.prototype.hasOwnProperty.call(idToLabel, k)) keys.push(k);
            }

            if (keys.length === 0) {
                var none = document.createElement('option');
                none.value = '';
                none.textContent = emptyTextIfNone;
                none.disabled = true;
                frag.appendChild(none);
            } else {
                for (var i = 0; i < keys.length; i++) {
                    var key = keys[i];
                    var o = document.createElement('option');
                    o.value = key;
                    o.textContent = idToLabel[key];
                    frag.appendChild(o);
                }
            }

            select.innerHTML = '';
            select.appendChild(frag);
            if (current && idToLabel[current]) select.value = current; else select.value = '';
        }
        function disableSelect(select){
            if (!select) return;
            select.disabled = true;
            select.classList.add('rf-disabled');
        }
        function enableSelect(select){
            if (!select) return;
            select.disabled = false;
            select.classList.remove('rf-disabled');
        }

        var ALL_SWS   = isSelect(swSel)   ? optionsToMap(swSel)   : (LABELS.supportWorkers || {});
        var ALL_PARTS = isSelect(partSel) ? optionsToMap(partSel) : (LABELS.participants   || {});
        var ALL_GOALS = isSelect(goalSel) ? optionsToMap(goalSel) : (LABELS.goals          || {});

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
        }

        function onParticipantChange(){
            var pid = isSelect(partSel) ? String(partSel.value || '') : String(partSel ? partSel.value || '' : '');
            if (!pid) { disableGoal(true); return; }
            var allowedGoalIds = (PART_TO_GOALS && PART_TO_GOALS[pid]) ? PART_TO_GOALS[pid] : [];
            var goalSubset = subsetMap(ALL_GOALS, allowedGoalIds);

            if (isSelect(goalSel)) {
                rebuildOptions(
                    goalSel,
                    goalSubset,
                    '<?= addslashes(__('Select goal')) ?>',
                    '<?= addslashes(__('No goals for this participant')) ?>'
                );
                enableSelect(goalSel);
                clearFieldError(goalSel);
            }
        }

        function onSupportWorkerChange(){
            if (!swSel) return;
            var swId = String(swSel.value || '');
            var prevPart = isSelect(partSel) ? String(partSel.value || '') : (partSel ? String(partSel.value || '') : '');

            // participant locked -> just refresh goals
            if (!isSelect(partSel)) { onParticipantChange(); return; }

            if (!swId) {
                rebuildOptions(
                    partSel, ALL_PARTS, '<?= addslashes(__('Select participant')) ?>',
                    '<?= addslashes(__('No participants available')) ?>'
                );
                if (!prevPart) disableGoal(true); else onParticipantChange();
                return;
            }

            var allowedPids = (SW_TO_PARTS && SW_TO_PARTS[swId]) ? SW_TO_PARTS[swId] : [];
            var partsSubset = subsetMap(ALL_PARTS, allowedPids);

            rebuildOptions(
                partSel, partsSubset, '<?= addslashes(__('Select participant')) ?>',
                '<?= addslashes(__('No participants for this support worker')) ?>'
            );

            var curPartNow = isSelect(partSel) ? partSel.value : prevPart;
            if (!curPartNow || curPartNow !== prevPart) {
                disableGoal(true);
            } else {
                onParticipantChange();
            }
        }

        function filterSupportWorkersForLockedParticipant(){
            var participantLocked = <?= $lockedPid ? 'true' : 'false' ?>;
            if (!participantLocked || !isSelect(swSel)) return;

            var pid = String(<?= $lockedPid ? (int)$lockedPid : 0 ?>);
            if (!pid || pid === '0') return;

            var allowedSwIds = [];
            for (var swId in SW_TO_PARTS) {
                if (!Object.prototype.hasOwnProperty.call(SW_TO_PARTS, swId)) continue;
                var pids = SW_TO_PARTS[swId] || [];
                for (var i = 0; i < pids.length; i++) {
                    if (String(pids[i]) === pid) {
                        allowedSwIds.push(swId);
                        break;
                    }
                }
            }

            var subset = subsetMap(ALL_SWS, allowedSwIds);
            rebuildOptions(
                swSel, subset, '<?= addslashes(__('Select support worker')) ?>',
                '<?= addslashes(__('No support workers assigned to this participant')) ?>'
            );
        }

        if (isSelect(swSel))   swSel.addEventListener('change', onSupportWorkerChange);
        if (isSelect(partSel)) partSel.addEventListener('change', onParticipantChange);

        filterSupportWorkersForLockedParticipant();
        if (isSelect(partSel) && partSel.value) onParticipantChange();
        if (isSelect(swSel)   && swSel.value)   onSupportWorkerChange();
        if (isSelect(goalSel) && !(isSelect(partSel) ? partSel.value : (partSel ? partSel.value : ''))) disableGoal(true);

        // ---------- char counters ----------
        function updateCharHint(el){
            var max = parseInt(el.getAttribute('maxlength') || '0', 10);
            if (!max) return;
            var name = el.getAttribute('name');
            var hint = root.querySelector('.char-hint[data-for="' + name + '"]');
            if (!hint) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            hint.textContent = (max - el.value.length) + ' <?= h(__('characters remaining')) ?>';
        }
        var charEls = root.querySelectorAll('input[maxlength], textarea[maxlength]');
        for (var ce = 0; ce < charEls.length; ce++) {
            (function(el){
                el.addEventListener('input',  function(){ updateCharHint(el); });
                el.addEventListener('paste',  function(){ updateCharHint(el); });
                el.addEventListener('change', function(){ updateCharHint(el); });
                updateCharHint(el);
            })(charEls[ce]);
        }

        // ---------- date normalization ----------
        (function(){
            var ad = root.querySelector('input[name="activity_date"]');
            if (!ad) return;
            if (!ad.getAttribute('max')) ad.setAttribute('max','9999-12-31');

            function clampYearTo4(el){
                var v = el.value;
                if (!v) return;
                if (v.indexOf('-') !== -1) {
                    el.value = v.replace(
                        /^(\d{4,})-(\d{1,2})-(\d{1,2})$/,
                        function(_, y, mo, d){
                            return String(y).slice(0,4) + '-' + String(mo).padStart(2,'0') + '-' + String(d).padStart(2,'0');
                        }
                    );
                }
            }
            ad.addEventListener('blur',   function(){ clampYearTo4(ad); });
            ad.addEventListener('change', function(){ clampYearTo4(ad); });
        })();

        // ---------- live repaint ----------
        (function bindLiveValidation(){
            if (!form) return;
            var els = form.querySelectorAll('input, textarea, select');
            function paintSingle(el){
                if (!el) return;
                if (el.name === 'start_time' || el.name === 'finish_time') return;
                if (el.disabled) { clearFieldError(el); return; }
                clearFieldError(el);
                var msg = validateField(el);
                if (msg) addFieldError(el, msg);
            }
            for (var i = 0; i < els.length; i++) {
                (function(el){
                    el.addEventListener('focus',  function(){ paintSingle(el); });
                    el.addEventListener('input',  function(){ paintSingle(el); });
                    el.addEventListener('change', function(){ paintSingle(el); });
                    el.addEventListener('blur',   function(){ paintSingle(el); });
                })(els[i]);
            }
            var s = form.querySelector('[name="start_time"]');
            var f = form.querySelector('[name="finish_time"]');
            function markTouched(which){
                if (which === 'start' && s){ touched.start_time = true; validateTimes('start'); }
                if (which === 'finish' && f){ touched.finish_time = true; validateTimes('finish'); }
            }
            if (s) {
                s.addEventListener('focus', function(){ markTouched('start'); });
                s.addEventListener('input', function(){ markTouched('start'); });
                s.addEventListener('change', function(){ markTouched('start'); });
                s.addEventListener('blur', function(){ markTouched('start'); });
            }
            if (f) {
                f.addEventListener('focus', function(){ markTouched('finish'); });
                f.addEventListener('input', function(){ markTouched('finish'); });
                f.addEventListener('change', function(){ markTouched('finish'); });
                f.addEventListener('blur', function(){ markTouched('finish'); });
            }
        })();

        // ---------- submit (AJAX) ----------
        function validateAll(){
            var jsErrs = form.querySelectorAll('.rf-error.__js');
            removeAll(jsErrs);
            var errFields = form.querySelectorAll('.rf-field.error');
            for (var i = 0; i < errFields.length; i++) errFields[i].classList.remove('error');

            validateTimes('submit');

            var inputs = form.querySelectorAll('[name]');
            var bad = 0;
            for (var j = 0; j < inputs.length; j++) {
                var el = inputs[j];
                if (el.name === 'start_time' || el.name === 'finish_time') continue;
                if (el.disabled) continue;
                var m = validateField(el);
                if (m) { addFieldError(el, m); bad++; }
            }
            if (bad) {
                showSummary('The activity could not be saved. Please fix the highlighted fields.');
                return false;
            }
            hideSummary();
            return true;
        }

        if (form) {
            form.addEventListener('submit', function(e){
                e.preventDefault();
                hideSummary();
                if (!validateAll()) return;

                var submitBtn = root.querySelector('.rf-actions button[type="submit"]');
                if (submitBtn) submitBtn.setAttribute('disabled','disabled');

                function closeModal(){
                    var MS = window.ModalStack || {};
                    if (typeof MS.close === 'function') MS.close(root);
                    else root.style.display = 'none';
                }
                function parseBackFromAction(actionUrl){
                    try {
                        var u = new URL(actionUrl, window.location.origin);
                        var v = u.searchParams.get('back');
                        return v ? decodeURIComponent(v) : null;
                    } catch (e) { return null; }
                }
                function computeReturnUrl(serverData){
                    if (serverData && serverData.redirect) return serverData.redirect;
                    var fromForm = parseBackFromAction(form.action);
                    if (fromForm) return fromForm;
                    return window.location.href;
                }
                function navigateReplace(url){ window.location.assign(url); }

                try {
                    var csrfMeta = document.querySelector('meta[name="csrfToken"]');
                    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With':'XMLHttpRequest',
                            'Accept':'application/json, text/html;q=0.9',
                            'X-CSRF-Token': csrfToken
                        },
                        body: new FormData(form),
                        credentials:'same-origin'
                    })
                        .then(function(res){
                            var ct = (res.headers.get('content-type') || '').toLowerCase();
                            return res.text().then(function(text){
                                return {res:res, ct:ct, text:text};
                            });
                        })
                        .then(function (payload) {
                            var res  = payload.res;
                            var ct   = payload.ct;
                            var body = payload.text;

                            // figure out page type – participants, activities, ndis goals, etc.
                            function guessContextFromLocation() {
                                var p = location.pathname.replace(/\/+$/, '');
                                if (p.indexOf('/participants') === 0) return 'participants';
                                if (p.indexOf('/activities') === 0) return 'activities';
                                if (
                                    p.indexOf('/ndis-goals') === 0 ||
                                    p.indexOf('/ndisgoal') === 0 ||
                                    p.indexOf('/ndis_goals') === 0
                                ) return 'ndisgoals';
                                return 'other';
                            }

                            // tell the outside world “an activity was created”
                            // whoever handles it can cancel our navigation
                            function fireActivityCreated(detailObj) {
                                var detail = detailObj || {};
                                if (!detail.redirect) {
                                    detail.redirect = computeReturnUrl(detailObj || null);
                                }
                                if (!detail.context) {
                                    detail.context = guessContextFromLocation();
                                }
                                var ev = new CustomEvent('activity:created', {
                                    detail: detail,
                                    cancelable: true
                                });
                                // if true → nobody cancelled → we will navigate
                                return document.dispatchEvent(ev);
                            }

                            // 1) validation error from server
                            if (res.status === 422) {
                                var data = {};
                                try { data = JSON.parse(body); } catch (e) {}
                                applyServerErrors(data.errors || null);
                                showSummary(data.message || 'The activity could not be saved. Please, try again.');
                                return;
                            }

                            // 2) JSON success
                            if (ct.indexOf('application/json') !== -1) {
                                var data2 = {};
                                try { data2 = JSON.parse(body); } catch (e) {}
                                if (data2 && (data2.success || data2.created || data2.redirect)) {
                                    // let global handler decide first
                                    var shouldNavigate = fireActivityCreated({
                                        activity_id: data2.id || data2.activity_id || null,
                                        redirect: data2.redirect || null,
                                        message: data2.message || null
                                    });

                                    // always close our modal
                                    closeModal();

                                    // if nobody handled navigation, do old behaviour
                                    if (shouldNavigate) {
                                        navigateReplace(computeReturnUrl(data2));
                                    }
                                    return;
                                }
                                showSummary('Save response was not understood. Please try again.');
                                return;
                            }

                            // 3) HTML / redirect success
                            if (res.redirected || res.ok) {
                                var target = res.url || computeReturnUrl(null);
                                var shouldNavigate2 = fireActivityCreated({
                                    redirect: target
                                });

                                closeModal();

                                if (shouldNavigate2) {
                                    navigateReplace(target);
                                }
                                return;
                            }

                            // 4) hard error → fallback
                            if (res.status >= 500) {
                                closeModal();
                                navigateReplace(computeReturnUrl(null));
                                return;
                            }

                            // 5) anything else
                            showSummary('The activity could not be saved. Please, try again.');
                        })
                        .catch(function(){
                            showSummary('Network error. Please try again.');
                        })
                        .finally(function(){
                            if (submitBtn) submitBtn.removeAttribute('disabled');
                        });
                } catch (err) {
                    showSummary('Network error. Please try again.');
                    if (submitBtn) submitBtn.removeAttribute('disabled');
                }
            });
        }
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
    /* Remove custom dropdown icon inside Add Activity modal */
    #activityAddModal .rf-select-wrapper .rf-select-icon {
        display: none;
    }

    /* Hide the native browser arrow + reset padding */
    #activityAddModal .rf-select-wrapper select.rf-input {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        background-image: none;
        padding-right: 12px; /* was bigger to make space for the icon */
    }

    #activityAddModal input[type="time"].time-input:hover{ border-color:#d1d5db; }
    #activityAddModal input[type="time"].time-input:focus{ outline:none; border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.15); }
    #activityAddModal .rf-actions .rf-btn[disabled]{ opacity:.5; cursor:not-allowed; pointer-events:none; }
    .rf-locked { background:#f9fafb; border:1px solid #e5e7eb; border-radius:10px; padding:7px 12px; }
</style>
