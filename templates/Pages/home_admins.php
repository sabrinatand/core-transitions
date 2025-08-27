<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\Admin|null $admin */

$this->assign('title', 'Admin Dashboard');

$kpis = [
    [
        'key'       => 'participants',
        'labelHtml' => "Active<br>Participants",
        'value'     => $participantsActive ?? 0,
        'icon'      => '/img/user2.png',
    ],
    [
        'key'       => 'supportworkers',
        'labelHtml' => "Active<br>Support Workers",
        'value'     => $supportWorkersActive ?? 0,
        'icon'      => '/img/user3.png',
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
                        <?= $this->Html->image($kpi['icon'], ['alt' => '', 'loading' => 'lazy', 'class' => 'kpi-icon-img']) ?>
                    </div>
                    <div class="kpi-label"><?= $kpi['labelHtml'] ?></div>
                    <div class="kpi-value" data-kpi="<?= h($kpi['key']) ?>">
                        <?= $this->Number->format($kpi['value']) ?>
                    </div>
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

<script>
    (async function refreshKpis(){
        try {
            const res = await fetch('<?= $this->Url->build(['controller' => 'Admins', 'action' => 'kpis']) ?>', {cache:'no-store'});
            if (res.ok) {
                const data = await res.json();
                const set = (key,val)=>{
                    const el = document.querySelector(`.kpi-value[data-kpi="${key}"]`);
                    if (el) el.textContent = new Intl.NumberFormat().format(val ?? 0);
                };
                set('participants',   data.participants);
                set('supportworkers', data.supportWorkers);
            }
        } catch(e) {}
        setTimeout(refreshKpis, 15000); // every 15s
    })();
</script>

