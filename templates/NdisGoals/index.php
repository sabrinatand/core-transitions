<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 * @var string|null $role
 * @var array|null $canEditFor
 * @var array|null $canDeleteFor
 * @var \App\Model\Entity\Participant[]|array|null $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 */

$this->assign('title', __('NDIS Goals'));

$chipForStatus = fn (?string $s) => match ($s) {
    'planned'     => 'chip chip-red',
    'in_progress' => 'chip chip-blue',
    'on_hold'     => 'chip chip-grey',
    'completed'   => 'chip chip-green',
    default       => 'chip',
};
$chipForDifficulty = fn (?string $d) => match (strtolower((string)$d)) {
    'easy'   => 'chip chip-green',
    'medium' => 'chip chip-orange',
    'hard'   => 'chip chip-red',
    default  => 'chip',
};
$short = function (?string $t, int $limit = 110): string {
    $t = trim((string)$t);
    if ($t === '') return '—';
    return mb_strwidth($t) > $limit ? rtrim(mb_strimwidth($t, 0, $limit, '…')) : $t;
};

$role         = $role         ?? '';
$canEditFor   = $canEditFor   ?? [];
$canDeleteFor = $canDeleteFor ?? [];
$inArchived   = ($this->request->getParam('action') === 'archived');
?>
<section class="goals-shell container">
    <header class="goals-head">
        <h1 class="goals-title"><?= __('NDIS Goals') ?></h1>
    </header>

    <div class="tabs-bar">
        <nav class="tabs-nav" role="tablist" aria-label="<?= __('Goal filters') ?>">
            <?php $isActiveTab = !$inArchived; ?>
            <?= $this->Html->link(
                __('Active Goals'),
                ['action' => 'index'],
                [
                    'class' => 'tab-link' . ($isActiveTab ? ' is-active' : ''),
                    'role'  => 'tab',
                    'aria-current' => $isActiveTab ? 'page' : null
                ]
            ) ?>

            <?php if (in_array($role, ['admin', 'supportworker'], true)): ?>
                <?= $this->Html->link(
                    __('Archived Goals'),
                    ['action' => 'archived'],
                    [
                        'class' => 'tab-link' . ($inArchived ? ' is-active' : ''),
                        'role'  => 'tab',
                        'aria-current' => $inArchived ? 'page' : null
                    ]
                ) ?>
            <?php endif; ?>
        </nav>
    </div>

    <?php if (empty($ndisGoals) && in_array($role, ['admin', 'supportworker'], true)): ?>
        <div class="goals-grid">
            <a class="goal-add card js-open-create" href="<?= $this->Url->build(['action' => 'add']) ?>" aria-label="<?= __('Create Goal') ?>">
                <div class="goal-add__icon" aria-hidden="true">
                    <?= $this->Html->image('plus.png', ['alt' => '', 'aria-hidden' => 'true', 'style' => 'width:44px;height:44px;']) ?>
                </div>
                <div class="goal-add__text"><?= __('New goal') ?></div>
            </a>
        </div>
    <?php elseif (!empty($ndisGoals)): ?>
        <div class="goals-grid">
            <?php if (in_array($role, ['admin', 'supportworker'], true)): ?>
                <a class="goal-add card js-open-create" href="<?= $this->Url->build(['action' => 'add']) ?>" aria-label="<?= __('Create Goal') ?>">
                    <div class="goal-add__icon" aria-hidden="true">
                        <?= $this->Html->image('plus.png', ['alt' => '', 'class' => 'goal-add__img']) ?>
                    </div>
                    <div class="goal-add__text"><?= __('New goal') ?></div>
                </a>
            <?php endif; ?>

            <?php foreach ($ndisGoals as $g): ?>
                <?php
                $pid    = $g->participant_id ?? null;
                $pidKey = $pid === null ? null : (string)$pid;

                $canEdit = (!empty($g->can_edit))
                    || ($canEditFor['*'] ?? false)
                    || ($pid !== null && ($canEditFor[$pid] ?? false));

                $canDelete = ($role === 'admin')
                    || ($canDeleteFor['*'] ?? false)
                    || ($pidKey !== null && ($canDeleteFor[$pidKey] ?? false));

                $total = (int)($g->total_milestones ?? 0);
                $done  = (int)($g->completed_milestones ?? 0);
                $pct   = $total > 0 ? max(0, min(100, (int)round($done * 100 / $total)))
                    : (($g->status === 'completed') ? 100 : 0);
                $viewUrl = $this->Url->build(['action' => 'view', $g->id]);
                ?>
                <article
                    class="goal-card card"
                    data-goal-id="<?= (int)$g->id ?>"
                    data-href="<?= $viewUrl ?>"
                    role="link"
                    tabindex="0"
                    aria-label="<?= h(__('View goal: {0}', $g->title)) ?>"
                >
                    <div class="goal-main">
                        <div class="goal-row">
                            <h3 class="goal-title"><?= h($g->title) ?></h3>

                            <div class="menu">
                                <button class="menu-btn" aria-haspopup="true" aria-expanded="false" aria-controls="menu-<?= (int)$g->id ?>" title="<?= __('Actions') ?>">
                                    <?= $this->Html->image('dots.png', ['alt' => '', 'class' => 'menu-icon']) ?>
                                </button>

                                <div class="menu-pop" id="menu-<?= (int)$g->id ?>" role="menu" tabindex="-1">
                                    <div class="menu-list">
                                        <?= $this->Html->link(__('View'), ['action' => 'view', $g->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                        <?= $this->Html->link(
                                            __('Add Activity'),
                                            ['controller' => 'Activities', 'action' => 'add', '?' => ['goal_id' => $g->id]],
                                            ['role' => 'menuitem', 'class' => 'menu-item']
                                        ) ?>

                                        <?php if ($canEdit): ?>
                                            <a href="#" class="menu-item js-open-edit" role="menuitem" data-goal-id="<?= (int)$g->id ?>">
                                                <?= __('Edit') ?>
                                            </a>

                                            <?php if (in_array($role, ['admin', 'supportworker'], true)): ?>
                                                <?php if ($inArchived): ?>
                                                    <?= $this->Form->postLink(
                                                        __('Unarchive'),
                                                        ['action' => 'unarchive', $g->id],
                                                        ['class' => 'menu-item', 'role' => 'menuitem', 'confirm' => __('Restore this goal to Active list?')]
                                                    ) ?>
                                                <?php else: ?>
                                                    <?= $this->Form->postLink(
                                                        __('Archive'),
                                                        ['action' => 'archive', $g->id],
                                                        ['class' => 'menu-item', 'role' => 'menuitem', 'confirm' => __('Archive this goal? You can restore it from Archived tab.')]
                                                    ) ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php if ($canDelete): ?>
                                            <?= $this->Form->postLink(
                                                __('Delete'),
                                                ['action' => 'delete', $g->id],
                                                [
                                                    'class'   => 'menu-item danger',
                                                    'role'    => 'menuitem',
                                                    'confirm' => __('Are you sure you want to delete this goal ({0})? This action can not be undone.', h($g->title)),
                                                ]
                                            ) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="goal-desc"><?= h($short($g->description ?? null)) ?></p>

                        <div class="goal-tags">
                            <span class="<?= $chipForStatus($g->status) ?>">
                                <?= h($g->status_label ?? ucfirst((string)$g->status)) ?>
                            </span>
                            <span class="<?= $chipForDifficulty($g->difficulty) ?>">
                                <?= h(ucfirst((string)$g->difficulty)) ?>
                            </span>
                        </div>

                        <div class="goal-progress">
                            <div class="gp-bar"><span style="width: <?= $pct ?>%"></span></div>
                            <div class="gp-meta">
                                <strong><?= $pct ?>%</strong>
                                <?php if ($total > 0): ?>
                                    <span><?= __('Milestones: {0}/{1}', $done, $total) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>

                <template id="edit-tpl-<?= (int)$g->id ?>">
                    <?= $this->element('edit_form', [
                        'ndisGoal'          => $g,
                        'participants'      => $participants ?? [],
                        'lockedParticipant' => $lockedParticipant ?? null,
                    ]) ?>
                </template>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(__('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')) ?></p>
    </div>
</section>

<!-- Create -->
<div id="goalCreateModal" class="modal-overlay" style="display:none;">
    <div class="modal-content modal-lg">
        <header class="modal-header">
            <h2 style="margin:0;"><?= __('Create new goal') ?></h2>
            <button type="button" class="modal-close" aria-label="<?= __('Close') ?>" data-close-modal="goalCreateModal">×</button>
        </header>
        <div class="modal-body">
            <?= $this->element('add_form', [
                'ndisGoal'          => $ndisGoal ?? $this->fetch('ndisGoal') ?? (new \App\Model\Entity\NdisGoal()),
                'participants'      => $participants ?? ($this->fetch('participants') ?? []),
                'lockedParticipant' => $lockedParticipant ?? null,
            ]) ?>
        </div>
    </div>
</div>

<!-- Edit -->
<div id="goalEditModal" class="modal-overlay" style="display:none;">
    <div class="modal-content modal-lg">
        <header class="modal-header">
            <h2 style="margin:0;"><?= __('Edit Goal') ?></h2>
            <button type="button" class="modal-close" aria-label="<?= __('Close') ?>" data-close-modal="goalEditModal">×</button>
        </header>
        <div class="modal-body" id="goalEditBody"></div>
    </div>
</div>

<style>
    /* minimal cues; move to your CSS file if you prefer */
    .goal-card[role="link"] { cursor: pointer; }
    .goal-card[role="link"]:hover { box-shadow: 0 6px 18px rgba(0,0,0,.06); }
    .goal-card[role="link"]:focus-within { outline: 3px solid #cdb898; outline-offset: 2px; }
</style>

<script>
    (function(){
        function show(id){ const el=document.getElementById(id); if(el) el.style.display='flex'; }
        function hide(id){ const el=document.getElementById(id); if(el) el.style.display='none'; }

        // Open "Create" modal
        document.addEventListener('click', function(e){
            const openBtn = e.target.closest('.js-open-create');
            if(openBtn){ e.preventDefault(); show('goalCreateModal'); }
        });

        // Open menu popover (three dots)
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.menu-btn');
            document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            if (btn) {
                const pop = btn.parentElement.querySelector('.menu-pop');
                if (pop) {
                    pop.classList.add('open');
                    (pop.querySelector('.menu-item') || pop).focus();
                    e.stopPropagation();
                }
            }
        });

        // Load edit form into modal
        document.addEventListener('click', function(e){
            const editBtn = e.target.closest('.js-open-edit');
            if(!editBtn) return;
            e.preventDefault();

            document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));

            const goalId = editBtn.getAttribute('data-goal-id');
            const tpl    = document.getElementById('edit-tpl-' + goalId);
            const body   = document.getElementById('goalEditBody');

            if(tpl && body){
                body.innerHTML = '';
                body.appendChild(tpl.content.cloneNode(true));
                show('goalEditModal');
            }
        });

        // Close modals
        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal]');
            if(closeBtn){ hide(closeBtn.getAttribute('data-close-modal')); }

            if(e.target.classList && e.target.classList.contains('modal-overlay')){
                hide(e.target.id);
            }
        });
        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape'){
                hide('goalCreateModal');
                hide('goalEditModal');
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            }
        });

        // -------- Full-card navigation (click) ----------
        document.addEventListener('click', function(e){
            const card = e.target.closest('.goal-card[role="link"]');
            if (!card) return;

            // Ignore clicks on interactive stuff inside the card
            if (e.target.closest('a, button, .menu, .menu-pop, [role="menu"], [role="button"], input, select, textarea, label')) {
                return;
            }
            // If selecting text, don't navigate
            if (window.getSelection && window.getSelection().toString().length > 0) {
                return;
            }

            const url = card.getAttribute('data-href');
            if (!url) return;

            if (e.metaKey || e.ctrlKey) {
                window.open(url, '_blank');
            } else {
                window.location.href = url;
            }
        });

        // -------- Keyboard navigation (Enter / Space) ----------
        document.addEventListener('keydown', function(e){
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const card = e.target.closest('.goal-card[role="link"]');
            if (!card) return;

            const url = card.getAttribute('data-href');
            if (url) {
                e.preventDefault();
                window.location.href = url;
            }
        });
    })();
</script>
