<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 * ...
 */

$this->assign('title', __('Add Progress Update'));

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
]);

$current = $this->request->getRequestTarget();
$backUrl = $this->request->getQuery('redirect');
if (!is_string($backUrl) || $backUrl === '' || $backUrl === $current) {
    $ref = $this->request->referer(true);
    if (is_string($ref) && $ref !== '' && $ref !== $current) {
        $backUrl = $ref;
    } else {
        $backUrl = ['action' => 'index'];
    }
}
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backUrl,
            ['escape' => false, 'class' => 'rf-back-link', 'rel' => 'prev']
        ) ?>
        <h1 class="rf-title"><?= __('Add Progress Update') ?></h1>
        <button type="submit" form="puForm" class="btn rf-btn primary"><?= __('Create') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($progressUpdate, ['id' => 'puForm']) ?>

        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('participant_id', __('Participant'), ['class' => 'rf-label']) ?>
                <div class="rf-select-wrapper">
                    <?= $this->Form->select('participant_id', $participants, [
                        'empty' => __('Select participant'),
                        'class' => 'rf-input'
                    ]) ?>
                    <?= $this->Html->image('down-arrow.png', [
                        'alt' => '▼',
                        'class' => 'rf-select-icon'
                    ]) ?>
                </div>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('goal_id', __('Goal'), ['class' => 'rf-label']) ?>
                <div class="rf-select-wrapper">
                <?= $this->Form->select('goal_id', $goals, [
                    'empty' => __('Select goal'),
                    'class' => 'rf-input'
                ]) ?>
                <?= $this->Html->image('down-arrow.png', [
                    'alt' => '▼',
                    'class' => 'rf-select-icon'
                ]) ?>
                </div>
            </div>
        </div>

        <!-- Row 2: Milestone + Account -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-6">
                <?= $this->Form->label('milestone_id', __('Milestone'), ['class' => 'rf-label']) ?>
                <div class="rf-select-wrapper">
                <?= $this->Form->select('milestone_id', $milestones, [
                    'empty' => __('Select milestone'),
                    'class' => 'rf-input'
                ]) ?>
                <?= $this->Html->image('down-arrow.png', [
                    'alt' => '▼',
                    'class' => 'rf-select-icon'
                ]) ?>
                </div>
            </div>

            <div class="rf-col rf-col-6">
                <?= $this->Form->label('account_id', __('Account'), ['class' => 'rf-label']) ?>
                <div class="rf-select-wrapper">
                <?= $this->Form->select('account_id', $accounts, [
                    'empty' => __('Select account'),
                    'class' => 'rf-input'
                ]) ?>
                <?= $this->Html->image('down-arrow.png', [
                    'alt' => '▼',
                    'class' => 'rf-select-icon'
                ]) ?>
                </div>
            </div>
        </div>

        <!-- Row 3: Notes (full width) -->
        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('notes', __('Notes'), ['class' => 'rf-label']) ?>
                <?= $this->Form->textarea('notes', [
                    'rows' => 6,
                    'placeholder' => __('Write the update…'),
                    'class' => 'rf-textarea'
                ]) ?>
            </div>
        </div>

        <!-- Actions -->
        <div class="rf-actions">
            <?= $this->Html->link(__('Cancel'), ['action' => 'index'], ['class' => 'btn rf-btn']) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>
