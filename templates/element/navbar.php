<?php
/**
 * Sidebar / Navbar element (merged)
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
<header class="topbar sbnav">
    <div class="topbar__left">
        <button class="icon-btn topbar__burger js-sidebar-toggle"
                aria-controls="<?= h($menuId) ?>"
                aria-expanded="false"
                aria-label="Toggle menu">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>

        <?= $this->fetch('page_heading')
            ?: $this->Html->tag('h1', h($this->fetch('title')), ['class' => 'topbar__title']); ?>

        <?= $this->element('breadcrumbs'); ?>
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
                    <?= $this->Html->link(
                        __('Logout'),
                        ['controller' => 'Accounts', 'action' => 'logout'],
                        [
                            'data-confirm'    => true,
                            'data-title'      => __('Confirm logout'),
                            'data-message'    => __('Are you sure you want to log out?'),
                            'data-ok-label'   => __('Confirm'),
                            'data-ok-class'   => 'btn-danger',              // or 'btn-primary' if you want less destructive styling
                            'data-cancel-label'=> __('Cancel'),
                            'data-cancel-class'=> 'btn-outline',
                            'data-icon'       => $this->Url->image('icons/logout.png'), // <-- your different image
                            'data-method'     => 'post'
                        ]
                    ) ?>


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
                $iconHtml = $this->Html->image($iconPath, ['class' => 'sidebar__icon', 'alt' => '']);
                $label    = (string)$link['label'];

                echo '<li>'.
                    $this->Html->link(
                        $iconHtml
                        .'<span class="sidebar__text">'.h($label).'</span>'
                        .'<span class="sb-tip">'.h($label).'</span>',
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
                    // REPLACE the whole if/else with this:
                    $attrs = [
                        'escape'        => false,
                        'class'         => 'sidebar__link',
                        'data-confirm'  => true,
                        'data-title'    => ($link['label'] === 'Logout') ? __('Confirm logout') : __('Please confirm'),
                        'data-message'  => $link['confirm'] ?? __('Are you sure?'),
                        'data-ok-label' => ($link['label'] === 'Logout') ? __('Confirm') : __('OK'),
                        'data-ok-class' => 'btn-danger',
                        'data-cancel-label' => __('Cancel'),
                        'data-cancel-class' => 'btn-outline',
                        'data-icon'     => ($link['label'] === 'Logout')
                            ? $this->Url->image('icons/logout.png')
                            : $this->Url->image('icons/delete-bin.png'),
                        'data-method'   => (!empty($link['method']) && strtolower($link['method']) === 'post') ? 'post' : null,
                    ];

                    echo $this->Html->link($iconHtml.$labelHtml, $link['url'], $attrs);

                    echo '</li>';
                endforeach; ?>
            <?php else: ?>
                <li>
                    <?= $this->Html->link(
                        $this->Html->image('navbar/home.png',['class'=>'sidebar__icon','alt'=>''])
                        .'<span class="sidebar__text">Login</span>'
                        .'<span class="sb-tip">Login</span>',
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
        const BODY    = document.body;
        const KEY     = 'sbState';
        const sidebar = document.querySelector('nav.sidebar');
        const toggles = document.querySelectorAll('.js-sidebar-toggle');
        const MOBILE  = window.matchMedia('(max-width: 768px)');

        if (!sidebar || !toggles.length) return;

        // ---- desktop state helpers (persisted)
        function setDesktop(state){
            BODY.classList.toggle('sidebar-expanded', state === 'expanded');
            BODY.classList.toggle('sidebar-collapsed', state === 'collapsed');
            localStorage.setItem(KEY, state);
            toggles.forEach(btn => btn.setAttribute('aria-expanded', state === 'expanded' ? 'true' : 'false'));
        }

        // ---- mobile slide-in
        function openMobile(){
            sidebar.setAttribute('data-open', 'true');
            BODY.classList.add('sidebar-open');
            toggles.forEach(btn => btn.setAttribute('aria-expanded', 'true'));
        }
        function closeMobile(){
            sidebar.setAttribute('data-open', 'false');
            BODY.classList.remove('sidebar-open');
            toggles.forEach(btn => btn.setAttribute('aria-expanded', 'false'));
        }
        function toggleMobile(){
            (sidebar.getAttribute('data-open') === 'true') ? closeMobile() : openMobile();
        }

        // ---- init
        const saved = localStorage.getItem(KEY);
        if (MOBILE.matches) {
            closeMobile();
            setDesktop('collapsed'); // ensure consistent layout when resizing back
        } else {
            setDesktop(saved === 'expanded' ? 'expanded' : 'collapsed');
        }

        // ---- toggle clicks
        toggles.forEach(btn => {
            btn.addEventListener('click', () => {
                if (MOBILE.matches) {
                    toggleMobile();
                } else {
                    const now = BODY.classList.contains('sidebar-expanded') ? 'expanded' : 'collapsed';
                    setDesktop(now === 'expanded' ? 'collapsed' : 'expanded');
                }
                // update any modal offset that depends on sidebar width
                setTimeout(() => {
                    if (window.updateSidebarOffsetForModal) window.updateSidebarOffsetForModal();
                }, 260);
            });
        });

        // ---- switch behavior at breakpoint
        MOBILE.addEventListener('change', (e) => {
            if (e.matches) {
                closeMobile();
                setDesktop('collapsed');
            } else {
                const saved = localStorage.getItem(KEY) || 'collapsed';
                setDesktop(saved);
            }
            if (window.updateSidebarOffsetForModal) window.updateSidebarOffsetForModal();
        });

        // ---- userchip open/close (from your version)
        (function(){
            const chip = document.getElementById('userchip');
            if (!chip) return;

            function close() {
                chip.classList.remove('is-open');
                chip.setAttribute('aria-expanded','false');
            }
            chip.addEventListener('click', () => {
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
    })();
    (function(){
        const BODY = document.body;
        const sidebar = document.querySelector('nav.sidebar');
        const MOBILE  = window.matchMedia('(max-width: 768px)');

        if (!sidebar) return;

        // Mark aria-expanded while hovering (desktop only) and shift layout
        function armHoverOpen(){
            if (MOBILE.matches) return; // mobile untouched
            sidebar.addEventListener('mouseenter', onEnter);
            sidebar.addEventListener('mouseleave', onLeave);
        }
        function disarmHoverOpen(){
            sidebar.removeEventListener('mouseenter', onEnter);
            sidebar.removeEventListener('mouseleave', onLeave);
            BODY.classList.remove('sidebar-hover');
            syncAria(false);
        }
        function onEnter(){
            if (BODY.classList.contains('sidebar-collapsed')){
                BODY.classList.add('sidebar-hover');
                syncAria(true);
            }
        }
        function onLeave(){
            BODY.classList.remove('sidebar-hover');
            syncAria(false);
        }
        function syncAria(expanded){
            // Keep aria consistent with hover state for a11y
            document.querySelectorAll('.js-sidebar-toggle').forEach(btn=>{
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            });
        }

        // React to your breakpoint switcher
        MOBILE.addEventListener('change', (e)=>{
            if (e.matches) {
                disarmHoverOpen();
            } else {
                armHoverOpen();
            }
        });

        // Initial arm/disarm
        if (MOBILE.matches){ disarmHoverOpen(); } else { armHoverOpen(); }
    })();
    document.addEventListener('DOMContentLoaded', function(){
        const BODY     = document.body;
        const sidebar  = document.querySelector('nav.sidebar');
        const toggles  = document.querySelectorAll('.js-sidebar-toggle');
        const MOBILE   = window.matchMedia('(max-width: 768px)');

        if (!sidebar || !toggles.length) return;

        // add scrim if missing
        let scrim = document.querySelector('.sidebar__scrim');
        if (!scrim){
            scrim = document.createElement('button');
            scrim.type = 'button';
            scrim.className = 'sidebar__scrim';
            scrim.setAttribute('aria-hidden','true');
            document.body.appendChild(scrim);
        }

        function openMobile(){
            sidebar.setAttribute('data-open','true');
            BODY.classList.add('sidebar-open');
            toggles.forEach(b=>b.setAttribute('aria-expanded','true'));
        }
        function closeMobile(){
            sidebar.setAttribute('data-open','false');
            BODY.classList.remove('sidebar-open');
            toggles.forEach(b=>b.setAttribute('aria-expanded','false'));
        }
        function toggleMobile(){
            (sidebar.getAttribute('data-open') === 'true') ? closeMobile() : openMobile();
        }

        // (Re)bind clicks
        toggles.forEach(btn => {
            btn.addEventListener('click', function(ev){
                // prevent accidental form submits if a button sits in a form
                ev.preventDefault();
                if (MOBILE.matches) {
                    toggleMobile();
                } else {
                    // desktop: keep your expand/collapse behavior
                    const expanded = BODY.classList.contains('sidebar-expanded');
                    BODY.classList.toggle('sidebar-expanded', !expanded);
                    BODY.classList.toggle('sidebar-collapsed',  expanded);
                    localStorage.setItem('sbState', expanded ? 'collapsed' : 'expanded');
                    toggles.forEach(b=>b.setAttribute('aria-expanded', !expanded ? 'true':'false'));
                }
            }, { passive: true });
        });

        // tap scrim to close on mobile
        scrim.addEventListener('click', closeMobile);

        // keep states clean when crossing the breakpoint
        MOBILE.addEventListener('change', (e)=>{
            if (e.matches){
                // entering mobile
                closeMobile();
                BODY.classList.remove('sidebar-expanded');
                BODY.classList.add('sidebar-collapsed');
            } else {
                // leaving mobile – restore saved state
                const saved = localStorage.getItem('sbState') || 'collapsed';
                BODY.classList.toggle('sidebar-expanded', saved === 'expanded');
                BODY.classList.toggle('sidebar-collapsed', saved !== 'expanded');
                closeMobile();
            }
        });

        // initial state
        if (MOBILE.matches){
            closeMobile();
            BODY.classList.add('sidebar-collapsed');
            BODY.classList.remove('sidebar-expanded');
        } else {
            const saved = localStorage.getItem('sbState') || 'collapsed';
            BODY.classList.toggle('sidebar-expanded', saved === 'expanded');
            BODY.classList.toggle('sidebar-collapsed', saved !== 'expanded');
        }
    });
    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.js-sidebar-toggle').forEach(btn=>{
            btn.addEventListener('click', ()=>{
                const i = btn.querySelector('i');
                if (!i) return;
                i.classList.remove('fa-times','fa-close','fa-xmark');
                i.classList.add('fa-bars'); // lock to bars
            });
        });
    });
</script>
