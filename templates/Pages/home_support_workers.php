<?php
/**
 * View: home_support_workers
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\SupportWorker|null $supportWorker
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Participant[] $assignedParticipants
 * @var int|null $todaysShifts
 * @var int|null $pendingApprovals
 */

$this->assign('title', 'Support Worker Dashboard');

$identity  = $this->request->getAttribute('identity');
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
        <?php $this->start('page_heading'); ?>
        <h1 class="topbar__title">Support Worker Dashboard</h1>
        <?php $this->end(); ?>

        <div class="swd-greeting">
            <h2>Hi, <?= h($greetName) ?>!</h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>
    </header>

    <div class="swd-grid">
        <!-- Assigned Participants -->
        <section class="card">
            <h3><?= __('Assigned Participants') ?></h3>

            <?php if (empty($assignedParticipants)): ?>
                <p class="muted"><?= __('No participants assigned.') ?></p>
            <?php else: ?>
                <ul class="swd-list">
                    <?php foreach ($assignedParticipants as $p): ?>
                        <?php
                        $fullName = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
                        // Build a URL to Participants index that carries a hash so the modal opens on load
                        $participantsIndex = $this->Url->build(['controller' => 'Participants', 'action' => 'index']);
                        $openUrl = $participantsIndex . '#pv/' . rawurlencode((string)$p->id) . '/overview';
                        ?>
                        <li class="swd-item">
                            <div class="swd-item-main">
                                <div class="avatar" aria-hidden="true"></div>
                                <div>
                                    <div class="name"><?= h($fullName) ?></div>
                                    <div class="sub muted"><?= h($p->email ?? '—') ?></div>
                                </div>
                            </div>

                            <!-- Navigate to Participants index and auto-open modal (Overview tab) via hash -->
                            <a class="btn-sm outline" href="<?= h($openUrl) ?>">
                                <?= __('Open profile') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <aside class="swd-quick card">
            <h3 class="section-title"><?= __('Quick Actions') ?></h3>
            <?= $this->Html->link(
                '🧭 ' . __('Create Goal'),
                ['controller' => 'NdisGoals', 'action' => 'add'],
                ['class' => 'qa-btn success']
            ) ?>
        </aside>
    </div>
</section>

<style>
    .swd-list{ list-style:none; margin:0; padding:0; }
    .swd-item{ display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #eee; }
    .swd-item:last-child{ border-bottom:0; }
    .swd-item-main{ display:flex; align-items:center; gap:10px; }
    .swd-item .avatar{ width:36px; height:36px; border-radius:50%; background:#e5e7eb; }
    .btn-sm.outline{ padding:6px 10px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; cursor:pointer; text-decoration:none; }
    .qa-btn.success{ display:inline-block; padding:10px 12px; border-radius:10px; background:#10b981; color:#fff; text-decoration:none; }
</style>
