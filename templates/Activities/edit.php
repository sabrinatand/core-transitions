<?php
/**
 * Merged: Edit Activity
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var array<int,string> $goals                          // active goals + current inactive (labeled) if applicable
 * @var array<int,string> $participants                   // for locked participant label
 * @var \Cake\Collection\CollectionInterface|array $milestones
 * @var \Cake\Collection\CollectionInterface|array $supportWorkers
 * @var array<string,mixed>|string|null $backUrl
 * @var bool $currentGoalInactive
 * @var bool $isAdmin
 * @var array<int,string> $assignedSw                     // ONLY SWs assigned to this participant (for Admin select)
 * @var string $currentSupportWorkerName                  // Display name of currently assigned SW
 */

$this->assign('title', __('Edit Activity'));

$identity = $this->request->getAttribute('identity');
$authz    = $this->request->getAttribute('authorization');

// Inline permission check helper
$can = function (string $ability, $resource) use ($authz, $identity): bool {
    if (!$authz || !$identity || !is_object($resource)) return false;
    return (bool)$authz->can($identity, $ability, $resource);
};

$role    = strtolower((string)($identity?->get('role') ?? ''));
$isSW    = $role === 'supportworker';

$back = $backUrl ?? ['action' => 'index'];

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
    'on_hold'   => __('On Hold'),
];

// Resolve participant/goal display labels
$participantLabel = '';
if (!empty($activity->participant_id) && is_array($participants) && isset($participants[$activity->participant_id])) {
    $participantLabel = (string)$participants[$activity->participant_id];
}
$goalLabel = '';
if (!empty($activity->goal_id) && is_array($goals) && isset($goals[$activity->goal_id])) {
    $goalLabel = (string)$goals[$activity->goal_id];
}
?>
<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $back,
            ['escape' => false, 'class' => 'rf-back-link', 'aria-label' => __('Back')]
        ) ?>
        <h1 class="rf-title"><?= __('Edit Activity') ?></h1>
        <button type="submit" form="activityForm" class="btn rf-btn primary"><?= __('Save changes') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($activity, ['id' => 'activityForm', 'class' => 'rf-form', 'novalidate' => true]) ?>

        <?php
        // Dynamic fields may be modified via client logic; unlock to satisfy FormProtection
        $this->Form->unlockField('goal_id');
        $this->Form->unlockField('account_id');
        ?>

        <!-- Recorded by -->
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

        <!-- Support Worker / Participant -->
        <div class="rf-row rf-gap">
            <!-- Support Worker -->
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('account_id', __('Support Worker')) ?>
                <?php if (!empty($isAdmin)) : ?>
                    <div class="rf-select-wrapper">
                        <?= $this->Form->control('account_id', [
                            'type'     => 'select',
                            'label'    => false,
                            'options'  => !empty($assignedSw) ? $assignedSw : ($supportWorkers ?? []),
                            'empty'    => empty($assignedSw ?? []) && empty($supportWorkers ?? []) ? __('No available support workers') : false,
                            'value'    => $activity->account_id,
                            'class'    => 'rf-input',
                            'required' => true,
                        ]) ?>
                        <img src="<?= $this->Url->image('icons/dropdown.png') ?>" alt="" class="rf-select-icon" />
                    </div>
                    <?php if (!empty($assignedSw)) : ?>
                        <small class="muted"><?= __('Only support workers assigned to this participant are available.') ?></small>
                    <?php endif; ?>
                <?php else: ?>
                    <?= $this->Form->hidden('account_id', ['value' => (int)$activity->account_id]) ?>
                    <div class="rf-locked">
                        <strong><?= h($currentSupportWorkerName ?: ('#' . (int)$activity->account_id)) ?></strong>
                        <span class="muted"><?= __('Locked to the assigned support worker') ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Participant (locked for edit) -->
            <div class="rf-col rf-col-6">
                <?= $this->Form->hidden('participant_id', ['value' => (int)$activity->participant_id]) ?>
                <label class="rf-label"><?= __('Participant*') ?></label>
                <div class="rf-locked">
                    <strong><?= h($participantLabel ?: ('#' . (int)$activity->participant_id)) ?></strong>
                </div>
            </div>
        </div>

        <!-- Goal (locked label) / Title -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->hidden('goal_id', ['value' => (int)$activity->goal_id]) ?>
                <label class="rf-label"><?= __('Goal*') ?></label>
                <div class="rf-locked">
                    <strong><?= h($goalLabel ?: __('(unknown goal)')) ?></strong>
                </div>
                <?php if (!empty($currentGoalInactive)) : ?>
                    <small class="muted">
                        <?= __('The currently linked goal is inactive. You may keep it for history, but you can only switch to an active goal.') ?>
                    </small>
                <?php endif; ?>
            </div>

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

        <!-- Status / Is Milestone -->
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
                    ]) ?>
                    <img src="<?= $this->Url->image('icons/dropdown.png') ?>" alt="" class="rf-select-icon" />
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
                    <img src="<?= $this->Url->image('icons/dropdown.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>
        </div>

        <!-- Description -->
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

        <!-- Date / Times / Location -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-4">
                <?= $this->Form->label('activity_date', __('Activity date*')) ?>
                <?= $this->Form->control('activity_date', [
                    'type'     => 'date',
                    'id'       => 'activity_date',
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
                    'class' => 'rf-input',
                ]) ?>
            </div>

            <div class="rf-col rf-col-2">
                <?= $this->Form->label('finish_time', __('Finish Time')) ?>
                <?= $this->Form->control('finish_time', [
                    'type'  => 'time',
                    'label' => false,
                    'class' => 'rf-input',
                ]) ?>
            </div>

            <div class="rf-col rf-col-4">
                <?= $this->Form->label('location', __('Location')) ?>
                <?= $this->Form->control('location', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('e.g., Community Pool, Library, Home visit'),
                    'class'       => 'rf-input',
                    'maxlength'   => 120,   // keep your original max (server version)
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                ]) ?>
                <small class="char-hint" data-for="location"></small>
            </div>
        </div>

        <!-- Goal / Milestone (explicit milestone picker retained) -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('milestone_id', __('Milestone')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('milestone_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $milestones ?? [],
                        'empty'   => __('— None —'),
                    ]) ?>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(__('Cancel'), $back, ['class' => 'btn rf-btn']) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Save changes') ?></button>
        </div>

        <?= $this->Form->end() ?>

        <?php if ($can('delete', $activity)) : ?>
            <div class="rf-actions" style="margin-top:1rem">
                <?= $this->Form->postLink(
                    __('Delete'),
                    ['action' => 'delete', $activity->id, '?' => $this->request->getQueryParams()],
                    ['confirm' => __('Are you sure you want to delete # {0}?', $activity->id), 'class' => 'btn rf-btn danger-soft']
                ) ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Character counter -->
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

<!-- Activity date: clamp year to 4 digits; accept pasted DD/MM/YYYY -->
<script>
    (function(){
        const ad = document.getElementById('activity_date');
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
                    return;
                }
                el.value = v.replace(/([\/.])(\d{4})\d+$/, '$1$2');
                return;
            }

            if (v.includes('-')) {
                el.value = v.replace(
                    /^(\d{4,})-(\d{1,2})-(\d{1,2})$/,
                    (m, y, mo, d) => `${String(y).slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`
                );
                return;
            }

            el.value = v.replace(/(\d{4})\d+/, '$1');
        }

        function yearInfo() {
            const val = ad.value || '';
            const dash = val.indexOf('-');
            const yearText = dash === -1 ? val : val.slice(0, dash);
            const yearDigits = (yearText.match(/\d/g) || []).length;
            return { yearText, yearDigits, dash };
        }
        function caretInYear() {
            const pos = ad.selectionStart ?? 0;
            const { dash } = yearInfo();
            return dash === -1 ? pos <= 4 : pos <= dash;
        }

        ad.addEventListener('beforeinput', (e) => {
            if (!e.inputType || !e.inputType.startsWith('insert')) return;
            const selStart = ad.selectionStart ?? 0;
            const selEnd   = ad.selectionEnd ?? 0;
            if (selStart !== selEnd) return;
            const { yearDigits } = yearInfo();
            if (caretInYear() && yearDigits >= 4) e.preventDefault();
        });

        ad.addEventListener('keydown', (e) => {
            const allowed = ['Backspace','Delete','ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End','Tab','Escape','Enter'];
            const meta = e.ctrlKey || e.metaKey || e.altKey;
            if (allowed.includes(e.key) || meta) return;
            const printable = e.key.length === 1;
            if (!printable) return;
            const selStart = ad.selectionStart ?? 0;
            const selEnd   = ad.selectionEnd ?? 0;
            if (selStart !== selEnd) return;
            const { yearDigits } = yearInfo();
            if (caretInYear() && yearDigits >= 4) e.preventDefault();
        });

        ad.addEventListener('input',  () => clampYearTo4(ad));
        ad.addEventListener('blur',   () => clampYearTo4(ad));
        ad.addEventListener('change', () => clampYearTo4(ad));
        clampYearTo4(ad);
    })();
</script>
