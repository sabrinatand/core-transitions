<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\SupportWorker|null $supportWorker */
/** @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Participant[] $assignedParticipants */
/** @var int|null $todaysShifts */
/** @var int|null $pendingApprovals */

$this->assign('title', 'Support Worker Dashboard');

// Safe fallbacks (placeholders only; no hardcoded names)
$greetName = $supportWorker?->first_name
    ?? ucfirst((string)($this->request->getAttribute('identity')?->get('first_name') ?? ''));
?>
<section class="swd-shell container">
    <header class="swd-header">
        <h1 class="swd-title">Support Worker Dashboard</h1>
        <div class="swd-greeting">
            <h2>Hi, <?= h($greetName ?: 'Support Worker') ?>!</h2>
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
        <!-- Assigned Participants -->
        <section class="swd-section">
            <h3>Assigned Participants</h3>

            <?php if (empty($assignedParticipants)): ?>
                <div class="card empty">
                    <p class="muted">No assigned participants yet.</p>
                </div>
            <?php else: ?>
                <ul class="swd-list">
                    <?php foreach ($assignedParticipants as $p): ?>
                        <li class="card swd-item">
                            <div class="swd-item-main">
                                <div class="avatar" aria-hidden="true"></div>
                                <div class="meta">
                                    <div class="name">
                                        <?= h(trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''))) ?: '—' ?>
                                    </div>
                                    <div class="sub muted">
                                        <?= h($p->diagnosis ?? '') ?>
                                    </div>
                                    <div class="sub">
                                        <?= h($p->address ?? '') ?>
                                    </div>

                                    <div class="next muted">
                                        <!-- If your controller provides $p->next_activity_date -->
                                        <span aria-hidden="true">📅</span>
                                        Next Shift:
                                        <?= !empty($p->next_activity_date)
                                            ? $this->Time->i18nFormat($p->next_activity_date, 'd MMM, HH:mm')
                                            : '—' ?>
                                    </div>
                                </div>
                            </div>

                            <span class="status-pill">OPEN</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- Quick Actions -->
        <aside class="swd-quick card">
            <h3 class="section-title">Quick Actions</h3>

            <?= $this->Html->link('⤴︎  Upload Photo',
                ['controller' => 'Photos', 'action' => 'add'],
                ['class' => 'qa-btn fill']
            ) ?>

            <?= $this->Html->link('📝  Add Notes',
                ['controller' => 'ProgressUpdates', 'action' => 'add'],
                ['class' => 'qa-btn soft']
            ) ?>

            <?= $this->Html->link('🧭  Create Goal',
                ['controller' => 'NdisGoals', 'action' => 'add'],
                ['class' => 'qa-btn success']
            ) ?>

            <?= $this->Html->link('⚙️  Manage Settings',
                ['controller' => 'Accounts', 'action' => 'settings'],
                ['class' => 'qa-btn dark']
            ) ?>
        </aside>
    </div>
</section>
