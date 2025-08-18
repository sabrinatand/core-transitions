<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Participant $participant  // if you pass it
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\NdisGoal[] $goals
 */
$this->assign('title', 'Dashboard');

$label = function(string $status): string {
    return match ($status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed'   => __('Completed'),
        default       => h($status),
    };
};

// Graceful defaults if $goals not set
$goals = $goals ?? [];
?>

<section class="pdb-shell">
    <div class="pdb-grid container">
        <!-- LEFT: Profile column (still styled; safe placeholders until wired) -->
        <aside class="pdb-profile card">
            <div class="profile-header">
                <div class="avatar">
                    <?= $this->Html->image('/img/avatars/placeholder.png', ['alt' => 'Participant Avatar']) ?>
                </div>
                <h2 class="name"><?= h($participant->first_name ?? 'Participant Name') ?></h2>
                <div class="level">LEVEL <?= (int)($participant->level ?? 1) ?></div>

                <div class="xp">
                    <?php
                    $xpCurrent = (int)($participant->xp_current ?? 20);
                    $xpMax     = max(1, (int)($participant->xp_max ?? 100));
                    $xpPct     = min(100, (int)round($xpCurrent * 100 / $xpMax));
                    ?>
                    <div class="xp-bar"><span style="width: <?= $xpPct ?>%"></span></div>
                    <div class="xp-label"><?= $xpCurrent ?>/<?= $xpMax ?></div>
                </div>
            </div>

            <div class="badges">
                <div class="section-title">
                    <h3>Badges</h3>
                    <a class="link-sm" href="#"><?= __('See All') ?></a>
                </div>
                <div class="badge-row">
                    <div class="badge"><?= $this->Html->image('/img/badges/placeholder.png', ['alt' => 'Badge']) ?></div>
                    <div class="badge"><?= $this->Html->image('/img/badges/placeholder.png', ['alt' => 'Badge']) ?></div>
                    <div class="badge"><?= $this->Html->image('/img/badges/placeholder.png', ['alt' => 'Badge']) ?></div>
                </div>
            </div>

            <div class="stats">
                <div class="stat pill">
                    <?= $this->Html->image('/img/icons/checklist.svg', ['alt' => '']) ?>
                    <div>
                        <div class="value"><?= (int)($participant->milestones_completed ?? 0) ?></div>
                        <div class="label"><?= __('Milestones Completed') ?></div>
                    </div>
                </div>
                <div class="stat pill">
                    <?= $this->Html->image('/img/icons/target.svg', ['alt' => '']) ?>
                    <div>
                        <div class="value"><?= (int)($participant->goals_achieved ?? 0) ?></div>
                        <div class="label"><?= __('Goals Achieved') ?></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- RIGHT: Goals + support + photos -->
        <main class="pdb-main">
            <div class="section-title">
                <h2><?= __('Your Progress') ?></h2>
                <?= $this->Html->link(
                    __('View All Goals'),
                    ['controller' => 'NdisGoals', 'action' => 'index'],
                    ['class' => 'btn-sm outline']
                ) ?>
            </div>

            <?php if (empty($goals) || count($goals) === 0): ?>
                <section class="card">
                    <strong><?= __('No goals assigned yet. Please check back soon!') ?></strong>
                </section>
            <?php else: ?>

                <!-- Dynamic tabs from $goals -->
                <div class="goal-tabs" role="tablist" style="margin-bottom:8px;">
                    <?php $i=1; foreach ($goals as $g): ?>
                        <a href="#g<?= (int)$g->id ?>" class="tab goal-tab" role="tab" aria-controls="g<?= (int)$g->id ?>">
                            <?= __('Goal {0}', $i++) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

            <?php
            $i=1;
            foreach ($goals as $g):
            $total = (int)($g->total_milestones ?? 0);
            $done  = (int)($g->completed_milestones ?? 0);
            $pct   = ($g->status === 'completed') ? 100 : ($total > 0 ? (int)round($done * 100 / $total) : 0);

            // Build simple "steps" line of dots (styled like your design)
            $steps = [];
            for ($s=1; $s <= max(5, $total); $s++) {
                $steps[] = [
                    'done' => ($s <= $done) // mark first $done as completed
                ];
            }
            ?>
                <!-- One goal card per goal -->
                <article id="g<?= (int)$g->id ?>" class="goal-card card" role="tabpanel" aria-labelledby="tab-g<?= (int)$g->id ?>">
                    <header class="goal-header">
                        <div class="goal-title">
                            <?= $this->Html->image('/img/icons/trophy.svg', ['alt' => '', 'aria-hidden' => 'true']) ?>
                            <h3><?= __('GOAL {0} – {1}', $i++, h($g->title)) ?></h3>
                        </div>
                        <span class="muted"><?= $label((string)$g->status) ?></span>
                    </header>

                    <?php if (!empty($g->description)): ?>
                        <p class="muted"><?= h($g->description) ?></p>
                    <?php endif; ?>

                    <!-- Steps (dots) -->
                    <div class="steps">
                        <?php foreach ($steps as $step): ?>
                            <div class="step <?= $step['done'] ? 'done' : '' ?>"></div>
                        <?php endforeach; ?>
                        <div class="finish-flag" aria-hidden="true">🏁</div>
                    </div>

                    <!-- Progress bar + facts -->
                    <div class="progress">
                        <div class="bar"><span style="width: <?= $pct ?>%"></span></div>
                        <div class="percent"><?= $pct ?>%</div>
                    </div>
                    <div class="progress-meta">
                        <span><?= __('Milestones: {0}/{1}', $done, $total) ?></span>
                        <?php if (!empty($g->target_date)): ?>
                            <span><?= __('Target: {0}', $this->Time->i18nFormat($g->target_date, 'MMM d, y')) ?></span>
                        <?php endif; ?>
                    </div>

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

                <!-- Reuse your simple modal (kept minimal; style with your CSS if you want) -->
                <div id="goalModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.35); z-index:9999;">
                    <div style="max-width:560px; margin:8% auto; background:#fff; border-radius:12px; padding:16px 18px;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <h3 id="gmTitle" style="margin:0;"></h3>
                            <button class="btn-sm outline" onclick="closeGoalModal()" aria-label="Close">&times;</button>
                        </div>
                        <p id="gmDesc" class="muted" style="white-space:pre-wrap;"></p>
                        <p><strong><?= __('Status') ?>:</strong> <span id="gmStatus"></span></p>
                        <p><strong><?= __('Target date') ?>:</strong> <span id="gmTarget"></span></p>
                        <div style="text-align:right; margin-top:8px;">
                            <button class="btn-sm" onclick="closeGoalModal()"><?= __('Close') ?></button>
                        </div>
                    </div>
                </div>

                <style>
                    /* activates first tab/card by default */
                    .goal-card { display:none; }
                    .goal-card.active { display:block; }
                    .goal-tab.active { font-weight:700; box-shadow: inset 0 -2px 0 var(--focus, #b08b57); }
                    .progress-meta { display:flex; gap:16px; font-size:12px; color: var(--muted, #666); margin-top:6px; }
                    .goal-actions { margin-top:12px; }
                </style>

                <script>
                    (function(){
                        const tabs  = Array.from(document.querySelectorAll('.goal-tab'));
                        const cards = Array.from(document.querySelectorAll('.goal-card'));

                        function show(hash){
                            if(!hash) return false;
                            const t = tabs.find(x => x.getAttribute('href') === hash);
                            const c = document.querySelector(hash);
                            if(!t || !c) return false;
                            tabs.forEach(x => x.classList.remove('active'));
                            cards.forEach(x => x.classList.remove('active'));
                            t.classList.add('active');
                            c.classList.add('active');
                            return true;
                        }

                        tabs.forEach(t => {
                            t.addEventListener('click', e => {
                                e.preventDefault();
                                const hash = t.getAttribute('href');
                                if (show(hash)) history.replaceState(null, '', hash);
                            });
                        });

                        if (!show(location.hash)) {
                            if (tabs[0]) tabs[0].classList.add('active');
                            if (cards[0]) cards[0].classList.add('active');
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
                    function closeGoalModal(){
                        document.getElementById('goalModal').style.display = 'none';
                    }
                </script>
            <?php endif; ?>
        </main>
    </div>
</section>
