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
                <th><?= $this->Paginator->sort('email', __('Name / Email')) ?></th>
                <th><?= __('Role') ?></th>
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
                                <?= strtoupper(substr((string)$a->email, 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-weight:600;"><?= h($a->email) ?></div>
                                <div class="muted" style="font-size:.9rem;">
                                    <?= '@' . h(strtok((string)$a->email, '@')) ?>
                                </div>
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

                    <td><?= h($a->created?->format('M j, Y') ?? $a->created) ?></td>

                    <td class="actions" style="text-align:right; position:relative;">
                        <button class="menu-btn dots-btn" aria-haspopup="true" aria-expanded="false" title="<?= __('Actions') ?>">
                            <img src="<?= $this->Url->image('dots.png') ?>" alt="" aria-hidden="true" />
                        </button>
                        <div class="menu-pop" role="menu" tabindex="-1" style="right:0;">
                            <div class="menu-list">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $a->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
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
                <tr><td colspan="5" class="muted" style="text-align:center;"><?= __('No accounts found.') ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="paginator" style="margin-top:12px;">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} of {{count}}')) ?></p>
    </div>
</section>

<!-- Minimal styles + menu behaviour -->
<style>
    .muted{color:#6b7280}
    .card{background:#fff;border:1px solid #eee;border-radius:12px;padding:0}
    .chip{display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:.85rem;background:#f3f4f6}
    .chip-lg{font-size:.95rem;padding:6px 12px}
    .chip-red{background:#fee2e2}
    .chip-blue{background:#e0f2fe}
    .chip-green{background:#dcfce7}
    .chip-grey{background:#e5e7eb}

    .icon-btn{background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:6px 8px;cursor:pointer}
    .icon-btn:hover{background:#f9fafb}
    .menu-pop{position:absolute;top:36px;display:none;background:#fff;border:1px solid #e5e7eb;border-radius:10px;min-width:140px;box-shadow:0 8px 24px rgba(0,0,0,.07);z-index:10}
    .menu-pop.open{display:block}
    .menu-list{display:flex;flex-direction:column;padding:6px}
    .menu-item{padding:8px 10px;border-radius:8px;display:block}
    .menu-item:hover{background:#f3f4f6}
    .menu-item.danger{color:#b91c1c}
    /* make the status select a bit tighter */
    .account-status-select{min-width:140px}
</style>

<script>
    (function(){
        // Status dropdown: if changed vs current, submit its form (calls toggleActive which flips)
        document.addEventListener('change', function(e){
            const sel = e.target.closest('.account-status-select');
            if(!sel) return;
            const current = sel.getAttribute('data-current');
            const chosen  = sel.value;
            if(current !== chosen){
                // submit the parent form (POST to toggleActive/:id)
                const form = sel.closest('form');
                if(form) form.submit();
            } else {
                // do nothing when re-selecting the same state
            }
        });

        // Three dots menu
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
