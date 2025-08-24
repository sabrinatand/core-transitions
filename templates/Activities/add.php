<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var \Cake\Collection\CollectionInterface|string[] $goals
 * @var \Cake\Collection\CollectionInterface|string[] $milestones
 * @var \Cake\Collection\CollectionInterface|string[] $supportWorkers
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\NdisGoal|null $contextGoal
 * @var array $backUrl
 */
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();
$backSafe = $backUrl
    ?? $this->request->referer(true)
    ?? ($contextGoal
        ? ['controller' => 'NdisGoals', 'action' => 'view', $contextGoal->id]
        : ['controller' => 'Activities', 'action' => 'index']);


$this->assign('title', __('Add Activity'));

/** Reuse the Add Goal form templates */
$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            [
                'escape'   => false,
                'class'    => 'rf-back-link',
                'onclick'  => 'if (window.history.length > 1) { history.back(); return false; }',
                'aria-label' => __('Back')
            ]
        ) ?>
        <h1 class="rf-title"><?= __('New activity') ?></h1>
        <button type="submit" form="activityForm" class="btn rf-btn primary"><?= __('Create') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($activity, ['id' => 'activityForm', 'novalidate' => true]) ?>

        <!-- Goal / Participant (locked if $contextGoal present) -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?php if ($contextGoal): ?>
                    <?= $this->Form->hidden('goal_id', ['value' => $contextGoal->id]) ?>
                    <label class="rf-label"><?= __('Goal*') ?></label>
                    <div class="rf-locked">
                        <strong><?= h($contextGoal->title) ?></strong>
                        <span class="muted">#<?= (int)$contextGoal->id ?></span>
                    </div>
                <?php else: ?>
                    <?= $this->Form->label('goal_id', __('Goal*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('goal_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $goals,
                        'empty'   => __('Select goal'),
                        'class'   => 'rf-input',
                        'required'=> true,
                    ]) ?>
                <?php endif; ?>
            </div>

            <div class="rf-col rf-col-6">
                <?php if ($contextGoal): ?>
                    <?= $this->Form->hidden('participant_id', ['value' => $contextGoal->participant_id]) ?>
                    <label class="rf-label"><?= __('Participant*') ?></label>
                    <div class="rf-locked">
                        <strong>
                            <?= h(trim(($contextGoal->participant->first_name ?? '') . ' ' . ($contextGoal->participant->last_name ?? ''))) ?>
                        </strong>
                        <span class="muted">#<?= (int)$contextGoal->participant_id ?></span>
                    </div>
                <?php else: ?>
                    <?= $this->Form->label('participant_id', __('Participant*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('participant_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $participants,
                        'empty'   => __('Select participant'),
                        'class'   => 'rf-input',
                        'required'=> true,
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
        <?php $statusOptions = [
            'scheduled'   => __('Scheduled'),
            'in_progress' => __('In Progress'),
            'done'        => __('Done'),
            'cancelled'   => __('Cancelled'),
        ]; ?>

        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('title', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('e.g., Swimming session with support worker'),
                    'class'       => 'rf-input',
                    'maxlength'   => 120,
                    'required'    => true,
                ]) ?>
                <small class="char-hint" data-for="title"></small>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('status', __('Status*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('status', [
                    'type'    => 'select',
                    'label'   => false,
                    'options' => $statusOptions,
                    'empty'   => false,     // default is 'done' at DB, but show explicit choice
                    'class'   => 'rf-input',
                    'required'=> true,
                ]) ?>
            </div>
        </div>


        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('milestone_id', __('Milestone'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('milestone_id', [
                    'type'    => 'select',
                    'label'   => false,
                    'options' => $milestones,
                    'empty'   => __('Choose milestone'),
                    'class'   => 'rf-input',
                ]) ?>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('support_worker_id', __('Support Worker'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('support_worker_id', [
                    'type'    => 'select',
                    'label'   => false,
                    'options' => $supportWorkers,
                    'empty'   => __('Assign support worker'),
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
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('location', __('Location'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('location', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('e.g., Community Pool, Home visit'),
                    'class'       => 'rf-input',
                    'maxlength'   => 120,
                ]) ?>
                <small class="char-hint" data-for="location"></small>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('activity_date', __('Activity date*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('activity_date', [
                    'type'     => 'date',
                    'label'    => false,
                    'empty'    => false,
                    // activities may be backdated; drop the min if you want history
                    // 'min'   => $today->format('Y-m-d'),
                    'class'    => 'rf-input',
                    'required' => true,
                ]) ?>
            </div>
        </div>

        <!-- Footer actions -->
        <div class="rf-actions">
            <?= $this->Html->link(
                __('Cancel'),
                $backSafe,
                [
                    'class'   => 'btn rf-btn',
                    'onclick' => 'if (window.history.length > 1) { history.back(); return false; }'
                ]
            ) ?>

            <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>

<script>
    (function(){
        function updateCharHint(el){
            const name = el.getAttribute('name');
            const max  = parseInt(el.getAttribute('maxlength') || '0', 10);
            const hint = document.querySelector(`.char-hint[data-for="${name}"]`);
            if (!hint || !max) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            const remaining = max - el.value.length;
            hint.textContent = `${remaining} characters remaining`;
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
