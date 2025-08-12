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

$this->Html->css(['normalize.min', 'navbar'], ['block' => true]); // requires /webroot/css/navbar.css
$this->Html->script(['navbar'], ['block' => true]);               // requires /webroot/js/navbar.js
$cakeDescription = 'CORE Transitions';
?>
<!doctype html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($cakeDescription) ?>: <?= h($this->fetch('title') ?: '') ?></title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
    <?= $this->fetch('meta') . $this->fetch('css') . $this->fetch('script') ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<?= $this->element('navbar', [
    'brand' => 'CORE Transitions',
    'links' => [
        ['label' => 'Home',      'url' => ['controller' => 'Pages',    'action' => 'display', 'home'], 'match' => ['Pages', 'display']],
        ['label' => 'Accounts',  'url' => ['controller' => 'Accounts', 'action' => 'index'],             'match' => ['Accounts', null]],
        ['label' => 'Dashboard', 'url' => ['controller' => 'Dashboard','action' => 'index'],             'match' => ['Dashboard', 'index']],
        ['label' => 'Goals',     'url' => ['controller' => 'Goals',    'action' => 'index'],             'match' => ['Goals', null]],
        ['label' => 'Badges',    'url' => ['controller' => 'Badges',   'action' => 'index'],             'match' => ['Badges', null]],
    ],
    // Logout as POST with confirm
    'authLinks' => [[
        'label'   => 'Logout',
        'url'     => ['controller' => 'Accounts', 'action' => 'logout'],
        'method'  => 'post',
        'confirm' => 'Are you sure you want to log out?'
    ]],
]) ?>

<main id="main" class="main-content" tabindex="-1">
    <?= $this->Flash->render() ?>
    <?= $this->fetch('content') ?>
</main>

<footer class="footer"><small>&copy; <?= date('Y') ?> CORE Transitions</small></footer>
</body>
</html>
