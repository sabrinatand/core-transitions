<?php
$isEdit = !$entity->isNew();
$this->assign('title', $isEdit ? __('Edit Post') : __('Add Post'));
?>
<section class="container" style="max-width:760px;margin:0 auto;">
    <h1><?= h($this->fetch('title')) ?></h1>

    <?= $this->Form->create($entity, ['type'=>'file']) ?>
    <?= $this->Form->control('title', ['label'=>__('Title *'), 'maxlength'=>160]) ?>
    <?= $this->Form->control('slug',  ['label'=>__('Slug (optional)'), 'maxlength'=>180, 'placeholder'=>'auto from title if empty']) ?>
    <?= $this->Form->control('kind',  ['label'=>__('Type'), 'type'=>'select', 'options'=>['news'=>'News','event'=>'Event']]) ?>
    <?= $this->Form->control('body',  ['label'=>__('Content'), 'type'=>'textarea', 'rows'=>10]) ?>

    <?php if (!empty($entity->image_path)): ?>
        <div style="margin:.5rem 0;">
            <img src="/<?= h($entity->image_path) ?>" alt="" style="max-width:240px;border-radius:8px;">
        </div>
    <?php endif; ?>

    <label class="rf-label"><?= __('Image (optional)') ?></label>
    <input type="file" name="image_file" accept="image/*">
    <?= $this->Form->control('image_alt', ['label'=>__('Image alt text (optional)')]) ?>

    <div style="margin-top:10px; display:flex; gap:8px;">
        <?= $this->Form->button($isEdit?__('Update'):__('Create'), ['class'=>'btn rf-btn primary']) ?>
        <?= $this->Html->link(__('Cancel'), ['action'=>'manage'], ['class'=>'btn rf-btn']) ?>
    </div>
    <?= $this->Form->end() ?>
</section>
