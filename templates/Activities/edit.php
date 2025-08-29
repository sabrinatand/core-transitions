<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var \Cake\Collection\CollectionInterface|array $goals
 * @var \Cake\Collection\CollectionInterface|array $milestones
 * @var \Cake\Collection\CollectionInterface|array $supportWorkers
 * @var \Cake\Collection\CollectionInterface|array $participants
 * @var array|string|null $backUrl
 */

$this->assign('title', __('Edit Activity'));

$identity = $this->request->getAttribute('identity');
$authz    = $this->request->getAttribute('authorization');

// Inline, helper-free permission check
$can = function (string $ability, $resource) use ($authz, $identity): bool {
    if (!$authz || !$identity || !is_object($resource)) {
        return false;
    }
    return (bool)$authz->can($identity, $ability, $resource);
};

// Reuse the same form templates as the Goals edit page
$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}" id="{{id}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);

$back = $backUrl ?? ['action' => 'index'];

$role = strtolower((string)($identity?->get('role') ?? ''));
$isSupportWorker = $role === 'supportworker';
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
        <?= $this->Form->create($activity, ['id' => 'activityForm', 'novalidate' => true, 'class' => 'rf-form']) ?>

        <!-- Participant / Support Worker -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('participant_id', __('Participant*')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('participant_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $participants,
                        'required'=> true,
                        // 'disabled'=> $isSupportWorker, // controller already enforces
                    ]) ?>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('support_worker_id', __('Support worker')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('support_worker_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $supportWorkers,
                        'empty'   => __('— None —'),
                        // 'disabled'=> $isSupportWorker, // controller locks to current SW if needed
                    ]) ?>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>
        </div>

        <!-- Goal / Milestone -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('goal_id', __('Goal*')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('goal_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $goals,
                        'required'=> true,
                    ]) ?>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('milestone_id', __('Milestone')) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->control('milestone_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $milestones,
                        'empty'   => __('— None —'),
                    ]) ?>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>
        </div>

        <!-- When / Location -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('activity_date', __('When*')) ?>
                <?= $this->Form->control('activity_date', [
                    'type'     => 'datetime-local',
                    'label'    => false,
                    'required' => true,
                    'class'    => 'rf-input',
                ]) ?>
            </div>

            <div class="rf-col rf-col-6">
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
                    'maxlength'   => 600,
                    'placeholder' => __('Add notes about the activity…'),
                    'class'       => 'rf-textarea',
                ]) ?>
                <small class="char-hint" data-for="description"></small>
            </div>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(__('Cancel'), $back, ['class' => 'btn rf-btn']) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Save changes') ?></button>
        </div>

        <?= $this->Form->end() ?>

        <!-- Delete moved OUTSIDE the edit form to avoid FormProtection conflicts -->
        <?php if ($can('delete', $activity)) : ?>
            <div class="rf-actions" style="margin-top:1rem">
                <?= $this->Form->postLink(
                    __('Delete'),
                    ['action' => 'delete', $activity->id],
                    ['confirm' => __('Delete this activity?'), 'class' => 'btn rf-btn danger-soft']
                ) ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    (function(){
        // Simple character countdown for any field with a matching .char-hint[data-for="<id>"]
        function updateHint(el){
            if(!el) return;
            const id   = el.getAttribute('id');
            const hint = document.querySelector('.char-hint[data-for="'+id+'"]');
            const max  = parseInt(el.getAttribute('maxlength')||'0',10);
            if(!hint || !max) return;
            const left = Math.max(0, max - (el.value?.length || 0));
            hint.textContent = left + ' <?= __('characters remaining') ?>';
        }
        function bind(id){
            const el = document.getElementById(id);
            if(!el) return;
            ['input','change'].forEach(ev => el.addEventListener(ev, () => updateHint(el)));
            updateHint(el);
        }
        bind('location');
        bind('description');
    })();
</script>
