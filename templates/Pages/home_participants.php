<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Participant $participant
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\NdisGoal[] $goals
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Activity[] $activities
 * @var array|\Cake\Collection\CollectionInterface $supportTeam
 */
$this->assign('title', 'Dashboard');

/** Pretty labels for goal status */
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

/** Filter out archived goals */
$visibleGoals = [];
foreach ($goals as $g) {
    $archived = property_exists($g, 'is_archived') ? ((int)($g->is_archived ?? 0) === 1) : false;
    if (!$archived) $visibleGoals[] = $g;
}
$allNonArchivedGoals = $visibleGoals;

/** Initial for avatar */
$first   = (string)($participant->first_name ?? '');
$initial = strtoupper(mb_substr($first !== '' ? $first : (string)($participant->last_name ?? 'P'), 0, 1));

/** Stats */
$goalsAchieved = 0;
$milestonesCompleted = 0;
foreach ($allNonArchivedGoals as $g) {
    if (($g->status ?? null) === 'completed') $goalsAchieved++;
    $milestonesCompleted += (int)($g->completed_milestones ?? 0);
}

/** Show up to 5 active goals in tabs */
$visibleGoals = array_slice(
    array_values(array_filter(
        $allNonArchivedGoals,
        fn($g) => in_array((string)($g->status ?? ''), ['planned','in_progress','completed'], true)
    )), 0, 5
);

/** Support team list */
$supportTeam = isset($supportTeam)
    ? (is_array($supportTeam) ? $supportTeam : (($supportTeam instanceof \Cake\Collection\CollectionInterface) ? $supportTeam->toList() : []))
    : [];

/** icons for headings */
$goalsIcon      = $this->Url->image('goals.png');
$milestonesIcon = $this->Url->image('milestones.png');
$trophyIcon     = $this->Url->image('trophy.png');

/**
 * When a participant clicks "View Details" on a goal from this dashboard,
 * we want the Goal page "Back" button to simply return them here.
 * We use the participant dashboard/index URL as the ?entry=... param.
 */
// Send them back to "/" (their home page) when leaving a goal
$participantEntry = '/';
?>

<section class="pdb-shell">
    <div class="pdb-grid container">

        <!-- Profile -->
        <aside class="profile-card card">
            <header class="profile-head">
                <div class="avatar-wrap">
                    <div class="avatar-initials" aria-hidden="true"><?= h($initial) ?></div>
                </div>
                <h2 class="profile-name"><?= h($participant->first_name ?? __('Participant')) ?></h2>
            </header>

            <div class="stat-grid" role="group" aria-label="<?= __('Participant stats') ?>">
                <div class="stat-card">
                    <div class="stat-icon"><img src="<?= $milestonesIcon ?>" alt="" /></div>
                    <div class="stat-meta">
                        <div class="stat-value"><?= (int)$milestonesCompleted ?></div>
                        <div class="stat-label"><?= __('Milestones Completed') ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><img src="<?= $goalsIcon ?>" alt="" /></div>
                    <div class="stat-meta">
                        <div class="stat-value"><?= (int)$goalsAchieved ?></div>
                        <div class="stat-label"><?= __('Goals Achieved') ?></div>
                    </div>
                </div>
            </div>
        </aside>

        <aside class="support-section">
            <div class="section-head">
                <h2 class="section-title"><?= __('Support Team') ?></h2>
            </div>
            <p class="section-sub"><?= __('People who support you with your goals.') ?></p>


            <div class="support-card card">
                <?php if (!empty($supportTeam)): ?>
                    <?php
                    $swCount = is_array($supportTeam)
                        ? count($supportTeam)
                        : ((is_countable($supportTeam) ? count($supportTeam) : 0));
                    ?>

                    <?php if ($swCount > 2): ?>
                        <!-- ONLY scroll if >2; keeps your original item markup untouched -->
                        <div class="sw-viewport">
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
                        </div>
                    <?php else: ?>
                        <!-- ≤2: original layout, no scroll -->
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
                    <?php endif; ?>
                <?php else: ?>
                    <span class="muted"><?= __('No support workers assigned.') ?></span>
                <?php endif; ?>
            </div>
        </aside>

        <section class="goals-section">
            <div class="section-head">
                <h2 class="section-title"><?= __('Your Progress') ?></h2>

                <?php if (!empty($visibleGoals)): ?>
                    <div class="goal-tabs" role="tablist" aria-label="<?= h(__('Goal tabs')) ?>">
                        <?php $i=1; foreach ($visibleGoals as $g): ?>
                            <a href="#g<?= (int)$g->id ?>" class="tab" role="tab" aria-controls="g<?= (int)$g->id ?>">
                                <?= __('Goal {0}', $i++) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <p class="section-sub"><?= __('Track your active goals and milestones here.') ?></p>

            <div class="goals-panel">
                <?php if (empty($visibleGoals)): ?>
                    <section class="card soft"><strong><?= __('No goals assigned yet. Please check back soon!') ?></strong></section>
                <?php else: ?>

                    <?php
                    $i=1;
                    foreach ($visibleGoals as $g):
                        $totalMil = (int)($g->total_milestones ?? 0);
                        $doneMil  = (int)($g->completed_milestones ?? 0);

                        $actDone  = (int)($g->completed_activities ?? $doneMil);
                        $actTotal = (int)($g->total_activities ?? ($totalMil > 0 ? $totalMil : max($doneMil, 5)));

                        $safeTarget = '';
                        if (!empty($g->target_date)) {
                            if ($g->target_date instanceof \Cake\I18n\FrozenTime || $g->target_date instanceof \Cake\I18n\FrozenDate) {
                                $safeTarget = $this->Time->i18nFormat($g->target_date, 'MMM d, y');
                            } else {
                                $safeTarget = (string)$g->target_date;
                            }
                        }

                        // Build nodes for the timeline (prefer activities if present on $g)
                        $nodes = (array)($g->timeline_nodes ?? []);
                        if (!$nodes) {
                            // Fallback: synthesize nodes from counts
                            $tot   = max(5, (int)($g->total_activities ?? 0), (int)($g->total_milestones ?? 0));
                            $doneN = (int)($g->completed_activities ?? $g->completed_milestones ?? 0);
                            for ($k=0;$k<$tot;$k++){
                                $nodes[] = ['is_milestone' => 0, 'status' => $k < $doneN ? 'done' : 'scheduled'];
                            }
                        }

                        // ---------- Timeline geometry ----------
                        $N           = max(1, count($nodes)); // number of interior nodes (not including end flag)
                        $vbW         = 900;
                        $vbH         = 110;
                        $y           = 55;
                        $leftPad     = 56;

                        // PNG flag image (put your file at webroot/img/timeline/flag-end.png or adjust this path)
                        $flagUrl     = $this->Url->image('flag.png');
                        $flagW       = 60;
                        $flagH       = 60;
                        $poleInset   = 10;

                        // Reserve space so the rail stops before the flag
                        $railEndX    = $vbW - ($flagW/2) - 12;
                        $span        = $railEndX - $leftPad;

                        // Space nodes so the last one never collides with the flag
                        $step        = $N > 0 ? ($span / $N) : 0;

                        $labelFor = function (array $n, int $idx): string {
                            $type = !empty($n['is_milestone']) ? __('Milestone') : __('Activity');
                            $done = in_array(strtolower((string)($n['status'] ?? '')), ['done','completed'], true)
                                ? __('Completed') : __('Not completed');
                            return sprintf('%s %d – %s', $type, $idx+1, $done);
                        };
                        ?>
                        <article id="g<?= (int)$g->id ?>" class="goal-card" role="tabpanel" aria-labelledby="tab-g<?= (int)$g->id ?>">
                            <header class="goal-header">
                                <img src="<?= $trophyIcon ?>" alt="" class="goal-trophy" />
                                <div class="goal-head-text">
                                    <h3 class="goal-headline"><?= __('GOAL {0} - {1}', $i++, h((string)$g->title)) ?></h3>
                                    <?php if (!empty($g->description)): ?>
                                        <p class="goal-desc muted"><?= h((string)$g->description) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($g->status)): ?>
                                    <span class="goal-status muted"><?= $label((string)$g->status) ?></span>
                                <?php endif; ?>
                            </header>

                            <div class="timeline-wrap">
                                <svg class="timeline-svg"
                                     viewBox="0 0 <?= $vbW ?> <?= $vbH ?>"
                                     preserveAspectRatio="xMidYMid meet"
                                     role="img"
                                     aria-label="<?= h(__('Activities timeline')) ?>"
                                     focusable="false">
                                    <!-- Rail -->
                                    <line x1="<?= $leftPad ?>" y1="<?= $y ?>" x2="<?= $railEndX ?>" y2="<?= $y ?>" class="rail"/>

                                    <!-- Nodes -->
                                    <?php foreach ($nodes as $idx => $n):
                                        $isMilestone = !empty($n['is_milestone']);
                                        $done        = in_array(strtolower((string)($n['status'] ?? '')), ['done','completed'], true);
                                        $x           = $leftPad + $idx * $step;
                                        $classes     = 'node' . ($isMilestone ? ' milestone' : ' activity') . ($done ? ' done' : '');
                                        $titleTxt    = $labelFor($n, $idx);
                                        ?>
                                        <g class="<?= $classes ?>" transform="translate(<?= $x ?>, <?= $y ?>)" tabindex="0">
                                            <title><?= h($titleTxt) ?></title>

                                            <?php if ($isMilestone): ?>
                                                <!-- milestone pin (scaled to match dots) -->
                                                <circle r="18" class="pin-bg"/>
                                                <ellipse cx="0" cy="24" rx="18" ry="6" class="pin-shadow"/>
                                                <path d="M0,18 L-7,34 L7,34 Z" class="pin-tail"/>
                                                <circle r="12" class="pin-inner"/>
                                                <use href="#sym-check" class="check"/>
                                            <?php else: ?>
                                                <!-- activity dot -->
                                                <circle r="12" class="dot"/>
                                                <use href="#sym-check" class="check"/>
                                            <?php endif; ?>
                                        </g>
                                    <?php endforeach; ?>

                                    <!-- End flag (PNG) - always present -->
                                    <image
                                        href="<?= h($flagUrl) ?>"
                                        x="<?= $railEndX - $poleInset ?>"
                                        y="<?= $y - ($flagH/2) ?>"
                                        width="<?= $flagW ?>"
                                        height="<?= $flagH ?>"
                                        preserveAspectRatio="xMidYMid meet"
                                    />

                                    <!-- Definitions used by checks (kept here so nodes render) -->
                                    <defs>
                                        <symbol id="sym-check" viewBox="-14 -14 28 28">
                                            <path d="M-7 0 L-1 6 L10 -7" class="n-check-stroke" />
                                        </symbol>
                                    </defs>
                                </svg>
                            </div>

                            <div class="goal-footer">
                                <div class="act-count">
                                    <?= $actDone ?>/<?= $actTotal ?> <?= __('Activities Completed') ?>
                                </div>
                                <div class="goal-actions">
                                    <?= $this->Html->link(
                                        __('View Details'),
                                        [
                                            'controller' => 'NdisGoals',
                                            'action'     => 'view',
                                            $g->id,
                                            '?' => [
                                                'entry' => $participantEntry,
                                            ],
                                        ],
                                        [
                                            'class' => 'btn-sm',
                                            'role'  => 'button',
                                        ]
                                    ) ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>

                <?php endif; ?>
            </div>
        </section>


        <!-- RIGHT COLUMN: Upcoming + News in one row -->
        <section class="upcoming-news-row">

            <!-- News & Events (Guardian-style feature + minis) -->
            <aside class="news-section">
                <div class="section-head section-head--inline">
                    <div class="section-title-wrap">
                        <h2 class="section-title"><?= __('News & Events') ?></h2>
                        <p class="section-sub"><?= __('Latest updates') ?></p>
                    </div>
                    <?= $this->Html->link(
                        __('View All'),
                        ['controller' => 'NewsEvents', 'action' => 'index'],
                        ['class' => 'link-viewall']
                    ) ?>
                </div>

                <div class="card news-panel">
                    <?php if (empty($newsEvents) || !$newsEvents->count()): ?>
                        <span class="muted"><?= __('No news yet.') ?></span>
                    <?php else: ?>
                        <?php
                        // use first item as feature, next 2 as side cards
                        $items = is_array($newsEvents) ? $newsEvents : iterator_to_array($newsEvents);
                        $feature = array_shift($items);
                        $sideItems = array_slice($items, 0, 2);

                        $hrefF = $this->Url->build(['controller' => 'NewsEvents', 'action' => 'view', $feature->slug]);
                        $srcF  = $feature->image_path ? ltrim((string)$feature->image_path, '/') : 'placeholder-news.png';
                        $altF  = $feature->image_alt ?: $feature->title;
                        $typeLabelF = ($feature->kind === 'event') ? __('Event') : __('News');
                        $dateObjF = $feature->event_date ?? $feature->created ?? null;
                        $dateStrF = $dateObjF ? $dateObjF->i18nFormat('d MMM y') : '';

                        $summaryF = '';
                        if (!empty($feature->summary)) {
                            $summaryF = (string)$feature->summary;
                        } elseif (!empty($feature->excerpt)) {
                            $summaryF = (string)$feature->excerpt;
                        } elseif (!empty($feature->body)) {
                            $summaryF = \Cake\Utility\Text::truncate(
                                strip_tags((string)$feature->body),
                                110
                            );
                        }
                        ?>
                        <div class="news-slide news-slide--single">
                            <!-- big feature -->
                            <article class="news-feature">
                                <a href="<?= $hrefF ?>" class="news-feature__image-link">
                                    <div class="news-feature__image-wrap">
                                        <?= $this->Html->image($srcF, [
                                            'alt'     => $altF,
                                            'loading' => 'lazy',
                                        ]) ?>
                                        <span class="news-feature__badge"><?= h($typeLabelF) ?></span>
                                    </div>
                                </a>
                                <div class="news-feature__body">
                                    <div class="news-feature__meta">
                                        <span>CORE Transitions</span>
                                        <?php if ($dateStrF): ?>
                                            <span>• <?= h($dateStrF) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 class="news-feature__title">
                                        <a href="<?= $hrefF ?>"><?= h($feature->title) ?></a>
                                    </h4>
                                    <?php if ($summaryF !== ''): ?>
                                        <p class="news-feature__summary"><?= h($summaryF) ?></p>
                                    <?php endif; ?>
                                    <a href="<?= $hrefF ?>" class="news-feature__link">
                                        <?= __('Read news') ?> →
                                    </a>
                                </div>
                            </article>

                            <!-- small cards on the right -->
                            <?php if (!empty($sideItems)): ?>
                                <div class="news-side">
                                    <?php foreach ($sideItems as $n): ?>
                                        <?php
                                        $href = $this->Url->build(['controller' => 'NewsEvents', 'action' => 'view', $n->slug]);
                                        $src  = $n->image_path ? ltrim((string)$n->image_path, '/') : 'placeholder-news.png';
                                        $alt  = $n->image_alt ?: $n->title;
                                        $typeLabel = ($n->kind === 'event') ? __('Event') : __('News');
                                        $dateObj = $n->event_date ?? $n->created ?? null;
                                        $dateStr = $dateObj ? $dateObj->i18nFormat('d MMM y') : '';
                                        ?>
                                        <article class="news-mini">
                                            <a href="<?= $href ?>" class="news-mini__link">
                                                <div class="news-mini__img-wrap">
                                                    <?= $this->Html->image($src, [
                                                        'alt'     => $alt,
                                                        'loading' => 'lazy',
                                                    ]) ?>
                                                    <span class="news-mini__tag"><?= h($typeLabel) ?></span>
                                                </div>
                                                <div class="news-mini__body">
                                                    <div class="news-mini__meta">
                                                        <span>CORE Transitions</span>
                                                        <?php if ($dateStr): ?>
                                                            <span>• <?= h($dateStr) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <h5 class="news-mini__title"><?= h($n->title) ?></h5>
                                                    <span class="news-mini__read">
                                                    <?= __('Read news') ?> →
                                                </span>
                                                </div>
                                            </a>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>
            <!-- Upcoming Activities (unchanged content, just moved) -->
            <section class="upcoming-section">
                <div class="section-head section-head--inline">
                    <div class="section-title-wrap">
                        <h2 class="section-title"><?= __('Upcoming Activities') ?></h2>
                        <p class="section-sub"><?= __('Here are your next scheduled activities.') ?></p>
                    </div>

                    <?= $this->Html->link(
                        __('View All'),
                        ['controller' => 'Activities', 'action' => 'index'],
                        ['class' => 'link-viewall']
                    ) ?>
                </div>

                <section class="upcoming-panel">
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
                        <section class="card soft"><strong><?= __('No upcoming activities.') ?></strong></section>
                    <?php else: ?>
                        <div class="upcoming-list">
                            <?php foreach ($activities as $a):
                                $title =
                                    ($a->title ?? null)
                                        ?: ($a->ndis_goal->title ?? null)
                                        ?: ($a->goal->title ?? null)
                                            ?: __('Activity #{0}', (int)($a->id ?? 0));

                                // date/time strings
                                $dateStr = '';
                                if (!empty($a->activity_date)) {
                                    if ($a->activity_date instanceof \Cake\I18n\FrozenDate || $a->activity_date instanceof \Cake\I18n\FrozenTime) {
                                        $dateStr = $a->activity_date->i18nFormat('d MMM y');
                                    } else {
                                        $dateStr = (string)$a->activity_date;
                                    }
                                }
                                $timeStr = '';
                                if (!empty($a->start_time)) {
                                    if ($a->start_time instanceof \Cake\I18n\FrozenTime) {
                                        $timeStr = $a->start_time->i18nFormat('h:mm a');
                                    } else {
                                        $timeStr = (string)$a->start_time;
                                    }
                                }

                                $goalTitle = $a->ndis_goal->title ?? $a->goal->title ?? '';
                                ?>
                                <article class="up-card">
                                    <div class="up-top">
                                        <div class="up-heading" style="flex:1 1 auto">
                                            <h3 class="up-title"><?= h($title) ?></h3>

                                            <?php if (!empty($a->description)): ?>
                                                <p class="up-desc"><?= nl2br(h((string)$a->description)) ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!empty($a->status)): ?>
                                            <span class="pill <?= $activityStatusClass($a->status) ?>">
                                            <?= $activityStatus($a->status) ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="up-row">
                                        <div class="up-left">
                                            <?php if ($goalTitle !== ''): ?>
                                                <div class="up-meta"><strong><?= __('Goal:') ?></strong> <?= h($goalTitle) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($a->location)): ?>
                                                <div class="up-meta"><strong><?= __('Location:') ?></strong> <?= h((string)$a->location) ?></div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="up-right">
                                            <?php if ($dateStr !== ''): ?>
                                                <span class="chip chip--lg">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v2M17 2v2M3 9h18M5 6h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z"/></svg>
                                                <?= h($dateStr) ?>
                                            </span>
                                            <?php endif; ?>

                                            <?php if ($timeStr !== ''): ?>
                                                <span class="chip chip--lg">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7v5l3 3M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20z"/></svg>
                                                <?= h($timeStr) ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>

                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </section>



        </section>
    </div>
</section>


        <!-- Tabs + Modal -->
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
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.support-card .sw-viewport').forEach(function (vp) {
            const grid = vp.querySelector('.sw-grid');
            if (!grid) return;

            const items = Array.from(grid.children).filter(el => el.classList.contains('sw-card'));
            if (items.length <= 2) return;

            function clamp() {
                // clear, measure first row (first two tiles), then clamp
                vp.style.maxHeight = '';
                const firstRow = items.slice(0, 2);
                const rowHeight = Math.max(...firstRow.map(el => el.getBoundingClientRect().height));
                if (rowHeight > 0) vp.style.maxHeight = Math.ceil(rowHeight) + 'px';
            }

            clamp();
            // keep accurate on resize/zoom/font changes
            const ro = new ResizeObserver(clamp);
            items.slice(0, 2).forEach(el => ro.observe(el));
            window.addEventListener('resize', clamp);
        });
    });
</script>


<!-- Tiny modal -->
<div id="goalModal" class="gmodal" style="display:none" role="dialog" aria-modal="true" aria-labelledby="gmTitle">
    <div class="gm-content card">
        <h3 id="gmTitle"></h3>
        <p id="gmDesc" class="muted"></p>
        <p><strong><?= __('Status:') ?></strong> <span id="gmStatus"></span></p>
        <p><strong><?= __('Target:') ?></strong> <span id="gmTarget"></span></p>
        <button class="btn-sm" onclick="closeGoalModal()"><?= __('Close') ?></button>
    </div>
</div>
<style>

    .pdb-grid{
        display:grid;
        grid-template-columns: 340px minmax(0, 1fr);
        gap:12px;
    }

    /* left column */
    .profile-card,
    .support-section{
        grid-column: 1;
    }

    /* right column (goals + the row that holds upcoming + news) */
    .goals-section,
    .upcoming-news-row{
        grid-column: 2;
    }

    /* === Upcoming + News row (use FLEX, n*

        /* ===== News & Events header ===== */
        .news-header{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:10px;
        }
        .news-header h3{
            margin:0;
            font-size:1.15rem;
            font-weight:700;
        }

        /* Small card */
        .news-mini{
            background:#fff;
            border-radius:18px;
            overflow:hidden;
            box-shadow:0 12px 26px rgba(15,23,42,.1);
        }
        .news-mini__link{
            display:flex;
            text-decoration:none;
            color:inherit;
        }
        .news-mini__img-wrap{
            position:relative;
            width:120px;
            flex-shrink:0;
            overflow:hidden;
            background:#020617;
        }
        .news-mini__img-wrap img{
            width:100%;
            height:100%;
            min-height:90px;
            object-fit:cover;
            display:block;
        }
        .news-mini__tag{
            position:absolute;
            top:8px;
            left:8px;
            padding:3px 8px;
            border-radius:999px;
            background:rgba(15,23,42,.92);
            color:#f9fafb;
            font-size:.75rem;
            font-weight:600;
        }
        .news-mini__body{
            padding:8px 10px;
            display:flex;
            flex-direction:column;
            justify-content:center;
            gap:3px;
        }
        .news-mini__meta{
            display:flex;
            flex-wrap:wrap;
            gap:4px;
            font-size:.75rem;
            color:#6b7280;
        }
        .news-mini__title{
            margin:0;
            font-size:.9rem;
            font-weight:700;
            color:#111827;
        }
        .news-mini__read{
            margin-top:4px;
            font-size:.8rem;
            font-weight:500;
            color:#2563eb;
        }
        .news-mini__read:hover{
            text-decoration:underline;
        }
        /* ===== RIGHT COLUMN: TWO SMALL CARDS STACKED ===== */
        .news-side{
            display:flex;
            flex-direction:column;
            gap:12px;
        }
        @media (max-width:900px){
            .news-side{
                flex-direction:row;
                overflow-x:auto;
            }
        }


        /* ===== BIG FEATURE CARD (left) ===== */

        .news-feature{
            background:#fff;
            border-radius:20px;
            overflow:hidden;
            box-shadow:0 18px 38px rgba(15,23,42,.12);
            display:flex;
            flex-direction:column;
        }
        .news-feature__image-link{ display:block; }
        .news-feature__image-wrap{
            position:relative;
            overflow:hidden;
            background:#020617;
        }
        .news-feature__image-wrap img{
            width:100%;
            height:240px;
            object-fit:cover;
            display:block;
            transform:scale(1);
            transition:transform .4s ease;
        }
        .news-feature__badge{
            position:absolute;
            top:12px;
            left:12px;
            padding:4px 10px;
            border-radius:999px;
            background:rgba(15,23,42,.92);
            color:#f9fafb;
            font-size:.8rem;
            font-weight:600;
        }
        .news-feature__body{
            padding:14px 18px 16px;
        }
        .news-feature__meta{
            display:flex;
            flex-wrap:wrap;
            gap:6px;
            align-items:center;
            font-size:.8rem;
            color:#6b7280;
            margin-bottom:4px;
        }
        .news-feature__title{
            margin:2px 0 4px;
            font-size:1.2rem;
            font-weight:700;
            color:#111827;
        }
        .news-feature__title a{
            color:inherit;
            text-decoration:none;
        }
        .news-feature__title a:hover{
            text-decoration:underline;
        }
        .news-feature__summary{
            margin:0 0 8px;
            font-size:.92rem;
            color:#374151;
        }
        .news-feature__link{
            font-size:.85rem;
            font-weight:600;
            color:#2563eb;
            text-decoration:none;
        }
        .news-feature__link:hover{
            text-decoration:underline;
        }
        .news-feature:hover .news-feature__image-wrap img{
            transform:scale(1.05);
        }

        /* ===== Horizontal scrolling wrapper ===== */
        .news-strip-wrapper{
            margin-top:12px;
            overflow-x:auto;
            padding-bottom:6px;
        }
        .news-strip-wrapper::-webkit-scrollbar{
            height:8px;
        }
        .news-strip-wrapper::-webkit-scrollbar-thumb{
            background:rgba(148,163,184,.8);
            border-radius:999px;
        }
        .news-strip-wrapper::-webkit-scrollbar-track{
            background:transparent;
        }
        .news-strip{
            display:flex;
            gap:18px;
            min-width:0;
        }
</style>

