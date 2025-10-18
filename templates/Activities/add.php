<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var array<int,string> $goals
 * @var array<int,string> $supportWorkers
 * @var array<int,string> $participants
 * @var \App\Model\Entity\NdisGoal|null $contextGoal
 * @var \App\Model\Entity\Account|null $contextParticipant
 * @var array|string $backUrl
 * @var array<int,int[]> $swParticipantsMap
 * @var array<int,int[]> $participantGoalsMap
 */

use Cake\I18n\FrozenDate;

$today = FrozenDate::today();

$identity = $this->request->getAttribute('identity');
$role     = strtolower((string)($identity?->get('role') ?? ''));
$isSW     = $role === 'supportworker';
$isAdmin  = $role === 'admin';

$backSafe = $backUrl
    ?? $this->request->referer(true)
    ?? ($contextGoal
        ? ['controller' => 'NdisGoals', 'action' => 'view', $contextGoal->id]
        : ($contextParticipant
            ? ['controller' => 'Accounts', 'action' => 'view', $contextParticipant->id]
            : ['controller' => 'Activities', 'action' => 'index'])) ;

// NEW: build an absolute URL for the hidden "back" field so the controller can safely use it.
$backForHidden = is_array($backSafe)
    ? $this->Url->build($backSafe, ['fullBase' => true])
    : (string)$backSafe;

$this->assign('title', __('Add Activity'));

/** Form templates */
$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);

// Locked participant (from context)
$lockedPid = $contextGoal
    ? (int)$contextGoal->participant_id
    : ($contextParticipant ? (int)$contextParticipant->id : null);

$lockedPname = $contextGoal
    ? trim(($contextGoal->participant->first_name ?? '') . ' ' . ($contextGoal->participant->last_name ?? ''))
    : ($contextParticipant
        ? trim(($contextParticipant->first_name ?? '') . ' ' . ($contextParticipant->last_name ?? ''))
        : '');

$supportWorkerLocked = ($isSW && !empty($activity->account_id));
?>
<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            [
                'escape'     => false,
                'class'      => 'rf-back-link',
                'onclick'    => 'if (window.history.length > 1) { history.back(); return false; }',
                'aria-label' => __('Back')
            ]
        ) ?>
        <h1 class="rf-title"><?= __('New activity') ?></h1>
        <button type="submit" form="activityForm" class="btn rf-btn primary"><?= __('Create Activity') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($activity, ['id' => 'activityForm', 'novalidate' => true]) ?>

        <?php
        // IMPORTANT: goal_id starts disabled and is enabled via JS; allow it through FormProtection.
        $this->Form->unlockField('goal_id');
        ?>

        <!-- Support Worker / Participant -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('account_id', __('Support Worker*'), ['class' => 'rf-label']) ?>
                <?php if ($supportWorkerLocked): ?>
                    <?= $this->Form->hidden('account_id', ['value' => (int)$activity->account_id]) ?>
                <?php endif; ?>
                <?= $this->Form->control('account_id', [
                    'type'     => 'select',
                    'label'    => false,
                    'options'  => $supportWorkers,
                    'empty'    => __('Select support worker'),
                    'class'    => 'rf-input',
                    'disabled' => $supportWorkerLocked,
                    'id'       => 'accountSelect',
                ]) ?>
                <small id="swHint" class="muted" style="display:block;margin-top:4px;"></small>
                <?php if ($supportWorkerLocked): ?>
                    <small class="muted"><?= __('Locked to your account.') ?></small>
                <?php endif; ?>
            </div>

            <div class="rf-col rf-col-6">
                <?php if ($lockedPid): ?>
                    <?= $this->Form->hidden('participant_id', ['value' => $lockedPid, 'id' => 'participantSelect']) ?>
                    <label class="rf-label"><?= __('Participant*') ?></label>
                    <div class="rf-locked">
                        <strong><?= h($lockedPname) ?></strong>
                    </div>
                <?php else: ?>
                    <?= $this->Form->label('participant_id', __('Participant*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('participant_id', [
                        'type'     => 'select',
                        'label'    => false,
                        'options'  => $participants,
                        'empty'    => __('Select participant'),
                        'class'    => 'rf-input',
                        'required' => true,
                        'id'       => 'participantSelect',
                    ]) ?>
                    <small id="participantHint" class="muted" style="display:block;margin-top:4px;"></small>
                <?php endif; ?>
            </div>
        </div>

        <!-- Goal / Title -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?php if ($contextGoal): ?>
                    <?= $this->Form->hidden('goal_id', ['value' => (int)$contextGoal->id, 'id' => 'goalSelect']) ?>
                    <label class="rf-label"><?= __('Goal*') ?></label>
                    <div class="rf-locked"><strong><?= h($contextGoal->title) ?></strong></div>
                <?php else: ?>
                    <?= $this->Form->label('goal_id', __('Goal*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('goal_id', [
                        'type'     => 'select',
                        'label'    => false,
                        'options'  => $goals,
                        'empty'    => __('Select goal'),
                        'class'    => 'rf-input',
                        'required' => true,
                        'id'       => 'goalSelect',
                        'disabled' => empty($activity->participant_id) && !$lockedPid,
                    ]) ?>
                    <small id="goalHint" class="muted" style="display:block;margin-top:4px;"></small>
                <?php endif; ?>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label']) ?>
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

        <?php $statusOptions = [
            'scheduled'   => __('Scheduled'),
            'in_progress' => __('In Progress'),
            'done'        => __('Done'),
            'cancelled'   => __('Cancelled'),
            'on_hold'   => __('On Hold'),
        ]; ?>

        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('status', __('Status*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('status', [
                    'type'     => 'select',
                    'label'    => false,
                    'options'  => $statusOptions,
                    'empty'    => false,
                    'class'    => 'rf-input',
                    'required' => true,
                    'value'    => $activity->status ?? 'scheduled',
                ]) ?>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('is_milestone', __('Is Milestone?'), ['class' => 'rf-label']) ?>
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

        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('description', __('Description*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('description', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'placeholder' => __('What happened? What was worked on?'),
                    'class'       => 'rf-textarea',
                    'maxlength'   => 400,
                    'required'    => true,
                ]) ?>
                <small class="char-hint" data-for="description"></small>
            </div>
        </div>

        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-4">
                <?= $this->Form->label('location', __('Location'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('location', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('e.g., Community Pool, Home visit'),
                    'class'       => 'rf-input',
                    'maxlength'   => 60,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                ]) ?>
                <small class="char-hint" data-for="location"></small>
            </div>

            <div class="rf-col rf-col-4">
                <?= $this->Form->label('activity_date', __('Activity date*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('activity_date', [
                    'type'     => 'date',
                    'label'    => false,
                    'empty'    => false,
                    'class'    => 'rf-input',
                    'required' => true,
                    'min'      => $today->addDays(1)->format('Y-m-d'),
                    'max'      => '9999-12-31',
                ]) ?>
            </div>

            <div class="rf-col rf-col-2">
                <?= $this->Form->label('start_time', __('Start Time*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('start_time', [
                    'type'      => 'time',
                    'label'     => false,
                    'class'     => 'rf-input time-input',
                    'id'        => 'startTime',
                    'required'  => true,
                    'step'      => 60,
                    'inputmode' => 'numeric',
                    'value'     => !empty($activity->start_time) ? $activity->start_time->format('H:i') : null,
                ]) ?>
            </div>

            <div class="rf-col rf-col-2">
                <?= $this->Form->label('finish_time', __('Finish Time*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('finish_time', [
                    'type'      => 'time',
                    'label'     => false,
                    'class'     => 'rf-input time-input',
                    'id'        => 'finishTime',
                    'required'  => true,
                    'step'      => 60,
                    'inputmode' => 'numeric',
                    'value'     => !empty($activity->finish_time) ? $activity->finish_time->format('H:i') : null,
                ]) ?>
                <small id="timeError" class="rf-error" style="display:none;color:#b91c1c;margin-top:4px;"></small>
            </div>
        </div>

        <!-- Footer actions -->
        <div class="rf-actions">
            <?= $this->Html->link(__('Cancel'), $backSafe, ['class' => 'btn rf-btn']) ?>
            <?= $this->Form->hidden('back', ['value' => $backForHidden]) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Create Activity') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>

<style>
    .rf-shell.container { padding: 8px 0 16px; }
    .rf-header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin: 4px 0 14px; }
    .rf-title { margin:0; font-size:1.2rem; font-weight:700; color:#2b2b2b; }
    .rf-card { background:#fff; border:1px solid #eee; border-radius:12px; padding:12px 14px; }
    .rf-row { display:flex; gap:12px; flex-wrap:wrap; }
    .rf-col { flex: 1 1 0; min-width: 220px; }
    .rf-col-2 { flex-basis: 160px; }
    .rf-col-4 { flex-basis: 260px; }
    .rf-col-6 { flex-basis: 360px; }
    .rf-col-12{ flex-basis: 100%; }
    .rf-input, .rf-textarea { width:100%; }
    .muted { color:#6b7280; }
    input[type="time"].time-input{
        width: 100%;
        min-height: 42px;
        padding: 8px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background-color: #fff;
        font-size: 1rem;
        line-height: 1.25;
    }
    input[type="time"].time-input:hover{ border-color:#d1d5db; }
    input[type="time"].time-input:focus,
    input[type="time"].time-input:focus-visible{
        outline: none;
        border-color:#7c3aed;
        box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }
</style>

<!-- Char counter -->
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
            hint.classList.toggle('too-long', remaining < 0);
        }
        document.querySelectorAll('input[maxlength], textarea[maxlength]').forEach(el=>{
            ['input','paste','change'].forEach(evt =>
                el.addEventListener(evt, () => updateCharHint(el))
            );
            updateCharHint(el);
        });
    })();
</script>

<!-- Filtering + hints (unchanged) -->
<script>
    (() => {
        const swSel   = document.querySelector('select#accountSelect');
        const partSel = document.getElementById('participantSelect');
        const goalSel = document.getElementById('goalSelect');

        const swHint   = document.getElementById('swHint');
        const partHint = document.getElementById('participantHint');
        const goalHint = document.getElementById('goalHint');

        if (!swSel || !partSel || !goalSel) return;

        const SW_TO_PARTS   = <?= json_encode($swParticipantsMap   ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        const PART_TO_GOALS = <?= json_encode($participantGoalsMap ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

        function optionsToMap(select){
            const map = {};
            Array.from(select.options).forEach(opt => {
                if (opt.value !== '') map[opt.value] = opt.text;
            });
            return map;
        }
        const ALL_PARTS = partSel ? optionsToMap(partSel) : {};
        const ALL_GOALS = goalSel ? optionsToMap(goalSel) : {};
        const ALL_SWS   = swSel   ? optionsToMap(swSel)   : {};

        function subsetMap(fullMap, allowedIds){
            const out = {};
            (allowedIds || []).forEach(id => {
                const k = String(id);
                if (fullMap[k]) out[k] = fullMap[k];
            });
            return out;
        }

        function setHint(el, msg){ if (el) el.textContent = msg || ''; }

        function rebuildOptions(select, idToLabel, placeholder, emptyTextIfNone){
            const current = select.value;
            const frag = document.createDocumentFragment();

            const ph = document.createElement('option');
            ph.value = '';
            ph.textContent = placeholder;
            frag.appendChild(ph);

            const ids = Object.keys(idToLabel);
            if (ids.length === 0) {
                const none = document.createElement('option');
                none.value = '';
                none.textContent = emptyTextIfNone;
                none.disabled = true;
                frag.appendChild(none);
            } else {
                ids.forEach(id => {
                    const o = document.createElement('option');
                    o.value = id;
                    o.textContent = idToLabel[id];
                    frag.appendChild(o);
                });
            }

            while (select.firstChild) select.removeChild(select.firstChild);
            select.appendChild(frag);

            if (current && idToLabel[current]) {
                select.value = current;
            } else {
                select.value = '';
            }
        }

        function disableSelect(select){
            select.disabled = true;
            select.classList.add('rf-disabled');
        }
        function enableSelect(select){
            select.disabled = false;
            select.classList.remove('rf-disabled');
        }

        function disableGoal(reset){
            disableSelect(goalSel);
            if (reset) {
                rebuildOptions(
                    goalSel, {}, '<?= addslashes(__('Select goal')) ?>',
                    '<?= addslashes(__('Select a participant first')) ?>'
                );
            }
            setHint(goalHint, '');
        }

        function onSupportWorkerChange(){
            const swId = swSel.value;
            const prevPart = partSel.value;

            if (!swId) {
                rebuildOptions(
                    partSel, ALL_PARTS, '<?= addslashes(__('Select participant')) ?>',
                    '<?= addslashes(__('No participants available')) ?>'
                );
                setHint(partHint, '');

                if (!partSel.value) {
                    disableGoal(true);
                } else {
                    onParticipantChange();
                }
                return;
            }

            const allowedPids = SW_TO_PARTS[String(swId)] || [];
            const partsSubset = subsetMap(ALL_PARTS, allowedPids);

            rebuildOptions(
                partSel, partsSubset, '<?= addslashes(__('Select participant')) ?>',
                '<?= addslashes(__('No participants for this support worker')) ?>'
            );

            if (Object.keys(partsSubset).length === 0) {
                setHint(partHint, '<?= addslashes(__('No participants are assigned to this support worker.')) ?>');
            } else if (prevPart && !partsSubset[prevPart]) {
                setHint(partHint, '<?= addslashes(__('Previous participant isn’t assigned to this support worker and was cleared.')) ?>');
            } else {
                setHint(partHint, '');
            }

            if (!partSel.value || partSel.value !== prevPart) {
                disableGoal(true);
            } else {
                onParticipantChange();
            }
        }

        function onParticipantChange(){
            const pid = partSel.value;

            if (!pid) {
                disableGoal(true);
                return;
            }

            const allowedGoalIds = PART_TO_GOALS[String(pid)] || [];
            const goalSubset = subsetMap(ALL_GOALS, allowedGoalIds);

            rebuildOptions(
                goalSel, goalSubset, '<?= addslashes(__('Select goal')) ?>',
                '<?= addslashes(__('No goals for this participant')) ?>'
            );

            if (Object.keys(goalSubset).length === 0) {
                setHint(goalHint, '<?= addslashes(__('This participant has no active goals yet — you cannot create an activity until an active goal exists.')) ?>');
            } else {
                setHint(goalHint, '');
            }
            enableSelect(goalSel);
        }

        function filterSupportWorkersForLockedParticipant(){
            const participantLocked = !!<?= $lockedPid ? 'true' : 'false' ?>;
            const swLocked = swSel.disabled;
            if (!participantLocked || swLocked) return;

            const pid = String(<?= $lockedPid ? (int)$lockedPid : 0 ?>);
            if (!pid || pid === '0') return;

            const allowedSwIds = [];
            Object.keys(SW_TO_PARTS).forEach(swId => {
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

        swSel.addEventListener('change', onSupportWorkerChange);
        partSel.addEventListener('change', onParticipantChange);

        filterSupportWorkersForLockedParticipant();

        if (partSel.value) onParticipantChange();
        if (swSel.value) onSupportWorkerChange();
        if (!partSel.value) disableGoal(true);
    })();
</script>

<!-- Date normalization -->
<script>
    (function(){
        const ad = document.querySelector('input[name="activity_date"]');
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
</script>

<!-- Time normalization + validation -->
<script>
    (function () {
        function trimSeconds(el){
            if (!el) return;
            if (/^\d{2}:\d{2}:\d{2}$/.test(el.value)) {
                el.value = el.value.slice(0,5);
            }
        }

        var timeInputs = document.querySelectorAll('input[type="time"]');
        timeInputs.forEach(function (el) {
            el.setAttribute('step', '60');
            trimSeconds(el);
            el.addEventListener('input',  function(){ trimSeconds(el); });
            el.addEventListener('change', function(){ trimSeconds(el); });
        });
    })();
</script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form   = document.getElementById('activityForm');
        const start  = document.getElementById('startTime');
        const finish = document.getElementById('finishTime');
        const error  = document.getElementById('timeError');

        if (!start || !finish) return;

        function trimSeconds(el){
            if (/^\d{2}:\d{2}:\d{2}$/.test(el.value)) el.value = el.value.slice(0,5);
        }

        function syncAndValidate() {
            trimSeconds(start);
            trimSeconds(finish);

            if (start.value) {
                finish.min = start.value;
            } else {
                finish.removeAttribute('min');
            }

            if (start.value && finish.value && finish.value < start.value) {
                error.textContent = "<?= __('Finish time must be later than or equal to start time.') ?>";
                error.style.display = "block";
                finish.setCustomValidity("invalid");
            } else {
                error.style.display = "none";
                finish.setCustomValidity("");
            }
        }

        start.addEventListener('change', syncAndValidate);
        finish.addEventListener('change', syncAndValidate);
        syncAndValidate();

        form.addEventListener('submit', function(e){
            syncAndValidate();
            if (finish.validationMessage) {
                e.preventDefault();
                finish.reportValidity();
            }
        });
    });
</script>
