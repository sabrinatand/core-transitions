<?php
/**
 * File: templates/NdisGoals/edit_form.php
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 */
use Cake\I18n\FrozenDate;
$tomorrow = FrozenDate::tomorrow()->format('Y-m-d');

?>
<div id="goalEditModalContent">
    <?= $this->Form->create($ndisGoal, [
        'url'        => ['action' => 'edit', $ndisGoal->id],
        'class'      => 'rf-form',
        'id'         => 'goalEditForm',
        'novalidate' => true,
    ]) ?>

    <!-- Title -->
    <div class="rf-field">
        <?= $this->Form->label('title', __('Title') . ' <span class="req">*</span>', [
            'class' => 'rf-label', 'for' => 'goal-edit-title', 'escape' => false
        ]) ?>
        <?= $this->Form->control('title', [
            'type'        => 'text',
            'label'       => false,
            'id'          => 'goal-edit-title',
            'class'       => 'rf-input',
            'maxlength'   => 100,
            'required'    => true,
            'pattern'     => '^[^<>]*$',
            'title'       => __('Angle brackets are not allowed.'),
            'spellcheck'  => 'true',
            'placeholder' => __('E.g. Improve swimming skills'),
        ]) ?>
        <small class="char-hint" data-for="goal-edit-title"></small>
    </div>

    <!-- Description -->
    <div class="rf-field">
        <?= $this->Form->label('description', __('Description'), [
            'class' => 'rf-label', 'for' => 'goal-edit-description'
        ]) ?>
        <?= $this->Form->control('description', [
            'type'        => 'textarea',
            'label'       => false,
            'id'          => 'goal-edit-description',
            'class'       => 'rf-textarea',
            'rows'        => 4,
            'maxlength'   => 200,
            'placeholder' => __('Add more details…'),
        ]) ?>
        <small class="char-hint" data-for="goal-edit-description"></small>
    </div>

    <!-- Status -->
    <div class="rf-field">
        <?= $this->Form->label('status', __('Status') . ' <span class="req">*</span>', [
            'class' => 'rf-label', 'for' => 'goal-edit-status', 'escape' => false
        ]) ?>
        <div class="select-wrap">
            <?= $this->Form->control('status', [
                'type'     => 'select',
                'id'       => 'goal-edit-status',
                'label'    => false,
                'class'    => 'form-select', // same class used in Guardian modal
                'required' => true,
                'options'  => [
                    'planned'     => __('Not Started'),
                    'in_progress' => __('In Progress'),
                    'on_hold'     => __('On Hold'),
                    'completed'   => __('Completed'),
                ],
            ]) ?>
            <img src="<?= $this->Url->image('icons/dropdown.png') ?>" alt="" class="rf-select-icon" aria-hidden="true" />
        </div>
    </div>

    <!-- Target Date -->
    <div class="rf-field">
        <?= $this->Form->label('target_date', __('Target Date'), [
            'class' => 'rf-label', 'for' => 'goal-edit-target-date'
        ]) ?>
        <?= $this->Form->control('target_date', [
            'type'  => 'date',
            'id'    => 'goal-edit-target-date',
            'label' => false,
            'empty' => true,
            'min'   => $tomorrow,
            'class' => 'rf-input',
        ]) ?>
    </div>

    <!-- Difficulty -->
    <div class="rf-field">
        <?= $this->Form->label('difficulty', __('Difficulty') . ' <span class="req">*</span>', [
            'class' => 'rf-label', 'for' => 'goal-edit-difficulty', 'escape' => false
        ]) ?>
        <div class="select-wrap">
            <?= $this->Form->control('difficulty', [
                'type'     => 'select',
                'id'       => 'goal-edit-difficulty',
                'label'    => false,
                'class'    => 'form-select',
                'required' => true,
                'options'  => ['easy' => __('Easy'), 'medium' => __('Medium'), 'hard' => __('Hard')],
            ]) ?>
            <img src="<?= $this->Url->image('icons/dropdown.png') ?>" alt="" class="rf-select-icon" aria-hidden="true" />
        </div>
    </div>

    <!-- Actions -->
    <div class="rf-actions">
        <button type="button" class="btn rf-btn" data-close-modal="goalEditModal"
                onclick="if (typeof closeGoalEditModal==='function') closeGoalEditModal();">
            <?= __('Cancel') ?>
        </button>
        <button type="submit" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
    </div>

    <?= $this->Form->end() ?>
</div>
<style>
    /* Guardian-style select for the goal edit modal */
    #goalEditModalContent .select-wrap{ position:relative; }

    /* The select itself: same height, radius, focus ring & padding */
    #goalEditModalContent .form-select{
        display:block;
        width:100%;
        min-height:38px;
        border:1px solid #e5e7eb;
        border-radius:10px;
        background:#fff;
        padding:8px 36px 8px 10px; /* leave space for caret on the right */
        font:inherit; color:inherit;
        appearance:none; -webkit-appearance:none; -moz-appearance:none; /* hide native arrow */
    }

    /* Purple focus ring (matches Guardian Relationship select) */
    #goalEditModalContent .form-select:focus{
        outline:none;
        border-color:#7c3aed;
        box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }

    /* Solid down-arrow caret (same size/position as Guardian) */
    #goalEditModalContent .select-wrap::after{
        content:"";
        position:absolute;
        right:36px;           /* aligns with Guardian/Relationship caret */
        top:50%;
        margin-top:-4px;      /* centers an 8px high triangle */
        width:0; height:0;
        border-left:7px solid transparent;
        border-right:7px solid transparent;
        border-top:8px solid #6b7280; /* grey caret */
        pointer-events:none;
    }

    /* Optional: purple caret while focusing */
    #goalEditModalContent .form-select:focus + .__hack,
    #goalEditModalContent .form-select:focus ~ * {} /* (no-op; keep if you want only the border to change) */
    #goalEditModalContent .form-select:focus ~ .select-wrap::after,
    #goalEditModalContent .select-wrap:focus-within::after{
        border-top-color:#7c3aed;
    }
</style>

