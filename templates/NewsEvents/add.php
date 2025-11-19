<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsEvent $entity
 */

$isEdit = !$entity->isNew();
$this->assign('title', $isEdit ? __('Edit News / Event') : __('Add News / Event'));

$this->Html->css('forms.css', ['block' => true]);

$backSafe = $this->request->referer(true) ?: ['action' => 'manage'];
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            [
                'escape' => false,
                'class' => 'rf-back-link',
                'aria-label' => __('Back'),
                'onclick' => 'if (window.history.length > 1) { history.back(); return false; }'
            ]
        ) ?>

        <h1 class="rf-title">
            <?= $isEdit ? __('Edit News / Event') : __('Add News / Event') ?>
        </h1>

        <button type="submit" form="newsForm" class="btn rf-btn primary">
            <?= $isEdit ? __('Save') : __('Create') ?>
        </button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($entity, [
            'id'         => 'newsForm',
            'novalidate' => true,
            'class'      => 'rf-form',
            'enctype'    => 'multipart/form-data', // for image_file
        ]) ?>

        <?= $this->Form->control('title', [
            'label'       => __('Title *'),
            'maxlength'   => 80,
            'class'       => 'rf-input',
            'placeholder' => __('Enter post title'),
        ]) ?>

        <?= $this->Form->control('kind', [
            'type'    => 'select',
            'label'   => __('Type *'),
            'options' => [
                'news'  => __('News'),
                'event' => __('Event'),
            ],
            'empty' => false,
            'class' => 'rf-input',
        ]) ?>

        <?= $this->Form->control('slug', [
            'label'       => __('Slug (URL, optional)'),
            'maxlength'   => 80,
            'class'       => 'rf-input',
            'placeholder' => __('Leave blank to auto-generate from the title'),
        ]) ?>

        <?= $this->Form->control('body', [
            'type'        => 'textarea',
            'label'       => __('Body *'),
            'rows'        => 6,
            'class'       => 'rf-textarea',
            'maxlength'   => 1500,
            'placeholder' => __('Write the news or event details…'),
        ]) ?>

        <div class="rf-field">
            <?= $this->Form->control('image_file', [
                'type'  => 'file',
                'label' => __('Optional image'),
                'class' => 'rf-input',
            ]) ?>
            <small class="muted">
                <?= __('JPG, JPEG, PNG or WEBP, up to 2MB.') ?>
            </small>
        </div>

        <?= $this->Form->control('image_alt', [
            'label'       => __('Image description (for screen readers)'),
            'maxlength'   => 80,
            'class'       => 'rf-input',
            'placeholder' => __('Short description of the image (optional)'),
        ]) ?>

        <div class="rf-actions">
            <?= $this->Html->link(
                __('Cancel'),
                $backSafe,
                [
                    'class'   => 'btn rf-btn',
                    'onclick' => 'if (window.history.length > 1) { history.back(); return false; }'
                ]
            ) ?>
            <button type="submit" class="btn rf-btn primary">
                <?= $isEdit ? __('Save') : __('Create') ?>
            </button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>
