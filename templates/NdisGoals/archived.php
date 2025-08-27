<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 * @var string|null $role
 * @var array|null $canEditFor
 * @var array|null $canDeleteFor
 */

$this->assign('title', __('NDIS Goals'));

// pills + helpers (same as goals page)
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
$inArchived   = true; // you're on Archived page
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
                    'role' => 'tab',
                    'aria-current' => $isActiveTab ? 'page' : null
                ]
            ) ?>

            <?= $this->Html->link(
                __('Archived Goals'),
                ['action' => 'archived'],
                [
                    'class' => 'tab-link' . ($inArchived ? ' is-active' : ''),
                    'role' => 'tab',
                    'aria-current' => $inArchived ? 'page' : null
                ]
            ) ?>
        </nav>
    </div>


    <?php if (!empty($ndisGoals)): ?>
        <div class="goals-grid">
            <?php foreach ($ndisGoals as $g): ?>
                <?php
                // permissions (keep logic consistent with goals page)
                $pid    = $g->participant_id ?? null;
                $pidKey = $pid === null ? null : (string)$pid;

                $canEdit = (!empty($g->can_edit))
                    || ($canEditFor['*'] ?? false)
                    || ($pid !== null && ($canEditFor[$pid] ?? false));

                $canDelete = ($role === 'admin')
                    || ($canDeleteFor['*'] ?? false)
                    || ($pidKey !== null && ($canDeleteFor[$pidKey] ?? false));

                // progress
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

                                        <?php if ($canEdit): ?>
                                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $g->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>

                                            <!-- Archived page shows UNARCHIVE -->
                                            <?= $this->Form->postLink(
                                                __('Unarchive'),
                                                ['action' => 'unarchive', $g->id],
                                                [
                                                    'class'   => 'menu-item',
                                                    'role'    => 'menuitem',
                                                    'confirm' => __('Restore this goal to Active list?'),
                                                ]
                                            ) ?>
                                        <?php endif; ?>

                                        <?php if ($g->is_archived && $canDelete): ?>
                                            <?= $this->Form->postLink(
                                                __('Delete'),
                                                ['action' => 'delete', $g->id],
                                                [
                                                    'class' => 'menu-item text-danger',
                                                    'role' => 'menuitem',
                                                    'confirm' => __('Are you sure you want to permanently delete this goal: "{0}"? This action cannot be undone.', [$g->title]),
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
    <?php else: ?>
        <div class="card empty"><?= __('No archived goals.') ?></div>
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

<script>
    (function () {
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
