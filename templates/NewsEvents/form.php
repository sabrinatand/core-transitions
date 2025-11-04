<?php
$isEdit = !$entity->isNew();
$this->assign('title', $isEdit ? __('Edit Post') : __('Add Post'));

$backSafe = $this->request->referer(true) ?: ['action' => 'manage'];
?>
<section class="rf-shell container" style="max-width:760px;margin:0 auto;">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            [
                'escape' => false,
                'class'  => 'rf-back-link',
                'aria-label' => __('Back'),
                'onclick' => 'if (window.history.length > 1) { history.back(); return false; }'
            ]
        ) ?>
        <h1 class="rf-title"><?= h($this->fetch('title')) ?></h1>

        <button type="submit" form="neForm" class="btn rf-btn primary">
            <?= $isEdit ? __('Update') : __('Create') ?>
        </button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($entity, [
            'id'         => 'neForm',
            'type'       => 'file',
            'novalidate' => true,
            'class'      => 'rf-form'
        ]) ?>

        <?= $this->Form->control('title', [
            'label'       => __('Title *'),
            'maxlength'   => 160,
            'class'       => 'rf-input',
            'placeholder' => __('Short headline')
        ]) ?>

        <?= $this->Form->control('slug', [
            'label'       => __('Slug *'),
            'required'    => true,
            'maxlength'   => 180,
            'pattern'     => '[a-z0-9\-]+',
            'class'       => 'rf-input',
            'placeholder' => __('e.g. spring-program-launch'),
            'templates'   => ['inputContainer' => '<div class="rf-field">{{content}}<small class="muted">'.h(__('Only a–z, 0–9, and hyphens')).'</small></div>']
        ]) ?>

        <?= $this->Form->control('kind', [
            'label'    => __('Type *'),
            'type'     => 'select',
            'options'  => ['news' => __('News'), 'event' => __('Event')],
            'required' => true,
            'empty'    => false,
            'default'  => $entity->kind ?? 'news',
            'class'    => 'rf-input'
        ]) ?>

        <?= $this->Form->control('body', [
            'label'       => __('Content *'),
            'type'        => 'textarea',
            'rows'        => 10,
            'required'    => true,
            'class'       => 'rf-textarea',
            'placeholder' => __('Write the post content…')
        ]) ?>

        <?php if (!empty($entity->image_path)): ?>
            <div style="margin:.5rem 0;">
                <img src="/<?= h($entity->image_path) ?>" alt="" style="max-width:240px;border-radius:8px;">
            </div>
        <?php endif; ?>

        <div class="rf-field">
            <label class="rf-label"><?= __('Image (optional)') ?></label>
            <input class="rf-input" type="file" name="image_file" accept="image/*">
        </div>

        <?= $this->Form->control('image_alt', [
            'label'       => __('Image alt text (optional)'),
            'class'       => 'rf-input',
            'placeholder' => __('Describe the image for accessibility')
        ]) ?>

        <div class="rf-actions">
            <?= $this->Html->link(
                __('Cancel'),
                $backSafe,
                ['class' => 'btn rf-btn', 'onclick' => 'if (window.history.length > 1) { history.back(); return false; }']
            ) ?>
            <button type="submit" class="btn rf-btn primary">
                <?= $isEdit ? __('Update') : __('Create') ?>
            </button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>
