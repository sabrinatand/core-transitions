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
 * @var string|null $minDate
 * @var string|null $maxDate
 */

$identity = $this->request->getAttribute('identity');
$role     = strtolower((string)($identity?->get('role') ?? ''));
$isSW     = $role === 'supportworker';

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

// ONLY the two valid statuses the backend accepts.
$statusOptions = [
    'scheduled' => __('Scheduled'),
    'done'      => __('Completed'),
];

// Resolve participant/goal labels
$participantLabel = (isset($participants[$activity->participant_id]))
    ? (string)$participants[$activity->participant_id]
    : ('#' . (int)$activity->participant_id);
$goalLabel = (isset($goals[$activity->goal_id]))
    ? (string)$goals[$activity->goal_id]
    : __('(unknown goal)');

// Ensure FP won’t complain when SW/admin logic swaps these
$this->Form->unlockField('goal_id');
$this->Form->unlockField('account_id');

// Build action URL with ?modal=1 and optional back URL (like Add Activity)
$actionUrl = [
    'controller' => 'Activities',
    'action'     => 'edit',
    $activity->id,
    '?' => array_filter([
        'modal' => 1,
        'back'  => $backUrl,
    ], static function ($v) {
        return $v !== null && $v !== '';
    }),
];
?>
<div id="activityEditModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="width: 980px !important; max-width: 96vw;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Edit Activity') ?></h2>
            <button
                type="button"
                class="modal-close ico-btn"
                data-close-modal="activityEditModal"
                aria-label="<?= h(__('Close')) ?>"
                title="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
            </button>
        </header>

        <div class="modal-body">
            <div id="activityEditTopMsg"
                 class="rf-error-summary"
                 style="display:none;color:#b91c1c;font-weight:600;background:transparent;border:0;padding:0;margin:0 0 12px;">
            </div>

            <?= $this->Form->create($activity, [
                'url'        => $actionUrl,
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
                            'type'         => 'select',
                            'label'        => false,
                            'options'      => $statusOptions,
                            'empty'        => false,
                            'class'        => 'rf-input',
                            'required'     => true,
                            'id'           => 'statusSelect',
                            'value'        => $activity->status,               // current DB value
                            'data-initial' => (string)$activity->status,       // baseline for JS dirty-check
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
            <section class="rf-schedule-grid"
                     style="display:grid;grid-template-columns:minmax(220px,1fr) minmax(160px,.8fr) minmax(160px,.8fr);gap:16px 20px;align-items:end;margin-top:12px;">
                <div>
                    <?= $this->Form->label('activity_date', __('Activity date')) ?>
                    <?= $this->Form->control('activity_date', [
                        'type'  => 'date',
                        'id'    => 'activity_date_modal',
                        'label' => false,
                        // optional on edit – user can clear it if needed
                        'class' => 'rf-input',
                        'max'   => $maxDate ?? '9999-12-31',
                    ]) ?>
                </div>

                <div>
                    <?= $this->Form->label('start_time', __('Start Time')) ?>
                    <?= $this->Form->control('start_time', [
                        'type'       => 'time',
                        'label'      => false,
                        'class'      => 'time-input',
                        'step'       => 60,
                        'inputmode'  => 'numeric',
                        'value'      => $activity->start_time ? $activity->start_time->format('H:i') : null,
                        // optional – we enforce ordering in JS if both times are set
                    ]) ?>
                </div>

                <div>
                    <?= $this->Form->label('finish_time', __('Finish Time')) ?>
                    <?= $this->Form->control('finish_time', [
                        'type'       => 'time',
                        'label'      => false,
                        'class'      => 'time-input',
                        'step'       => 60,
                        'inputmode'  => 'numeric',
                        'value'      => $activity->finish_time ? $activity->finish_time->format('H:i') : null,
                        // optional – we enforce ordering in JS if both times are set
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
                            'inputContainer' =>
                                '<div class="rf-field rf-field--wide" style="max-width:none!important;width:100%!important;display:block!important;border:0;">{{content}}</div>'
                        ],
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
        const modal     = document.getElementById('activityEditModal');
        const form      = document.getElementById('activityEditForm');
        const topMsg    = document.getElementById('activityEditTopMsg');
        const submitBtn = modal?.querySelector('.rf-actions button[type="submit"]') || null;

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

        // Validation helpers
        const V = {
            required(name, el, label) { const val = (el.value ?? '').trim(); if (!val) return `${label} is required.`; },
            noAngle(name, el, label)  { const v = el.value || ''; if (/[<>]/.test(v)) return `${label} cannot contain “<” or “>”.`; },
            lengthMax(name, el, label, max){ const v = el.value || ''; if (v.length > max) return `${label} must be ${max} characters or fewer.`; },
            isYmd(v){ return /^\d{4}-\d{2}-\d{2}$/.test(v); },
            cmpYmd(a, b){ if(!this.isYmd(a)||!this.isYmd(b)) return 0; return a<b?-1:a>b?1:0; },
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
                        const r1 = V.required(name, el, label);  if (r1) return r1;
                    }
                    break;
                }
                case 'description': {
                    const r1 = V.required(name, el, label);      if (r1) return r1;
                    const r3 = V.lengthMax(name, el, label, 400); if (r3) return r3;
                    break;
                }
                case 'activity_date': {
                    const v = (el.value || '').trim();
                    // Optional on edit – only validate when user supplies a value.
                    if (!v) return null;

                    const minAttr = el.getAttribute('min') || '';
                    const maxAttr = el.getAttribute('max') || '';

                    if (!V.isYmd(v)) return `${label} must be a valid date.`;
                    if (V.isYmd(minAttr) && V.cmpYmd(v, minAttr) < 0) {
                        return `${label} must be today or later.`;
                    }
                    if (V.isYmd(maxAttr) && V.cmpYmd(v, maxAttr) > 0) {
                        return `${label} is too far in the future.`;
                    }
                    break;
                }
                case 'start_time': {
                    // Optional – pairing + ordering handled in validateTimesPair()
                    return null;
                }
                case 'finish_time': {
                    // Optional – pairing + ordering handled in validateTimesPair()
                    return null;
                }
                default: break;
            }
            return null;
        }

        function validateTimesPair() {
            const s = form.querySelector('[name="start_time"]');
            const f = form.querySelector('[name="finish_time"]');
            if (!s || !f) return;

            clearFieldError(s);
            clearFieldError(f);

            const sVal = (s.value || '').trim();
            const fVal = (f.value || '').trim();

            // Both empty → allowed (schedule is optional)
            if (!sVal && !fVal) {
                return;
            }

            const sm = V.toMinutesHHMM(sVal);
            const fm = V.toMinutesHHMM(fVal);

            // If both provided and parsable, enforce ordering
            if (sm != null && fm != null && fm <= sm) {
                addFieldError(f, 'Finish time must be after start time.');
            }
        }

        function validateAll() {
            clearFieldErrors();
            const inputs = Array.from(form.querySelectorAll('[name]'));
            const messages = [];
            validateTimesPair();
            for (const el of inputs) {
                if (el.name === 'start_time' || el.name === 'finish_time') continue;
                const styleHidden = (el.offsetParent === null) && el.type !== 'hidden';
                if (el.disabled || styleHidden) continue;
                const err = validateField(el);
                if (err) { messages.push(err); addFieldError(el, err); }
            }
            if (messages.length) { showSummary('The activity could not be saved. Please fix the highlighted fields.'); return false; }
            hideSummary(); return true;
        }

        // Enforce HH:MM
        document.querySelectorAll('#activityEditModal input[type="time"]').forEach((el) => {
            el.setAttribute('step', '60');
            const trim = () => { if (/^\d{2}:\d{2}:\d{2}/.test(el.value)) el.value = el.value.slice(0,5); };
            trim(); el.addEventListener('change', trim); el.addEventListener('input', trim);
        });

        // Live validation bindings
        form?.querySelectorAll('input, textarea, select').forEach((el) => {
            ['input','change','blur'].forEach(evt => el.addEventListener(evt, () => {
                if (el.name === 'start_time' || el.name === 'finish_time') { validateTimesPair(); return; }
                const msg  = validateField(el);
                const wrap = el.closest('.rf-field') || el.parentElement;
                wrap?.classList.remove('error');
                wrap?.querySelectorAll('.rf-error.__js').forEach(n => n.remove());
                if (msg) addFieldError(el, msg);
            }));
        });

        // Char counters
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
        document.querySelectorAll('#activityEditModal input[maxlength], #activityEditModal textarea[maxlength]').forEach((el) => {
            ['input','paste','change'].forEach(evt => el.addEventListener(evt, () => updateCharHint(el)));
            updateCharHint(el);
        });

        // Date normalization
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

        // AJAX submit – mirror Add Activity behaviour, but for updates
        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideSummary();
            if (!validateAll()) return;

            clearFieldErrors();

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-disabled', 'true');
            }

            const csrfToken =
                document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';

            // Helper: read ?back= from the form action
            const parseBackFromAction = (actionUrl) => {
                try {
                    const u = new URL(actionUrl, window.location.origin);
                    const v = u.searchParams.get('back');
                    return v ? decodeURIComponent(v) : null;
                } catch {
                    return null;
                }
            };

            // Helper: compute where to go after save
            const computeReturnUrl = (serverData) => {
                if (serverData && serverData.redirect) return serverData.redirect;
                const fromForm = parseBackFromAction(form.action);
                if (fromForm) return fromForm;
                return window.location.href;
            };

            // Helper: infer which page we’re on (participants / activities / ndis goals / other)
            const guessContextFromLocation = () => {
                const p = window.location.pathname.replace(/\/+$/, '');
                if (p.startsWith('/participants')) return 'participants';
                if (p.startsWith('/activities')) return 'activities';
                if (
                    p.startsWith('/ndis-goals') ||
                    p.startsWith('/ndisgoal') ||
                    p.startsWith('/ndis_goals')
                ) return 'ndisgoals';
                return 'other';
            };

            // Fire a cancellable global event so outer pages can intercept navigation
            const fireActivityUpdated = (detailObj) => {
                const detail = detailObj || {};
                if (!detail.redirect) detail.redirect = computeReturnUrl(detailObj || null);
                if (!detail.context) detail.context = guessContextFromLocation();

                const ev = new CustomEvent('activity:updated', {
                    detail,
                    cancelable: true,
                });
                // true → nobody cancelled → we should navigate
                return document.dispatchEvent(ev);
            };

            const closeModal = () => {
                const MS = window.ModalStack || {};
                if (typeof MS.close === 'function') MS.close(modal);
                else if (modal) modal.style.display = 'none';
            };

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json, text/html;q=0.9',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: new FormData(form),
                    credentials: 'same-origin',
                });

                const text = await res.text();
                const ct = (res.headers.get('content-type') || '').toLowerCase();

                // 1) Validation errors
                if (res.status === 422) {
                    let data = {};
                    try { data = JSON.parse(text); } catch {}
                    applyServerErrors(data.errors || null);
                    showSummary(data.message || 'The activity could not be saved. Please, try again.');
                    return;
                }

                // 2) JSON response (success or error)
                if (ct.includes('application/json')) {
                    let data = {};
                    try { data = JSON.parse(text); } catch {}

                    if (data && (data.success || data.updated || data.redirect)) {
                        const shouldNavigate = fireActivityUpdated({
                            activity_id: data.id || data.activity_id || null,
                            redirect: data.redirect || null,
                            message: data.message || null,
                        });

                        closeModal();

                        if (shouldNavigate) {
                            window.location.assign(computeReturnUrl(data));
                        }
                        return;
                    }

                    // JSON but not clear success → treat as error payload
                    applyServerErrors(data.errors || null);
                    showSummary(data.message || 'The activity could not be saved. Please, try again.');
                    return;
                }

                // 3) HTML / redirect-style success
                if (res.redirected || res.ok) {
                    const target = res.url || computeReturnUrl(null);

                    const shouldNavigate2 = fireActivityUpdated({ redirect: target });
                    closeModal();

                    if (shouldNavigate2) {
                        window.location.assign(target);
                    }
                    return;
                }

                // 4) Server error → fall back to full-page reload
                if (res.status >= 500) {
                    closeModal();
                    window.location.assign(computeReturnUrl(null));
                    return;
                }

                // 5) Catch-all
                showSummary('The activity could not be saved. Please, try again.');
            } catch {
                showSummary('Network error. Please try again.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.setAttribute('aria-disabled', 'false');
                }
            }
        });
    })();
</script>

<style>
    #activityEditModal .rf-error.__js { display:block; margin-top:4px; color:#b91c1c; }
    #activityEditModal .rf-schedule-grid{
        display:grid !important;
        grid-template-columns:minmax(220px,1fr) minmax(160px,.8fr) minmax(160px,.8fr);
        gap:16px 20px; align-items:end; margin-top:12px;
    }
    #activityEditModal .rf-schedule-grid .loc{ grid-column:1 / -1; }
    #activityEditModal input[type="time"].time-input{
        width:100%; min-height:42px; padding:8px 12px; border:1px solid #e5e7eb; border-radius:10px; background:#fff; font-size:1rem; line-height:1.25;
    }
    #activityEditModal input[type="time"].time-input:hover{ border-color:#d1d5db; }
    #activityEditModal input[type="time"].time-input:focus,
    #activityEditModal input[type="time"].time-input:focus-visible{
        outline:none; border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }
    @media (max-width:900px){ #activityEditModal .rf-schedule-grid{ grid-template-columns:1fr 1fr; } }
    @media (max-width:640px){ #activityEditModal .rf-schedule-grid{ grid-template-columns:1fr; } }
    #activityEditModal .rf-actions .rf-btn[disabled]{ opacity:.5; cursor:not-allowed; pointer-events:none; }
</style>

<script>
    /* Dirty-check: read directly from controls; never blocks submit */
    (function () {
        const form   = document.getElementById('activityEditForm');
        const saveBt = document.querySelector('#activityEditModal .rf-actions button[type="submit"]');
        const topMsg = document.getElementById('activityEditTopMsg');
        if (!form || !saveBt) return;

        const TRACK = ['title','status','is_milestone','description','activity_date','start_time','finish_time','location','account_id'];

        function readValueByName(name) {
            const el = form.elements.namedItem(name);
            if (!el) return '';
            if (el.tagName === 'SELECT') return el.value ?? '';
            if (el.tagName === 'INPUT' && el.type === 'time') return String(el.value || '').slice(0,5);
            return (el.value ?? '').toString().trim();
        }

        function snapshot() {
            const o = {};
            for (const k of TRACK) o[k] = readValueByName(k);
            return o;
        }

        function different(a, b) {
            for (const k of TRACK) { if ((a[k] ?? '') !== (b[k] ?? '')) return true; }
            return false;
        }

        const initial = (() => {
            const base = snapshot();
            const statusEl = document.getElementById('statusSelect');
            if (statusEl && statusEl.dataset.initial != null) base.status = statusEl.dataset.initial;
            return base;
        })();

        function updateButton() {
            const dirty = different(initial, snapshot());
            saveBt.disabled = !dirty;
            saveBt.setAttribute('aria-disabled', String(!dirty));
        }

        form.querySelectorAll('input, textarea, select').forEach((el) => {
            ['input','change','blur'].forEach(evt => el.addEventListener(evt, updateButton));
        });
        updateButton();

        form.addEventListener('submit', (e) => {
            const dirty = different(initial, snapshot());
            if (!dirty && topMsg) {
                topMsg.style.display = 'block';
                topMsg.textContent = '<?= h(__('No visible changes, saving anyway.')) ?>';
            }
            // Do not preventDefault: allow backend to decide
        });
    })();
</script>


<style>
    #activityEditModal .rf-error.__js{ display:block; margin-top:4px; color:#b91c1c; }
    #activityEditModal .rf-schedule-grid{
        display:grid!important; grid-template-columns:minmax(220px,1fr) minmax(160px,.8fr) minmax(160px,.8fr);
        gap:16px 20px; align-items:end; margin-top:12px;
    }
    #activityEditModal .rf-schedule-grid .loc{ grid-column:1 / -1; }
    #activityEditModal input[type="time"].time-input{
        width:100%; min-height:42px; padding:8px 12px; border:1px solid #e5e7eb; border-radius:10px; background:#fff; font-size:1rem; line-height:1.25;
    }
    #activityEditModal input[type="time"].time-input:hover{ border-color:#d1d5db; }
    #activityEditModal input[type="time"].time-input:focus,
    #activityEditModal input[type="time"].time-input:focus-visible{
        outline:none; border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }
    @media (max-width:900px){ #activityEditModal .rf-schedule-grid{ grid-template-columns:1fr 1fr; } }
    @media (max-width:640px){ #activityEditModal .rf-schedule-grid{ grid-template-columns:1fr; } }
    #activityEditModal .rf-actions .rf-btn[disabled]{ opacity:.5; cursor:not-allowed; pointer-events:none; }
</style>

<style>
    /* Match Add Activity modal: hide custom + native select arrows */
    #activityEditModal .rf-select-wrapper .rf-select-icon {
        display: none;
    }

    #activityEditModal .rf-select-wrapper select.rf-input {
        -webkit-appearance: none;
        -moz-appearance: none;
        appearance: none;
        background-image: none;
        padding-right: 12px;
    }
</style>



