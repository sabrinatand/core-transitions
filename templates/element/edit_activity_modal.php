<?php
/**
 * File: templates/element/edit_activity_modal.php
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var array<int,string> $goals
 * @var array<int,string> $participants
 * @var array<int,string> $assignedSw
 * @var string $currentSupportWorkerName
 * @var bool $currentGoalInactive
 * @var bool $isAdmin
 * @var array|string|null $backUrl
 */

$identity = $this->request->getAttribute('identity');
$role     = strtolower((string)($identity?->get('role') ?? ''));
$isSW     = $role === 'supportworker';

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'    => '<input class="rf-input {{class}}" type="{{type}}" name="{{name}}" id="{{id}}"{{attrs}}/>',
    'textarea' => '<textarea class="rf-textarea {{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{value}}</textarea>',
    'select'   => '<select class="rf-input {{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',

    'hidden'              => '<input type="hidden" name="{{name}}" id="{{id}}" value="{{value}}"{{attrs}}/>',
    'hiddenBlock'         => '<input type="hidden" name="{{name}}" id="{{id}}" value="{{value}}"{{attrs}}/>',
]);


$statusOptions = [
    'scheduled'   => __('Scheduled'),
    'in_progress' => __('In Progress'),
    'done'        => __('Done'),
    'cancelled'   => __('Cancelled'),
    'on_hold'   => __('On hold'),
];

// Resolve participant/goal labels
$participantLabel = (isset($participants[$activity->participant_id])) ? (string)$participants[$activity->participant_id] : ('#' . (int)$activity->participant_id);
$goalLabel        = (isset($goals[$activity->goal_id])) ? (string)$goals[$activity->goal_id] : __('(unknown goal)');

// Ensure FP won’t complain when SW/admin logic swaps these
$this->Form->unlockField('goal_id');
$this->Form->unlockField('account_id');
?>
<div id="activityEditModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="width: 980px !important; max-width: 96vw;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Edit Activity') ?></h2>
            <button type="button" class="modal-close ico-btn" data-close-modal="activityEditModal" aria-label="<?= h(__('Close')) ?>">
                <span aria-hidden="true" style="font-size:22px;line-height:1;">×</span>
            </button>
        </header>

        <div class="modal-body">
            <!-- inline error/flash area -->
            <div id="activityEditTopMsg"
                 class="rf-error-summary"
                 style="display:none;color:#b91c1c;font-weight:600;background:transparent;border:0;padding:0;margin:0 0 12px;">
            </div>

            <?= $this->Form->create($activity, [
                'url'        => ['controller' => 'Activities', 'action' => 'edit', $activity->id, '?' => ['modal' => 1]],
                'class'      => 'rf-form',
                'id'         => 'activityEditForm',
                'novalidate' => true,
            ]) ?>

            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <div class="rf-locked">
                        <strong><?= __('Recorded by:') ?></strong>
                        <span class="muted">
              <?= h(trim(($identity?->get('first_name') ?? '') . ' ' . ($identity?->get('last_name') ?? '')) ?: ($identity?->get('email') ?? '')) ?>
              (<?= __('Account #{0}', (int)$identity?->get('id')) ?>)
            </span>
                    </div>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <!-- Support Worker -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('account_id', __('Support Worker')) ?>
                    <?php if (!empty($isAdmin)) : ?>
                        <div class="rf-select-wrapper">
                            <?= $this->Form->control('account_id', [
                                'type'     => 'select',
                                'label'    => false,
                                'options'  => $assignedSw ?? [],
                                'empty'    => empty($assignedSw) ? __('No assigned support workers') : false,
                                'value'    => $activity->account_id,
                                'class'    => 'rf-input',
                                'required' => true,
                            ]) ?>
                            <span class="rf-select-icon" aria-hidden="true">▾</span>
                        </div>
                        <small class="muted"><?= __('Only support workers assigned to this participant are available.') ?></small>
                    <?php else: ?>
                        <?= $this->Form->hidden('account_id', ['value' => (int)$activity->account_id]) ?>
                        <div class="rf-locked">
                            <strong><?= h($currentSupportWorkerName ?: ('#' . (int)$activity->account_id)) ?></strong>
                            <span class="muted"><?= __('Locked to the assigned support worker') ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Participant (locked) -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->hidden('participant_id', ['value' => (int)$activity->participant_id]) ?>
                    <label class="rf-label"><?= __('Participant*') ?></label>
                    <div class="rf-locked"><strong><?= h($participantLabel) ?></strong></div>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <!-- Goal (locked) -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->hidden('goal_id', ['value' => (int)$activity->goal_id]) ?>
                    <label class="rf-label"><?= __('Goal*') ?></label>
                    <div class="rf-locked"><strong><?= h($goalLabel) ?></strong></div>
                    <?php if (!empty($currentGoalInactive)) : ?>
                        <small class="muted"><?= __('The currently linked goal is inactive. You may keep it for history, but you can only switch to an active goal.') ?></small>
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
                <!-- Status -->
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
                        ]) ?>
                        <img src="<?= $this->Url->image('icons/dropdown.png') ?>" alt="" class="rf-select-icon" />
                    </div>
                </div>

                <!-- Is milestone -->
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
                        <img src="<?= $this->Url->image('icons/dropdown.png') ?>" alt="" class="rf-select-icon" />
                    </div>
                </div>
            </div>

            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('description', __('Description*')) ?>
                    <?= $this->Form->control('description', [
                        'type' => 'textarea',
                        'label' => false,
                        'rows' => 4,
                        'maxlength' => 400,
                        'class' => 'rf-textarea',
                        'required' => true,
                    ]) ?>
                    <small class="char-hint" data-for="description"></small>
                </div>
            </div>

            <section
                class="rf-schedule-grid"
                style="display:grid;grid-template-columns:minmax(220px,1fr) minmax(160px,.8fr) minmax(160px,.8fr);gap:16px 20px;align-items:end;margin-top:12px;"
            >
                <div>
                    <?= $this->Form->label('activity_date', __('Activity date*')) ?>
                    <?= $this->Form->control('activity_date', [
                        'type'=>'date','id'=>'activity_date_modal','label'=>false,
                        'required'=>true,'class'=>'rf-input','min'      => $minDate ?? null,'max'=>$maxDate ?? '9999-12-31',
                    ]) ?>
                </div>

                <div>
                    <?= $this->Form->label('start_time', __('Start Time*')) ?>
                    <?= $this->Form->control('start_time', [
                        'type' => 'time',
                        'label' => false,
                        'class' => 'time-input',
                        'step' => 60,
                        'inputmode' => 'numeric',
                        'value' => $activity->start_time ? $activity->start_time->format('H:i') : null,
                        'required' => true, // <— optional, helps browser hint
                    ]) ?>
                </div>

                <div>
                    <?= $this->Form->label('finish_time', __('Finish Time*')) ?>
                    <?= $this->Form->control('finish_time', [
                        'type' => 'time',
                        'label' => false,
                        'class' => 'time-input',
                        'step' => 60,
                        'inputmode' => 'numeric',
                        'value' => $activity->finish_time ? $activity->finish_time->format('H:i') : null,
                        'required' => true, // <— optional, helps browser hint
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

                        // give the input a hard id so our debug JS can grab it
                        'id'          => 'activity_location_input',

                        // force the Cake wrapper to be full width
                        'templates'   => [
                            'inputContainer' =>
                                '<div class="rf-field rf-field--wide" ' .
                                'style="max-width:none!important;width:100%!important;display:block!important;border:0;">' .
                                '{{content}}</div>'
                        ],

                        // let the input fill the wrapper as well
                        'style'       => 'width:100%;',
                    ]) ?>
                    <small class="char-hint" data-for="location"></small>
                </div>
            </section>

            <div class="rf-actions">
                <button type="button" class="btn rf-btn" data-close-modal="activityEditModal"><?= __('Cancel') ?></button>
                <button type="submit" class="btn rf-btn primary"><?= __('Save changes') ?></button>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
<script>
    (function () {
        // --- helpers ---------------------------------------------------------------
        const modal   = document.getElementById('activityEditModal');
        const form    = document.getElementById('activityEditForm');
        const topMsg  = document.getElementById('activityEditTopMsg');

        function showSummary(msg, kind = 'error') {
            if (!topMsg) return;
            topMsg.className = 'rf-error-summary' + (kind === 'error' ? '' : ' toast--success');
            topMsg.style.display = 'block';
            topMsg.textContent = String(msg || '');
        }
        function hideSummary() {
            if (!topMsg) return;
            topMsg.style.display = 'none';
            topMsg.textContent = '';
        }
        function clearFieldErrors(){
            if (!form) return;
            form.querySelectorAll('.rf-field.error').forEach(el => el.classList.remove('error'));
            form.querySelectorAll('.rf-error.__js, .rf-error').forEach(el => el.remove());
        }
        function clearFieldError(el){
            const wrap = el?.closest('.rf-field') || el?.parentElement || null;
            wrap?.classList.remove('error');
            wrap?.querySelectorAll('.rf-error.__js').forEach(n => n.remove());
        }
        function addFieldError(inputEl, message) {
            if (!inputEl) return;
            const wrap = inputEl.closest('.rf-field') || inputEl.parentElement || inputEl;
            wrap.classList.add('error');
            const div = document.createElement('div');
            div.className = 'rf-error __js';
            div.textContent = message || 'Please fix this field.';
            wrap.appendChild(div);
        }
        function flattenErrorMessages(msgs) {
            if (msgs == null) return [];
            if (Array.isArray(msgs)) return msgs.flatMap(flattenErrorMessages);
            if (typeof msgs === 'object') return Object.values(msgs).flatMap(flattenErrorMessages);
            return [String(msgs)];
        }
        function applyServerErrors(errs) {
            if (!errs) return;
            Object.entries(errs).forEach(([field, msgs]) => {
                const input = form.querySelector(`[name="${field}"]`) || form.querySelector(`#${field}`);
                const lines = flattenErrorMessages(msgs);
                addFieldError(input, lines.length ? lines.join(' ') : 'Please fix this field.');
            });
        }

        // --- LIVE VALIDATION -------------------------------------------------------
        const V = {
            required(name, el, label) {
                const val = (el.value ?? '').trim();
                if (!val) return `${label} is required.`;
            },
            noAngle(name, el, label) {
                const v = el.value || '';
                if (/[<>]/.test(v)) return `${label} cannot contain “<” or “>”.`;
            },
            lengthMax(name, el, label, max) {
                const v = el.value || '';
                if (v.length > max) return `${label} must be ${max} characters or fewer.`;
            },
            // --- date helpers ---
            isYmd(v) {
                return /^\d{4}-\d{2}-\d{2}$/.test(v);
            },
            cmpYmd(a, b) { // returns -1,0,1 comparing 'YYYY-MM-DD'
                if (!this.isYmd(a) || !this.isYmd(b)) return 0;
                if (a < b) return -1;
                if (a > b) return 1;
                return 0;
            },
            // --- time helpers ---
            toMinutesHHMM(v) {
                if (!v) return null;
                const m = String(v).match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
                if (!m) return null;
                const h = +m[1], mi = +m[2];
                if (h < 0 || h > 23 || mi < 0 || mi > 59) return null;
                return h * 60 + mi;
            }
        };

        const LABEL = new Map([
            ['title',        'Title'],
            ['status',       'Status'],
            ['is_milestone', 'Is Milestone'],
            ['description',  'Description'],
            ['activity_date','Activity date'],
            ['start_time',   'Start Time'],
            ['finish_time',  'Finish Time'],
            ['location',     'Location'],
            ['account_id',   'Support Worker'],
        ]);

        function validateField(el) {
            if (!el || !el.name) return null;
            const name  = el.name;
            const label = LABEL.get(name) || name;

            switch (name) {
                case 'title': {
                    const r1 = V.required(name, el, label);      if (r1) return r1;
                    const r2 = V.noAngle(name, el, label);       if (r2) return r2;
                    const r3 = V.lengthMax(name, el, label, 60); if (r3) return r3;
                    break;
                }
                case 'status': {
                    const r1 = V.required(name, el, label);      if (r1) return r1;
                    break;
                }
                case 'location': {
                    const r2 = V.noAngle(name, el, label);       if (r2) return r2;
                    const r3 = V.lengthMax(name, el, label, 60); if (r3) return r3;
                    break;
                }
                case 'account_id': {
                    if (el.tagName === 'SELECT') {
                        const r1 = V.required(name, el, label);    if (r1) return r1;
                    }
                    break;
                }
                case 'description': {
                    const r1 = V.required(name, el, label); if (r1) return r1;
                    const r3 = V.lengthMax(name, el, label, 400); if (r3) return r3;
                    break;
                }
                case 'activity_date': {
                    const r1 = V.required(name, el, label); if (r1) return r1;

                    const v = (el.value || '').trim();
                    const minAttr = el.getAttribute('min') || ''; // from PHP
                    const maxAttr = el.getAttribute('max') || '';

                    // Format check first
                    if (v && !V.isYmd(v)) return `${label} must be a valid date.`;

                    // "today or later"
                    if (V.isYmd(v) && V.isYmd(minAttr) && V.cmpYmd(v, minAttr) < 0) {
                        return `${label} must be today or later.`;
                    }

                    // "too far in the future"
                    if (V.isYmd(v) && V.isYmd(maxAttr) && V.cmpYmd(v, maxAttr) > 0) {
                        return `${label} is too far in the future.`;
                    }
                    break;
                }
                case 'start_time': {
                    const r1 = V.required(name, el, label); if (r1) return r1;
                    // No cross-field side effects here. The pair validator will handle ordering.
                    break;
                }
                case 'finish_time': {
                    const r1 = V.required(name, el, label); if (r1) return r1;

                    const finishMin = V.toMinutesHHMM(el.value);
                    const startEl = form.querySelector('[name="start_time"]');
                    const startMin = V.toMinutesHHMM(startEl?.value || '');
                    if (startMin != null && finishMin != null && finishMin <= startMin) {
                        return 'Finish time must be after start time.';
                    }
                    break;
                }
                default: break;
            }
            return null;
        }

        function validateTimesPair() {
            const s = form.querySelector('[name="start_time"]');
            const f = form.querySelector('[name="finish_time"]');
            if (!s || !f) return;

            // Clear once up front
            clearFieldError(s);
            clearFieldError(f);

            const sVal = (s.value || '').trim();
            const fVal = (f.value || '').trim();

            // Per-field required first
            if (!sVal) addFieldError(s, 'Start Time is required.');
            if (!fVal) addFieldError(f, 'Finish time is required.');

            // Only check ordering when both present and parseable
            const sm = V.toMinutesHHMM(sVal);
            const fm = V.toMinutesHHMM(fVal);
            if (sm != null && fm != null && fm <= sm) {
                // Add exactly once, on finish_time
                addFieldError(f, 'Finish time must be after start time.');
            }
        }

        function validateAll() {
            clearFieldErrors();
            const inputs = Array.from(form.querySelectorAll('[name]'));
            const messages = [];

            // First, handle the time pair once to avoid duplicates
            validateTimesPair();

            // Then, validate all other fields (skip start/finish here)
            for (const el of inputs) {
                if (el.name === 'start_time' || el.name === 'finish_time') continue;

                const styleHidden = (el.offsetParent === null) && el.type !== 'hidden';
                if (el.disabled || styleHidden) continue;

                const err = validateField(el);
                if (err) {
                    messages.push(err);
                    addFieldError(el, err);
                }
            }

            if (messages.length) {
                showSummary('The activity could not be saved. Please fix the highlighted fields.');
                return false;
            }
            hideSummary();
            return true;
        }

        // single-field live validation (time fields validated as a pair)
        form?.querySelectorAll('input, textarea, select').forEach((el) => {
            ['input','change','blur'].forEach(evt => el.addEventListener(evt, () => {
                // Handle start/finish together to avoid flip-flopping
                if (el.name === 'start_time' || el.name === 'finish_time') {
                    validateTimesPair();
                    return;
                }

                // Default single-field behaviour
                const msg  = validateField(el);
                const wrap = el.closest('.rf-field') || el.parentElement;
                wrap?.classList.remove('error');
                wrap?.querySelectorAll('.rf-error.__js').forEach(n => n.remove());
                if (msg) addFieldError(el, msg);
            }));
        });

        // enforce HH:MM
        document.querySelectorAll('#activityEditModal input[type="time"]').forEach((el) => {
            el.setAttribute('step', '60');
            const trimSeconds = () => { if (/^\d{2}:\d{2}:\d{2}/.test(el.value)) el.value = el.value.slice(0,5); };
            trimSeconds();
            el.addEventListener('change', trimSeconds);
            el.addEventListener('input',  trimSeconds);
        });

        // SUBMIT (AJAX) — do NOT close modal unless JSON {success:true}
        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideSummary();

            // 1) client validation
            if (!validateAll()) return;

            // 2) post
            clearFieldErrors();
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

                if (res.status === 422) {
                    let data = {};
                    try { data = JSON.parse(text); } catch {}
                    applyServerErrors(data.errors || null);
                    showSummary(data.message || 'The activity could not be saved. Please, try again.');
                    return; // keep modal open
                }

                if (res.ok) {
                    let data = {};
                    try { data = JSON.parse(text); } catch {}
                    if (data && data.success) {
                        const MS = window.ModalStack || {};
                        if (typeof MS.close === 'function') MS.close(modal);
                        else if (modal) modal.style.display = 'none';
                        window.location.assign(data.redirect || window.location.href);
                        return;
                    }
                    // Treat ambiguous 200 as failure (don’t close)
                    showSummary('Save response was not understood. Please try again.');
                    return;
                }

                try {
                    const data = JSON.parse(text);
                    applyServerErrors(data.errors || null);
                    showSummary(data.message || 'The activity could not be saved. Please, try again.');
                } catch {
                    showSummary('The activity could not be saved. Please, try again.');
                }
            } catch {
                showSummary('Network error. Please try again.');
            }
        });

        // character counters (same behaviour)
        function updateCharHint(el) {
            const max = parseInt(el.getAttribute('maxlength') || '0', 10);
            if (!max) return;
            const name = el.getAttribute('name');
            const hint = document.querySelector(`#activityEditModal .char-hint[data-for="${name}"]`);
            if (!hint) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            const remaining = max - el.value.length;
            hint.textContent = `${remaining} characters remaining`;
            hint.classList.toggle('too-long', remaining < 0);
        }
        document
            .querySelectorAll('#activityEditModal input[maxlength], #activityEditModal textarea[maxlength]')
            .forEach((el) => {
                ['input','paste','change'].forEach(evt => el.addEventListener(evt, () => updateCharHint(el)));
                updateCharHint(el);
            });

        // date normalisation (keep)
        (function () {
            const ad = document.getElementById('activity_date_modal');
            if (!ad) return;
            ad.setAttribute('max', ad.getAttribute('max') || '9999-12-31');
            function clampYearTo4(el) {
                let v = el.value || '';
                if (!v) return;
                if (/[\/.]/.test(v)) {
                    const m = v.match(/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4,})$/);
                    if (m) { el.value = `${String(m[3]).slice(0,4)}-${String(m[2]).padStart(2,'0')}-${String(m[1]).padStart(2,'0')}`; return; }
                    el.value = v.replace(/([\/.])(\d{4})\d+$/, '$1$2'); return;
                }
                if (v.includes('-')) {
                    el.value = v.replace(/^(\d{4,})-(\d{1,2})-(\d{1,2})$/, (m,y,mo,d) => `${String(y).slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`);
                    return;
                }
                el.value = v.replace(/(\d{4})\d+/, '$1');
            }
            ['input','blur','change'].forEach(evt => ad.addEventListener(evt, () => clampYearTo4(ad)));
            clampYearTo4(ad);
        })();
    })();
</script>
<style>
    /* Ensures JS-injected field errors look identical to server-rendered ones */
    #activityEditModal .rf-error.__js {
        display: block;
        margin-top: 4px;
        color: #b91c1c;
    }
</style>
<script>
    (function () {
        const form   = document.getElementById('activityEditForm');
        const saveBt = document.querySelector('#activityEditModal .rf-actions button[type="submit"]');
        if (!form || !saveBt) return;

        // Which fields matter for "dirty"
        const TRACK = new Set([
            'title','status','is_milestone','description',
            'activity_date','start_time','finish_time','location','account_id'
        ]);

        // Normalize a value for comparison
        function norm(name, val) {
            if (name === 'start_time' || name === 'finish_time') {
                // ensure HH:MM only
                return (val || '').toString().slice(0,5);
            }
            return (val ?? '').toString().trim();
        }

        // Build a {name:value} snapshot from the form
        function snapshot() {
            const data = {};
            new FormData(form).forEach((v, k) => {
                if (!TRACK.has(k)) return;
                data[k] = norm(k, v);
            });
            return data;
        }

        // Compare two snapshots (shallow)
        function different(a, b) {
            const keys = new Set([...Object.keys(a), ...Object.keys(b)]);
            for (const k of keys) {
                if ((a[k] ?? '') !== (b[k] ?? '')) return true;
            }
            return false;
        }

        // Initial baseline when modal opens
        const initial = snapshot();

        // Enable/disable save button
        function updateButton() {
            const cur = snapshot();
            const dirty = different(initial, cur);
            saveBt.disabled = !dirty;
            saveBt.setAttribute('aria-disabled', String(!dirty));
        }

        // Watch for any changes
        form.querySelectorAll('input, textarea, select').forEach((el) => {
            ['input','change','blur'].forEach(evt => el.addEventListener(evt, updateButton));
        });
        // Run once on load
        updateButton();

        // Block submit if nothing changed (and show a small note)
        const topMsg = document.getElementById('activityEditTopMsg');
        form.addEventListener('submit', (e) => {
            const cur = snapshot();
            if (!different(initial, cur)) {
                e.preventDefault();
                if (topMsg) {
                    topMsg.style.display = 'block';
                    topMsg.textContent = '<?= h(__('No changes to save.')) ?>';
                }
            }
        });
    })();
</script>
<style>
    /* 3-up row for date/start/finish, location spans full row below */
    #activityEditModal .rf-schedule-grid{
        display: grid !important;
        grid-template-columns: minmax(220px,1fr) minmax(160px,.8fr) minmax(160px,.8fr);
        gap: 16px 20px;
        align-items: end;
        margin-top: 12px;
    }
    #activityEditModal .rf-schedule-grid .loc{ grid-column: 1 / -1; }

    /* Time inputs match other inputs and are full width */
    #activityEditModal input[type="time"].time-input{
        width: 100%;
        min-height: 42px;
        padding: 8px 12px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        background-color: #fff;
        font-size: 1rem;
        line-height: 1.25;
    }
    #activityEditModal input[type="time"].time-input:hover{ border-color:#d1d5db; }
    #activityEditModal input[type="time"].time-input:focus,
    #activityEditModal input[type="time"].time-input:focus-visible{
        outline: none;
        border-color:#7c3aed;
        box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }

    /* Responsive collapse */
    @media (max-width: 900px){
        #activityEditModal .rf-schedule-grid{ grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 640px){
        #activityEditModal .rf-schedule-grid{ grid-template-columns: 1fr; }
    }
    #activityEditModal .rf-schedule-grid .loc { grid-column: 1 / -1 !important; }

    /* Hard-override the global rf-field cap for Location */
    #activityEditModal .rf-schedule-grid .loc.loc--wide .rf-field {
        max-width: none !important;
        width: 100% !important;
        flex: 1 1 auto !important;
    }

    /* And make the actual input fill the wrapper */
    #activityEditModal .rf-schedule-grid .loc.loc--wide .rf-field .rf-input {
        max-width: none !important;
        width: 100% !important;
    }
    #activityEditModal .rf-actions .rf-btn[disabled] {
        opacity: .5;
        cursor: not-allowed;
        pointer-events: none;
    }
</style>



