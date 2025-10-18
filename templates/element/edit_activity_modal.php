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
                <?= $this->Html->image('close.png', ['alt' => '']) ?>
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
                            <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" />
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
                        <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" />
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
                        <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" />
                    </div>
                </div>
            </div>

            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('description', __('Description')) ?>
                    <?= $this->Form->control('description', [
                        'type'        => 'textarea',
                        'label'       => false,
                        'rows'        => 4,
                        'maxlength'   => 400,
                        'placeholder' => __('What happened? What was worked on?'),
                        'class'       => 'rf-textarea',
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
                        'required'=>true,'class'=>'rf-input','max'=>'9999-12-31',
                    ]) ?>
                </div>

                <div>
                    <?= $this->Form->label('start_time', __('Start Time')) ?>
                    <?= $this->Form->control('start_time', [
                        'type'      => 'time',
                        'label'     => false,
                        'class'     => 'time-input',
                        'step'      => 60,                 // minutes only
                        'inputmode' => 'numeric',
                        // force HH:MM (no seconds) when populating from entity
                        'value'     => $activity->start_time ? $activity->start_time->format('H:i') : null,
                    ]) ?>
                </div>

                <div>
                    <?= $this->Form->label('finish_time', __('Finish Time')) ?>
                    <?= $this->Form->control('finish_time', [
                        'type'      => 'time',
                        'label'     => false,
                        'class'     => 'time-input',
                        'step'      => 60,                 // minutes only
                        'inputmode' => 'numeric',
                        // force HH:MM (no seconds) when populating from entity
                        'value'     => $activity->finish_time ? $activity->finish_time->format('H:i') : null,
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
        // --- character counters ---
        function updateCharHint(el) {
            const max = parseInt(el.getAttribute('maxlength') || '0', 10);
            if (!max) return;
            const name = el.getAttribute('name');
            const hint = document.querySelector(
                `#activityEditModal .char-hint[data-for="${name}"]`
            );
            if (!hint) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            const remaining = max - el.value.length;
            hint.textContent = `${remaining} <?= __('characters remaining') ?>`;
            hint.classList.toggle('too-long', remaining < 0);
        }

        document
            .querySelectorAll('#activityEditModal input[maxlength], #activityEditModal textarea[maxlength]')
            .forEach((el) => {
                ['input', 'paste', 'change'].forEach((evt) =>
                    el.addEventListener(evt, () => updateCharHint(el))
                );
                updateCharHint(el);
            });

        // --- date safety (cap 4-digit year) ---
        (function () {
            const ad = document.getElementById('activity_date_modal');
            if (!ad) return;
            ad.setAttribute('max', ad.getAttribute('max') || '9999-12-31');
            function clampYearTo4(el) {
                let v = el.value || '';
                if (!v) return;
                if (/[\/.]/.test(v)) {
                    const m = v.match(/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4,})$/);
                    if (m) {
                        el.value = `${String(m[3]).slice(0, 4)}-${String(m[2]).padStart(2, '0')}-${String(m[1]).padStart(2, '0')}`;
                        return;
                    }
                    el.value = v.replace(/([\/.])(\d{4})\d+$/, '$1$2');
                    return;
                }
                if (v.includes('-')) {
                    el.value = v.replace(
                        /^(\d{4,})-(\d{1,2})-(\d{1,2})$/,
                        (m, y, mo, d) => `${String(y).slice(0, 4)}-${String(mo).padStart(2, '0')}-${String(d).padStart(2, '0')}`
                    );
                    return;
                }
                el.value = v.replace(/(\d{4})\d+/, '$1');
            }
            ad.addEventListener('input', () => clampYearTo4(ad));
            ad.addEventListener('blur', () => clampYearTo4(ad));
            ad.addEventListener('change', () => clampYearTo4(ad));
            clampYearTo4(ad);
        })();

        // --- normalize time inputs: step=60 and strip :ss if present ---
        document
            .querySelectorAll('#activityEditModal input[type="time"]')
            .forEach((el) => {
                el.setAttribute('step', '60');
                const trimSeconds = () => {
                    if (/^\d{2}:\d{2}:\d{2}/.test(el.value)) el.value = el.value.slice(0, 5);
                };
                trimSeconds();
                el.addEventListener('change', trimSeconds);
                el.addEventListener('input', trimSeconds);
            });

        // --- submit via AJAX -> JSON (tolerant to non-JSON success) ---
        const form = document.getElementById('activityEditForm');
        const topMsg = document.getElementById('activityEditTopMsg');

        function showSummary(msg, kind = 'error') {
            if (!topMsg) return;
            topMsg.className = 'rf-error-summary' + (kind === 'error' ? '' : ' toast--success');
            topMsg.style.display = 'block';
            topMsg.textContent = msg;
        }

        function clearErrors() {
            if (topMsg) {
                topMsg.style.display = 'none';
                topMsg.textContent = '';
            }
            form?.querySelectorAll('.rf-field.error').forEach((el) => el.classList.remove('error'));
            form?.querySelectorAll('.rf-error').forEach((el) => el.remove());
        }

        // NEW: flatten any Cake validation error shape into an array of strings
        function flattenErrorMessages(msgs) {
            if (msgs == null) return [];
            if (Array.isArray(msgs)) return msgs.flatMap(flattenErrorMessages);
            if (typeof msgs === 'object') return Object.values(msgs).flatMap(flattenErrorMessages);
            return [String(msgs)];
        }

        function applyErrors(errs) {
            if (!errs) return;
            Object.entries(errs).forEach(([field, msgs]) => {
                const input = form.querySelector(`[name="${field}"]`);
                const target = input || form.querySelector(`#${field}`);
                if (!target) return;

                const wrap = target.closest('.rf-field') || target.parentElement;
                wrap?.classList.add('error');

                const div = document.createElement('div');
                div.className = 'rf-error';

                const lines = flattenErrorMessages(msgs);
                div.textContent = lines.length ? lines.join(' ') : '<?= h(__('Please fix this field.')) ?>';

                wrap?.appendChild(div);
            });
        }

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors();

            try {
                const csrfToken = document.querySelector('meta[name="csrfToken"]')?.getAttribute('content') || '';
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json', // prefer JSON; tolerate non-JSON success
                        'X-CSRF-Token': csrfToken
                    },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });

                const raw = await res.text();

                // 422: validation
                if (res.status === 422) {
                    let data = {};
                    try { data = JSON.parse(raw); } catch {}
                    if (data.errors) applyErrors(data.errors);

                    const msg = data.message
                        || '<?= h(__('The activity could not be saved. Please, try again.')) ?>';
                    showSummary(msg);
                    return;
                }

                // 2xx: success → try JSON; if parsing fails, treat as success and reload
                if (res.ok) {
                    try {
                        const data = JSON.parse(raw);
                        if (data && data.success) {
                            const modal = document.getElementById('activityEditModal');
                            const MS = window.ModalStack || {};
                            if (typeof MS.close === 'function') MS.close(modal);
                            else if (modal) modal.style.display = 'none';
                            window.location.assign(data.redirect || window.location.href);
                            return;
                        }
                    } catch {
                        // Non-JSON body (e.g. warnings printed) → consider it saved
                        const modal = document.getElementById('activityEditModal');
                        const MS = window.ModalStack || {};
                        if (typeof MS.close === 'function') MS.close(modal);
                        else if (modal) modal.style.display = 'none';
                        window.location.reload();
                        return;
                    }
                    // JSON parsed but no success flag → fallback to reload
                    const modal = document.getElementById('activityEditModal');
                    const MS = window.ModalStack || {};
                    if (typeof MS.close === 'function') MS.close(modal);
                    else if (modal) modal.style.display = 'none';
                    window.location.reload();
                    return;
                }

                // Other non-2xx: try to show field + summary messages
                try {
                    const data = JSON.parse(raw);
                    if (data.errors) applyErrors(data.errors);
                    showSummary(data.message || '<?= h(__('The activity could not be saved. Please, try again.')) ?>');
                } catch {
                    showSummary('<?= h(__('The activity could not be saved. Please, try again.')) ?>');
                }
            } catch {
                showSummary('<?= h(__('Network error. Please try again.')) ?>');
            }
        });
    })();
</script>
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



