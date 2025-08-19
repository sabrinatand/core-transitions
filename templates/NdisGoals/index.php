<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 */

$this->assign('title', __('NDIS Goals'));

$chipForStatus = function (?string $s): string {
    return match ($s) {
        'planned'     => 'chip chip-red',
        'in_progress' => 'chip chip-blue',
        'on_hold'     => 'chip chip-grey',
        'completed'   => 'chip chip-green',
        default       => 'chip',
    };
};
$chipForDifficulty = function (?string $d): string {
    return match (strtolower((string)$d)) {
        'easy'   => 'chip chip-green',
        'medium' => 'chip chip-orange',
        'hard'   => 'chip chip-red',
        default  => 'chip',
    };
};
?>

<section class="ngl-shell container">
    <header class="ngl-head">
        <h1 class="ngl-title"><?= __('NDIS Goals') ?></h1>
        <?= $this->Html->link(
            '+ ' . __('Create Goal'),
            ['action' => 'add'],
            ['class' => 'btn rf-btn primary']
        ) ?>
    </header>

    <?php if (empty($ndisGoals)): ?>
        <div class="card empty"><?= __('No goals yet.') ?></div>
    <?php else: ?>
        <div class="ngl-grid">
            <?php foreach ($ndisGoals as $g): ?>
                <?php
                $dt = $g->target_date; // FrozenDate|FrozenTime|null
                $day  = $dt ? $dt->format('d') : '—';
                $mon  = $dt ? $dt->format('M') : '';
                $year = $dt ? $dt->format('Y') : '';
                ?>
                <article class="ngl-card card">
                    <div class="ngl-date">
                        <div class="ngl-date__label">
                            <?= $this->Html->image('calendar.png', ['class' => 'ngl-cal', 'alt' => 'calendar']) ?>
                            <span><?= __('Target date') ?></span>
                        </div>
                        <div class="ngl-date__block">
                            <div class="ngl-day"><?= h($day) ?></div>
                            <div class="ngl-mon"><?= h($mon) ?></div>
                            <div class="ngl-year"><?= h($year) ?></div>
                        </div>
                    </div>

                    <div class="ngl-div"></div>

                    <div class="ngl-main">
                        <div class="ngl-title-row">
                            <h3 class="ngl-goal"><?= h($g->title) ?></h3>
                        </div>

                        <div class="ngl-meta">
                            <span class="muted">
                                <?= __('Participant') ?>:
                                <?php if ($g->hasValue('participant')): ?>
                                    <?= $this->Html->link(
                                        h(trim(($g->participant->first_name ?? '') . ' ' . ($g->participant->last_name ?? ''))),
                                        ['controller' => 'Participants', 'action' => 'view', $g->participant->id]
                                    ) ?>
                                <?php else: ?>
                                    <?= __('—') ?>
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="ngl-tags">
                            <span class="<?= $chipForStatus($g->status) ?>">
                                <?= h($g->status_label ?? ucfirst((string)$g->status)) ?>
                            </span>
                            <span class="<?= $chipForDifficulty($g->difficulty) ?>">
                                <?= h(ucfirst((string)$g->difficulty)) ?>
                            </span>
                        </div>

                        <div class="ngl-actions">
                            <?= $this->Html->link(__('View'), ['action' => 'view', $g->id], ['class' => 'btn rf-btn primary']) ?>
                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $g->id], ['class' => 'btn rf-btn']) ?>

                            <?php
                            if (isset($role, $canDeleteFor)) {
                                $allowed = ($role === 'admin') || !empty($canDeleteFor[$g->participant_id]);
                                if ($allowed) {
                                    echo $this->Form->postLink(
                                        __('Delete'),
                                        ['action' => 'delete', $g->id],
                                        [
                                            'class'   => 'btn rf-btn',
                                            'confirm' => __('Are you sure you want to delete this goal ({0})? This action can not be undone.', $g->title)
                                        ]
                                    );
                                }
                            }
                            ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="paginator" style="margin-top:16px;">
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
