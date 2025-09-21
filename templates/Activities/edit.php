<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var \Cake\Collection\CollectionInterface|array $goals
 * @var \Cake\Collection\CollectionInterface|array $participants
 * @var array|string|null $backUrl
 * @var bool $currentGoalInactive
 */

$this->assign('title', __('Edit Activity'));

$identity = $this->request->getAttribute('identity');
$authz    = $this->request->getAttribute('authorization');

// Inline, helper-free permission check
$can = function (string $ability, $resource) use ($authz, $identity): bool {
    if (!$authz || !$identity || !is_object($resource)) return false;
    return (bool)$authz->can($identity, $ability, $resource);
};

$role    = strtolower((string)($identity?->get('role') ?? ''));
$isSW    = $role === 'supportworker';
$isAdmin = $role === 'admin';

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

// Status options
$statusOptions = [
    'scheduled'   => __('Scheduled'),
    'in_progress' => __('In Progress'),
    'done'        => __('Done'),
    'cancelled'   => __('Cancelled'),
];

// Resolve participant label for read-only display
$participantLabel = '';
if (!empty($activity->participant_id) && is_array($participants) && isset($participants[$activity->participant_id])) {
    $participantLabel = (string)$participants[$activity->participant_id];
}
?>
<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $back,
            ['escape' => false, 'class' => 'rf-back-link']
        ) ?>
        <h1 class="rf-title"><?= __('Edit Activity') ?></h1>
        <button type="submit" form="activityForm" class="btn rf-btn primary"><?= __('Save changes') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($activity, ['id' => 'activityForm', 'class' => 'rf-form']) ?>

        <?php
        // goal_id may be restricted/augmented dynamically; make sure FormProtection allows it.
        $this->Form->unlockField('goal_id');
        ?>

        <!-- Author -->
        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <div class="rf-locked">
                    <strong><?= __('Recorded by:') ?></strong>
                    <span class="muted">
                        <?= h($identity?->get('first_name') ?: $identity?->get('email') ?: 'You') ?>
                        (<?= __('Account #{0}', (int)$identity?->get('id')) ?>)
                    </span>
                </div>
            </div>
        </div>

        <!-- Title / Status -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('title', __('Title*')) ?>
                <?= $this->Form->control('title', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('e.g. Swimming session'),
                    'maxlength'   => 120,
                    'required'    => true,
                    'class'       => 'rf-input',
                ]) ?>
                <small class="char-hint" data-for="title"></small>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('status', __('Status*')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('status', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $statusOptions,
                        'required'=> true,
                    ]) ?>
                    <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>
        </div>

        <!-- Participant + Goal -->
        <div class="rf-row rf-gap">
            <!-- Participant (locked) -->
            <div class="rf-col rf-col-6">
                <?= $this->Form->hidden('participant_id', ['value' => (int)$activity->participant_id]) ?>
                <label class="rf-label"><?= __('Participant*') ?></label>
                <div class="rf-locked">
                    <strong>
                        <?= h($participants[$activity->participant_id] ?? ('#' . (int)$activity->participant_id)) ?>
                    </strong>
                </div>
            </div>

            <!-- Support worker (locked display) -->
            <div class="rf-col rf-col-6">
                <label class="rf-label"><?= __('Support Worker') ?></label>
                <div class="rf-locked">
                    <strong><?= h($identity?->get('first_name') . ' ' . $identity?->get('last_name')) ?></strong>
                    <span class="muted"><?= __('Locked to your account') ?></span>
                </div>
            </div>

            <!-- Goal (editable) -->
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('goal_id', __('Goal*')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('goal_id', [
                        'type'     => 'select',
                        'label'    => false,
                        'options'  => $goals, // active goals + current inactive one (if any)
                        'empty'    => false,
                        'class'    => 'rf-input',
                        // No per-option disabling needed because we only ever include one inactive (the current) for display.
                        // Changing away from it removes it from the list on next load.
                    ]) ?>
                    <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" />
                </div>
                <?php if (!empty($currentGoalInactive)): ?>
                    <small class="muted">
                        <?= __('This goal is inactive. You can keep it for history, but you cannot switch to another inactive goal.') ?>
                    </small>
                <?php endif; ?>
            </div>
        </div>

        <!-- Is Milestone / Activity date -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-4">
                <?= $this->Form->label('is_milestone', __('Is Milestone?')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('is_milestone', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => [0 => __('No'), 1 => __('Yes')],
                    ]) ?>
                    <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>

            <div class="rf-col rf-col-4">
                <?= $this->Form->label('activity_date', __('Activity date*')) ?>
                <?= $this->Form->control('activity_date', [
                    'type'     => 'date',
                    'id'       => 'activity_date',
                    'label'    => false,
                    'required' => true,
                    'class'    => 'rf-input',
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
        </div>

        <!-- Location -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('location', __('Location')) ?>
                <?= $this->Form->control('location', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('e.g. Community pool, Library, Home visit'),
                    'maxlength'   => 120,
                    'class'       => 'rf-input',
                ]) ?>
                <small class="char-hint" data-for="location"></small>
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
                    'placeholder' => __('Add notes about the activity…'),
                    'class'       => 'rf-textarea',
                ]) ?>
                <small class="char-hint" data-for="description"></small>
            </div>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(
                __('Cancel'),
                $backUrl,
                ['class' => 'btn rf-btn']
            ) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Save changes') ?></button>
        </div>

        <?= $this->Form->end() ?>

        <?php if ($can('delete', $activity)) : ?>
            <div class="rf-actions" style="margin-top:1rem">
                <?= $this->Form->postLink(
                    __('Delete'),
                    ['action' => 'delete', $activity->id, '?' => $this->request->getQueryParams() ],
                    ['confirm' => __('Are you sure you want to delete # {0}?', $activity->id)]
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

<!-- 4-digit year guard -->
<script>
    (function(){
        const input = document.getElementById('activity_date');
        if (!input) return;
        function checkYear(){
            const v = input.value || "";
            const y = v.split('-')[0] || "";
            const n = parseInt(y, 10);
            if (v && (!/^\d{4}$/.test(y) || isNaN(n) || n < 1000 || n > 9999)) {
                input.setCustomValidity('<?= __('Year must be exactly 4 digits (1000–9999).') ?>');
            } else {
                input.setCustomValidity('');
            }
        }
        input.addEventListener('input', checkYear);
        input.addEventListener('blur',  checkYear);
        checkYear();
    })();
</script>
