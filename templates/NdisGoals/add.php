<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 * @var array $backUrl
 */
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();

$this->assign('title', __('Add NDIS Goal'));

/**
 * Form templates:
 *  - inputContainer puts ONLY the control inside (no label) so labels render once
 *  - simple, thin inputs to match the reference
 */
$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
]);
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', [
                'alt' => __('Back'),
                'class' => 'rf-back-icon'
            ]),
            $backUrl ?? ['action' => 'index'],
            ['escape' => false, 'class' => 'rf-back-link']
        ) ?>

        <h1 class="rf-title"><?= __('New goal') ?></h1>

        <button type="submit" form="goalForm" class="btn rf-btn primary"><?= __('Create') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($ndisGoal, ['id' => 'goalForm']) ?>

        <!-- ROW 1: full-width Title (like referral form) -->
        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('title', __('Title'), ['class' => 'rf-label']) ?>
                <?= $this->Form->text('title', [
                    'placeholder' => __('E.g. Improve swimming skills'),
                    'class' => 'rf-input'
                ]) ?>
            </div>
        </div>

        <!-- ROW 2: full-width Description -->
        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('description', __('Description'), ['class' => 'rf-label']) ?>
                <?= $this->Form->textarea('description', [
                    'rows' => 4,
                    'placeholder' => __('Add more details…'),
                    'class' => 'rf-textarea'
                ]) ?>
            </div>
        </div>

        <!-- ROW 3: 3-up like the bottom row of the reference -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-4">
                <?= $this->Form->label('status', __('Status'), ['class' => 'rf-label']) ?>
                <?= $this->Form->select('status', [
                    'planned'     => __('Not Started'),
                    'in_progress' => __('In Progress'),
                    'on_hold'     => __('On Hold'),
                    'completed'   => __('Completed'),
                ], ['class' => 'rf-input']) ?>
            </div>

            <div class="rf-col rf-col-4">
                <?= $this->Form->label('target_date', __('Target date'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('target_date', [
                    'type'  => 'date',
                    'label' => false,
                    'empty' => true,
                    'min'   => $today->format('Y-m-d'),
                    'class' => 'rf-input'
                ]) ?>
            </div>

            <div class="rf-col rf-col-4">
                <?= $this->Form->label('difficulty', __('Difficulty'), ['class' => 'rf-label']) ?>
                <?= $this->Form->select('difficulty', [
                    'easy'   => __('Easy'),
                    'medium' => __('Medium'),
                    'hard'   => __('Hard'),
                ], ['class' => 'rf-input']) ?>
            </div>
        </div>

        <!-- Optional: participant picker (kept simple, same style) -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-12">
                <?php if (!empty($lockedParticipant)): ?>
                    <?= $this->Form->hidden('participant_id', ['value' => $lockedParticipant->id]) ?>
                    <div class="rf-locked">
                        <strong><?= h($lockedParticipant->first_name . ' ' . $lockedParticipant->last_name) ?></strong>
                        <span class="muted">#<?= (int)$lockedParticipant->id ?></span>
                    </div>
                <?php else: ?>
                    <?= $this->Form->label('participant_id', __('Participant'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->select('participant_id', $participants, [
                        'empty' => __('Select participant'),
                        'class' => 'rf-input'
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(__('Cancel'), $backUrl ?? ['action' => 'index'], ['class' => 'btn rf-btn']) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>
