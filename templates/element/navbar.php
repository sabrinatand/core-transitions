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

$identity = $this->getRequest()->getAttribute('identity');

$first = trim((string)($identity['first_name'] ?? ''));
$last  = trim((string)($identity['last_name'] ?? ''));
$email = trim((string)($identity['email'] ?? ''));
$role  = (string)($identity['role'] ?? '');

$displayName = ($first || $last)
    ? trim("$first $last")
    : ($email !== '' ? explode('@', $email, 2)[0] : 'User');

$initials = '';
if ($first || $last) {
    $initials = strtoupper(($first[0] ?? '') . ($last[0] ?? ''));
} elseif ($email !== '') {
    $initials = strtoupper($email[0]);
} else {
    $initials = 'U';
}
$roleLabel = $role ? ucfirst(strtolower($role)) : '';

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
<header class="topbar">
    <div class="topbar__left">
        <!-- (optional) a page icon / breadcrumb could go here later -->
        <button class="icon-btn topbar__burger js-sidebar-toggle"
                aria-controls="<?= h($menuId) ?>"
                aria-expanded="false"
                aria-label="Toggle menu">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
        <?= $this->fetch('page_heading')
            ?: $this->Html->tag('h1', h($this->fetch('title')), ['class' => 'topbar__title']); ?>
        <?= $this->element('breadcrumbs');?>
    </div>

    <div class="topbar__right">
        <?php if ($identity): ?>
            <div class="userchip" id="userchip" aria-haspopup="true" aria-expanded="false">
                <div class="userchip__frame">
                <div class="userchip__avatar" aria-hidden="true"><?= h($initials) ?></div>
                <div class="userchip__meta">
                    <div class="userchip__name"><?= h($displayName) ?></div>
                    <div class="userchip__role"><?= h($roleLabel) ?></div>
                </div>
                </div>

                <div class="userpanel" role="dialog" aria-label="Account menu">
                    <div class="userpanel__row">
                        <div class="userpanel__avatar"><?= h($initials) ?></div>
                        <div>
                            <div class="userpanel__name"><?= h($displayName) ?></div>
                            <div class="userpanel__role"><?= h($roleLabel) ?></div>
                        </div>
                    </div>
                    <?= $this->Form->postLink('Logout', ['controller'=>'Accounts','action'=>'logout'], [
                        'class'   => 'userpanel__logout',
                        'confirm' => 'Are you sure you want to log out?'
                    ]) ?>
                </div>
            </div>
        <?php else: ?>

            <a class="btn small" href="/accounts/login">Login</a>
        <?php endif; ?>
    </div>
</header>


<nav class="sidebar" data-open="false" aria-label="Main navigation">
    <div class="sidebar__header">
        <span class="sidebar__brand"><?= h($brand) ?></span>


        <button class="sidebar__toggle js-sidebar-toggle" aria-expanded="false" aria-label="Toggle menu">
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
                $iconHtml = $this->Html->image($iconPath, ['class' => 'sidebar__icon', 'alt' => '']);
                $label = (string)$link['label'];
                echo '<li>'.
                    $this->Html->link(
                        $iconHtml.'<span class="sidebar__text">'.h($label).'</span><span class="sb-tip">'.h($label).'</span>',
                        $link['url'],
                        [
                            'escape'       => false,
                            'class'        => 'sidebar__link'.($isActive ? ' is-active' : ''),
                            'aria-current' => $isActive ? 'page' : null,
                            'data-label'   => $label,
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

<script>
    (function () {
        const BODY = document.body;
        const KEY  = 'sbState';
        const saved = localStorage.getItem(KEY);
        if (saved === 'expanded') BODY.classList.add('sidebar-expanded');
        else BODY.classList.add('sidebar-collapsed');

        const btn = document.querySelector('.js-sidebar-toggle');
        if (!btn) return;

        function setState(next){
            BODY.classList.toggle('sidebar-expanded', next === 'expanded');
            BODY.classList.toggle('sidebar-collapsed', next === 'collapsed');
            localStorage.setItem(KEY, next);
            btn.setAttribute('aria-expanded', next === 'expanded' ? 'true' : 'false');
        }

        btn.addEventListener('click', () => {
            const now = BODY.classList.contains('sidebar-expanded') ? 'expanded' : 'collapsed';
            setState(now === 'expanded' ? 'collapsed' : 'expanded');
        });
    })();
    (function(){
        const chip = document.getElementById('userchip');
        if (!chip) return;
        const panel = chip.querySelector('.userpanel');

        function close() {
            chip.classList.remove('is-open');
            chip.setAttribute('aria-expanded','false');
        }
        chip.addEventListener('click', (e) => {
            chip.classList.toggle('is-open');
            chip.setAttribute('aria-expanded', chip.classList.contains('is-open') ? 'true' : 'false');
        });
        document.addEventListener('click', (e) => {
            if (!chip.contains(e.target)) close();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') close();
        });
    })();
</script>

