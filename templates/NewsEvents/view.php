<?php $this->assign('title', $item->title); ?>
<section class="container" style="max-width:880px;margin:0 auto;">
    <?php
    $backTarget = ['action' => 'index'];
    if ($this->Identity->isLoggedIn() && $this->Identity->get('role') === 'admin') {
        $backTarget = ['action' => 'manage'];
    }
    ?>
    <p>
        <a href="<?= $this->Url->build($backTarget) ?>">
            &larr; <?= h(__('Back to News')) ?>
        </a>
    </p>
    <h1 style="margin:.2rem 0;"><?= h($item->title) ?></h1>
    <div class="news-meta"><?= $item->created?->i18nFormat('d M Y') ?><?= $item->kind==='event'?' · '.__('Event'):'' ?></div>

    <?php if (!empty($item->image_path)): ?>
        <?= $this->Html->image(
            $item->image_path,
            [
                'alt'   => $item->image_alt ?: $item->title,
                'style' => 'width:100%;max-height:360px;object-fit:cover;border-radius:10px;margin:.6rem 0;'
            ]
        ) ?>
    <?php endif; ?>

    <article class="news-body">
        <?= $this->Text->autoParagraph(h($item->body)) ?>
    </article>
</section>
