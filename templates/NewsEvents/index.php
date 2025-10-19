<?php
$this->assign('title', __('News & Events'));
?>
<section class="container">
    <h1><?= h(__('News & Events')) ?></h1>

    <?php if (!$items->count()): ?>
        <p class="muted"><?= h(__('No posts yet.')) ?></p>
    <?php else: ?>
        <div class="news-grid">
            <?php foreach ($items as $it): ?>
                <article class="news-card">
                    <?php if (!empty($it->image_path)): ?>
                        <a href="<?= $this->Url->build(['action' => 'view', $it->slug]) ?>">
                            <?= $this->Html->image($it->image_path, [
                                'alt'     => $it->image_alt ?: $it->title,
                                'loading' => 'lazy'
                            ]) ?>
                        </a>
                    <?php endif; ?>
                    <h3 class="news-title">
                        <a href="<?= $this->Url->build(['action'=>'view',$it->slug]) ?>"><?= h($it->title) ?></a>
                        <?php if ($it->kind === 'event'): ?><span class="tag">Event</span><?php endif; ?>
                    </h3>
                    <div class="news-meta"><?= $it->created?->i18nFormat('d M Y') ?></div>
                    <p class="news-excerpt">
                        <?= h(mb_strimwidth(strip_tags($it->body), 0, 180, '…')) ?>
                    </p>
                    <a class="link" href="<?= $this->Url->build(['action'=>'view',$it->slug]) ?>"><?= h(__('Read more')) ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<style>
    .news-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px}
    .news-card{background:#fff;border:1px solid #eee;border-radius:12px;padding:12px}
    .news-card img{width:100%;height:160px;object-fit:cover;border-radius:8px;margin-bottom:8px}
    .news-title{margin:.3rem 0}
    .tag{margin-left:.4rem;font-size:.8rem;background:#eef;border-radius:999px;padding:0 6px}
    .news-meta{color:#6b7280;font-size:.9rem;margin-bottom:.35rem}
    .muted{color:#6b7280}
</style>
