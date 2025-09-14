<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Account> $accounts
 * @var string $roleFilter
 * @var string $q
 */

$this->assign('title', __('Accounts'));

$tabs = [
    'all'           => __('View all'),
    'admin'         => __('Admin'),
    'supportworker' => __('Support worker'),
    'participant'   => __('Participant'),
    'guardian'      => __('Guardian'),
];

$roleLabels = [
    'admin'         => 'Admin',
    'guardian'      => 'Guardian',
    'participant'   => 'Participant',
    'supportworker' => 'Support Worker',
];

$roleChip = function (?string $role): string {
    return match ($role) {
        'admin'         => 'chip chip-lg chip-red',
        'supportworker' => 'chip chip-lg chip-blue',
        'participant'   => 'chip chip-lg chip-green',
        'guardian'      => 'chip chip-lg chip-grey',
        default         => 'chip chip-lg',
    };
};
?>
<head>
    <!-- Keep Material Symbols for the search icon look -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="container">
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:12px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <?= $this->Html->tag('h1', __('All accounts'), ['style' => 'margin:0;']) ?>
            <span class="muted" style="font-size:1.5rem;" data-accounts-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </div>
        <div class="list-actions" style="display:flex;gap:8px;align-items:center;">
            <?= $this->Html->link(__('New Account'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
        </div>
    </header>

    <div class="tabs-bar">
        <nav class="tabs-nav" role="tablist" aria-label="<?= __('Account filters') ?>">
            <?php foreach ($tabs as $key => $label):
                $isActive = ($roleFilter === $key);
                ?>
                <?= $this->Html->link(
                $label,
                ['action' => 'index', '?' => ['role' => $key, 'q' => $q]],
                [
                    'class' => 'tab-link' . ($isActive ? ' is-active' : ''),
                    'aria-current' => $isActive ? 'page' : null,
                    'role' => 'tab'
                ]
            ) ?>
            <?php endforeach; ?>
        </nav>

        <div class="tabs-right">
            <!-- Keep the GET form + hidden role; use Material search UI -->
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'search-form', 'role' => 'search', 'id' => 'account-search-form', 'autocomplete' => 'off']) ?>
            <?= $this->Form->hidden('role', ['value' => $roleFilter]) ?>
            <div class="search">
                <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                <input
                    class="search-input"
                    type="search"
                    name="q"
                    value="<?= h($q ?? '') ?>"
                    placeholder="<?= __('Search') ?>"
                    aria-label="<?= __('Search accounts') ?>"
                    id="account-search-input"
                />
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>

    <div class="table-responsive card">
        <table>
            <thead>
            <tr>
                <th><?= $this->Paginator->sort('first_name', __('Name')) ?></th>
                <th><?= __('Email') ?></th>
                <th><?= __('Role') ?></th>
                <th><?= $this->Paginator->sort('date_of_birth', __('DOB')) ?></th>
                <th><?= __('Status') ?></th>
                <th><?= $this->Paginator->sort('created', __('Created At')) ?></th>
                <th class="actions" style="text-align:right;"><?= __('Actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($accounts as $a): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:28px;height:28px;border-radius:50%;background:#e9ecef;display:inline-flex;align-items:center;justify-content:center;font-size:.8rem;">
                                <?php
                                $fi = strtoupper(substr((string)($a->first_name ?? ''), 0, 1));
                                echo $fi ?: strtoupper(substr((string)$a->email, 0, 1));
                                ?>
                            </div>
                            <div>
                                <div style="font-weight:600;">
                                    <?= h(trim(($a->first_name ?? '') . ' ' . ($a->last_name ?? '')) ?: $a->email) ?>
                                </div>
                                <?php if (!empty($a->first_name) || !empty($a->last_name)): ?>
                                    <div class="muted" style="font-size:.9rem;"><?= h($a->email) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>

                    <td><?= h($a->email) ?></td>

                    <td>
                        <span class="<?= $roleChip($a->role) ?>">
                            <?= h($roleLabels[$a->role] ?? $a->role) ?>
                        </span>
                    </td>

                    <td><?= $a->date_of_birth ? h($a->date_of_birth->format('Y-m-d')) : '—' ?></td>

                    <td>
                        <?= $this->Form->create(null, [
                            'url'   => ['action' => 'toggleActive', $a->id],
                            'style' => 'display:inline;'
                        ]) ?>
                        <?php
                        $current = $a->is_active ? 'active' : 'inactive';
                        echo $this->Form->select('status_fake', ['active'=>__('Active'),'inactive'=>__('Inactive')], [
                            'value' => $current,
                            'class' => 'account-status-select',
                            'data-current' => $current,
                            'aria-label' => __('Change status'),
                        ]);
                        ?>
                        <?= $this->Form->end() ?>
                    </td>

                    <td><?= h($a->created?->format('M j, Y') ?? $a->created) ?></td>

                    <td class="actions" style="text-align:right; position:relative;">
                        <button class="menu-btn dots-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">
                            <img src="<?= $this->Url->image('dots.png') ?>" alt="" aria-hidden="true" />
                        </button>
                        <div class="menu-pop" role="menu" tabindex="-1" style="right:0;">
                            <div class="menu-list">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $a->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                <?= $this->Html->link(__('Edit'), ['action' => 'edit', $a->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                <?php if (empty($a->is_super_admin)): ?>
                                    <?= $this->Form->postLink(
                                        __('Delete'),
                                        ['action' => 'delete', $a->id],
                                        ['class'=>'menu-item danger','role'=>'menuitem','confirm'=>__('Are you sure you want to delete "{0}" ?', $a->email)]
                                    ) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($accounts) === 0): ?>
                <tr><td colspan="7" class="muted" style="text-align:center;"><?= __('No accounts found.') ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<style>
    .muted{color:#6b7280}
    .card{background:#fff;border:1px solid #eee;border-radius:12px;padding:0}
    .menu-pop{position:absolute;top:36px;display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;min-width:140px;box-shadow:0 8px 24px rgba(0,0,0,.07);z-index:10}
    .menu-pop.open{display:block}
    .menu-list{display:flex;flex-direction:column;padding:6px}
</style>

<script>
    (function () {
        // ----- Live search: debounce + AJAX, keeps role & q, updates tbody + counter -----
        const form  = document.getElementById('account-search-form');
        const input = document.getElementById('account-search-input');
        if (form && input) {
            let timer = null;
            let composing = false;
            let inFlight = null; // AbortController

            input.addEventListener('compositionstart', () => composing = true);
            input.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });

            input.addEventListener('input', () => {
                if (composing) return;
                queueSearch(200);
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    input.value = '';
                    queueSearch(100);
                }
            });

            function queueSearch(delay) {
                if (timer) clearTimeout(timer);
                timer = setTimeout(runSearch, delay);
            }

            function runSearch() {
                // Build URL from form (preserves role), reset to page 1
                const params = new URLSearchParams(new FormData(form));
                params.set('page', '1');
                const base = form.getAttribute('action') || window.location.pathname;
                const url  = base + (base.includes('?') ? '&' : '?') + params.toString();

                if (inFlight) inFlight.abort();
                inFlight = new AbortController();

                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: inFlight.signal
                })
                    .then(r => r.text())
                    .then(html => {
                        const doc = new DOMParser().parseFromString(html, 'text/html');

                        // Swap just the tbody for speed
                        const newBody = doc.querySelector('table tbody');
                        const curBody = document.querySelector('table tbody');
                        if (newBody && curBody) curBody.replaceWith(newBody);

                        // Update the total counter if present
                        const newCounter = doc.querySelector('[data-accounts-counter]');
                        const curCounter = document.querySelector('[data-accounts-counter]');
                        if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                        // Keep URL in sync (back/forward/shareable)
                        window.history.replaceState(null, '', url);
                    })
                    .catch(err => {
                        if (err.name === 'AbortError') return;
                        form.submit(); // fallback full reload
                    });
            }
        }

        // ----- Status dropdown: auto-submit if changed -----
        document.addEventListener('change', function(e){
            const sel = e.target.closest('.account-status-select');
            if(!sel) return;
            const current = sel.getAttribute('data-current');
            const chosen  = sel.value;
            if(current !== chosen){
                const f = sel.closest('form');
                if(f) f.submit();
            }
        });

        // ----- Three-dots menu (delegated) -----
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.menu-btn');
            // close any open menus
            document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            if(btn){
                const pop = btn.parentElement.querySelector('.menu-pop');
                if(pop){ pop.classList.add('open'); (pop.querySelector('.menu-item')||pop).focus(); e.stopPropagation(); }
            }
        });

        document.addEventListener('keydown', e => {
            if(e.key === 'Escape'){
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            }
        });
    })();
</script>
