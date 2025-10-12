<?php
/**
 * File: templates/element/edit_activity_modal.php
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var array<int,string> $goals
 * @var array<int,string> $participants
 * @var array<int,string> $assignedSw
 * @var string|null $currentSupportWorkerName
 * @var bool $currentGoalInactive
 * @var bool $isAdmin
 */

$identity = $this->request->getAttribute('identity');
$role     = strtolower((string)($identity?->get('role') ?? ''));
$isSW     = $role === 'supportworker';

/**
 * IMPORTANT: keep id/class/name/type inside {{attrs}} so Cake can inject them.
 * Do NOT hardcode id="{{id}}" etc. or you'll end up with id="".
 */
$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input {{attrs}}/>',
    'textarea'            => '<textarea {{attrs}}>{{value}}</textarea>',
    'select'              => '<select {{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);

$statusOptions = [
    'scheduled'   => __('Scheduled'),
    'in_progress' => __('In Progress'),
    'done'        => __('Done'),
    'cancelled'   => __('Cancelled'),
];

// Resolve labels
$participantLabel = isset($participants[$activity->participant_id])
    ? (string)$participants[$activity->participant_id]
    : ('#' . (int)$activity->participant_id);

$goalLabel = isset($goals[$activity->goal_id])
    ? (string)$goals[$activity->goal_id]
    : __('(unknown goal)');

// Make sure this variable always exists (avoid DebugKit warning dump inside modal)
if (!isset($currentSupportWorkerName) || $currentSupportWorkerName === null) {
    $currentSupportWorkerName = '';
    if (!empty($activity->support_worker)) {
        $fn = trim((string)($activity->support_worker->first_name ?? ''));
        $ln = trim((string)($activity->support_worker->last_name ?? ''));
        $nm = trim($fn . ' ' . $ln);
        $currentSupportWorkerName = $nm !== '' ? $nm : '';
    }
}

$this->Form->unlockField('goal_id');
$this->Form->unlockField('account_id');
?>
<div id="activityEditModal" class="modal-overlay" style="display:none;" data-remove-on-close="true">
    <div class="modal-content" style="width: 980px !important; max-width: 96vw;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Edit Activity') ?></h2>
            <button type="button" class="modal-close ico-btn" data-close-modal="activityEditModal" aria-label="<?= h(__('Close')) ?>">
                <?= $this->Html->image('close.png', ['alt' => '']) ?>
            </button>
        </header>

        <div class="modal-body">
            <!-- inline error/flash area -->
            <div id="activityEditTopMsg" class="rf-error-summary" style="display:none;"></div>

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
                        <div class="rf-select-wrapper" data-select>
                            <?= $this->Form->control('account_id', [
                                'type'     => 'select',
                                'label'    => false,
                                'options'  => $assignedSw ?? [],
                                'empty'    => empty($assignedSw) ? __('No assigned support workers') : false,
                                'value'    => $activity->account_id,
                                'class'    => 'rf-input',
                                'required' => true,
                            ]) ?>
                            <svg class="rf-select-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                                <path d="M5.5 7.5l4.5 5 4.5-5" fill="currentColor"/>
                            </svg>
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
                        'id'          => 'activity-edit-title',
                        'placeholder' => __('e.g., Swimming session with support worker'),
                        'class'       => 'rf-input',
                        'maxlength'   => 60,
                        'required'    => true,
                        'pattern'     => '^[^<>]*$',
                        'title'       => __('Angle brackets are not allowed.'),
                        'spellcheck'  => 'true',
                    ]) ?>
                    <small class="char-hint" data-for="activity-edit-title"></small>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <!-- Status -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('status', __('Status*')) ?>
                    <div class="rf-select-wrapper" data-select>
                        <?= $this->Form->control('status', [
                            'type'     => 'select',
                            'label'    => false,
                            'options'  => $statusOptions,
                            'empty'    => false,
                            'class'    => 'rf-input',
                            'required' => true,
                        ]) ?>
                        <svg class="rf-select-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                            <path d="M5.5 7.5l4.5 5 4.5-5" fill="currentColor"/>
                        </svg>
                    </div>
                </div>

                <!-- Is milestone -->
                <div class="rf-col rf-col-6">
                    <?= $this->Form->label('is_milestone', __('Is Milestone?')) ?>
                    <div class="rf-select-wrapper" data-select>
                        <?= $this->Form->control('is_milestone', [
                            'type'    => 'select',
                            'label'   => false,
                            'options' => [0 => __('No'), 1 => __('Yes')],
                            'empty'   => false,
                            'value'   => $activity->is_milestone ?? 0,
                            'class'   => 'rf-input',
                        ]) ?>
                        <svg class="rf-select-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                            <path d="M5.5 7.5l4.5 5 4.5-5" fill="currentColor"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('description', __('Description')) ?>
                    <?= $this->Form->control('description', [
                        'type'        => 'textarea',
                        'label'       => false,
                        'id'          => 'activity-edit-description',
                        'rows'        => 4,
                        'maxlength'   => 400,
                        'placeholder' => __('What happened? What was worked on?'),
                        'class'       => 'rf-textarea',
                    ]) ?>
                    <small class="char-hint" data-for="activity-edit-description"></small>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('activity_date', __('Activity date*')) ?>
                    <?= $this->Form->control('activity_date', [
                        'type'     => 'date',
                        'id'       => 'activity_date_modal',
                        'label'    => false,
                        'required' => true,
                        'class'    => 'rf-input',
                        'max'      => '9999-12-31',
                    ]) ?>
                </div>

                <div class="rf-col rf-col-2">
                    <?= $this->Form->label('start_time', __('Start Time')) ?>
                    <?= $this->Form->control('start_time', [
                        'type'  => 'time',
                        'label' => false,
                        'class' => 'rf-input'
                    ]) ?>
                </div>
                <div class="rf-col rf-col-2">
                    <?= $this->Form->label('finish_time', __('Finish Time')) ?>
                    <?= $this->Form->control('finish_time', [
                        'type'  => 'time',
                        'label' => false,
                        'class' => 'rf-input'
                    ]) ?>
                </div>

                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('location', __('Location')) ?>
                    <?= $this->Form->control('location', [
                        'type'        => 'text',
                        'label'       => false,
                        'id'          => 'activity-edit-location',
                        'placeholder' => __('e.g., Community Pool, Home visit'),
                        'class'       => 'rf-input',
                        'maxlength'   => 60,
                        'pattern'     => '^[^<>]*$',
                        'title'       => __('Angle brackets are not allowed.'),
                        'spellcheck'  => 'true',
                    ]) ?>
                    <small class="char-hint" data-for="activity-edit-location"></small>
                </div>
            </div>

            <div class="rf-actions">
                <button type="button" class="btn rf-btn" data-close-modal="activityEditModal"><?= __('Cancel') ?></button>
                <button type="submit" class="btn rf-btn primary"><?= __('Save changes') ?></button>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<style>
    /* Scope to this modal only */
    #activityEditModal .rf-select-wrapper { position: relative; }
    #activityEditModal .rf-select-wrapper > select.rf-input {
        -webkit-appearance: none; appearance: none; background: transparent; padding-right: 2.25rem;
    }
    #activityEditModal .rf-select-icon {
        position: absolute; top: 50%; right: .75rem; transform: translateY(-50%);
        width: 16px; height: 16px; pointer-events: none; color: #C9C9C9; opacity: 1;
        transition: color .15s ease, opacity .15s ease;
    }
    #activityEditModal .rf-select-wrapper:hover .rf-select-icon,
    #activityEditModal .rf-select-wrapper.is-focused .rf-select-icon { color: #6B7280; }
    #activityEditModal .char-hint { display:block; margin-top:.25rem; font-size:.85rem; color:#6B7280; min-height:1em; }
    #activityEditModal .char-hint.too-long { color:#b91c1c; }
</style>
<script>
    // Keep tiny UX touches scoped to the modal
    (function(){
        const scope = document.getElementById('activityEditModal');
        if (!scope) return;

        scope.querySelectorAll('.rf-select-wrapper[data-select] > select.rf-input').forEach(sel => {
            const wrap = sel.closest('.rf-select-wrapper');
            if (!wrap) return;
            sel.addEventListener('focus', () => wrap.classList.add('is-focused'));
            sel.addEventListener('blur',  () => wrap.classList.remove('is-focused'));
        });

        // date safety (cap 4-digit year)
        const ad = scope.querySelector('#activity_date_modal');
        function clampYearTo4(el){
            if (!el) return;
            let v = el.value || '';
            if (!v) return;
            if (/[\/.]/.test(v)) {
                const m = v.match(/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4,})$/);
                if (m) { el.value = `${String(m[3]).slice(0,4)}-${String(m[2]).padStart(2,'0')}-${String(m[1]).padStart(2,'0')}`; return; }
                el.value = v.replace(/([\/.])(\d{4})\d+$/, '$1$2'); return;
            }
            if (v.includes('-')) {
                el.value = v.replace(/^(\d{4,})-(\d{1,2})-(\d{1,2})$/, (m,y,mo,d)=>`${String(y).slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`);
                return;
            }
            el.value = v.replace(/(\d{4})\d+/, '$1');
        }
        if (ad){
            ad.setAttribute('max', ad.getAttribute('max') || '9999-12-31');
            ad.addEventListener('input',  ()=>clampYearTo4(ad));
            ad.addEventListener('blur',   ()=>clampYearTo4(ad));
            ad.addEventListener('change', ()=>clampYearTo4(ad));
        }
    })();
</script>
