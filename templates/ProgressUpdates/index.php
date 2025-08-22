<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ProgressUpdate> $progressUpdates
 */

$this->assign('title', __('Progress Updates'));

$excerpt = function (?string $text, int $len = 140): string {
    $t = trim((string)$text);
    if ($t === '') return '—';
    return mb_strlen($t) <= $len ? $t : rtrim(mb_substr($t, 0, $len - 1)) . '…';
};
?>

<section class="ngl-shell container">
    <header class="ngl-head">
        <h1 class="ngl-title"><?= __('Progress Updates') ?></h1>
        <?= $this->Html->link('+ ' . __('New Progress Update'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
    </header>

    <?php if (empty($progressUpdates)): ?>
        <div class="card empty"><?= __('No progress updates yet.') ?></div>
    <?php else: ?>
        <div class="ngl-grid">
            <?php foreach ($progressUpdates as $u): ?>
                <?php
                $created = $u->created ?? null;
                $day  = $created ? $created->format('d') : '—';
                $mon  = $created ? $created->format('M') : '';
                $year = $created ? $created->format('Y') : '';
                ?>
                <article class="ngl-card card">
                    <!-- Date badge -->
                    <div class="ngl-date">
                        <div class="ngl-date__label">
                            <?= $this->Html->image('icons/calendar.png', ['class' => 'ngl-cal', 'alt' => 'calendar']) ?>
                            <span><?= __('Created') ?></span>
                        </div>
                        <div class="ngl-date__block">
                            <div class="ngl-day"><?= h($day) ?></div>
                            <div class="ngl-mon"><?= h($mon) ?></div>
                            <div class="ngl-year"><?= h($year) ?></div>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="ngl-div"></div>

                    <!-- Main -->
                    <div class="ngl-main">
                        <h3 class="ngl-goal">
                            <?php if ($u->hasValue('milestone')): ?>
                                <?= $this->Html->link(
                                    h($u->milestone->title),
                                    ['controller' => 'Milestones', 'action' => 'view', $u->milestone->id]
                                ) ?>
                            <?php else: ?>
                                <?= __('Untitled Milestone') ?>
                            <?php endif; ?>
                        </h3>

                        <div class="ngl-tags">
                            <?php if ($u->hasValue('goal')): ?>
                                <span class="chip">
                                    <?= __('Goal:') ?>
                                    <?= $this->Html->link(
                                        h($u->goal->title),
                                        ['controller' => 'NdisGoals', 'action' => 'view', $u->goal->id]
                                    ) ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($u->hasValue('participant')): ?>
                                <span class="chip">
                                    <?= __('Participant:') ?>
                                    <?= $this->Html->link(
                                        h(trim(($u->participant->first_name ?? '') . ' ' . ($u->participant->last_name ?? ''))),
                                        ['controller' => 'Participants', 'action' => 'view', $u->participant->id]
                                    ) ?>
                                </span>
                            <?php endif; ?>

                            <?php if ($u->hasValue('account')): ?>
                                <span class="chip chip-grey">
                                    <?= __('By:') ?>
                                    <?= $this->Html->link(
                                        h($u->account->email ?? __('Staff')),
                                        ['controller' => 'Accounts', 'action' => 'view', $u->account->id]
                                    ) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($u->notes)): ?>
                            <p style="margin-top:2px; color:#2B2B2B;"><?= h($excerpt($u->notes)) ?></p>
                        <?php endif; ?>

                        <div class="ngl-actions">
                            <?= $this->Html->link(__('View'), ['action' => 'view', $u->id], ['class' => 'btn rf-btn primary']) ?>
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
