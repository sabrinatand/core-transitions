<?php
/**
 * Layout: error (styled; robust assets; NO IdentityHelper)
 * @var \App\View\AppView $this
 */
$this->assign('title', $this->fetch('title') ?: 'Oops!');

$cakeDescription = 'Core Transitions - Align with your CORE, navigate transitions with confidence';

// Do NOT use $this->Identity here (helper may not be loaded during exceptions)
$req      = $this->getRequest();
$identity = $req->getAttribute('identity'); // may exist even for guests

// helper to read fields from array/ArrayAccess/entity
$get = function ($src, $key) {
    if (is_array($src)) return $src[$key] ?? null;
    if ($src instanceof ArrayAccess) return $src[$key] ?? null;
    if (is_object($src) && method_exists($src, 'get')) return $src->get($key);
    if (is_object($src) && property_exists($src, $key)) return $src->$key;
    return null;
};

$role = strtolower((string)($get($identity, 'role') ?? 'public'));
$identifier = (is_object($identity) && method_exists($identity, 'getIdentifier'))
    ? $identity->getIdentifier()
    : ($get($identity, 'id') ?? null);

// Logged-in only if an identifier exists AND role isn’t a guest/public role
$isLoggedIn = !empty($identifier) && !in_array($role, ['public','guest','anonymous'], true);

// Show nav only for authenticated users
$showNav = $isLoggedIn;


// Menus (same as your default layout)
$menus = [
    'admin' => [
        ['label' => 'Home', 'url' => '/', 'match' => ['Pages','home']],
        ['label' => 'Accounts', 'url' => ['controller'=>'Accounts','action'=>'index'], 'match'=>['Accounts',null]],
        ['label' => 'Participants', 'url' => ['controller'=>'Participants','action'=>'index'], 'match'=>['Participants',null]],
        ['label' => 'Goals', 'url' => ['controller'=>'NdisGoals','action'=>'index'], 'match'=>['NdisGoals',null]],
        ['label' => 'Activities', 'url' => ['controller'=>'Activities','action'=>'index'], 'match'=>['Activities',null]],
        ['label' => 'Assign support worker','url' => ['controller'=>'ParticipantSupportWorkers','action'=>'index'], 'match'=>['ParticipantSupportWorkers',null]],
        ['label' => 'Connect Guardian','url' => ['controller'=>'GuardiansParticipants','action'=>'index'], 'match'=>['GuardiansParticipants',null]],
    ],
    'guardian' => [
        ['label' => 'Home', 'url' => '/', 'match' => ['Pages','home']],
        ['label' => 'Participants', 'url' => ['controller'=>'Participants','action'=>'index'], 'match'=>['Participants',null]],
    ],
    'participant' => [
        ['label' => 'Home', 'url' => '/', 'match' => ['Pages','home']],
        ['label' => 'Activities', 'url' => ['controller'=>'Activities','action'=>'index'], 'match'=>['Activities',null]],
    ],
    'supportworker' => [
        ['label' => 'Home', 'url' => '/', 'match' => ['Pages','home']],
        ['label' => 'Participants', 'url' => ['controller'=>'Participants','action'=>'index'], 'match'=>['Participants',null]],
        ['label' => 'Goals', 'url' => ['controller'=>'NdisGoals','action'=>'index'], 'match'=>['NdisGoals',null]],
        ['label' => 'Activities', 'url' => ['controller'=>'Activities','action'=>'index'], 'match'=>['Activities',null]],
    ],
    'public' => [
        ['label' => 'Home', 'url' => ['controller'=>'Pages','action'=>'display','home'], 'match'=>['Pages',null]],
    ],
];
$links = $menus[$role] ?? $menus['public'];

$authLinks = $isLoggedIn ? [[
    'label'   => 'Logout',
    'url'     => ['controller' => 'Accounts', 'action' => 'logout'],
    'method'  => 'post',
    'confirm' => 'Are you sure you want to log out?',
]] : [];

// Optional per-role CSS bundles
$roleCssMap = [
    'admin'         => ['support', 'admin'],
    'supportworker' => ['support', 'admin'],
    'participant'   => ['participant', 'support', 'admin'],
    'guardian'      => ['guardian', 'admin', 'support'],
];

// Robust asset URLs (work under subfolders)
$asset = function (string $path): string {
    return $this->Url->assetUrl($path, ['fullBase' => false]);
};
?>
<!doctype html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= h($cakeDescription) ?>: <?= h($this->fetch('title') ?: '') ?></title>

    <!-- Icon & CSRF -->
    <link rel="icon" href="<?= h($asset('img/icons/logo-icon.png')) ?>">
    <meta name="csrfToken" content="<?= h((string)$req->getAttribute('csrfToken')) ?>">

    <!-- External fonts/icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0">

    <!-- Core CSS from webroot/css -->
    <link rel="stylesheet" href="<?= h($asset('css/normalize.min.css')) ?>">
    <link rel="stylesheet" href="<?= h($asset('css/milligram.min.css')) ?>">
    <link rel="stylesheet" href="<?= h($asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= h($asset('css/cake.css')) ?>">
    <link rel="stylesheet" href="<?= h($asset('css/navbar.css')) ?>">
    <link rel="stylesheet" href="<?= h($asset('css/forms.css')) ?>">

    <?php
    // Per-role CSS (if present)
    if (isset($roleCssMap[$role])) {
        foreach ($roleCssMap[$role] as $cssFile) {
            echo '<link rel="stylesheet" href="' . h($asset('css/' . $cssFile . '.css')) . '">' . PHP_EOL;
        }
    }
    // Any view-pushed CSS
    echo $this->fetch('css');
    ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<?php if ($showNav): ?>
    <button
        class="sidebar__launcher js-sidebar-toggle"
        aria-controls="sidebar-nav"
        aria-expanded="false"
        aria-label="Open menu">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>

    <?php
    // Render navbar only for authenticated users
    try {
        echo $this->element('navbar', [
            'brand'        => 'Core Transitions',
            'links'        => $links,
            'authLinks'    => $authLinks,
            'identity'     => $isLoggedIn ? $identity : null, // pass only when logged in
            'showUserChip' => $isLoggedIn,                     // render chip only if logged in
            'errorMode'    => true,
        ]);
    } catch (\Throwable $e) {
        // \Cake\Log\Log::error('[error_layout] navbar failed: ' . $e->getMessage());
    }
    ?>
<?php endif; ?>

<main id="main" class="main-content<?= !$showNav ? ' main-content--flush' : '' ?>" tabindex="-1">
    <?= $this->fetch('content') ?>

    <footer class="footer"><small>&copy; <?= date('Y') ?> CORE Transitions</small></footer>
</main>

<!-- JS (from webroot/js) -->
<script src="<?= h($asset('js/navbar.js')) ?>" defer></script>
<script src="<?= h($asset('js/show-password.js?v=eye2')) ?>" defer></script>
<script src="<?= h($asset('js/ui-confirm.js')) ?>" defer></script>

<?= $this->fetch('script') ?>
</body>
</html>
