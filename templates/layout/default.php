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
$cakeDescription = 'Core Transitions - Align with your CORE, navigate transitions with confidence';

$isLoggedIn = $this->Identity->isLoggedIn();
$role = $isLoggedIn ? strtolower((string)$this->Identity->get('role')) : null;
$isLogin = (bool)($this->fetch('isLoginPage') ?? false);

$menus = [
    'admin' => [
        ['label' => 'Home',     'url' => '/',                                 'match' => ['Pages', 'home']],
        ['label' => 'Accounts', 'url' => ['controller' => 'Accounts',   'action' => 'index'],                  'match' => ['Accounts', null]],
        ['label' => 'Participants','url' => ['controller' => 'Participants','action' => 'index'],                   'match' => ['Participants', null]],
        ['label' => 'Goals',    'url' => ['controller' => 'NdisGoals',  'action' => 'index'],                  'match' => ['NdisGoals', null]],
        ['label' => 'Activities',  'url' => ['controller' => 'Activities', 'action' => 'index'],                  'match' => ['Activities', null]],
        ['label' => 'Assign support worker',    'url' => ['controller' => 'ParticipantSupportWorkers',  'action' => 'index'],                  'match' => ['ParticipantSupportWorkers', null]],
        ['label' => 'Assign Guardian',    'url' => ['controller' => 'GuardiansParticipants', 'action' => 'index'],                 'match' => ['GuardiansParticipants', null]],
//        ['label' => 'Photos',   'url' => ['controller' => 'Photos',     'action' => 'index'],                  'match' => ['Photos', null]],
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
    <?= $this->Html->meta('icon', '/img/icons/logo-icon.png') ?>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?php // queue scripts for later (do not render here) ?>
    <?= $this->Html->script('ui-confirm.js', ['block' => true]) ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<?php if (!$isLogin): ?>
    <button
        class="sidebar__launcher js-sidebar-toggle"
        aria-controls="sidebar-nav"
        aria-expanded="false"
        aria-label="Open menu">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>

    <?= $this->element('navbar', [
        'brand'     => 'Core Transitions',
        'links'     => $links,
        'authLinks' => $authLinks,
        'identity'  => $this->Identity->isLoggedIn() ? $this->Identity->get() : null,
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
        /**
         * ModalStack: tracks open popovers & modals so ESC closes the top-most first.
         * - Popovers: must have `.open` class (e.g., .filter-popover.open)
         * - Modals:   must have `.modal-overlay` and an id (e.g., #goalCreateModal, #pvModal, #assignModal)
         * - To auto-remove a modal from DOM on close, add: data-remove-on-close="true"
         */
        (function () {
            if (window.ModalStack) return;

            const stack = [];

            function visible(el){ return !!el && getComputedStyle(el).display !== 'none'; }
            function top(){
                for (let i = stack.length - 1; i >= 0; i--) {
                    if (visible(stack[i])) return stack[i];
                }
                return null;
            }
            function push(el){
                const i = stack.indexOf(el);
                if (i !== -1) stack.splice(i, 1);
                stack.push(el);
            }
            function pop(el){
                const i = stack.indexOf(el);
                if (i !== -1) stack.splice(i, 1);
            }
            function show(el){ if (!el) return; el.style.display = 'flex'; push(el); }
            function hide(el){
                if (!el) return;
                if (el.id === 'pvModal') {
                    const pvRe = /^#pv\/\d+(?:\/[a-z]+)?$/i;
                    if (pvRe.test(location.hash)) {
                        const noHash = location.pathname + location.search;
                        history.replaceState(null, '', noHash);
                    }
                }
                const removeOnClose = el.hasAttribute('data-remove-on-close');
                if (removeOnClose) el.remove(); else el.style.display = 'none';
                pop(el);
            }

            // Popovers: extend selector if you add more types
            function closeTopPopoverIfAny(){
                const open = Array.from(document.querySelectorAll('.filter-popover.open,[data-popover].open'));
                const p = open.pop();
                if (!p) return false;
                p.classList.remove('open');
                return true;
            }

            // ESC closes: popover → top-most modal
            document.addEventListener('keydown', (e) => {
                if (e.key !== 'Escape') return;

                if (closeTopPopoverIfAny()) { e.stopPropagation(); return; }

                const t = top();
                if (t) { hide(t); e.stopPropagation(); }
            }, true);

            // Close via [data-close-modal]
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-close-modal]');
                if (!btn) return;
                const id = btn.getAttribute('data-close-modal');
                const el = document.getElementById(id);
                if (el) hide(el);
            });

            // Overlay click closes that overlay
            document.addEventListener('click', (e) => {
                const overlay = e.target.closest('.modal-overlay');
                if (overlay && e.target === overlay) hide(overlay);
            });

            window.ModalStack = { show, hide, push, top };
        })();
    </script>


    <script>
        (function () {
            const stack = document.getElementById('toast-stack');

            function show(t){
                requestAnimationFrame(() => t.classList.add('toast--show'));
            }
            function hide(t){
                t.classList.add('toast--hide');
                t.addEventListener('transitionend', () => t.remove(), { once:true });
            }

            stack?.querySelectorAll('.toast').forEach(t => show(t));

            stack?.querySelectorAll('.toast').forEach(t => {
                const ms = parseInt(t.dataset.timeout || '4000', 10);
                if (ms > 0) setTimeout(() => hide(t), ms);
            });

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.toast__close');
                if (!btn) return;
                const t = btn.closest('.toast');
                if (t) hide(t);
            });
        })();
    </script>

    <style>
        /* ========== Toast base ========== */
        #toast-stack{
            position:fixed; top:18px; left:50%; transform:translateX(-50%);
            z-index:9999; display:flex; flex-direction:column; gap:14px;
            pointer-events:none; width:min(96vw, 500px);
        }
        #toast-stack .toast{ pointer-events:auto; }

        .toast{
            --accent: #9ca3af;
            --bg: #f9fafb;
            --bd: #e5e7eb;
            --title-col: #111827;
            --text-col: #374151;

            position: relative;
            display: grid; grid-template-columns: auto 1fr auto; gap: 12px;
            align-items: center;

            background: var(--bg);
            color: var(--text-col);
            border: 1px solid var(--bd);
            border-radius: 12px;
            padding: 16px 18px;

            box-shadow:
                inset 8px 0 0 var(--accent),
                0 14px 28px rgba(0,0,0,.10),
                0 6px 10px rgba(0,0,0,.06);

            opacity: 0;
            transform: translateX(-10px);
            transition: transform .22s ease, opacity .22s ease, box-shadow .22s ease;

            --icon-size: 30px;
            --close-size: 15px;
            --subtitle-size: 1.2rem;
            --title-size: 1.5rem;
        }

        .toast.toast--show{ opacity:1; transform:translateX(0); }
        .toast.toast--hide{ opacity:0; transform:translateX(12px); }

        .toast > img.toast-icon{ width:var(--icon-size); height:var(--icon-size); display:block; }
        .toast .toast__close img{ width:var(--close-size); height:var(--close-size); display:block; }
        #toast-stack .toast > img.toast-icon{
            filter: none;
            -webkit-filter: none;
            mix-blend-mode: normal;
            opacity: 1;
            background: transparent;

            -webkit-mask: none;
            mask: none;
        }

        .toast__title{ display:block; font-weight:700; margin:0 0 3px 0; font-size:var(--title-size); color:var(--title-col); }
        .toast__text { font-size:var(--subtitle-size); line-height:1.35; }

        #toast-stack .toast__close{
            background: transparent;
            border: 0;
            box-shadow: none;
            padding: 0;
            line-height: 0;
            border-radius: 0;
            appearance: none;
            -webkit-appearance: none;
        }
        .toast__close:hover{ filter:brightness(.9); }
        #toast-stack .toast__close:focus{
            background: transparent;
            box-shadow: none;
            outline: none;
            filter: none;
        }


        .toast::before{ content:none; }

        .toast--success{
            --accent:    #34d399;
            --bg:        #f0fdf4;
            --bd:        #bbf7d0;
            --title-col: #065f46;
            --text-col:  #14532d;
        }
        .toast--info{
            --accent:    #60a5fa;
            --bg:        #eff6ff;
            --bd:        #bfdbfe;
            --title-col: #1e3a8a;
            --text-col:  #1e40af;
        }
        .toast--warning{
            --accent:    #f59e0b;
            --bg:        #fffbeb;
            --bd:        #fde68a;
            --title-col: #7c2d12;
            --text-col:  #78350f;
        }
        .toast--error{
            --accent:    #f87171;
            --bg:        #fef2f2;
            --bd:        #fecaca;
            --title-col: #7f1d1d;
            --text-col:  #7f1d1d;
        }

    </style>
</main>
<?= $this->fetch('script') ?>
</body>
</html>

