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
$limitChars = 90;
?>

<section class="adb-shell container gp-shell">
    <!-- Heading (match Activities layout) -->
    <div class="page-heading">
        <h1 class="page-heading__title">
            <?= __('News & Events') ?>
            <span class="muted" style="font-size:1.1rem;">
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </h1>
        <p class="page-heading__sub muted" style="margin:.25rem 0 0;">
            <?= __('Browse announcements and upcoming events.') ?>
        </p>
    </div>

    <!-- Toolbar (tabs + search + filters + new) -->
    <!-- Toolbar (tabs under heading, same as Accounts) -->
    <div class="acct-toolbar">
        <!-- Tabs (left) -->
        <nav class="tabs-nav"
             role="tablist"
             aria-label="<?= h(__('Post type filters')) ?>">
            <?php foreach ($tabs as $key => $label) :
                $isActive = ($kind === $key);
                echo $this->Html->link(
                    $label,
                    ['action' => 'index', '?' => array_merge($keep, ['kind' => $key])],
                    [
                        'class'        => 'tab-link' . ($isActive ? ' is-active' : ''),
                        'aria-current' => $isActive ? 'page' : null,
                        'role'         => 'tab',
                    ],
                );
            endforeach; ?>
        </nav>

        <!-- Right side: search + filters + new -->
        <div class="tools-right">
            <!-- Search -->
            <?= $this->Form->create(null, [
                'type' => 'get',
                'url'  => ['action' => 'index'],
                'class' => 'search-form',
                'role'  => 'search',
                'id'    => 'news-search-form',
                'autocomplete' => 'off',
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
                    style="min-width:260px;"
                    maxlength="80"
                />
            </div>
            <?= $this->Form->end() ?>

            <!-- Filters popover -->
            <div class="filters-wrap" style="position:relative;">
                <button
                    id="newsFiltersBtn"
                    class="btn-icon-filter"
                    type="button"
                    aria-label="<?= h(__('Filters')) ?>"
                    title="<?= h(__('Filters')) ?>"
                >
                    <img
                        src="<?= $this->Url->image('icons/sort.png') ?>"
                        alt=""
                        width="18"
                        height="18"
                    />
                </button>

                <div
                    id="newsFilterPopover"
                    class="filter-popover"
                    aria-hidden="true"
                    style="display:none;position:absolute;right:0;top:calc(100% + 6px);background:#fff;border:1px solid #eee6d9;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.08);padding:12px;min-width:260px;z-index:20;"
                >
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'url'  => ['action' => 'index'],
                        'class' => 'filter-form',
                        'id'    => 'news-filter-form',
                        'autocomplete' => 'off',
                    ]) ?>
                    <?= $this->Form->hidden('kind', ['value' => $kind]) ?>
                    <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                    <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr;gap:10px;">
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
                                'class'   => 'form-select',
                            ]) ?>
                        </div>
                    </div>

                    <div class="filter-pop-actions" style="margin-top:10px;display:flex;gap:8px;justify-content:flex-end;">
                        <button class="btn rf-btn primary" type="submit"><?= __('Apply') ?></button>
                        <a
                            href="<?= $this->Url->build(['action' => 'index', '?' => ['kind' => $kind]]) ?>"
                            class="btn rf-btn"
                            role="button"
                        ><?= __('Clear') ?></a>
                    </div>
                    <?= $this->Form->end() ?>
                </div>
            </div>

            <!-- New post -->
            <?php if ($this->Identity->isLoggedIn() && $this->Identity->get('role') === 'admin') : ?>
                <?= $this->Html->link(
                    __('+ New Post'),
                    ['action' => 'add'],
                    ['class' => 'btn rf-btn primary'],
                ) ?>
            <?php endif; ?>
        </div>
    </div>


    <!-- Cards grid (similar spacing to Activities cards) -->
    <?php if (!$items->count()) : ?>
        <div style="margin-top:18px;">
            <p class="muted"><?= h(__('No posts yet.')) ?></p>
        </div>
    <?php else : ?>
        <div class="news-grid">
            <?php foreach ($items as $it) : ?>
                <?php
                // Image with placeholder fallback
                $imgPath = !empty($it->image_path)
                    ? ltrim((string)$it->image_path, '/')
                    : 'placeholder.png';

                $imgAlt = $it->image_alt ?: $it->title;

                // Plain-text body + "read more" logic
                $bodyPlain     = trim(strip_tags((string)($it->body ?? '')));
                $needsReadMore = mb_strwidth($bodyPlain) > $limitChars;
                ?>
                <article class="card news-card">
                    <a class="news-media" href="<?= $this->Url->build(['action' => 'view', $it->slug]) ?>">
                        <?= $this->Html->image($imgPath, [
                            'alt'     => $imgAlt,
                            'loading' => 'lazy',
                        ]) ?>
                    </a>

                    <h3 class="news-title">
            <span class="news-title-text">
                <a href="<?= $this->Url->build(['action' => 'view', $it->slug]) ?>">
                    <?= h($it->title) ?>
                </a>
            </span>
                        <?php if ($it->kind === 'event') : ?>
                            <span class="chip chip-blue small"><?= __('Event') ?></span>
                        <?php else : ?>
                            <span class="chip chip-grey small"><?= __('News') ?></span>
                        <?php endif; ?>
                    </h3>

                    <div class="news-meta muted">
                        <?= h($it->created?->i18nFormat('dd MMM yyyy')) ?>
                    </div>

                    <p class="news-excerpt">
            <span class="news-excerpt-text">
                <?= h($bodyPlain) ?>
            </span>

                        <?php if ($needsReadMore): ?>
                            <a
                                class="news-read-more"
                                href="<?= $this->Url->build(['action' => 'view', $it->slug]) ?>"
                            >
                                <?= __('read more') ?>
                            </a>
                        <?php endif; ?>
                    </p>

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

<script>
    // Open/close filter popover – same pattern as Activities
    (() => {
        const btn    = document.getElementById('newsFiltersBtn');
        const pop    = document.getElementById('newsFilterPopover');
        const form   = document.getElementById('news-filter-form');

        function openPop(){
            if (!pop) return;
            pop.style.display = 'block';
            pop.setAttribute('aria-hidden','false');
            btn?.setAttribute('aria-expanded','true');
            (pop.querySelector('select, input, button') || pop).focus();
        }
        function closePop(){
            if (!pop) return;
            pop.style.display = 'none';
            pop.setAttribute('aria-hidden','true');
            btn?.setAttribute('aria-expanded','false');
        }

        btn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const open = pop && pop.style.display !== 'none';
            if (open) closePop(); else openPop();
        });

        document.addEventListener('click', (e) => {
            if (!pop || pop.style.display === 'none') return;
            if (e.target.closest('#newsFilterPopover') || e.target.closest('#newsFiltersBtn')) return;
            closePop();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closePop();
        });

        form?.addEventListener('submit', () => {
            // let the normal GET submit happen
            closePop();
        });
    })();
</script>

<style>
    /* Simple card grid to feel like Activities cards */
    .news-grid {
        margin-top: 18px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 18px;
    }
    .news-card {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 14px 16px 16px;
        background:#fff;
        display:flex;
        flex-direction:column;
        gap:8px;
        box-shadow:0 2px 6px rgba(15,23,42,0.06);
    }
    .news-media img {
        width:100%;
        height:180px;
        object-fit:cover;
        border-radius:10px;
        margin-bottom:8px;
    }
    .news-title {
        font-size:1.3rem;
        font-weight:600;
        margin:0;
        display:flex;
        align-items:center;
        gap:4px;
    }
    .news-title-text {
        flex:1 1 auto;
        min-width:0;
    }
    .news-title-text a {
        text-decoration:none;
        color:#111827;
        display:inline-block;
        max-width:100%;
        overflow:hidden;
        text-overflow:ellipsis;
        white-space:nowrap;
    }
    .news-title a:hover {
        text-decoration:underline;
    }
    .news-meta {
        font-size:0.9rem;
    }
    .news-excerpt {
        margin: 0 0 4px;
        font-size: 0.95rem;
        display: flex;
        align-items: baseline;
        gap: 4px;
    }

    .news-excerpt-text {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;   /* shows "..." when it overflows */
    }

    .news-read-more {
        flex-shrink: 0;
        font-size: 0.95rem;
        text-decoration: underline;
    }
    .news-read-more:hover {
        text-decoration: none;
    }


</style>
