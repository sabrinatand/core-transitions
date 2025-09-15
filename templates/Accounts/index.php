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
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="container">
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:12px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <?= $this->Html->tag('h1', __('All accounts'), ['style' => 'margin:0;']) ?>
            <span class="muted" style="font-size:1.1rem;" data-accounts-counter>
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
                echo $this->Html->link(
                    $label,
                    ['action' => 'index', '?' => ['role' => $key, 'q' => $q]],
                    [
                        'class' => 'tab-link' . ($isActive ? ' is-active' : ''),
                        'aria-current' => $isActive ? 'page' : null,
                        'role' => 'tab'
                    ]
                );
            endforeach; ?>
        </nav>

        <div class="tabs-right">
            <!-- GET form exactly like participants (AJAX only when typing) -->
            <?= $this->Form->create(null, [
                'type' => 'get',
                'class' => 'search-form',
                'role' => 'search',
                'id' => 'acct-search-form',
                'autocomplete' => 'off'
            ]) ?>
            <?= $this->Form->hidden('role', ['value' => $roleFilter]) ?>
            <div class="search">
                <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
                <input
                    class="search-input"
                    type="search"
                    name="q"
                    value="<?= h($q ?? '') ?>"
                    placeholder="<?= __('Search by name or email') ?>"
                    aria-label="<?= __('Search accounts') ?>"
                    id="acctSearchInput"
                    autocomplete="off"
                />
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>

    <div class="table-wrap card">
        <table class="acct-table">
            <thead>
            <tr>
                <th><?= $this->Paginator->sort('first_name', __('Name')) ?></th>
                <th><?= __('Role') ?></th>
                <th><?= __('Status') ?></th>
                <th class="th-created"><?= $this->Paginator->sort('created', __('Created')) ?></th>
                <th class="actions" style="text-align:right;"><?= __('Actions') ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($accounts as $a): ?>
                <tr>
                    <td>
                        <div class="cell-flex">
                            <div class="avatar-dot">
                                <?php
                                $fi = strtoupper(substr((string)($a->first_name ?? ''), 0, 1));
                                echo $fi ?: strtoupper(substr((string)$a->email, 0, 1));
                                ?>
                            </div>
                            <div class="cell-stack">
                                <div class="txt-strong wrap-wide">
                                    <?= h(trim(($a->first_name ?? '') . ' ' . ($a->last_name ?? '')) ?: $a->email) ?>
                                </div>
                                <?php if (!empty($a->first_name) || !empty($a->last_name)): ?>
                                    <div class="muted small wrap-ellipsis-lg"><?= h($a->email) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>


                    <td>
                        <span class="<?= $roleChip($a->role) ?>">
                            <?= h($roleLabels[$a->role] ?? $a->role) ?>
                        </span>
                    </td>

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

                    <td class="th-created nowrap muted">
                        <?= h($a->created?->format('M j, Y') ?? $a->created) ?>
                    </td>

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
                                        ['class'=>'menu-item','role'=>'menuitem','confirm'=>__('Are you sure you want to delete "{0}" ?', $a->email)]
                                    ) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($accounts) === 0): ?>
                <tr><td colspan="5" class="muted" style="text-align:center;"><?= __('No accounts found.') ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php
    // Keep current filters in paginator links
    $this->Paginator->options([
        'url' => [
            'action' => 'index',
            '?'      => $this->request->getQueryParams(),
        ],
    ]);
    ?>
    <div class="paginator" style="margin-top:12px;">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
    </div>
</section>

<script>
    (function () {
        // AJAX live search (only while typing)
        const form  = document.getElementById('acct-search-form');
        const input = document.getElementById('acctSearchInput');

        let debounceTimer = null;
        let composing = false;
        let inFlight = null;

        if (form && input) {
            input.addEventListener('compositionstart', () => { composing = true; });
            input.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });
            input.addEventListener('input', () => { if (!composing) queueSearch(200); });
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { input.value = ''; queueSearch(100); }
            });
        }

        function queueSearch(delay) {
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, delay);
        }

        function runSearch() {
            if (!form || !input) return;

            const params = new URLSearchParams(window.location.search);
            const fd = new FormData(form);
            for (const [k, v] of fd.entries()) params.set(k, v);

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

                    const newBody = doc.querySelector('.acct-table tbody');
                    const curBody = document.querySelector('.acct-table tbody');
                    if (newBody && curBody) curBody.replaceWith(newBody);

                    const newPager = doc.querySelector('.paginator');
                    const curPager = document.querySelector('.paginator');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    const newCounter = doc.querySelector('[data-accounts-counter]');
                    const curCounter = document.querySelector('[data-accounts-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    window.history.replaceState(null, '', url);
                })
                .catch(err => { if (err.name !== 'AbortError') form.submit(); });
        }

        // status quick-submit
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

        // actions menu
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.menu-btn');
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
