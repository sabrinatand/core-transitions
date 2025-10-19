<?php
/** @var \App\View\AppView $this */
/** @var mixed $admin */ // may be Accounts entity or Admin with ->account relation
/** @var int $participantsActive */
/** @var int $supportWorkersActive */

$this->assign('title', 'Admin Dashboard');

/**
 * Derive a pretty greeting name from an email address.
 * - "john.doe-smith99@domain" => "John Doe Smith99"
 */
$identity = $this->request->getAttribute('identity');
$email = (string)(
    $admin->email
    ?? ($admin->account->email ?? null)
    ?? ($identity?->get('email') ?? '')
);

$beforeAt = $email !== '' ? (string)strstr($email, '@', true) : '';
$prettyFromEmail = $beforeAt !== ''
    ? ucwords(preg_replace('/[._-]+/', ' ', $beforeAt))
    : 'Admin';

$hiName = $admin->first_name ?? $prettyFromEmail;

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
        <?php $this->start('page_heading'); ?>
        <h1 class="topbar__title">Admin Dashboard<span class="muted" style="font-size:1.1rem;" data-accounts-counter>
        <?php $this->end(); ?>

        <div class="adb-greeting">
            <h2>Hi, <?= h($hiName) ?>!</h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>
    </header>

    <div class="adb-grid">
        <div class="kpi-grid">
            <?php foreach ($kpis as $kpi): ?>
                <article class="kpi card" data-source="placeholder">
                    <div class="kpi-icon">
                        <?= $this->Html->image($kpi['icon'], [
                            'alt' => '',
                            'loading' => 'lazy',
                            'class' => 'kpi-icon-img'
                        ]) ?>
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
            <?= $this->Html->link(
                '📰  Manage News & Events',
                ['controller' => 'NewsEvents', 'action' => 'manage'],
                ['class' => 'qa-btn warn'] // reuse your button styles; change class if needed
            ) ?>
        </aside>
    </div>
</section>

<script>
    (async function refreshKpis(){
        try {
            const res = await fetch('<?= $this->Url->build(['controller' => 'Admins', 'action' => 'kpis']) ?>', {
                cache: 'no-store'
            });
            if (res.ok) {
                const data = await res.json();
                const set = (key, val) => {
                    const el = document.querySelector(`.kpi-value[data-kpi="${key}"]`);
                    if (el) el.textContent = new Intl.NumberFormat().format(val ?? 0);
                };
                set('participants',   data.participants);
                set('supportworkers', data.supportWorkers);
            }
        } catch (e) {
        }
        setTimeout(refreshKpis, 15000);
    })();
</script>
