<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\Admin|null $admin */
$this->assign('title', 'Admin Dashboard');

/** Placeholders only – replace later with live queries */
$kpis = [
    [
        'labelHtml' => "Active<br>Participants",
        'value'     => '--', // placeholder
        'icon'      => '/img/admin/ico-participants.png', // your PNG
    ],
    [
        'labelHtml' => "Active<br>Support Workers",
        'value'     => '--', // placeholder
        'icon'      => '/img/admin/ico-support-workers.png', // your PNG
    ],
    // Add more cards anytime:
    // ['labelHtml' => "Pending<br>Approvals", 'value' => '--', 'icon' => '/img/admin/ico-approvals.png'],
];
?>

<section class="adb-shell container">
    <header class="adb-header">
        <h1 class="adb-title">Admin Dashboard</h1>
        <div class="adb-greeting">
            <h2>
                Hi,
                <?= h(
                    $admin?->first_name
                    ?? ucfirst(strtok((string)$this->request->getAttribute('identity')?->get('first_name'), '@'))
                    ?? 'Admin'
                ) ?>!
            </h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>

    </header>

    <div class="adb-grid">
        <div class="kpi-grid">
            <?php foreach ($kpis as $kpi): ?>
                <article class="kpi card" data-source="placeholder">
                    <div class="kpi-icon">
                        <?= $this->Html->image($kpi['icon'], ['alt' => '', 'loading' => 'lazy']) ?>
                    </div>
                    <div class="kpi-label"><?= $kpi['labelHtml'] ?></div>
                    <div class="kpi-value"><?= h($kpi['value']) ?></div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Approvals Queue -->
<!--        <section class="approvals card">-->
<!--            <h3 class="section-title">Approvals Queue</h3>-->
<!--            <ul class="approval-list">-->
<!--                --><?php //foreach ($approvals as $row): ?>
<!--                    <li class="approval-item">-->
<!--                        <div class="item-left">-->
<!--                            <div class="thumb" aria-hidden="true">🖼️</div>-->
<!--                            <div class="meta">-->
<!--                                <div class="title">--><?php //= h($row['title']) ?><!--</div>-->
<!--                                <div class="time muted">--><?php //= h($row['time']) ?><!--</div>-->
<!--                            </div>-->
<!--                        </div>-->
<!--                        --><?php //= $this->Html->link(
//                            'APPROVE',
//                            '#', // TODO: wire to action
//                            ['class' => 'btn-pill']
//                        ) ?>
<!--                    </li>-->
<!--                --><?php //endforeach; ?>
<!--            </ul>-->
<!--        </section>-->

        <!-- Quick Actions -->
        <aside class="quick card">
            <h3 class="section-title">Quick Actions</h3>

            <?= $this->Html->link(
                '+ Add Participant',
                '#', // TODO
                ['class' => 'qa-btn fill']
            ) ?>

            <?= $this->Html->link(
                '📣  Post Announcement',
                '#', // TODO
                ['class' => 'qa-btn soft']
            ) ?>

            <?= $this->Html->link(
                '🧭  Create Goal',
                '#', // TODO
                ['class' => 'qa-btn success']
            ) ?>

            <?= $this->Html->link(
                '⚙️  Manage Settings',
                '#', // TODO
                ['class' => 'qa-btn dark']
            ) ?>
        </aside>
    </div>
</section>
