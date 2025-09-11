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

<section class="container">
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:12px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <?= $this->Html->tag('h1', __('All accounts'), ['style' => 'margin:0;']) ?>
            <span class="muted" style="font-size:1.5rem;">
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
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'search-form']) ?>
            <?= $this->Form->hidden('role', ['value' => $roleFilter]) ?>

            <div class="search-wrap">
    <span class="search-icon-box">
        <img
            src="<?= $this->Url->image('search.png') ?>"
            alt=""
            aria-hidden="true"
            class="search-icon"
        />
    </span>
                <input
                    type="search"
                    name="q"
                    value="<?= h($q ?? '') ?>"
                    placeholder="<?= __('Search...') ?>"
                    class="search-input"
                    aria-label="<?= __('Search accounts') ?>"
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
                <th class="actions" style="text-align:right;">&<?= __('Actions') ?></th>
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

                    <td>
                        <?= $a->date_of_birth ? h($a->date_of_birth->format('Y-m-d')) : '—' ?>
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
    (function(){
        document.addEventListener('change', function(e){
            const sel = e.target.closest('.account-status-select');
            if(!sel) return;
            const current = sel.getAttribute('data-current');
            const chosen  = sel.value;
            if(current !== chosen){
                const form = sel.closest('form');
                if(form) form.submit();
            }
        });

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
