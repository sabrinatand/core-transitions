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

$heroSrc = !empty($item->image_path)
    ? ltrim((string)$item->image_path, '/')
    : 'placeholder.png';

$heroAlt = $item->image_alt ?: $item->title;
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

    <!-- Main article -->
    <article class="accv-card news-article-card">
        <div class="news-hero">
            <figure class="news-hero-media">
                <?= $this->Html->image(
                    $heroSrc,
                    [
                        'alt'   => $heroAlt,
                        'class' => 'news-hero-image',
                    ]
                ) ?>
            </figure>


            <div class="news-hero-text">
            <span class="news-tag <?= h($chipClass) ?>">
                <?= h($kindLabel) ?>
            </span>

                <h1 class="news-hero-title">
                    <?= h($item->title) ?>
                </h1>

                <div class="news-hero-meta muted">
                    <?php if ($item->created): ?>
                        <time datetime="<?= $item->created->i18nFormat('yyyy-MM-dd HH:mm') ?>">
                            <?= $item->created->i18nFormat('dd MMM yyyy, h:mm a') ?>
                        </time>
                    <?php endif; ?>

                    <?php if ($item->modified && $item->modified != $item->created): ?>
                        <span class="dot-sep">•</span>
                        <span><?= __('Updated {0}', $item->modified->i18nFormat('dd MMM yyyy')) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="news-article-body">
            <?= $this->Text->autoParagraph(h($item->body)) ?>
        </div>

        <?php if ($isAdmin): ?>
            <hr class="news-article-sep" />
            <div class="accv-meta">
                <?php if (!empty($item->slug)): ?>
                    <div class="meta-row">
                        <span class="meta-label"><?= __('Slug') ?>:</span>
                        <span class="meta-value"><?= h($item->slug) ?></span>
                    </div>
                <?php endif; ?>

                <div class="meta-row">
                    <span class="meta-label"><?= __('Created') ?>:</span>
                    <span class="meta-value">
                    <?= $item->created?->i18nFormat('d/M/yy, h:mm a') ?? '—' ?>
                </span>
                </div>
                <div class="meta-row">
                    <span class="meta-label"><?= __('Modified') ?>:</span>
                    <span class="meta-value">
                    <?= $item->modified?->i18nFormat('d/M/yy, h:mm a') ?? '—' ?>
                </span>
                </div>
            </div>
        <?php endif; ?>
    </article>
</section>
