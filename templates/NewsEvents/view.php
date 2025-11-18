<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsEvent $item
 */

$this->assign('title', $item->title);

$isEvent   = ($item->kind === 'event');
$kindLabel = $isEvent ? __('Event') : __('News');
$chipClass = $isEvent ? 'chip chip-blue' : 'chip chip-grey';

$isAdmin     = (string)($this->Identity?->get('role') ?? '') === 'admin';
$defaultBack = $isAdmin ? ['action' => 'manage'] : ['action' => 'index'];
$backUrl     = $this->request->referer(true) ?: $defaultBack;
?>

$backUrl = $this->request->referer(true) ?: ['action' => 'manage'];
$isAdmin = (string)($this->Identity?->get('role') ?? '') === 'admin';
?>

<link rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,600,0,0" />

<section class="accv-shell container">
    <!-- Header: back + actions -->
    <header class="accv-head">
        <div class="accv-left">
            <?= $this->Html->link(
                '<span class="material-symbols-outlined" aria-hidden="true">arrow_back</span><span>' . h(__('Back')) . '</span>',
                $backUrl,
                ['class' => 'btn back-btn', 'escape' => false]
            ) ?>
        </div>

        <?php if ($isAdmin): ?>
            <div class="accv-right">
                <?= $this->Html->link(
                    '<span class="material-symbols-outlined" aria-hidden="true">edit</span><span>' . h(__('Edit')) . '</span>',
                    ['action' => 'edit', $item->id],
                    ['class' => 'btn act-btn', 'escape' => false]
                ) ?>

                <?= $this->Form->postLink(
                    '<span class="material-symbols-outlined" aria-hidden="true">delete</span><span>' . h(__('Delete')) . '</span>',
                    ['action' => 'delete', $item->id],
                    [
                        'class'        => 'btn danger-btn',
                        'escape'       => false,
                        'data-confirm' => __('Delete this post?'),
                    ]
                ) ?>
            </div>
        <?php endif; ?>
    </header>

    <!-- Main card -->
    <article class="accv-card news-card">
        <div class="news-top">
            <div class="news-main">
                <!-- Title (no heading) -->
                <div class="block">
                    <h2 class="news-title"><?= h($item->title) ?></h2>
                </div>

<link rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,600,0,0" />

<section class="accv-shell container">
    <!-- Header: back + actions -->
    <header class="accv-head">
        <div class="accv-left">
            <?= $this->Html->link(
                '<span class="material-symbols-outlined" aria-hidden="true">arrow_back</span><span>' . h(__('Back')) . '</span>',
                $backUrl,
                ['class' => 'btn back-btn', 'escape' => false]
            ) ?>
        </div>

        <?php if ($isAdmin): ?>
            <div class="accv-right">
                <?= $this->Html->link(
                    '<span class="material-symbols-outlined" aria-hidden="true">edit</span><span>' . h(__('Edit')) . '</span>',
                    ['action' => 'edit', $item->id],
                    ['class' => 'btn act-btn', 'escape' => false]
                ) ?>

                <?= $this->Form->postLink(
                    '<span class="material-symbols-outlined" aria-hidden="true">delete</span><span>' . h(__('Delete')) . '</span>',
                    ['action' => 'delete', $item->id],
                    [
                        'class'        => 'btn danger-btn',
                        'escape'       => false,
                        'data-confirm' => __('Delete this post?'),
                    ]
                ) ?>
            </div>
        <?php endif; ?>
    </header>

    <!-- Main card -->
    <article class="accv-card news-card">
        <div class="news-top">
            <div class="news-main">
                <!-- Title (no heading) -->
                <div class="block">
                    <h2 class="news-title"><?= h($item->title) ?></h2>
                </div>

                <!-- Slug -->
                <?php if (!empty($item->slug)): ?>
                    <div class="block">
                        <div class="label"><?= __('Slug') ?></div>
                        <div class="news-body">
                            <?= h($item->slug) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Content/body -->
                <div class="block">
                    <div class="label"><?= __('Content') ?></div>
                    <div class="news-body">
                        <?= $this->Text->autoParagraph(h($item->body)) ?>
                    </div>
                </div>

                <!-- Image + description under it (if any) -->
                <?php if (!empty($item->image_path)): ?>
                    <div class="block">
                        <div class="label"><?= __('Image') ?></div>
                        <figure class="news-image-wrap">
                            <?= $this->Html->image(
                                $item->image_path,
                                [
                                    'alt'   => $item->image_alt ?: $item->title,
                                    'class' => 'news-image'
                                ]
                            ) ?>
                        </figure>
                        <?php if (!empty($item->image_alt)): ?>
                            <div class="news-image-desc muted">
                                <?= h($item->image_alt) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Event/News pill (no heading) -->
            <div class="news-kind-pill">
                <span class="<?= h($chipClass) ?>"><?= h($kindLabel) ?></span>
            </div>
        </div>

    <article class="news-body">
        <?= $this->Text->autoParagraph(h($item->body)) ?>
    </article>
</section>
