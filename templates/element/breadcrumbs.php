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
                <li class="breadcrumbs__sep" aria-hidden="true">/</li>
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
    /* Minimal, unobtrusive styling */
    .breadcrumbs{
        --bc-text:#6b7280;       /* muted */
        --bc-link:#374151;       /* dark slate */
        font-size:.95rem;
        margin:.25rem 0 0;
    }
    .breadcrumbs__list{
        list-style:none;
        display:flex;
        align-items:center;
        gap:.5rem;
        padding:0;
        margin:0;
        color:var(--bc-text);
    }
    .breadcrumbs__sep{ opacity:.6; }
    .breadcrumbs__link{
        color:var(--bc-link);
        text-decoration:none;
    }
    .breadcrumbs__link:hover{ text-decoration:underline; }
    .breadcrumbs__current{
        color:var(--bc-text);
        font-weight:600;
    }
    @media (max-width:480px){
        .breadcrumbs{ font-size:.9rem; }
    }
</style>
