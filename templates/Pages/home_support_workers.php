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

            <?php if (empty($supportWorker->participants)): ?>
                <p class="muted"><?= __('No participants assigned.') ?></p>
            <?php else: ?>
                <ul class="swd-list">
                    <?php foreach ($supportWorker->participants as $p): ?>
                        <?php $jd = $p->_joinData ?? null; ?>
                        <li class="swd-item">
                            <div class="swd-item-main">
                                <div class="avatar"></div>
                                <div>
                                    <div class="name"><?= h(trim(($p->first_name ?? '').' '.($p->last_name ?? ''))) ?></div>
                                    <div class="sub muted">
                                        <?= __('from {0} to {1}',
                                            $jd?->start_date ? h($jd->start_date) : '—',
                                            $jd?->end_date   ? h($jd->end_date)   : __('Present')
                                        ) ?>
                                    </div>
                                </div>
                            </div>

                            <?= $this->Html->link(
                                __('Open profile'),
                                ['controller' => 'Participants','action' => 'view', $p->id],
                                ['class' => 'btn-sm outline']
                            ) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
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
