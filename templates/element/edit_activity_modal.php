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
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}" id="{{id}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);

$statusOptions = [
    'scheduled'   => __('Scheduled'),
    'in_progress' => __('In Progress'),
    'done'        => __('Done'),
    'cancelled'   => __('Cancelled'),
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
                    <?= $this->Form->control('start_time', ['type'=>'time','label'=>false,'class'=>'rf-input']) ?>
                </div>
                <div class="rf-col rf-col-2">
                    <?= $this->Form->label('finish_time', __('Finish Time')) ?>
                    <?= $this->Form->control('finish_time', ['type'=>'time','label'=>false,'class'=>'rf-input']) ?>
                </div>

                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('location', __('Location')) ?>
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
            </div>

            <div class="rf-actions">
                <button type="button" class="btn rf-btn" data-close-modal="activityEditModal"><?= __('Cancel') ?></button>
                <button type="submit" class="btn rf-btn primary"><?= __('Save changes') ?></button>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<script>
    (function(){
        // character counters
        function updateCharHint(el){
            const max = parseInt(el.getAttribute('maxlength')||'0',10);
            if (!max) return;
            const name = el.getAttribute('name');
            const hint = document.querySelector(`#activityEditModal .char-hint[data-for="${name}"]`);
            if (!hint) return;
            if (el.value.length > max) el.value = el.value.slice(0,max);
            const remaining = max - el.value.length;
            hint.textContent = `${remaining} <?= __('characters remaining') ?>`;
            hint.classList.toggle('too-long', remaining < 0);
        }
        document.querySelectorAll('#activityEditModal input[maxlength], #activityEditModal textarea[maxlength]')
            .forEach(el => {
                ['input','paste','change'].forEach(evt=>el.addEventListener(evt, ()=>updateCharHint(el)));
                updateCharHint(el);
            });

        // date safety (cap 4-digit year)
        (function(){
            const ad = document.getElementById('activity_date_modal');
            if (!ad) return;
            ad.setAttribute('max', ad.getAttribute('max') || '9999-12-31');
            function clampYearTo4(el){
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
            ad.addEventListener('input',  ()=>clampYearTo4(ad));
            ad.addEventListener('blur',   ()=>clampYearTo4(ad));
            ad.addEventListener('change', ()=>clampYearTo4(ad));
            clampYearTo4(ad);
        })();

        // submit via AJAX -> JSON
        const form = document.getElementById('activityEditForm');
        const topMsg = document.getElementById('activityEditTopMsg');

        function showSummary(msg, kind='error'){
            if (!topMsg) return;
            topMsg.className = 'rf-error-summary' + (kind==='error' ? '' : ' toast--success');
            topMsg.style.display = 'block';
            topMsg.textContent = msg;
        }
        function clearErrors(){
            topMsg && (topMsg.style.display='none', topMsg.textContent='');
            form?.querySelectorAll('.rf-field.error').forEach(el=>el.classList.remove('error'));
            form?.querySelectorAll('.rf-error').forEach(el=>el.remove());
        }
        function applyErrors(errs){
            if (!errs) return;
            Object.entries(errs).forEach(([field, msgs])=>{
                const input = form.querySelector(`[name="${field}"]`);
                if (!input) return;
                const wrap = input.closest('.rf-field') || input.parentElement;
                wrap?.classList.add('error');
                const div = document.createElement('div');
                div.className = 'rf-error';
                div.textContent = Array.isArray(msgs) ? msgs.join(', ') : String(msgs);
                wrap?.appendChild(div);
            });
        }

        form?.addEventListener('submit', async (e)=>{
            e.preventDefault();
            clearErrors();

            try{
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });

                const raw = await res.text();
                let data = {};
                try { data = JSON.parse(raw); } catch { data = {}; }

                if (!res.ok || !data.success){
                    if (data.errors) applyErrors(data.errors);
                    showSummary(data.message || '<?= h(__('The activity could not be saved. Please, try again.')) ?>');
                    return;
                }

                // success → close modal and navigate to redirect (triggers normal Flash success)
                const modal = document.getElementById('activityEditModal');
                const MS = window.ModalStack || {};
                if (typeof MS.close === 'function') MS.close(modal); else if (modal) modal.style.display='none';
                window.location.assign(data.redirect || window.location.href);

            }catch(_){
                showSummary('<?= h(__('Network error. Please try again.')) ?>');
            }
        });
    })();
</script>

