<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 * @var string|null $role
 * @var array|null $canEditFor   // e.g. ['*' => true] or [<participant_id> => true]
 * @var array|null $canDeleteFor // e.g. ['*' => true] or [<participant_id> => true]
 * @var \App\Model\Entity\Participant[]|array|null $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 */

$this->assign('title', __('NDIS Goals'));

// ---- helpers (UI) ----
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

// ---- defaults / flags (from main) ----
$role         = $role         ?? '';
$canEditFor   = $canEditFor   ?? [];
$canDeleteFor = $canDeleteFor ?? [];
$inArchived   = ($this->request->getParam('action') === 'archived');
?>
<section class="goals-shell container">
    <header class="goals-head">
        <h1 class="goals-title"><?= __('NDIS Goals') ?></h1>
    </header>

    <!-- Active / Archived tabs (logic from main, simple UI buttons) -->
    <div class="tabs" style="margin:12px 0;">
        <?= $this->Html->link(
            __('Active Goals'),
            ['action' => 'index'],
            ['class' => 'button' . (!$inArchived ? '' : ' button-outline')]
        ) ?>
        <?= $this->Html->link(
            __('Archived Goals'),
            ['action' => 'archived'],
            ['class' => 'button' . ($inArchived ? '' : ' button-outline')]
        ) ?>
    </div>

    <?php if (empty($ndisGoals) && $role !== 'participant'): ?>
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
            <?php if ($role !== 'participant'): ?>
                <a class="goal-add card js-open-create" href="<?= $this->Url->build(['action' => 'add']) ?>" aria-label="<?= __('Create Goal') ?>">
                    <div class="goal-add__icon" aria-hidden="true">+</div>
                    <div class="goal-add__text"><?= __('New goal') ?></div>
                </a>
            <?php endif; ?>

            <?php foreach ($ndisGoals as $g): ?>
                <?php
                // ---- permissions (from main) ----
                $pid    = $g->participant_id ?? null;
                $pidKey = $pid === null ? null : (string)$pid;

                $canEdit = (!empty($g->can_edit))
                    || ($canEditFor['*'] ?? false)
                    || ($pid !== null && ($canEditFor[$pid] ?? false));

                $canDelete = ($role === 'admin')
                    || ($canDeleteFor['*'] ?? false)
                    || ($pidKey !== null && ($canDeleteFor[$pidKey] ?? false));

                // ---- progress (from main) ----
                $total = (int)($g->total_milestones ?? 0);
                $done  = (int)($g->completed_milestones ?? 0);
                $pct   = $total > 0 ? max(0, min(100, (int)round($done * 100 / $total)))
                    : (($g->status === 'completed') ? 100 : 0);
                ?>
                <article class="goal-card card" data-goal-id="<?= (int)$g->id ?>">
                    <div class="goal-main">
                        <div class="goal-row">
                            <h3 class="goal-title"><?= h($g->title) ?></h3>

                            <div class="menu">
                                <button
                                    class="menu-btn"
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    aria-controls="menu-<?= (int)$g->id ?>"
                                    title="<?= __('Actions') ?>"
                                >
                                    <?= $this->Html->image('settings.png', ['alt' => 'Settings', 'class' => 'menu-icon']) ?>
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
                                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $g->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>

                                            <!-- Archive / Unarchive actions (from main) -->
                                            <?php if ($inArchived): ?>
                                                <?= $this->Form->postLink(
                                                    __('Unarchive'),
                                                    ['action' => 'unarchive', $g->id],
                                                    [
                                                        'class'   => 'menu-item',
                                                        'role'    => 'menuitem',
                                                        'confirm' => __('Restore this goal to Active list?'),
                                                    ]
                                                ) ?>
                                            <?php else: ?>
                                                <?= $this->Form->postLink(
                                                    __('Archive'),
                                                    ['action' => 'archive', $g->id],
                                                    [
                                                        'class'   => 'menu-item',
                                                        'role'    => 'menuitem',
                                                        'confirm' => __('Archive this goal? You can restore it from Archived tab.'),
                                                    ]
                                                ) ?>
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
        <p><?= $this->Paginator->counter(
                __('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')
            ) ?></p>
    </div>
</section>

<!-- Create Goal Modal (UI from ui_display) -->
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

<script>
    (function(){
        // open/close modal (ui_display)
        function show(id){ const el=document.getElementById(id); if(el) el.style.display='flex'; }
        function hide(id){ const el=document.getElementById(id); if(el) el.style.display='none'; }

        document.addEventListener('click', function(e){
            const openBtn = e.target.closest('.js-open-create');
            if(openBtn){ e.preventDefault(); show('goalCreateModal'); return; }
            const closeBtn = e.target.closest('[data-close-modal]');
            if(closeBtn){ hide(closeBtn.getAttribute('data-close-modal')); }
            if(e.target.classList.contains('modal-overlay')){ hide(e.target.id); }
        });

        document.addEventListener('keydown', function(e){
            if(e.key === 'Escape'){ hide('goalCreateModal'); }
        });

        // actions menu (unchanged)
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.menu-btn');
            document.querySelectorAll('.menu-pop').forEach(m => m.classList.remove('open'));
            if (btn) {
                const pop = btn.parentElement.querySelector('.menu-pop');
                if (pop) {
                    pop.classList.add('open');
                    (pop.querySelector('.menu-item') || pop).focus();
                    e.stopPropagation();
                }
            }
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            }
        });
    })();
</script>
