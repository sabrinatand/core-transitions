<?php
/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @since         0.10.0
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 * @var \App\View\AppView $this
 */

$this->Html->css(
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css',
    ['block' => true]);
$this->Html->css(['normalize.min', 'milligram.min', 'fonts', 'cake', 'navbar', 'forms'], ['block' => true]);
$this->Html->script(['navbar', 'show-password.js?v=eye2'], ['block' => true]);
$cakeDescription = 'CORE Transitions';

$isLoggedIn = $this->Identity->isLoggedIn();
$role = $isLoggedIn ? strtolower((string)$this->Identity->get('role')) : null;
$isLogin = (bool)($this->fetch('isLoginPage') ?? false);

$menus = [
    'admin' => [
        ['label' => 'Home',     'url' => '/',                                 'match' => ['Pages', 'home']],
        ['label' => 'Accounts', 'url' => ['controller' => 'Accounts',   'action' => 'index'],                  'match' => ['Accounts', null]],
        ['label' => 'Participants','url' => ['controller' => 'Participants','action' => 'index'],                   'match' => ['Participants', null]],
//        ['label' => 'Assign support worker',    'url' => ['controller' => 'ParticipantSupportWorkers',  'action' => 'index'],                  'match' => ['ParticipantSupportWorkers', null]],
//        ['label' => 'Assign Guardian',    'url' => ['controller' => 'GuardiansParticipants', 'action' => 'index'],                 'match' => ['GuardiansParticipants', null]],
        ['label' => 'Activities',  'url' => ['controller' => 'Activities', 'action' => 'index'],                  'match' => ['Activities', null]],
//        ['label' => 'Photos',   'url' => ['controller' => 'Photos',     'action' => 'index'],                  'match' => ['Photos', null]],
        ['label' => 'Goals',    'url' => ['controller' => 'NdisGoals',  'action' => 'index'],                  'match' => ['NdisGoals', null]],
//        ['label' => 'Progress Updates',  'url' => ['controller' => 'ProgressUpdates','action' => 'index'],                    'match' => ['ProgressUpdates', null]],
    ],
    'guardian' => [
        ['label' => 'Home',     'url' => '/',                                 'match' => ['Pages', 'home']],
        ['label' => 'Participants','url' => ['controller' => 'Participants','action' => 'index'],                   'match' => ['Participants', null]],
//        ['label' => 'Messages',   'url' => ['controller' => 'Messages',     'action' => 'index'],                   'match' => ['Messages', null]],
    ],
    'participant' => [
        ['label' => 'Home',     'url' => '/',                                 'match' => ['Pages', 'home']],
//        ['label' => 'Goals',  'url' => ['controller' => 'NdisGoals', 'action' => 'index'],                        'match' => ['NdisGoals', null]],
//        ['label' => 'Photos',  'url' => ['controller' => 'Photos', 'action' => 'index'],                          'match' => ['Photos', null]],
        ['label' => 'Activities',  'url' => ['controller' => 'Activities', 'action' => 'index'],                  'match' => ['Activities', null]],
//        ['label' => 'Progress Updates',  'url' => ['controller' => 'ProgressUpdates', 'action' => 'index'],                  'match' => ['ProgressUpdates', null]],
//        ['label' => 'Rewards','url' => ['controller' => 'Rewards',   'action' => 'index'],                        'match' => ['Rewards', null]],
    ],
    'supportworker' => [
        ['label' => 'Home',     'url' => '/',                                 'match' => ['Pages', 'home']],
        ['label' => 'Participants','url' => ['controller' => 'Participants','action' => 'index'],                   'match' => ['Participants', null]],
        ['label' => 'Activities', 'url' => ['controller' => 'Activities',  'action' => 'index'],                        'match' => ['Activities', null]],
        ['label' => 'Goals',  'url' => ['controller' => 'NdisGoals', 'action' => 'index'],                        'match' => ['NdisGoals', null]],
//        ['label' => 'Progress Updates',  'url' => ['controller' => 'ProgressUpdates','action' => 'index'],                    'match' => ['ProgressUpdates', null]],
//        ['label' => 'Milestones',   'url' => ['controller' => 'Milestones','action' => 'index'],                    'match' => ['Milestones', null]],
    ],
    'public' => [
        ['label' => 'Home',            'url' => ['controller' => 'Pages',    'action' => 'display', 'home'], 'match' => ['Pages', null]],
//        ['label' => 'Login',           'url' => ['controller' => 'Accounts', 'action' => 'login'],            'match' => ['Accounts', 'login']],
//        ['label' => 'Forgot Password', 'url' => ['controller' => 'Accounts', 'action' => 'forgotPassword'],   'match' => ['Accounts', 'forgotPassword']],
    ],
];

$links = $menus[$role] ?? $menus['public'];

$authLinks = $isLoggedIn ? [[
    'label'   => 'Logout',
    'url'     => ['controller' => 'Accounts', 'action' => 'logout'],
    'method'  => 'post',
    'confirm' => 'Are you sure you want to log out?',
]] : [];

$roleCssMap = [
    'admin'         => ['support', 'admin'],
    'supportworker' => ['support', 'admin'],
    'participant'   => ['participant', 'support', 'admin'],
    'guardian'      => ['guardian', 'admin', 'support'],
];

if (isset($roleCssMap[$role])) {
    foreach ($roleCssMap[$role] as $cssFile) {
        $this->Html->css($cssFile, ['block' => true]);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <?= $this->Html->css(
        'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0',
        ['block' => true]
    ) ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($cakeDescription) ?>: <?= h($this->fetch('title') ?: '') ?></title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?php // queue scripts for later (do not render here) ?>
    <?= $this->Html->script('ui-confirm.js', ['block' => true]) ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<?php if (!$isLogin): ?>
    <?= $this->element('navbar', [
        'brand' => 'CORE Transitions',
        'links' => $links,
        'authLinks' => $authLinks,
    ]) ?>
<?php endif; ?>


<main id="main" class="main-content<?= $isLogin ? ' main-content--flush' : '' ?>" tabindex="-1">
    <div id="toast-stack" aria-live="polite" aria-atomic="true">
        <?= $this->Flash->render() ?>
    </div>
    <?= $this->fetch('content') ?>
    <?php if (!$isLogin): ?>
        <footer class="footer"><small>&copy; <?= date('Y') ?> CORE Transitions</small></footer>
    <?php endif; ?>

    <?= $this->element('confirm_modal') ?> <!-- inject modal once -->


    <script>
        // Auto-dismiss & close logic
        (function () {
            function hide(t) {
                t.classList.add('toast--hide');
                t.addEventListener('transitionend', () => t.remove(), { once: true });
            }
            // Auto-dismiss based on data-timeout (default 4000ms)
            document.querySelectorAll('#toast-stack .toast').forEach(t => {
                const ms = parseInt(t.dataset.timeout || '4000', 10);
                if (ms > 0) setTimeout(() => hide(t), ms);
            });
            // Click X to close
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.toast__close');
                if (!btn) return;
                const t = btn.closest('.toast');
                if (t) hide(t);
            });
        })();
    </script>

    <style>
        /* Top-center stack */
        #toast-stack{
            position:fixed; top:16px; left:50%; transform:translateX(-50%);
            z-index:9999; display:flex; flex-direction:column; gap:10px;
            pointer-events:none; /* lets clicks pass through when no toast */
        }
        #toast-stack .toast{ pointer-events:auto; } /* clickable toasts */

        /* Toast base */
        .toast{
            min-width: 320px; max-width: 680px;
            display:grid; grid-template-columns: 28px 1fr 28px; align-items:center; gap:12px;
            padding:12px 14px; border-radius:12px; box-shadow:0 10px 28px rgba(0,0,0,.12);
            background:#f3f4f6; color:#111827; font-size:14px;
            transition: opacity .25s ease, transform .25s ease;
        }
        .toast--hide{ opacity:0; transform: translateY(-8px); }

        .toast__icon{
            display:flex; align-items:center; justify-content:center;
            width:28px; height:28px; border-radius:999px; background:none;
        }
        .toast__title{ font-weight:700; margin-right:.25rem; }
        .toast__body{ display:flex; flex-wrap:wrap; gap:.25rem; }
        .toast__close{
            border:0; background:transparent; cursor:pointer; font-size:18px; line-height:1;
            display:flex; align-items:center; justify-content:center; color:inherit;
        }

        /* Type colors (tuned to your sample) */
        .toast--success{ background:#d1fae5; color: #000000; }
        .toast--info   { background:#bae6fd; color:#000000; }
        .toast--warning{ background:#fde68a; color:#000000; }
        .toast--error  { background:#fecaca; color:#000000; }


    </style>
</main>
<?= $this->fetch('script') ?>
</body>
</html>

