<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Participant $participant
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\NdisGoal[] $goals
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Activity[] $activities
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

/** Filter out archived goals (if the flag exists) */
$visibleGoals = [];
foreach ($goals as $g) {
    $archived = property_exists($g, 'is_archived') ? (int)$g->is_archived === 1 : false;
    if (!$archived) $visibleGoals[] = $g;
}

/** Keep a copy of all non-archived for stats */
$allNonArchivedGoals = $visibleGoals;


/** Participant + counts */
$first   = (string)($participant->first_name ?? '');
$initial = strtoupper(mb_substr($first !== '' ? $first : (string)($participant->last_name ?? 'P'), 0, 1));

$goalsAchieved = 0;
$milestonesCompleted = 0;
foreach ($allNonArchivedGoals as $g) {           // <-- use the non-archived copy for stats
    if (($g->status ?? null) === 'completed') $goalsAchieved++;
    $milestonesCompleted += (int)($g->completed_milestones ?? 0);
}

/** Limit the UI to up to 5 *active* goals (planned/in_progress) */
$visibleGoals = array_slice(
    array_values(array_filter(
        $allNonArchivedGoals,
        fn($g) => in_array((string)($g->status ?? ''), ['planned','in_progress'], true)
    )),
    0,
    5
);

/** Support team */
$supportTeam = [];
if (!empty($participant->support_workers)) {
    $supportTeam = $participant->support_workers;
} elseif (!empty($participant->activities)) {
    $seen = [];
    foreach ((array)$participant->activities as $a) {
        $sw = $a->support_worker ?? null;
        $sid = $sw->id ?? null;
        if ($sw && $sid !== null && !isset($seen[$sid])) { $supportTeam[] = $sw; $seen[$sid] = true; }
    }
}

/** NEW: icon URLs */
$goalsIcon      = $this->Url->image('goals.png');
$milestonesIcon = $this->Url->image('milestones.png');
?>
<section class="pdb-shell">
    <div class="pdb-grid container">
        <!-- LEFT: Profile -->
        <aside class="pdb-profile card">
            <div class="profile-header">
                <div class="avatar">
                    <div class="av-sq" aria-hidden="true"><?= h($initial) ?></div>
                </div>
                <h2 class="name"><?= h($participant->first_name ?? __('Participant')) ?></h2>
            </div>

            <!-- Stat pills with your PNG icons -->
            <div class="stats">
                <div class="stat pill">
                    <img src="<?= $milestonesIcon ?>" alt="" class="ico-img" />
                    <div>
                        <div class="value"><?= (int)$milestonesCompleted ?></div>
                        <div class="label"><?= __('Milestones Completed') ?></div>
                    </div>
                </div>
                <div class="stat pill">
                    <img src="<?= $goalsIcon ?>" alt="" class="ico-img" />
                    <div>
                        <div class="value"><?= (int)$goalsAchieved ?></div>
                        <div class="label"><?= __('Goals Achieved') ?></div>
                    </div>
                </div>
            </div>

            <div class="section-title">
                <h3 style="margin:0"><?= __('Support Team') ?></h3>
                <span aria-hidden="true" class="muted">›</span>
            </div>

            <div class="team">
                <?php if (!empty($supportTeam)): ?>
                    <?php foreach ($supportTeam as $u):
                        $nm  = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: ($u->email ?? ('#' . (int)($u->id ?? 0)));
                        $ini = strtoupper(mb_substr($u->first_name ?: $nm, 0, 1));
                        $url = $this->Url->build(['controller'=>'Accounts','action'=>'view',$u->id]);
                        ?>
                        <a class="chip" href="<?= $url ?>">
                            <div class="chip-av"><div class="av-circle" aria-hidden="true"><?= h($ini) ?></div></div>
                            <div class="chip-txt"><?= h($nm) ?></div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="muted"><?= __('No support workers assigned.') ?></span>
                <?php endif; ?>
            </div>
        </aside>

        <!-- RIGHT: Your Progress -->
        <main class="pdb-main">
            <div class="section-title"><h2><?= __('Your Progress') ?></h2></div>

            <?php if (empty($visibleGoals)): ?>
                <section class="card"><strong><?= __('No goals assigned yet. Please check back soon!') ?></strong></section>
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
            ?>
                <article id="g<?= (int)$g->id ?>" class="goal-card card" role="tabpanel" aria-labelledby="tab-g<?= (int)$g->id ?>">
                    <header class="goal-header">
                        <div class="goal-title">
                            <!-- Use goals.png as the header icon -->
                            <img src="<?= $goalsIcon ?>" alt="" class="ico-img" />
                            <h3><?= __('GOAL {0} – {1}', $i++, h($g->title)) ?></h3>
                        </div>
                        <span class="muted"><?= $label((string)$g->status) ?></span>
                    </header>

                    <?php if (!empty($g->description)): ?>
                        <p class="muted"><?= h($g->description) ?></p>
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
                                'target'      => $g->target_date ? $this->Time->i18nFormat($g->target_date, 'MMM d, y') : '',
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
        </main>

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
        <div class="section-title" style="margin-top:18px;">
            <h2><?= __('Recent Activities') ?></h2>
            <?= $this->Html->link(__('View All'), ['controller' => 'Activities', 'action' => 'index'], ['class' => 'btn-sm outline']) ?>
        </div>

        <?php if (empty($activities) || (is_countable($activities) ? count($activities) : $activities->count()) === 0): ?>
            <section class="card"><strong><?= __('No recent activities found.') ?></strong></section>
        <?php else: ?>
            <?php $shown = 0; foreach ($activities as $a): if ($shown++ >= 5) break;
                $title = $a->milestone->title ?? $a->goal->title ?? ($a->title ?? __('Activity #{0}', (int)$a->id));
                $when = ($a->activity_date instanceof \Cake\I18n\FrozenTime)
                    ? $a->activity_date->i18nFormat('d MMM y, h:mm a')
                    : (string)($a->activity_date ?? '');
                ?>
                <article class="card" style="margin-bottom:.75rem;">
                    <header class="goal-header" style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <div class="goal-title" style="display:flex;align-items:center;gap:8px;">
                            <img src="<?= $milestonesIcon ?>" alt="" class="ico-img" />
                            <h3 style="margin:0"><?= h($title) ?></h3>
                        </div>
                        <?php if (!empty($a->status)): ?>
                            <span class="pill <?= $activityStatusClass($a->status) ?>"><?= $activityStatus($a->status) ?></span>
                        <?php endif; ?>
                    </header>
                    <div class="muted" style="margin:.25rem 0">
                        <?= h($when) ?>
                        <?php if (!empty($a->goal?->title)): ?> • <?= __('Goal: {0}', h($a->goal->title)) ?><?php endif; ?>
                        <?php if (!empty($a->location)): ?> • <?= __('Location: {0}', h($a->location)) ?><?php endif; ?>
                    </div>
                    <?php if (!empty($a->description)): ?>
                        <p style="margin:.35rem 0 0; white-space:pre-wrap;"><?= nl2br(h($a->description)) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <style>
            .pill { font-size:.85rem; border:1px solid #ddd; border-radius:999px; padding:.15rem .6rem }
            .pill.st-scheduled   { background:#fff8e5; border-color:#e0c77a }
            .pill.st-in-progress { background:#eef5ff; border-color:#7aa7e0 }
            .pill.st-done        { background:#eaf7ea; border-color:#7ac27a }
            .pill.st-cancelled   { background:#fdeaea; border-color:#e07a7a }
        </style>
    </div>
</section>

<style>
    .container{max-width:1200px;margin-inline:auto;padding-inline:clamp(16px,4vw,24px);}
    .card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:16px;}

    .pdb-shell{background:var(--paper);min-height:100vh;}
    .pdb-grid{display:grid;grid-template-columns: 320px 1fr;gap:24px;padding-block:24px;}
    @media (max-width: 980px){ .pdb-grid{grid-template-columns:1fr;} }

    .pdb-profile{display:flex;flex-direction:column;gap:16px}
    .profile-header{display:grid;grid-template-columns:72px 1fr;gap:12px;align-items:center}
    .pdb-profile .name{margin:0;font:700 20px/1.2 "Poppins", system-ui, sans-serif}

    /* Initial avatars */
    .av-sq{width:72px;height:72px;border-radius:16px;background:#f3efe6;display:grid;place-items:center;font-weight:800;font-size:32px;color:#2f3b2f;letter-spacing:.5px}
    .av-circle{width:40px;height:40px;border-radius:50%;background:#e8eefc;display:grid;place-items:center;font-weight:700;color:#334155}

    .badges .section-title,
    .pdb-main .section-title{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:6px 0 10px}
    .stats{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
    .pill{display:flex;gap:10px;align-items:center;border:1px solid var(--line);border-radius:12px;padding:10px;background:#FCFAF6}
    .pill .value{font-weight:700}
    .pill .label{font-size:12px;color:var(--muted)}

    /* New: image icon style */
    .ico-img{width:20px;height:20px;object-fit:contain;display:block}

    .pdb-main{display:flex;flex-direction:column;gap:16px}
    .goal-tabs{display:flex;gap:16px;border-bottom:2px solid var(--line);padding-bottom:6px}
    .goal-tabs .tab{background:none;border:0;padding:8px 6px;font-weight:700;color:var(--muted);cursor:pointer}

    .goal-card .goal-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px}
    .goal-title{display:flex;align-items:center;gap:10px}
    .goal-card .muted{color:var(--muted);margin:0 0 8px}
    .steps{position:relative;display:flex;align-items:center;gap:24px;margin:8px 0 12px}
    .step{width:28px;height:28px;border-radius:999px;border:2px solid var(--brand);background:#F2E7D6}
    .step.done{background:var(--brand);border-color:var(--brand)}
    .steps::before{content:"";position:absolute;left:14px;right:42px;height:2px;background:var(--line);z-index:-1}
    .finish-flag{margin-left:auto;font-size:20px}

    .team{display:flex;gap:12px;flex-wrap:wrap}
    .chip{display:flex;align-items:center;gap:8px;border:1px solid var(--line);background:#fff;border-radius:16px;padding:8px 10px;text-decoration:none;color:inherit}
    .chip-txt{font-weight:600}

    .btn-sm{background:var(--brand);color:#fff;border:0;border-radius:999px;padding:8px 14px;font-weight:700;cursor:pointer}
    .btn-sm.outline{background:transparent;color:var(--brand);border:2px solid var(--brand)}
    .link-sm{font-weight:700;color:var(--brand);text-decoration:none}
    .link-sm:hover{text-decoration:underline}
</style>
