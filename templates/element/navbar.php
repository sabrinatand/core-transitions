<?php
/**
 * Sidebar / Navbar element
 *
 * Expects:
 * - string $brand
 * - array<int, array{label:string,url:mixed,match:array{0:string,1:?string},icon?:string}> $links
 * - array<int, array{label:string,url:mixed,method?:string,confirm?:string,icon?:string}> $authLinks
 */

$identity = $this->getRequest()->getAttribute('identity');
[$currentController, $currentAction] = [
    $this->getRequest()->getParam('controller'),
    $this->getRequest()->getParam('action')
];

$links     = $links ?? [];
$authLinks = $authLinks ?? [];
$brand     = $brand ?? 'App';
$menuId    = 'sidebar-nav';

$defaultIcon = 'navbar/home.png';
$resolveIcon = function(array $link) use ($defaultIcon): string {
    if (!empty($link['icon'])) return $link['icon'];

    $label = strtolower(preg_replace('/[^a-z0-9]+/i', '', $link['label'] ?? ''));
    $cands = [$label, rtrim($label, 's')];
    foreach ($cands as $c) {
        $p = WWW_ROOT . 'img' . DS . 'navbar' . DS . $c . '.png';
        if (is_file($p)) return 'navbar/' . $c . '.png';
    }
    return $defaultIcon;
};
?>

<!-- Off-canvas sidebar (mobile) / static rail (desktop) -->
<nav class="sidebar" data-open="false" aria-label="Main navigation">
    <div class="sidebar__header">
        <span class="sidebar__brand"><?= h($brand) ?></span>


        <button class="sidebar__toggle js-sidebar-toggle"
                aria-controls="<?= h($menuId) ?>"
                aria-expanded="false"
                aria-label="Toggle menu">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
    </div>

    <div class="sidebar__menu" id="<?= h($menuId) ?>">
        <ul class="sidebar__list">
            <?php foreach ($links as $link):
                [$matchController, $matchAction] = $link['match'];
                $isActive = ($currentController === $matchController)
                    && ($matchAction === null || $currentAction === $matchAction);

                $iconPath = $resolveIcon($link);
                $iconHtml = $this->Html->image($iconPath, [
                    'class' => 'sidebar__icon',
                    'alt'   => ''
                ]);
                $labelHtml = '<span class="sidebar__text">'.h($link['label']).'</span>';

                echo '<li>'.
                    $this->Html->link(
                        $iconHtml.$labelHtml,
                        $link['url'],
                        [
                            'escape'       => false,
                            'class'        => 'sidebar__link'.($isActive ? ' is-active' : ''),
                            'aria-current' => $isActive ? 'page' : null
                        ]
                    ).
                    '</li>';
            endforeach; ?>

            <?php if (!empty($authLinks) && $identity): ?>
                <?php foreach ($authLinks as $link):
                    $iconPath = $resolveIcon($link);
                    $iconHtml = $this->Html->image($iconPath, ['class'=>'sidebar__icon','alt'=>'']);
                    $labelHtml = '<span class="sidebar__text">'.h($link['label']).'</span>';
                    echo '<li>';
                    if (!empty($link['method']) && strtolower($link['method']) === 'post') {
                        echo $this->Form->postLink($iconHtml.$labelHtml, $link['url'], [
                            'escape'  => false,
                            'class'   => 'sidebar__link',
                            'confirm' => $link['confirm'] ?? null,
                        ]);
                    } else {
                        echo $this->Html->link($iconHtml.$labelHtml, $link['url'], ['escape'=>false,'class'=>'sidebar__link']);
                    }
                    echo '</li>';
                endforeach; ?>
            <?php else: ?>
                <li>
                    <?= $this->Html->link(
                        $this->Html->image('navbar/home.png',['class'=>'sidebar__icon','alt'=>'']).'<span class="sidebar__text">Login</span>',
                        ['controller'=>'Accounts','action'=>'login'],
                        ['escape'=>false,'class'=>'sidebar__link']
                    ) ?>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
