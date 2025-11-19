<?php
/**
 * Sidebar / Navbar element (merged)
 *
 * Expects:
 * - string $brand
 * - array<int, array{label:string,url:mixed,match:array{0:string,1:?string},icon?:string}> $links
 * - array<int, array{label:string,url:mixed,method?:string,confirm?:string,icon?:string}> $authLinks
 * - (optional) \Authentication\IdentityInterface|array|null $identity  // pass from layout when possible
 * - (optional) bool $showUserChip  // default: true if identity present
 * - (optional) bool $errorMode     // if set, you can adjust styling/behavior (not required here)
 */

$req = $this->getRequest();

[$currentController, $currentAction] = [
    (string)$req->getParam('controller'),
    (string)$req->getParam('action'),
];

$identity = $identity ?? $req->getAttribute('identity');

$roleForChip = strtolower((string)(
    (is_array($identity) ? ($identity['role'] ?? null)
        : (is_object($identity) && method_exists($identity, 'get') ? $identity->get('role') : null))
    ?? 'public'
));

$showUserChip = isset($showUserChip)
    ? (bool)$showUserChip
    : ($identity && !in_array($roleForChip, ['public','guest','anonymous'], true));

$links       = $links ?? [];
$authLinks   = $authLinks ?? [];
$brand       = $brand ?? 'App';
$menuId      = 'sidebar-nav';

// Safely read identity fields (works for ArrayAccess identities too)
$first = trim((string)($identity['first_name'] ?? ''));
$last  = trim((string)($identity['last_name'] ?? ''));
$email = trim((string)($identity['email'] ?? ''));
$role  = (string)($identity['role'] ?? '');

$prettyEmail = $email;
if ($email && strpos($email, '@') !== false) {
    [$u, $d] = explode('@', $email, 2);
    $prettyEmail = h($u) . '<wbr>@' . h($d);   // safe + allows wrap at @
}

$displayName = $first || $last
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
$resolveIcon = function (array $link) use ($defaultIcon): string {
    if (!empty($link['icon'])) {
        return $link['icon'];
    }
    $label = strtolower(preg_replace('/[^a-z0-9]+/i', '', $link['label'] ?? ''));
    $cands = [$label, rtrim($label, 's')];
    foreach ($cands as $c) {
        $p = WWW_ROOT . 'img' . DS . 'navbar' . DS . $c . '.png';
        if (is_file($p)) {
            return 'navbar/' . $c . '.png';
        }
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

        <?= $this->element('breadcrumbs'); ?>
    </div>

    <div class="topbar__right">
        <?php if ($showUserChip && $identity) : ?>
            <div class="userchip" id="userchip" aria-haspopup="true" aria-expanded="false">
                <div class="userchip__frame">
                    <div class="userchip__avatar" aria-hidden="true"><?= h($initials) ?></div>
                    <div class="userchip__meta">
                        <div class="userchip__name"><?= h($displayName) ?></div>
                        <div class="userchip__role"><?= h($roleLabel) ?></div>
                    </div>
                </div>

                <div class="userpanel profile-pop" role="dialog" aria-label="Account menu">
                    <div class="pp__header">
                        <span class="pp__email"><?= $prettyEmail ?></span>
                        <button
                            type="button"
                            class="modal-close ico-btn"
                            data-close-modal="goalCreateModal"
                            aria-label="<?= h(__('Close')) ?>"
                            title="<?= h(__('Close')) ?>">
                            <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
                        </button>
                    </div>

                    <div class="pp__avatar" aria-hidden="true"><?= h($initials) ?></div>
                    <h4 class="pp__hello">Hi, <?= h($displayName) ?>!</h4>

                    <hr class="pp__rule" />

                    <?= $this->Html->link(
                        __('Logout'),
                        ['controller' => 'Accounts', 'action' => 'logout'],
                        [
                            'class'             => 'pp__logout',
                            'data-confirm'      => true,
                            'data-title'        => __('Confirm logout'),
                            'data-message'      => __('Are you sure you want to log out?'),
                            'data-ok-label'     => __('Confirm'),
                            'data-ok-class'     => 'btn rf-btn primary',
                            'data-cancel-label' => __('Cancel'),
                            'data-cancel-class' => 'btn rf-btn',
                            'data-icon'         => $this->Url->image('icons/logout.png'),
                            'data-method'       => 'post',
                        ],
                    ) ?>
                </div>
            </div>
        <?php else : ?>
            <a class="btn small" href="/accounts/login">Login</a>
        <?php endif; ?>
    </div>
</header>

<nav class="sidebar" data-open="false" aria-label="Main navigation">
    <div class="sidebar__header">
        <a class="sidebar__brand" href="<?= $this->Url->build('/') ?>">
            <?= $this->Html->image('core-logo-white.png', [
                'alt'   => 'CORE Transitions',
                'class' => 'sidebar__brand-img',
            ]) ?>
        </a>

        <button class="sidebar__toggle js-sidebar-toggle"
                aria-controls="<?= h($menuId) ?>"
                aria-expanded="false"
                aria-label="Toggle menu">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>
    </div>

    <div class="sidebar__menu" id="<?= h($menuId) ?>">
        <ul class="sidebar__list">
            <?php foreach ($links as $link) :
                [$matchController, $matchAction] = $link['match'];
                $isActive = ($currentController === $matchController)
                    && ($matchAction === null || $currentAction === $matchAction);

                $iconPath = $resolveIcon($link);
                $iconHtml = $this->Html->image($iconPath, ['class' => 'sidebar__icon', 'alt' => '']);
                $label    = (string)$link['label'];

                echo '<li>' .
                    $this->Html->link(
                        $iconHtml
                        . '<span class="sidebar__text">' . h($label) . '</span>'
                        . '<span class="sb-tip">' . h($label) . '</span>',
                        $link['url'],
                        [
                            'escape'       => false,
                            'class'        => 'sidebar__link' . ($isActive ? ' is-active' : ''),
                            'aria-current' => $isActive ? 'page' : null,
                            'data-label'   => $label,
                        ],
                    ) .
                    '</li>';
            endforeach; ?>

            <?php if (!empty($authLinks) && $showUserChip) : ?>
                <?php foreach ($authLinks as $link) :
                    $iconPath = $resolveIcon($link);
                    $iconHtml = $this->Html->image($iconPath, ['class' => 'sidebar__icon','alt' => '']);
                    $labelHtml = '<span class="sidebar__text">' . h($link['label']) . '</span>';
                    echo '<li>';

                    $attrs = [
                        'escape'            => false,
                        'class'             => 'sidebar__link',
                        'data-confirm'      => true,
                        'data-title'        => $link['label'] === 'Logout' ? __('Confirm logout') : __('Please confirm'),
                        'data-message'      => $link['confirm'] ?? __('Are you sure?'),
                        'data-ok-label'     => $link['label'] === 'Logout' ? __('Confirm') : __('OK'),
                        'data-ok-class'     => 'btn rf-btn primary',
                        'data-cancel-label' => __('Cancel'),
                        'data-cancel-class' => 'btn rf-btn',
                        'data-icon'         => $link['label'] === 'Logout'
                            ? $this->Url->image('icons/logout.png')
                            : $this->Url->image('icons/delete-bin.png'),
                        'data-method'       => !empty($link['method']) && strtolower($link['method']) === 'post' ? 'post' : null,
                    ];

                    echo $this->Html->link($iconHtml . $labelHtml, $link['url'], $attrs);
                    echo '</li>';
                endforeach; ?>
            <?php else : ?>
                <li>
                    <?= $this->Html->link(
                        $this->Html->image('navbar/home.png', ['class' => 'sidebar__icon','alt' => ''])
                        . '<span class="sidebar__text">Login</span>'
                        . '<span class="sb-tip">Login</span>',
                        ['controller' => 'Accounts','action' => 'login'],
                        ['escape' => false,'class' => 'sidebar__link'],
                    ) ?>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<script>
    /* === SB HOVER HOLD BOOT (must run first) === */
    (function(){
        try{
            const MOBILE = window.matchMedia('(max-width: 768px)');
            // Always start in collapsed mode on desktop; ignore any old stored state
            localStorage.removeItem('sbState');
            const saved = 'collapsed';
            document.body.classList.add('sidebar-collapsed');
            document.body.classList.remove('sidebar-expanded');

            // NEW: session flag = immediate one-shot force (no timing race)
            const force = sessionStorage.getItem('sbForceHover') === '1';
            // fallback: time-window hold
            const holdUntil = Number(localStorage.getItem('sbHoverHoldUntil') || 0);
            const validHold = holdUntil && Date.now() < holdUntil;

            if (!MOBILE.matches && saved !== 'expanded' && (force || validHold)){
                document.body.classList.add('sidebar-hover');
                document.body.dataset.sbHold = '1';
            }

            // one-shot; clear force so only this page load uses it
            if (force) sessionStorage.removeItem('sbForceHover');
        }catch(e){}
    })();
    /* === SB HOVER HANDOFF (keep open if actually hovered) === */
    (function handoffToRealHover(){
        try {
            const MOBILE  = window.matchMedia('(max-width: 768px)');
            if (MOBILE.matches) return;
            const sidebar = document.querySelector('nav.sidebar');
            if (!sidebar) return;

            // Wait two frames so :hover is computed
            requestAnimationFrame(()=>requestAnimationFrame(()=>{
                const isHovered = sidebar.matches(':hover');
                if (isHovered) {
                    // Cursor is still over the sidebar → stay open without any timeout
                    document.body.classList.add('sidebar-hover');
                    document.body.dataset.sbHold = '1';
                } else {
                    // Not hovered → drop the forced hold so it can collapse normally
                    if (document.body.dataset.sbHold === '1') {
                        document.body.classList.remove('sidebar-hover');
                        delete document.body.dataset.sbHold;
                    }
                }
            }));
        } catch(e){}
    })();

    /* sidebar + userchip JS from your version */
    (function () {
        const BODY    = document.body;
        const KEY     = 'sbState';
        const sidebar = document.querySelector('nav.sidebar');
        const toggles = document.querySelectorAll('.js-sidebar-toggle');
        const MOBILE  = window.matchMedia('(max-width: 768px)');

        if (!sidebar || !toggles.length) return;

        function setDesktop(state){
            // Desktop is controlled by hover only; this just ensures base classes.
            BODY.classList.toggle('sidebar-expanded', state === 'expanded');
            BODY.classList.toggle('sidebar-collapsed', state === 'collapsed');
            toggles.forEach(btn => btn.setAttribute('aria-expanded', state === 'expanded' ? 'true' : 'false'));
        }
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

        // Ignore any stored state – desktop is always collapsed by default
        if (MOBILE.matches) {
            closeMobile();
            setDesktop('collapsed');
        } else {
            setDesktop('collapsed');
        }

        toggles.forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (MOBILE.matches) {
                    // Mobile: burger opens/closes the drawer
                    e.preventDefault();
                    e.stopPropagation();
                    toggleMobile();
                } else {
                    // Desktop: **hard ignore** this click so it can’t lock anything
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return;
                }

                setTimeout(() => {
                    if (window.updateSidebarOffsetForModal) {
                        window.updateSidebarOffsetForModal();
                    }
                }, 260);
            });
        });


        MOBILE.addEventListener('change', (e) => {
            if (e.matches) {
                closeMobile();
                setDesktop('collapsed');
            } else {
                // Desktop: always return to collapsed; hover handles expansion.
                setDesktop('collapsed');
            }
            if (window.updateSidebarOffsetForModal) window.updateSidebarOffsetForModal();
        });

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
            document.addEventListener('click', (e) => { if (!chip.contains(e.target)) close(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
        })();
    })();
    (function(){
        const BODY    = document.body;
        const sidebar = document.querySelector('nav.sidebar');
        const MOBILE  = window.matchMedia('(max-width: 768px)');
        if (!sidebar) return;

        const HOLD_KEY = 'sbHoverHoldUntil';
        const HOLD_MS  = 2500; // keep expanded across navigation for ~2.5s

        function setHold(ms = HOLD_MS){
            localStorage.setItem(HOLD_KEY, String(Date.now() + ms));
        }
        function clearHold(){
            localStorage.removeItem(HOLD_KEY);
            delete BODY.dataset.sbHold;
        }

        function syncAria(expanded){
            document.querySelectorAll('.js-sidebar-toggle').forEach(btn=>{
                btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            });
        }

        function onEnter(){
            if (MOBILE.matches) return;
            if (BODY.classList.contains('sidebar-collapsed')){
                BODY.classList.add('sidebar-hover');
                syncAria(true);
            }
        }
        function onLeave(){
            BODY.classList.remove('sidebar-hover');
            syncAria(false);
            clearHold();
        }

        function armHoverOpen(){
            if (MOBILE.matches) return;

            // Standard hover behaviour
            sidebar.addEventListener('mouseenter', onEnter);
            sidebar.addEventListener('mouseleave', onLeave);

            // NEW: when clicking a sidebar link in collapsed mode, set a short-lived hold
            sidebar.addEventListener('mousedown', (e)=>{
                const a = e.target && e.target.closest('a.sidebar__link');
                if (!a) return;
                if (BODY.classList.contains('sidebar-collapsed')){
                    // one-shot immediate force for the next page
                    sessionStorage.setItem('sbForceHover','1');
                    // timed fallback in case of slower nav
                    localStorage.setItem('sbHoverHoldUntil', String(Date.now() + 2500));
                    BODY.dataset.sbHold = '1';
                }
            }, { passive: true });

            // If we arrived with a hold (set by previous page), keep aria in sync.
            // We now stay open until a real mouseleave happens (no timers).
            if (BODY.dataset.sbHold === '1' && BODY.classList.contains('sidebar-collapsed')){
                syncAria(true);
            }

        }

        function disarmHoverOpen(){
            sidebar.removeEventListener('mouseenter', onEnter);
            sidebar.removeEventListener('mouseleave', onLeave);
            // Don't forcibly remove hover if a hold marker is present
            if (!BODY.dataset.sbHold){
                BODY.classList.remove('sidebar-hover');
                syncAria(false);
            }
        }

        MOBILE.addEventListener('change', (e)=>{ e.matches ? disarmHoverOpen() : armHoverOpen(); });
        MOBILE.matches ? disarmHoverOpen() : armHoverOpen();
    })();


    document.addEventListener('DOMContentLoaded', function(){
        const BODY     = document.body;
        const sidebar  = document.querySelector('nav.sidebar');
        const toggles  = document.querySelectorAll('.js-sidebar-toggle');
        const MOBILE   = window.matchMedia('(max-width: 768px)');
        if (!sidebar || !toggles.length) return;

        let scrim = document.querySelector('.sidebar__scrim');
        if (!scrim){
            scrim = document.createElement('button');
            scrim.type = 'button';
            scrim.className = 'sidebar__scrim';
            scrim.setAttribute('aria-hidden','true');
            document.body.appendChild(scrim);
        }

        function openMobile(){ sidebar.setAttribute('data-open','true'); BODY.classList.add('sidebar-open'); toggles.forEach(b=>b.setAttribute('aria-expanded','true')); }
        function closeMobile(){ sidebar.setAttribute('data-open','false'); BODY.classList.remove('sidebar-open'); toggles.forEach(b=>b.setAttribute('aria-expanded','false')); }
        function toggleMobile(){ (sidebar.getAttribute('data-open') === 'true') ? closeMobile() : openMobile(); }

        toggles.forEach(btn => {
            btn.addEventListener('click', function(ev){
                if (MOBILE.matches) {
                    // Mobile: still open/close the drawer
                    ev.preventDefault();
                    ev.stopPropagation();
                    toggleMobile();
                } else {
                    // Desktop: **fully block** this click so it can’t toggle classes anywhere
                    ev.preventDefault();
                    ev.stopImmediatePropagation();
                    return;
                }
            }, { passive: false });
        });

        scrim.addEventListener('click', closeMobile);

        MOBILE.addEventListener('change', (e)=>{
            if (e.matches){
                closeMobile();
                BODY.classList.remove('sidebar-expanded');
                BODY.classList.add('sidebar-collapsed');
            } else {
                // Desktop: always collapsed
                BODY.classList.remove('sidebar-expanded');
                BODY.classList.add('sidebar-collapsed');
                closeMobile();
            }
        });

        if (MOBILE.matches){
            closeMobile();
            BODY.classList.add('sidebar-collapsed');
            BODY.classList.remove('sidebar-expanded');
        } else {
            // Desktop: start collapsed; hover scripts handle expansion/hold
            BODY.classList.add('sidebar-collapsed');
            BODY.classList.remove('sidebar-expanded');
        }
    });
    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.js-sidebar-toggle').forEach(btn=>{
            btn.addEventListener('click', ()=>{
                const i = btn.querySelector('i');
                if (!i) return;
                i.classList.remove('fa-times','fa-close','fa-xmark');
                i.classList.add('fa-bars');
            });
        });
    });
</script>
