<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\Account $admin */
/** @var int $participantsActive */
/** @var int $supportWorkersActive */
/** @var int $totalUsers */
/** @var int $goalsTracked */
/** @var int $totalActivities */
/** @var array<array{label:string,pct:int}> $chartBars */

$this->assign('title', 'Admin Dashboard');

$identity = $this->request->getAttribute('identity');
$email = (string)(
    $admin->email
    ?? ($identity?->get('email') ?? '')
);
$beforeAt = $email !== '' ? (string)strstr($email, '@', true) : '';
$prettyFromEmail = $beforeAt !== '' ? ucwords(preg_replace('/[._-]+/', ' ', $beforeAt)) : 'Admin';
$hiName = $admin->first_name ?: $prettyFromEmail;
?>
<link rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" />

<section class="adb-shell container">
    <div class="page-heading">
        <h1 class="page-heading__title">Admin Dashboard</h1>
        <p class="page-heading__sub">
            Welcome back, <?= h($hiName) ?> — here’s what’s happening today.
        </p>
    </div>

    <div class="adb-grid">
        <!-- KPI Cards (row 1) -->
        <div class="kpi-grid">
            <a class="kpi card card-link"
               href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'index','?' => ['role'=>'all']]) ?>"
               aria-label="View all users">
                <div class="kpi-title">Total Users</div>
                <div class="kpi-value"><?= $this->Number->format($totalUsers ?? 0) ?></div>
                <div class="kpi-sub muted">Participants, Guardians, and Support Workers</div>
            </a>

            <!-- Goals Tracked -->
            <a class="kpi card card-link"
               href="<?= $this->Url->build(['controller'=>'NdisGoals','action'=>'index']) ?>"
               aria-label="View goals">
                <div class="kpi-title">Goals Tracked</div>
                <div class="kpi-value"><?= $this->Number->format($goalsTracked ?? 0) ?></div>
                <div class="kpi-sub muted">Active goals being tracked across participants</div>
            </a>

            <!-- Total Activities -->
            <a class="kpi card card-link"
               href="<?= $this->Url->build(['controller'=>'Activities','action'=>'index']) ?>"
               aria-label="View activities">
                <div class="kpi-title">Total Activities</div>
                <div class="kpi-value"><?= $this->Number->format($totalActivities ?? 0) ?></div>
                <div class="kpi-sub muted">Activity added under goals</div>
            </a>
        </div>


        <!-- Chart + Quick Actions -->
        <!-- Chart (row 2, left → spans 2 columns) -->
        <section class="card chart-card">
            <h3 class="section-title">Participant Progress Overview</h3>
            <p class="muted">Average goal completion rate (%) across all participants.</p>

            <div class="bar-chart">
                <?php if (!empty($chartBars)): ?>
                    <?php foreach ($chartBars as $b): ?>
                        <div class="bar-col" title="<?= h($b['label'].' — '.$b['pct'].'%') ?>">
                            <div class="bar" style="height: <?= (int)$b['pct'] ?>%;"></div>
                            <div class="bar-label wrap-ellipsis"><?= h($b['label']) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="muted" style="padding:12px 0;">No data yet.</div>
                <?php endif; ?>
            </div>
        </section>

        <aside class="quick card">
            <h3 class="section-title">Quick Actions</h3>

            <?= $this->Html->link(
                '<span class="qa-icon qa-icon--green"><span class="material-symbols-outlined" aria-hidden="true">person_add</span></span>
     <span class="qa-text">Add Participant</span>',
                ['controller'=>'Accounts','action'=>'add','?' => ['role'=>'participant']],
                ['class'=>'qa-item','escape'=>false]
            ) ?>

            <?= $this->Html->link(
                '<span class="qa-icon qa-icon--amber"><span class="material-symbols-outlined" aria-hidden="true">newspaper</span></span>
     <span class="qa-text">Post News</span>',
                ['controller'=>'NewsEvents','action'=>'manage'],
                ['class'=>'qa-item','escape'=>false]
            ) ?>

            <?= $this->Html->link(
                '<span class="qa-icon qa-icon--indigo"><span class="material-symbols-outlined" aria-hidden="true">flag_2</span></span>
     <span class="qa-text">Create Goal</span>',
                ['controller'=>'NdisGoals','action'=>'add'],
                ['class'=>'qa-item','escape'=>false]
            ) ?>

            <?= $this->Html->link(
                '<span class="qa-icon qa-icon--slate"><span class="material-symbols-outlined" aria-hidden="true">dashboard_customize</span></span>
     <span class="qa-text">Manage Site Content</span>',
                ['plugin'=>'ContentBlocks','controller'=>'ContentBlocks','action'=>'index'],
                ['class'=>'qa-item','escape'=>false]
            ) ?>
        </aside>
    </div>
</section>

<style>
   </style>
