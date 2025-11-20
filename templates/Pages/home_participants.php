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

                        $rawActTotal = (int)($g->total_activities ?? 0);
                        $rawActDone  = (int)($g->completed_activities ?? $doneMil);

                        // "Real" activity / milestone presence
                        $hasAnyActivity = ($rawActTotal > 0 || $totalMil > 0);

                        // What we show in the footer
                        $actDone  = $hasAnyActivity ? $rawActDone : 0;
                        $actTotal = $hasAnyActivity ? ($rawActTotal > 0 ? $rawActTotal : $totalMil) : 0;
                        $hasActivities = ($actDone > 0 || $actTotal > 0);

                        $safeTarget = '';
                        if (!empty($g->target_date)) {
                            if ($g->target_date instanceof \Cake\I18n\FrozenTime || $g->target_date instanceof \Cake\I18n\FrozenDate) {
                                $safeTarget = $this->Time->i18nFormat($g->target_date, 'MMM d, y');
                            } else {
                                $safeTarget = (string)$g->target_date;
                            }
                        }

                        // Build nodes for the timeline based ONLY on counts.
                        // Example: 3/7 completed activities → 3 "done" nodes on the left, 4 "scheduled" nodes on the right.
                        $nodes = [];
                        if ($hasAnyActivity) {
                            // Prefer activity counts; if there are no activities but there are milestones,
                            // fall back to milestone counts.
                            $tot   = (int)$rawActTotal;
                            $doneN = (int)$rawActDone;

                            if ($tot === 0 && $totalMil > 0) {
                                $tot   = (int)$totalMil;
                                $doneN = (int)$doneMil;
                            }

                            // Clamp in case counts get out of sync.
                            if ($tot < 0) {
                                $tot = 0;
                            }
                            if ($doneN < 0) {
                                $doneN = 0;
                            }
                            if ($doneN > $tot) {
                                $doneN = $tot;
                            }

                            // First $doneN nodes are completed (left side), the rest are not completed (right side).
                            for ($k = 0; $k < $tot; $k++) {
                                $nodes[] = [
                                    'is_milestone' => 0, // treat as simple activity dots on the participant view
                                    'status'       => $k < $doneN ? 'done' : 'scheduled',
                                ];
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
                            // Try to get a human title from the node data
                            $base = '';

                            if (!empty($n['title'])) {
                                $base = (string)$n['title'];
                            } elseif (!empty($n['label'])) {
                                $base = (string)$n['label'];
                            } elseif (!empty($n['name'])) {
                                $base = (string)$n['name'];
                            } else {
                                // Fallback if no explicit title in the node
                                $type = !empty($n['is_milestone']) ? __('Milestone') : __('Activity');
                                $base = sprintf('%s %d', $type, $idx + 1);
                            }

                            // Status part
                            $done = in_array(strtolower((string)($n['status'] ?? '')), ['done','completed'], true)
                                ? __('Completed')
                                : __('Not completed');

                            return trim($base . ' – ' . $done);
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

                            <?php if ($hasAnyActivity): ?>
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
                                            $statusRaw   = strtolower((string)($n['status'] ?? ''));
                                            $done        = in_array($statusRaw, ['done','completed'], true);
                                            $x           = $leftPad + $idx * $step;
                                            $classes     = 'node' . ($isMilestone ? ' milestone' : ' activity') . ($done ? ' done' : '');

                                            // Title for tooltip
                                            if (!empty($n['title'])) {
                                                $nodeTitle = (string)$n['title'];
                                            } elseif (!empty($n['label'])) {
                                                $nodeTitle = (string)$n['label'];
                                            } elseif (!empty($n['name'])) {
                                                $nodeTitle = (string)$n['name'];
                                            } else {
                                                $nodeTitle = !empty($n['is_milestone'])
                                                    ? sprintf('%s %d', __('Milestone'), $idx + 1)
                                                    : sprintf('%s %d', __('Activity'), $idx + 1);
                                            }

                                            $statusText = $done ? __('Completed') : __('Not completed');
                                            $ariaLabel  = $nodeTitle . ' – ' . $statusText;
                                            ?>
                                            <g transform="translate(<?= $x ?>, <?= $y ?>)">
                                                <g class="<?= $classes ?>"
                                                   tabindex="0"
                                                   role="button"
                                                   aria-label="<?= h($ariaLabel) ?>"
                                                   data-title="<?= h($nodeTitle) ?>"
                                                   data-status="<?= h($statusRaw) ?>">
                                                    <?php if ($isMilestone): ?>
                                                        <circle r="18" class="pin-bg"/>
                                                        <ellipse cx="0" cy="24" rx="18" ry="6" class="pin-shadow"/>
                                                        <path d="M0,18 L-7,34 L7,34 Z" class="pin-tail"/>
                                                        <circle r="12" class="pin-inner"/>
                                                        <use href="#sym-check" class="check"/>
                                                    <?php else: ?>
                                                        <circle r="12" class="dot"/>
                                                        <use href="#sym-check" class="check"/>
                                                    <?php endif; ?>
                                                </g>
                                            </g>
                                        <?php endforeach; ?>




                                        <!-- End flag -->
                                        <image
                                            href="<?= h($flagUrl) ?>"
                                            x="<?= $railEndX - $poleInset ?>"
                                            y="<?= $y - ($flagH/2) ?>"
                                            width="<?= $flagW ?>"
                                            height="<?= $flagH ?>"
                                            preserveAspectRatio="xMidYMid meet"
                                        />

                                        <defs>
                                            <symbol id="sym-check" viewBox="-14 -14 28 28">
                                                <path d="M-7 0 L-1 6 L10 -7" class="n-check-stroke" />
                                            </symbol>
                                        </defs>
                                    </svg>
                                </div>
                            <?php else: ?>
                                <p class="muted no-activities-msg">
                                    <?= __('No activities yet in this goal.') ?>
                                </p>
                            <?php endif; ?>


                            <?php if ($hasActivities): ?>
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
                            <?php endif; ?>


                        </article>
                    <?php endforeach; ?>

                <?php endif; ?>
            </div>
        </section>



            <!-- News & Events (Guardian-style feature + minis) -->
            <!-- LEFT COLUMN: News & Events (Guardian style, heading outside card) -->
            <!-- LEFT COLUMN: News & Events -->
            <aside class="news-section">

                <!-- Heading outside card (same style as Support Team) -->
                <div class="section-head">
                    <div class="section-title-wrap">
                        <h2 class="section-title"><?= __('News & Events') ?></h2>
                        <p class="section-sub">
                            <?= __('Latest updates and events.') ?>
                        </p>
                    </div>
                </div>

                <!-- Card: Guardian-style header + slider -->
                <section class="gdb-news card pdb-news">
                    <div class="news-header">
                        <?= $this->Html->link(
                            __('View all'),
                            ['controller' => 'NewsEvents', 'action' => 'index'],
                            ['class' => 'btn btn-sm outline']
                        ) ?>
                    </div>

                    <?php if (empty($newsEvents) || !$newsEvents->count()): ?>
                        <p class="muted" style="margin-top:6px;"><?= __('No news yet.') ?></p>
                    <?php else: ?>

                        <?php
                        $newsItems = is_array($newsEvents) ? $newsEvents : iterator_to_array($newsEvents);
                        $slides    = array_chunk($newsItems, 3); // 1 big + up to 2 small
                        ?>

                        <div class="news-strip-wrapper">
                            <div class="news-strip">
                                <?php foreach ($slides as $slide): ?>
                                    <?php
                                    /** @var \App\Model\Entity\NewsEvent[] $slide */
                                    $feature = array_shift($slide);

                                    $hrefF = $this->Url->build([
                                        'controller' => 'NewsEvents',
                                        'action'     => 'view',
                                        $feature->slug,
                                    ]);
                                    $srcF = $feature->image_path
                                        ? ltrim((string)$feature->image_path, '/')
                                        : 'placeholder.png';
                                    $altF = $feature->image_alt ?: $feature->title;
                                    $typeLabelF = ($feature->kind === 'event') ? __('Event') : __('News');
                                    $dateObjF   = $feature->event_date ?? $feature->created ?? null;
                                    $dateStrF   = $dateObjF ? $dateObjF->i18nFormat('d MMM y') : '';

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
                                    <div class="news-slide">
                                        <!-- BIG FEATURE -->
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

                                        <!-- TWO SMALL CARDS ON THE RIGHT -->
                                        <?php if (!empty($slide)): ?>
                                            <div class="news-side">
                                                <?php foreach ($slide as $n): ?>
                                                    <?php
                                                    $href = $this->Url->build([
                                                        'controller' => 'NewsEvents',
                                                        'action'     => 'view',
                                                        $n->slug,
                                                    ]);
                                                    $src = $n->image_path
                                                        ? ltrim((string)$n->image_path, '/')
                                                        : 'placeholder-news.png';
                                                    $alt       = $n->image_alt ?: $n->title;
                                                    $typeLabel = ($n->kind === 'event') ? __('Event') : __('News');
                                                    $dateObj   = $n->event_date ?? $n->created ?? null;
                                                    $dateStr   = $dateObj ? $dateObj->i18nFormat('d MMM y') : '';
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
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </section> <!-- close .gdb-news -->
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
                                <?php
                                $viewUrl = $this->Url->build([
                                    'controller' => 'Activities',
                                    'action'     => 'view',
                                    (int)($a->id ?? 0),
                                ]);
                                ?>
                                <a href="<?= $viewUrl ?>" class="up-card-link">
                                    <article class="up-card">
                                        <div class="up-top">
                                            <div class="up-heading" style="flex:1 1 auto">
                                                <h3 class="up-title"><?= h($title) ?></h3>

                                                <?php if (!empty($a->description)): ?>
                                                    <?php
                                                    $plain = trim(strip_tags((string)$a->description));
                                                    $short = \Cake\Utility\Text::truncate(
                                                        $plain,
                                                        140,
                                                        [
                                                            'ellipsis' => '…',
                                                            'exact'    => false,
                                                        ]
                                                    );
                                                    ?>
                                                    <p class="up-desc"><?= h($short) ?></p>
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
                                                <?php if ($goalTitle !== '' || !empty($a->location)): ?>
                                                    <div class="up-meta-line">
                                                        <?php if ($goalTitle !== ''): ?>
                                                            <span><?= __('Goal: {0}', h($goalTitle)) ?></span>
                                                        <?php endif; ?>

                                                        <?php if (!empty($a->location)): ?>
                                                            <span><?= __('Location: {0}', h((string)$a->location)) ?></span>
                                                        <?php endif; ?>
                                                    </div>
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
                                </a>


                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </section>

    </div>
    <div id="pdbTimelineTip" class="timeline-tip" hidden>
        <div class="timeline-tip__title"></div>
        <div class="timeline-tip__status-row">
            <span class="timeline-tip__dot"></span>
            <span class="timeline-tip__status"></span>
        </div>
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
        document.addEventListener('DOMContentLoaded', function () {
        const tip = document.getElementById('pdbTimelineTip');
        if (!tip) return;

        const titleEl  = tip.querySelector('.timeline-tip__title');
        const statusEl = tip.querySelector('.timeline-tip__status');

        function positionTip(evt) {
        if (tip.hidden) return;
        const offsetX = 10;
        const offsetY = 16;
        const x = evt.clientX + offsetX;
        const y = evt.clientY + offsetY;
        tip.style.left = x + 'px';
        tip.style.top  = y + 'px';
    }

        function showTip(node, evt) {
        const title  = node.getAttribute('data-title')  || '';
        const status = (node.getAttribute('data-status') || '').toLowerCase();

        const isDone = status === 'done' || status === 'completed';

        if (!title && !status) return;

        titleEl.textContent  = title;
        statusEl.textContent = isDone ? 'Completed' : 'Not completed';

        tip.classList.remove('timeline-tip--completed', 'timeline-tip--pending');
        tip.classList.add(isDone ? 'timeline-tip--completed' : 'timeline-tip--pending');

        tip.hidden = false;
        positionTip(evt);
    }

        function hideTip() {
        tip.hidden = true;
    }

        document.querySelectorAll('.timeline-svg .node').forEach(function (node) {
        node.addEventListener('mouseenter', function (e) { showTip(node, e); });
        node.addEventListener('mousemove', positionTip);
        node.addEventListener('mouseleave', hideTip);

        // keyboard focus support
        node.addEventListener('focus', function () {
        const rect = node.getBoundingClientRect();
        const fakeEvt = {
        clientX: rect.left + rect.width / 2,
        clientY: rect.top
    };
        showTip(node, fakeEvt);
    });
        node.addEventListener('blur', hideTip);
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
        /* Main 2-column layout */
    .pdb-grid{
        display:grid;
        grid-template-columns: 340px minmax(0, 1fr);
        gap:12px;
        align-items:flex-start;
    }

    /* Left column stack: profile, support, news */
    .profile-card,
    .support-section,
    .news-section{
        grid-column:1;
    }

    /* Right column stack: goals, upcoming */
    .goals-section,
    .upcoming-section{
        grid-column:2;
    }

    .news-section,
    .upcoming-section{
        margin-top:10px;
    }

    /* Support team scroll behaviour stays the same */
    .support-card .sw-viewport{
        overflow:auto;
    }

    /* Mobile: stack everything */
    @media (max-width:900px){
        .pdb-grid{
            grid-template-columns:1fr;
        }

        .profile-card,
        .support-section,
        .goals-section,
        .news-section,
        .upcoming-section{
            grid-column:1;
            margin-top:10px;
        }
    }
        .up-card-link{
            display:block;
            text-decoration:none;
            color:inherit;
        }

        .up-card-link .up-card{
            transition: box-shadow .18s ease, transform .18s ease;
        }

        .up-card-link:hover .up-card{
            box-shadow:0 10px 22px rgba(15,23,42,.12);
            transform:translateY(-2px);
        }
        .up-meta-line{
            margin-top: 4px;
            font-size: 1rem;
            color: #6b7280;      /* same grey vibe */
            display: flex;
            flex-wrap: wrap;
            align-items: center;
        }

        /* add the dot between items, like act-meta-inline */
        .up-meta-line span + span::before{
            content: "•";
            margin: 0 6px;
        }
        html, body {
            height: auto;
            overflow-y: auto !important;
        }

        .pdb-shell {
            min-height: 100vh;
            overflow-y: auto;
        }

</style>

