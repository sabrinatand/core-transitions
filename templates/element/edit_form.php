<?php
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();
?>

<?= $this->Form->create($ndisGoal, [
    'url' => ['action' => 'edit', $ndisGoal->id],
    'class' => 'rf-form'
]) ?>
<div class="rf-field">
    <?= $this->Form->control('title', ['label' => __('Title'), 'class' => 'rf-input']) ?>
</div>

<div class="rf-field">
    <?= $this->Form->control('description', ['label' => __('Description'), 'class' => 'rf-textarea']) ?>
</div>

<div class="rf-field">
    <?= $this->Form->control('status', [
        'type' => 'select',
        'options' => [
            'planned'     => __('Not Started'),
            'in_progress' => __('In Progress'),
            'on_hold'     => __('On Hold'),
            'completed'   => __('Completed'),
        ],
        'label' => __('Status'),

    ]) ?>
</div>

<div class="rf-field">
    <?= $this->Form->control('target_date', [
        'type' => 'date',
        'min'  => $today->format('Y-m-d'),
        'label'=> __('Target Date'),
        'class'=> 'rf-input'
    ]) ?>
</div>

<div class="rf-field">
    <?= $this->Form->control('difficulty', [
        'type' => 'select',
        'options' => ['easy'=>'Easy','medium'=>'Medium','hard'=>'Hard'],
        'label'=> __('Difficulty'),
        'class'=> 'rf-input'
    ]) ?>
</div>

<div class="rf-actions">
    <button type="submit" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
    <button type="button" class="btn rf-btn primary" onclick="closeGoalEditModal()"><?= __('Cancel') ?></button>
</div>
<?= $this->Form->end() ?>
