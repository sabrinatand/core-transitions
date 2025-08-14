<?php
$identity = $this->getRequest()->getAttribute('identity');
[$currentController, $currentAction] = [
    $this->getRequest()->getParam('controller'),
    $this->getRequest()->getParam('action')
];
$links     = $links ?? [];
$authLinks = $authLinks ?? [];
$brand     = $brand ?? 'App';
$menuId    = 'sidebar-nav';
?>
<nav class="sidebar" aria-label="Main navigation">
    <div class="sidebar__header">
        <span class="sidebar__brand"><?= h($brand) ?></span>
        <button class="sidebar__toggle" aria-controls="<?= $menuId ?>" aria-expanded="false" aria-label="Toggle menu">☰</button>
    </div>

    <div class="sidebar__menu" id="<?= $menuId ?>">
        <ul class="sidebar__list">
            <?php foreach ($links as $link):
                [$matchController, $matchAction] = $link['match'];
                $isActive = ($currentController === $matchController) && ($matchAction === null || $currentAction === $matchAction);
                ?>
                <li>
                    <?= $this->Html->link(
                        h($link['label']),
                        $link['url'],
                        ['class' => 'sidebar__link' . ($isActive ? ' is-active' : ''), 'aria-current' => $isActive ? 'page' : null]
                    ) ?>
                </li>
            <?php endforeach; ?>

            <?php if ($identity && !empty($authLinks)): ?>
                <?php foreach ($authLinks as $link): ?>
                    <li>
                        <?php
                        $label = h($link['label']);
                        $url   = $link['url'];
                        $class = 'sidebar__link';
                        if (!empty($link['method']) && strtolower($link['method']) === 'post') {
                            echo $this->Form->postLink($label, $url, [
                                'class' => $class,
                                'confirm' => $link['confirm'] ?? null,
                            ]);
                        } else {
                            echo $this->Html->link($label, $url, ['class' => $class]);
                        }
                        ?>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li><?= $this->Html->link('Login', ['controller' => 'Accounts', 'action' => 'login'], ['class' => 'sidebar__link']) ?></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
