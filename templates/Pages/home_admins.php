<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\Admin|null $admin */
$this->assign('title', 'Admin Dashboard');

/** Placeholders only – replace later with live queries */
$kpis = [
    [
        'labelHtml' => "Active<br>Participants",
        'value'     => '--', // placeholder
        'icon'      => '/img/ico-participants.png', // your PNG
    ],
    [
        'labelHtml' => "Active<br>Support Workers",
        'value'     => '--', // placeholder
        'icon'      => '/img/ico-support-workers.png', // your PNG
    ],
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


        <aside class="quick card">
            <h3 class="section-title">Quick Actions</h3>

            <?= $this->Html->link(
                '+ Create Account',
                ['controller' => 'Accounts', 'action' => 'add'],
                ['class' => 'qa-btn fill']
            ) ?>

            <?= $this->Html->link(
                '🧭  Create Goal',
                ['controller' => 'NdisGoals', 'action' => 'add'],
                ['class' => 'qa-btn success']
            ) ?>

        </aside>
    </div>
</section>
