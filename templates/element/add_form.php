<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 */
use Cake\I18n\FrozenDate;
use Cake\Datasource\EntityInterface;
$today = FrozenDate::today();
$entity = (isset($ndisGoal) && $ndisGoal instanceof EntityInterface)
    ? $ndisGoal
    : null;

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


<?= $this->Form->create($entity, [
    'id'  => 'goalCreateForm',
    'url' => ['controller' => 'NdisGoals', 'action' => 'add', '?' => ['redirect' => $this->request->getRequestTarget()]],
]) ?>

<div class="rf-row">
    <div class="rf-col rf-col-12">
        <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label']) ?>
        <?= $this->Form->control('title', [
            'type' => 'text','label' => false,'maxlength'=>100,'required'=>true,
            'placeholder' => __('E.g. Improve swimming skills')
        ]) ?>
        <small class="char-hint" data-for="title"></small>
    </div>
</div>

<div class="rf-row">
    <div class="rf-col rf-col-12">
        <?= $this->Form->label('description', __('Description'), ['class' => 'rf-label']) ?>
        <?= $this->Form->control('description', [
            'type'=>'textarea','label'=>false,'rows'=>4,'maxlength'=>200,
            'placeholder'=>__('Add more details…')
        ]) ?>
        <small class="char-hint" data-for="description"></small>
    </div>
</div>

<div class="rf-row rf-gap">
    <div class="rf-col rf-col-4">
        <?= $this->Form->label('status', __('Status*'), ['class' => 'rf-label']) ?>
        <?= $this->Form->control('status', [
            'type'=>'select','label'=>false,'required'=>true,'options'=>[
                'planned'=>__('Not Started'),'in_progress'=>__('In Progress'),
                'on_hold'=>__('On Hold'),'completed'=>__('Completed'),
            ]
        ]) ?>
    </div>
    <div class="rf-col rf-col-4">
        <?= $this->Form->label('target_date', __('Target date'), ['class' => 'rf-label']) ?>
        <?= $this->Form->control('target_date', [
            'type'=>'date','label'=>false,'empty'=>true,'min'=>$today->format('Y-m-d')
        ]) ?>
    </div>
    <div class="rf-col rf-col-4">
        <?= $this->Form->label('difficulty', __('Difficulty*'), ['class' => 'rf-label']) ?>
        <?= $this->Form->select('difficulty', [
            'easy'=>__('Easy'),'medium'=>__('Medium'),'hard'=>__('Hard'),
        ], ['required'=>true]) ?>
    </div>
</div>

<div class="rf-row rf-gap">
    <div class="rf-col rf-col-12">
        <?php if (!empty($lockedParticipant)): ?>
            <?= $this->Form->hidden('participant_id', ['value'=>$lockedParticipant->id]) ?>
            <div class="rf-locked">
                <strong><?= h($lockedParticipant->first_name . ' ' . $lockedParticipant->last_name) ?></strong>
                <span class="muted">#<?= (int)$lockedParticipant->id ?></span>
            </div>
        <?php else: ?>
            <?= $this->Form->label('participant_id', __('Participant*'), ['class' => 'rf-label']) ?>
            <?= $this->Form->control('participant_id', [
                'type'=>'select','label'=>false,'required'=>true,'empty'=>__('Select participant'),
                'options'=>$participants
            ]) ?>
        <?php endif; ?>
    </div>
</div>

<div class="rf-actions">
    <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
    <button type="button" class="btn rf-btn primary" data-close-modal="goalCreateModal"><?= __('Cancel') ?></button>
</div>

<?= $this->Form->end() ?>
