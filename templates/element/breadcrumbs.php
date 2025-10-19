<?php
/**
 * Element: breadcrumbs
 *
 * Usage (any view):
 *   echo $this->element('breadcrumbs', [
 *       'breadcrumbs'  => [
 *           ['title' => __('Participants'), 'url' => ['controller'=>'Participants','action'=>'index']],
 *           ['title' => __('John Doe'),     'url' => ['controller'=>'Participants','action'=>'view', 42]],
 *       ],
 *       'includeTitle' => true,           // append $this->fetch('title') as the last crumb (default: true)
 *       'homeLabel'    => __('Home'),     // label for the home link (default: "Home")
 *       'homeUrl'      => '/',            // URL for Home (default: '/')
 *   ]);
 *
 * Notes:
 * - If you already include a "Home" crumb as the first item, this element won’t add another.
 * - The last crumb is rendered as plain text with aria-current="page".
 */

$crumbs       = $breadcrumbs ?? (array)($this->get('breadcrumbs') ?? []);
$includeTitle = array_key_exists('includeTitle', get_defined_vars()) ? (bool)$includeTitle : true;
$homeLabel    = isset($homeLabel) ? (string)$homeLabel : __('Home');
$homeUrl      = $homeUrl ?? '/';

$pageTitle = trim((string)($this->fetch('title') ?? ''));

// If requested, append page title as final crumb (unless already last)
if ($includeTitle && $pageTitle !== '') {
    $lastTitle = strtolower((string)($crumbs[count($crumbs) - 1]['title'] ?? ''));
    if ($lastTitle !== strtolower($pageTitle)) {
        $crumbs[] = ['title' => $pageTitle, 'url' => null];
    }
}

// If there are no crumbs at all, just show Home / Title (or nothing if no title)
if (empty($crumbs) && $pageTitle !== '') {
    $crumbs[] = ['title' => $pageTitle, 'url' => null];
}

// Detect if the first provided crumb is already Home to avoid duplication
$firstIsHome = false;
if (!empty($crumbs)) {
    $firstTitle = strtolower((string)($crumbs[0]['title'] ?? ''));
    $firstUrl   = $crumbs[0]['url'] ?? null;
    $firstIsHome = ($firstTitle === strtolower($homeLabel)) || ($firstUrl === '/' || $firstUrl === $homeUrl);
}
?>

<?php if (!empty($crumbs)): ?>
    <nav class="breadcrumbs" aria-label="<?= h(__('Breadcrumb')) ?>">
        <ol class="breadcrumbs__list">
            <?php if (!$firstIsHome): ?>
                <li class="breadcrumbs__item">
                    <?= $this->Html->link(h($homeLabel), $homeUrl, ['class' => 'breadcrumbs__link']) ?>
                </li>
                <li class="breadcrumbs__sep" aria-hidden="true">
                    <svg viewBox="0 0 16 16" width="14" height="14" focusable="false" aria-hidden="true">
                        <path d="M6 3l4 5-4 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </li>
            <?php endif; ?>

            <?php foreach ($crumbs as $i => $c): ?>
                <?php
                $isLast = ($i === count($crumbs) - 1);
                $label  = (string)($c['title'] ?? '');
                $url    = $c['url'] ?? null;
                ?>
                <li class="breadcrumbs__item">
                    <?php if ($url && !$isLast): ?>
                        <?= $this->Html->link(h($label), $url, ['class' => 'breadcrumbs__link']) ?>
                    <?php else: ?>
                        <span class="breadcrumbs__current" <?= $isLast ? 'aria-current="page"' : '' ?>><?= h($label) ?></span>
                    <?php endif; ?>
                </li>
                <?php if (!$isLast): ?>
                    <li class="breadcrumbs__sep" aria-hidden="true">/</li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>

<style>
    .breadcrumbs{
        --bc-theme: #5B4424;
        --bc-muted: #9aa3af;
        --bc-sep:   #cfd6dd;
        font-size: .95rem;
        margin: .25rem 0 0;
    }
    .breadcrumbs__list{
        list-style: none;
        display: flex;
        align-items: center;
        gap: .4rem .6rem;
        padding: 0;
        margin: 0;
    }
    .breadcrumbs__link{
        color: var(--bc-theme);
        font-weight: 700;
        text-decoration: none;
    }
    .breadcrumbs__link:hover,
    .breadcrumbs__link:focus{
        text-decoration: underline;
        outline: none;
    }
    .breadcrumbs__current{
        color: var(--bc-muted);
        font-weight: 700;
    }

    /* Chevron separator */
    .breadcrumbs__sep{
        line-height: 0;
        display: inline-flex;
        align-items: center;
        color: var(--bc-sep);
    }
    .breadcrumbs__sep svg{
        display: block;
    }

    @media (max-width:480px){
        .breadcrumbs{ font-size:.9rem; }
    }
</style>
