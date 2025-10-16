<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Participant $participant
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\NdisGoal[] $goals
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Activity[] $activities
 * @var array|\Cake\Collection\CollectionInterface $supportTeam
 */
$this->assign('title', 'Dashboard');


$label = function(string $status): string {
    return match ($status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed'   => __('Completed'),
        default       => (string)$status,
    };
};

$goals = $goals ?? [];

$visibleGoals = [];
foreach ($goals as $g) {
    $archived = property_exists($g, 'is_archived') ? ((int)($g->is_archived ?? 0) === 1) : false;
    if (!$archived) $visibleGoals[] = $g;
}
$allNonArchivedGoals = $visibleGoals;

$first   = (string)($participant->first_name ?? '');
$initial = strtoupper(mb_substr($first !== '' ? $first : (string)($participant->last_name ?? 'P'), 0, 1));

$goalsAchieved = 0;
$milestonesCompleted = 0;
foreach ($allNonArchivedGoals as $g) {
    if (($g->status ?? null) === 'completed') $goalsAchieved++;
    $milestonesCompleted += (int)($g->completed_milestones ?? 0);
}

$visibleGoals = array_slice(
    array_values(array_filter(
        $allNonArchivedGoals,
        fn($g) => in_array((string)($g->status ?? ''), ['planned','in_progress'], true)
    )),
    0,
    5
);

$supportTeam = isset($supportTeam)
    ? (is_array($supportTeam) ? $supportTeam : (($supportTeam instanceof \Cake\Collection\CollectionInterface) ? $supportTeam->toList() : []))
    : [];

/** icons */
$goalsIcon      = $this->Url->image('goals.png');
$milestonesIcon = $this->Url->image('milestones.png');
?>
<section class="pdb-shell">
    <div class="pdb-grid container">
        <aside class="profile-card card">
            <header class="profile-head">
                <div class="avatar-wrap">
                    <div class="avatar-initials" aria-hidden="true"><?= h($initial) ?></div>
                </div>
                <h2 class="profile-name"><?= h($participant->first_name ?? __('Participant')) ?></h2>
            </header>

            <div class="stat-grid" role="group" aria-label="<?= __('Participant stats') ?>">
                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="<?= $milestonesIcon ?>" alt="" />
                    </div>
                    <div class="stat-meta">
                        <div class="stat-value"><?= (int)$milestonesCompleted ?></div>
                        <div class="stat-label"><?= __('Milestones Completed') ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <img src="<?= $goalsIcon ?>" alt="" />
                    </div>
                    <div class="stat-meta">
                        <div class="stat-value"><?= (int)$goalsAchieved ?></div>
                        <div class="stat-label"><?= __('Goals Achieved') ?></div>
                    </div>
                </div>
            </div>
        </aside>

        <?php
        $supportTeam = $supportTeam ?? [];
        ?>
        <aside class="support-card card">
            <div class="support-head">
                <h3 class="support-title"><?= __('Support Team') ?></h3>
                <span aria-hidden="true" class="muted">›</span>
            </div>

            <?php if (!empty($supportTeam)): ?>
                <div class="sw-grid">
                    <?php foreach ($supportTeam as $u):
                        $nm  = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: ($u->email ?? ('#' . (int)($u->id ?? 0)));
                        $ini = strtoupper(mb_substr(($u->first_name ?? $nm), 0, 1));
                        ?>
                        <div class="sw-card">
                            <div class="sw-avatar" aria-hidden="true"><?= h($ini) ?></div>
                            <div class="sw-name"><?= h($nm) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <span class="muted"><?= __('No support workers assigned.') ?></span>
            <?php endif; ?>
        </aside>

        <section class="card goals-panel" style="grid-area: goals;">
            <div class="section-title"><h2 style="margin:0"><?= __('Your Progress') ?></h2></div>

            <?php if (empty($visibleGoals)): ?>
                <section class="card soft" style="margin:0"><strong><?= __('No goals assigned yet. Please check back soon!') ?></strong></section>
            <?php else: ?>
                <!-- Tabs -->
                <div class="goal-tabs" role="tablist" style="margin-bottom:8px;">
                    <?php $i=1; foreach ($visibleGoals as $g): ?>
                        <a href="#g<?= (int)$g->id ?>" class="tab" role="tab" aria-controls="g<?= (int)$g->id ?>">
                            <?= __('Goal {0}', $i++) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

            <?php
            $i=1;
            foreach ($visibleGoals as $g):
            $totalMil = (int)($g->total_milestones ?? 0);
            $doneMil  = (int)($g->completed_milestones ?? 0);

            $actDone  = (int)($g->completed_activities ?? $doneMil);
            $actTotal = (int)($g->total_activities ?? ($totalMil > 0 ? $totalMil : max($doneMil, 5)));

            $steps = [];
            $stepsCount = max(5, $totalMil, 5);
            for ($s = 1; $s <= $stepsCount; $s++) $steps[] = ['done' => ($s <= $doneMil)];

            $safeTarget = '';
            if (!empty($g->target_date)) {
                if ($g->target_date instanceof \Cake\I18n\FrozenTime || $g->target_date instanceof \Cake\I18n\FrozenDate) {
                    $safeTarget = $this->Time->i18nFormat($g->target_date, 'MMM d, y');
                } else {
                    $safeTarget = (string)$g->target_date;
                }
            }
            ?>
                <article id="g<?= (int)$g->id ?>" class="goal-card" role="tabpanel" aria-labelledby="tab-g<?= (int)$g->id ?>">
                    <header class="goal-header">
                        <div class="goal-title">
                            <img src="<?= $goalsIcon ?>" alt="" class="ico-img" />
                            <h3><?= __('GOAL {0} – {1}', $i++, h((string)$g->title)) ?></h3>
                        </div>
                        <span class="muted"><?= $label((string)$g->status) ?></span>
                    </header>

                    <?php if (!empty($g->description)): ?>
                        <p class="muted"><?= h((string)$g->description) ?></p>
                    <?php endif; ?>

                    <div class="steps">
                        <?php foreach ($steps as $step): ?>
                            <div class="step<?= $step['done'] ? ' done' : '' ?>"></div>
                        <?php endforeach; ?>
                        <div class="finish-flag" aria-hidden="true">🏁</div>
                    </div>

                    <div class="act-count"><?= $actDone ?>/<?= $actTotal ?> <?= __('Activities') ?></div>

                    <div class="goal-actions">
                        <button
                            class="btn-sm"
                            data-goal='<?= h(json_encode([
                                'title'       => (string)$g->title,
                                'description' => (string)($g->description ?? ''),
                                'status'      => $label((string)$g->status),
                                'target'      => $safeTarget,
                            ], JSON_UNESCAPED_UNICODE)) ?>'
                            onclick="openGoalModal(this)"><?= __('View Details') ?></button>
                    </div>
                </article>
            <?php endforeach; ?>

                <style>
                    .goal-card { display:none; }
                    .goal-card.is-active { display:block; }
                    .goal-tabs .tab.is-active { color:var(--ink); border-bottom:3px solid var(--brand); }
                    .act-count{font-weight:700;font-size:20px;margin:4px 0 0}
                </style>

                <script>
                    (function(){
                        const tabs  = Array.from(document.querySelectorAll('.goal-tabs .tab'));
                        const cards = Array.from(document.querySelectorAll('.goal-card'));

                        function show(hash){
                            if(!hash) return false;
                            const t = tabs.find(x => x.getAttribute('href') === hash);
                            const c = document.querySelector(hash);
                            if(!t || !c) return false;
                            tabs.forEach(x => x.classList.remove('is-active'));
                            cards.forEach(x => x.classList.remove('is-active'));
                            t.classList.add('is-active');
                            c.classList.add('is-active');
                            return true;
                        }

                        tabs.forEach(t => t.addEventListener('click', e => {
                            e.preventDefault();
                            const hash = t.getAttribute('href');
                            if (show(hash)) history.replaceState(null, '', hash);
                        }));

                        if (!show(location.hash)) {
                            if (tabs[0]) tabs[0].classList.add('is-active');
                            if (cards[0]) cards[0].classList.add('is-active');
                        }
                        window.addEventListener('hashchange', () => show(location.hash));
                    })();

                    function openGoalModal(btn){
                        try {
                            const data = JSON.parse(btn.getAttribute('data-goal'));
                            document.getElementById('gmTitle').textContent  = data.title || '';
                            document.getElementById('gmDesc').textContent   = data.description || '';
                            document.getElementById('gmStatus').textContent = data.status || '';
                            document.getElementById('gmTarget').textContent = data.target || '';
                            document.getElementById('goalModal').style.display = 'block';
                        } catch(e){}
                    }
                    function closeGoalModal(){ document.getElementById('goalModal').style.display = 'none'; }
                </script>
            <?php endif; ?>
        </section>

        <section class="card upcoming-panel" style="grid-area: upcoming;">
            <div class="section-title" style="margin:0 0 8px;">
                <h2 style="margin:0"><?= __('Upcoming Activities') ?></h2>
                <?= $this->Html->link(
                    __('View All'),
                    ['controller' => 'Activities', 'action' => 'index'],
                    ['class' => 'btn-sm outline']
                ) ?>
            </div>

            <?php
            $activities = $activities ?? [];
            $activityStatus = function (?string $s): string {
                return match ((string)$s) {
                    'scheduled'   => __('Scheduled'),
                    'in_progress' => __('In Progress'),
                    'done'        => __('Completed'),
                    'cancelled'   => __('Cancelled'),
                    default       => (string)$s,
                };
            };
            $activityStatusClass = fn (?string $s) => 'st-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$s));
            ?>

            <?php if (empty($activities) || (is_countable($activities) ? count($activities) : $activities->count()) === 0): ?>
                <section class="card soft" style="margin:0"><strong><?= __('No upcoming activities.') ?></strong></section>
            <?php else: ?>
                <div class="upcoming-list">
                    <?php foreach ($activities as $a):
                        $title =
                            ($a->title ?? null)
                                ?: ($a->ndis_goal->title ?? null)
                                ?: ($a->goal->title ?? null)
                                    ?: __('Activity #{0}', (int)($a->id ?? 0));

                        $whenParts = [];
                        if (!empty($a->activity_date)) {
                            if ($a->activity_date instanceof \Cake\I18n\FrozenDate || $a->activity_date instanceof \Cake\I18n\FrozenTime) {
                                $whenParts[] = $a->activity_date->i18nFormat('d MMM y');
                            } else {
                                $whenParts[] = (string)$a->activity_date;
                            }
                        }
                        if (!empty($a->start_time)) {
                            if ($a->start_time instanceof \Cake\I18n\FrozenTime) {
                                $whenParts[] = $a->start_time->i18nFormat('h:mm a');
                            } else {
                                $whenParts[] = (string)$a->start_time;
                            }
                        }
                        $when = implode(', ', $whenParts);
                        ?>
                        <article class="up-card">
                            <header class="up-header">
                                <div class="goal-title">
                                    <img src="<?= $milestonesIcon ?>" alt="" class="ico-img" />
                                    <h3><?= h($title) ?></h3>
                                </div>
                                <?php if (!empty($a->status)): ?>
                                    <span class="pill <?= $activityStatusClass($a->status) ?>"><?= $activityStatus($a->status) ?></span>
                                <?php endif; ?>
                            </header>
                            <div class="muted">
                                <?= h($when) ?>
                                <?php if (!empty($a->ndis_goal?->title)): ?> • <?= __('Goal: {0}', h($a->ndis_goal->title)) ?><?php endif; ?>
                                <?php if (!empty($a->goal?->title)): ?>     • <?= __('Goal: {0}', h($a->goal->title)) ?><?php endif; ?>
                                <?php if (!empty($a->location)): ?>        • <?= __('Location: {0}', h((string)$a->location)) ?><?php endif; ?>
                            </div>
                            <?php if (!empty($a->description)): ?>
                                <p class="up-desc"><?= nl2br(h((string)$a->description)) ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</section>

<style>
    .container{max-width:1200px;margin-inline:auto;padding-inline:clamp(16px,4vw,24px);}
    .card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:16px;}
    .card.soft{background:transparent;border-style:dashed}


    .pdb-shell{background:var(--paper);min-height:100vh;}
    .pdb-grid{
        display:grid;
        grid-template-columns: 320px 1fr;
        grid-template-rows: auto auto;
        grid-template-areas:
            "profile goals"
            ".        upcoming";
        gap:24px;
        padding-block:24px;
    }
    @media (max-width: 980px){
        .pdb-grid{
            grid-template-columns:1fr;
            grid-template-rows:auto auto auto;
            grid-template-areas:
                "profile"
                "goals"
                "upcoming";
        }
    }

    .pdb-profile{display:flex;flex-direction:column;gap:16px}
    .profile-header{display:grid;grid-template-columns:72px 1fr;gap:12px;align-items:center}
    .pdb-profile .name{margin:0;font:700 20px/1.2 "Poppins", system-ui, sans-serif}

    .av-sq{width:72px;height:72px;border-radius:16px;background:#f3efe6;display:grid;place-items:center;
        font-weight:800;font-size:32px;color:#2f3b2f;letter-spacing:.5px}
    .av-circle{width:40px;height:40px;border-radius:50%;background:#e8eefc;display:grid;place-items:center;font-weight:700;color:#334155}

    .stats{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
    .pill{display:flex;gap:10px;align-items:center;border:1px solid var(--line);border-radius:12px;padding:10px;background:#FCFAF6}
    .pill .value{font-weight:700}
    .pill .label{font-size:12px;color:var(--muted)}
    .muted{color:var(--muted)}
    .ico-img{width:20px;height:20px;object-fit:contain;display:block}

    .team{display:flex;gap:12px;flex-wrap:wrap}
    .chip{display:flex;align-items:center;gap:8px;border:1px solid var(--line);background:#fff;border-radius:16px;
        padding:8px 10px;text-decoration:none;color:inherit}
    .chip-txt{font-weight:600}

    .goals-panel{display:flex;flex-direction:column;gap:12px;max-height:560px;overflow:auto}
    .goal-tabs{display:flex;gap:16px;border-bottom:2px solid var(--line);padding-bottom:6px}
    .goal-tabs .tab{background:none;border:0;padding:8px 6px;font-weight:700;color:var(--muted);cursor:pointer}
    .goal-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px}
    .goal-title{display:flex;align-items:center;gap:10px}
    .goal-card .muted{margin:0 0 8px}

    .steps{position:relative;display:flex;align-items:center;gap:24px;margin:8px 0 12px}
    .step{width:28px;height:28px;border-radius:999px;border:2px solid var(--brand);background:#F2E7D6}
    .step.done{background:var(--brand);border-color:var(--brand)}
    .steps::before{content:"";position:absolute;left:14px;right:42px;height:2px;background:var(--line);z-index:-1}
    .finish-flag{margin-left:auto;font-size:20px}
    .act-count{font-weight:700;font-size:20px;margin:4px 0 0}

    .btn-sm{background:var(--brand);color:#fff;border:0;border-radius:999px;padding:8px 14px;font-weight:700;cursor:pointer}
    .btn-sm.outline{background:transparent;color:var(--brand);border:2px solid var(--brand)}

    .upcoming-panel{display:flex;flex-direction:column;gap:10px}
    .upcoming-list{display:flex;flex-direction:column;gap:.75rem}
    .up-card{border:1px solid var(--line);border-radius:12px;padding:12px;background:#fff}
    .up-header{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:.25rem}
    .up-header .goal-title{display:flex;align-items:center;gap:8px}
    .up-desc{margin:.35rem 0 0; white-space:pre-wrap}

    .pill.st-scheduled   { background:#fff8e5; border-color:#e0c77a }
    .pill.st-in-progress { background:#eef5ff; border-color:#7aa7e0 }
    .pill.st-done        { background:#eaf7ea; border-color:#7ac27a }
    .pill.st-cancelled   { background:#fdeaea; border-color:#e07a7a }
</style>
