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

        <div class="swd-pills">
            <div class="pill">
                <span>Today’s Shifts</span>
                <strong><?= $todaysShifts ?? '--' ?></strong>
            </div>
            <div class="pill">
                <span>Pending Approvals</span>
                <strong><?= $pendingApprovals ?? '--' ?></strong>
            </div>
        </div>
    </header>

    <div class="swd-grid">

        <section class="card">
            <h3>Assigned Participants</h3>
            <?php if (empty($assignedParticipants)): ?>
                <p class="muted">No participants assigned yet.</p>
            <?php else: ?>
                <?php foreach ($assignedParticipants as $p): ?>
                    <article class="card">
                        <header style="display:flex;justify-content:space-between;align-items:center;">
                            <h4><?= h($p->first_name . ' ' . $p->last_name) ?></h4>
                            <?= $this->Html->link(
                                __('Open profile'),
                                ['controller' => 'Participants', 'action' => 'view', $p->id],
                                ['class' => 'btn-sm outline']
                            ) ?>
                        </header>

                        <?php
                        $activeGoals = array_filter((array)($p->ndis_goals ?? []), fn($g) => in_array($g->status, ['planned','in_progress','on_hold']));
                        ?>

                        <?php if (!empty($activeGoals)): ?>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;margin-top:10px;">
                                <?php foreach ($activeGoals as $g): ?>
                                    <div class="mini-goal card">
                                        <strong><?= h($g->title) ?></strong>
                                        <span class="muted"><?= h($g->status) ?></span>
                                        <div class="progress">
                                            <div class="bar"><span style="width: <?= ($g->completed_milestones / $g->total_milestones) * 100 ?>%"></span></div>
                                        </div>
                                        <?= $this->Html->link('Open Goal', ['controller' => 'NdisGoals', 'action' => 'view', $g->id], ['class' => 'btn-sm']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="muted">No active goals for this participant.</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Quick Actions -->
        <aside class="swd-quick card">
            <h3 class="section-title">Quick Actions</h3>

            <?= $this->Html->link('⤴︎ Upload Photo',
                ['controller' => 'Photos', 'action' => 'add'],
                ['class' => 'qa-btn fill']
            ) ?>

            <?= $this->Html->link('📝 Add Notes',
                ['controller' => 'ProgressUpdates', 'action' => 'add'],
                ['class' => 'qa-btn soft']
            ) ?>

            <?= $this->Html->link('🧭 Create Goal',
                ['controller' => 'NdisGoals', 'action' => 'add'],
                ['class' => 'qa-btn success']
            ) ?>

            <?= $this->Html->link('⚙️ Manage Settings',
                ['controller' => 'Accounts', 'action' => 'settings'],
                ['class' => 'qa-btn dark']
            ) ?>
        </aside>
    </div>
</section>
