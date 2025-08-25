<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\SupportWorker|null $supportWorker */
/** @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Participant[] $assignedParticipants */
/** @var int|null $todaysShifts */
/** @var int|null $pendingApprovals */

$this->assign('title', 'Support Worker Dashboard');

$activeStatuses = ['planned', 'in_progress', 'on_hold'];
$identity = $this->request->getAttribute('identity');
$greetName = $identity?->get('first_name') ?? 'Support Worker';

$label = function(string $status): string {
    return match ($status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed'   => __('Completed'),
        default       => h($status),
    };
};
?>
<section class="swd-shell container">
    <header class="swd-header">
        <h1 class="swd-title">Support Worker Dashboard</h1>
        <div class="swd-greeting">
            <h2>Hi, <?= h($greetName) ?>!</h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>

<!--        <div class="swd-pills">-->
<!--            <div class="pill">-->
<!--                <span>Today’s Shifts</span>-->
<!--                <strong>--><?php //= $todaysShifts ?? '--' ?><!--</strong>-->
<!--            </div>-->
<!--            <div class="pill">-->
<!--                <span>Pending Approvals</span>-->
<!--                <strong>--><?php //= $pendingApprovals ?? '--' ?><!--</strong>-->
<!--            </div>-->
<!--        </div>-->
    </header>


    <div class="swd-grid">
        <!-- Assigned Participants -->
        <section class="card">
            <h3><?= __('Assigned Participants') ?></h3>

            <?php if (empty($assignedParticipants)): ?>
                <p class="muted"><?= __('No participants assigned yet.') ?></p>
            <?php else: ?>
                <?php foreach ($assignedParticipants as $p): ?>
                    <article class="card" style="margin-bottom:14px;">
                        <header style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                            <div>
                                <h4 style="margin:0;"><?= h(trim(($p->first_name ?? '').' '.($p->last_name ?? ''))) ?></h4>
                                <div class="muted" style="font-size:0.95em;">
                                    <?= h($p->account->email ?? '—') ?>
                                </div>
                            </div>
                            <?= $this->Html->link(
                                __('Open profile'),
                                ['controller' => 'Participants', 'action' => 'view', $p->id, '?' => ['redirect' => $this->request->getRequestTarget()]],
                                ['class' => 'btn-sm outline']
                            ) ?>
                        </header>

                        <?php
                        $goals = (array)($p->ndis_goals ?? []);
                        // keep only active (contain already filtered, but safe if not)
                        $activeGoals = array_filter($goals, fn($g) => in_array(($g->status ?? ''), $activeStatuses, true));
                        ?>

                        <?php if (!empty($activeGoals)): ?>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;margin-top:10px;">
                                <?php foreach ($activeGoals as $g): ?>
                                    <?php
                                    $milestones = (array)($g->milestones ?? []);
                                    $total      = count($milestones);
                                    $completed  = 0;
                                    foreach ($milestones as $m) {
                                        if (($m->status ?? null) === 'completed') {
                                            $completed++;
                                        }
                                    }
                                    $percent = $total ? min(100, max(0, (int)round(($completed / $total) * 100))) : 0;
                                    ?>
                                    <div class="mini-goal card" style="padding:12px;">
                                        <div style="display:flex;justify-content:space-between;align-items:center;">
                                            <strong><?= h($g->title) ?></strong>
                                            <span class="chip chip-grey"><?= h($label($g->status ?? '')) ?></span>
                                        </div>

                                        <div class="progress" style="margin-top:8px;">
                                            <div class="bar" style="background:#eef; height:8px; border-radius:6px; overflow:hidden;">
                                                <span style="display:block; height:100%; width: <?= $percent ?>%; background:#7c3aed;"></span>
                                            </div>
                                            <div class="muted" style="font-size:0.9em; margin-top:4px;">
                                                <?= __("{0}% complete ({1}/{2} milestones)", $percent, $completed, $total) ?>
                                            </div>
                                        </div>

                                        <div style="margin-top:8px;">
                                            <?= $this->Html->link(
                                                __('Open Goal'),
                                                ['controller' => 'NdisGoals', 'action' => 'view', $g->id, '?' => ['redirect' => $this->request->getRequestTarget()]],
                                                ['class' => 'btn-sm']
                                            ) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="muted" style="margin-top:8px;"><?= __('No active goals for this participant.') ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <aside class="swd-quick card">
            <h3 class="section-title">Quick Actions</h3>

<!--            --><?php //= $this->Html->link('⤴︎ Upload Photo',
//                ['controller' => 'Photos', 'action' => 'add'],
//                ['class' => 'qa-btn fill']
//            ) ?>

            <?= $this->Html->link('📝 Add Notes',
                ['controller' => 'ProgressUpdates', 'action' => 'add'],
                ['class' => 'qa-btn soft']
            ) ?>

            <?= $this->Html->link('🧭 Create Goal',
                ['controller' => 'NdisGoals', 'action' => 'add'],
                ['class' => 'qa-btn success']
            ) ?>

<!--            --><?php //= $this->Html->link('⚙️ Manage Settings',
//                ['controller' => 'Accounts', 'action' => 'settings'],
//                ['class' => 'qa-btn dark']
//            ) ?>
        </aside>
    </div>
</section>
