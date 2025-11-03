<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface $items
 */
$this->assign('title', __('News & Events'));

$kind = (string)($this->request->getQuery('kind') ?? 'all');   // all | news | event
$tabs = [
    'all'   => __('View all'),
    'news'  => __('News'),
    'event' => __('Events'),
];
$keep = [
    'q'       => $this->request->getQuery('q'),
    'sort_by' => $this->request->getQuery('sort_by', 'newest'),
];
?>

<section class="container">

    <!-- Heading (same pattern as Accounts) -->
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:10px;">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;">
            <?php $this->start('page_heading'); ?>
            <h1 class="topbar__title">
                <?= __('News & Events') ?>
                <span class="muted" style="font-size:1.1rem;">
                    <?= $this->Paginator->counter(__('({{count}} total)')) ?>
                </span>
            </h1>
            <?php $this->end(); ?>
        </div>
    </header>

    <!-- Toolbar (tabs + search + filters) -->
    <div class="acct-toolbar">
        <!-- Tabs -->
        <nav class="tabs-nav" role="tablist" aria-label="<?= h(__('Post type filters')) ?>">
            <?php foreach ($tabs as $key => $label):
                $isActive = ($kind === $key);
                echo $this->Html->link(
                    $label,
                    ['action' => 'index', '?' => array_merge($keep, ['kind' => $key])],
                    [
                        'class' => 'tab-link' . ($isActive ? ' is-active' : ''),
                        'aria-current' => $isActive ? 'page' : null,
                        'role' => 'tab'
                    ]
                );
            endforeach; ?>
        </nav>

        <div class="tools-right">
            <!-- Search -->
            <?= $this->Form->create(null, [
                'type' => 'get',
                'class' => 'search-form',
                'role' => 'search',
                'autocomplete' => 'off'
            ]) ?>
            <?= $this->Form->hidden('kind', ['value' => $kind]) ?>
            <?= $this->Form->hidden('sort_by', ['value' => $this->request->getQuery('sort_by', 'newest')]) ?>

            <div class="search">
                <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                <input
                    class="search-input"
                    type="search"
                    name="q"
                    value="<?= h($this->request->getQuery('q') ?? '') ?>"
                    placeholder="<?= __('Search by title or content') ?>"
                    aria-label="<?= __('Search posts') ?>"
                    autocomplete="off"
                />
            </div>
            <?= $this->Form->end() ?>

            <!-- Filters popover (reuse account styles) -->
            <div class="filters-wrap">
                <button
                    id="newsFiltersBtn"
                    class="btn-icon-filter"
                    type="button"
                    aria-label="<?= h(__('Filters')) ?>"
                    title="<?= h(__('Filters')) ?>"
                >
                    <img src="<?= $this->Url->image('icons/sort.png') ?>" alt="" width="18" height="18" />
                </button>

                <div id="newsFilterPopover" class="filter-popover" aria-hidden="true">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'class' => 'filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <?= $this->Form->hidden('kind', ['value' => $kind]) ?>
                    <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                    <div class="filter-pop-grid">
                        <div class="form-group">
                            <?= $this->Form->control('sort_by', [
                                'label'   => __('Sort By'),
                                'options' => [
                                    'newest' => __('Newest'),
                                    'oldest' => __('Oldest'),
                                    'az'     => __('Title A–Z'),
                                    'za'     => __('Title Z–A'),
                                ],
                                'default' => $this->request->getQuery('sort_by', 'newest'),
                                'class'   => 'form-select'
                            ]) ?>
                        </div>
                    </div>

                    <div class="filter-pop-actions">
                        <?= $this->Form->button(__('Apply'), ['class' => 'btn rf-btn primary', 'type' => 'submit']) ?>
                        <a
                            href="<?= $this->Url->build(['action' => 'index', '?' => ['kind' => $kind]]) ?>"
                            class="btn rf-btn" role="button"><?= __('Clear') ?></a>
                    </div>
                    <?= $this->Form->end() ?>
                </div>
            </div>

            <!-- Optional: New post button for admins -->
            <?php if ($this->Identity->isLoggedIn() && $this->Identity->get('role') === 'admin'): ?>
                <?= $this->Html->link(__('+ New Post'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cards grid (use .card like Accounts table container) -->
    <?php if (!$items->count()): ?>
        <p class="muted"><?= h(__('No posts yet.')) ?></p>
    <?php else: ?>
        <div class="news-grid">
            <?php foreach ($items as $it): ?>
                <article class="card news-card">
                    <?php if (!empty($it->image_path)): ?>
                        <a class="news-media" href="<?= $this->Url->build(['action' => 'view', $it->slug]) ?>">
                            <?= $this->Html->image($it->image_path, [
                                'alt'     => $it->image_alt ?: $it->title,
                                'loading' => 'lazy'
                            ]) ?>
                        </a>
                    <?php endif; ?>

                    <h3 class="news-title">
                        <a href="<?= $this->Url->build(['action'=>'view',$it->slug]) ?>"><?= h($it->title) ?></a>
                        <?php if ($it->kind === 'event'): ?>
                            <span class="chip chip-blue small" style="margin-left:.5rem;"><?= __('Event') ?></span>
                        <?php else: ?>
                            <span class="chip chip-grey small" style="margin-left:.5rem;"><?= __('News') ?></span>
                        <?php endif; ?>
                    </h3>

                    <div class="news-meta muted">
                        <?= h($it->created?->i18nFormat('dd MMM yyyy')) ?>
                    </div>

                    <p class="news-excerpt">
                        <?= h(mb_strimwidth(strip_tags($it->body), 0, 180, '…')) ?>
                    </p>

                    <div>
                        <a class="link" href="<?= $this->Url->build(['action'=>'view',$it->slug]) ?>"><?= h(__('Read more')) ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php
    $qs = $this->request->getQueryParams();
    unset($qs['page']);
    $this->Paginator->options(['url' => ['action' => 'index', '?' => $qs]]);
    ?>
    <div class="paginator" style="margin-top:12px;">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
    </div>
</section>

<!-- Tiny helper JS to open/close the filter popover (reuse pattern) -->
<script>
    (() => {
        const btn = document.getElementById('newsFiltersBtn');
        const pop = document.getElementById('newsFilterPopover');
        function open(){ pop?.classList.add('open'); btn?.setAttribute('aria-expanded','true'); (pop.querySelector('select, input, button')||pop).focus(); }
        function close(){ pop?.classList.remove('open'); btn?.setAttribute('aria-expanded','false'); }
        btn?.addEventListener('click', e => { e.preventDefault(); e.stopPropagation(); pop?.classList.contains('open') ? close() : open(); });
        document.addEventListener('click', e => { if (!pop?.classList.contains('open')) return; if (e.target.closest('#newsFilterPopover') || e.target.closest('#newsFiltersBtn')) return; close(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
    })();
</script>
