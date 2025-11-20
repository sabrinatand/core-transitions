<?php
/**
 * Guardian Dashboard — compact buttons, single-tab PV modal
 * (Top grid removed; restores PV modal on back)
 *
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface|\App\Model\Entity\Account[]|array|null $participants
 * @var array|null $participantOptions
 * @var \App\Model\Entity\Account|null $selectedParticipant
 * @var int|string|null $selectedParticipantId
 * @var \App\Model\Entity\NdisGoal|null $primaryGoal
 * @var array{pct:int,done:int,total:int,basis?:string}|array|null $goalProgress
 * @var iterable|null $photoAlbum
 * @var string|null $q
 * @var iterable|null $recentUpdates
 */

$this->assign('title', 'Guardian Dashboard');

$identity = $this->request->getAttribute('identity');
$greetName = (string)($identity?->get('first_name') ?? 'Guardian');

$goalProgress = is_array($goalProgress ?? null) ? $goalProgress : ['pct'=>0,'done'=>0,'total'=>0,'basis'=>null];
$pct   = (int)($goalProgress['pct']   ?? 0);
$done  = (int)($goalProgress['done']  ?? 0);
$total = (int)($goalProgress['total'] ?? 0);
$basis = (string)($goalProgress['basis'] ?? '');

$participants       = $participants ?? [];
$participantOptions = $participantOptions ?? [];
$selectedParticipantId = $selectedParticipantId ?? null;
$q = (string)($q ?? '');

// remember current dashboard URL as origin/back target
$dashboardOrigin = $this->getRequest()->getRequestTarget();

$label = function($status): string {
    $s = (string)$status;
    return match ($s) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed', 'done' => __('Completed'),
        'scheduled'   => __('Scheduled'),
        'cancelled'   => __('Cancelled'),
        default       => ucfirst($s),
    };
};

$activeStatuses = ['planned','in_progress','on_hold'];

$safeFormatDate = function($v, string $fmtPHP = 'M d, Y'): string {
    if (is_object($v) && method_exists($v, 'i18nFormat')) {
        try { return $v->i18nFormat('MMM d, y'); } catch (\Throwable $e) {}
    }
    if (is_object($v) && method_exists($v, 'format')) {
        try { return $v->format('M d, Y'); } catch (\Throwable $e) {}
    }
    if (is_string($v) && $v !== '') {
        $ts = @strtotime($v);
        if ($ts !== false) return date($fmtPHP, $ts);
    }
    return '';
};

$previewUpdates = [];
if (!empty($recentUpdates) && (is_array($recentUpdates) || $recentUpdates instanceof \Traversable)) {
    $i = 0;
    foreach ($recentUpdates as $u) {
        $previewUpdates[] = $u;
        if (++$i >= 5) break;
    }
}

$getProp = function($obj, string $path, $fallback = null) {
    $parts = explode('.', $path);
    $cur = $obj;
    foreach ($parts as $p) {
        if (is_array($cur) && array_key_exists($p, $cur)) { $cur = $cur[$p]; continue; }
        if (is_object($cur) && isset($cur->$p)) { $cur = $cur->$p; continue; }
        return $fallback;
    }
    return $cur;
};

?>

<section class="gdb-shell container">
    <div class="page-heading">
        <h1 class="page-heading__title">Guardian Dashboard</h1>
    </div>

    <header class="gdb-header">
        <div class="gdb-greeting">
            <h2>Hi, <?= h($greetName) ?>!</h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>
    </header>

    <div class="gdb-main has-news">

    <!-- News & Events -->
        <!-- News & Events -->
        <!-- News & Events -->
        <section class="gdb-news">
            <!-- section heading (same style as other sections) -->
            <div class="section-heading">
                <h2 class="section-h2"><?= __('News & Events') ?></h2>
            </div>

            <!-- card with internal header + View all button -->
            <div class="card" style="margin-top:6px;">
                <div class="news-header">
                    <!-- visually-hidden label so layout is just the button -->
                    <h3 class="sr-only"><?= __('News & Events') ?></h3>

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
                                $altF      = $feature->image_alt ?: $feature->title;
                                $typeLabelF = ($feature->kind === 'event') ? __('Event') : __('News');
                                $dateObjF  = $feature->event_date ?? $feature->created ?? null;
                                $dateStrF  = $dateObjF ? $dateObjF->i18nFormat('d MMM y') : '';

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
                                    <!-- BIG FEATURE LEFT -->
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

                                    <!-- TWO SMALL STACKED ON THE RIGHT -->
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
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>






        <!-- Recent Updates -->
    <section class="gdb-updates">
        <div class="section-heading">
            <h2 class="section-h2"><?= __('Recent Updates') ?></h2>

        </div>

        <div class="card card--flush gdb-updates-card">
            <?php if (empty($previewUpdates)): ?>
                <div class="empty-state">
                    <p class="muted"><?= __('No recent updates available.') ?></p>
                </div>
            <?php else: ?>
            <div class="updates-scroll">
                <ul class="updates-list">
                    <?php foreach ($previewUpdates as $a): ?>
                        <?php
                        $title   = (string)$getProp($a, 'title', __('(Untitled Activity)'));
                        $status  = (string)$getProp($a, 'status', '');
                        $rawStatus = (string)$getProp($a, 'status', '');
                        $slug = strtolower(trim($rawStatus));

                        $map = [
                            'done'        => 'completed',
                            'complete'    => 'completed',
                            'in progress' => 'in_progress',
                            'in-progress' => 'in_progress',
                        ];

                        $slug = $map[$slug] ?? preg_replace('/[^a-z0-9]+/i', '_', $slug);
                        $slug = trim($slug, '_') ?: 'default';

                        $statusClass = 'pill pill--' . $slug;
                        $statusLabel = $label($rawStatus);

                        $pfirst  = (string)$getProp($a, 'participant.first_name', '');
                        $plast   = (string)$getProp($a, 'participant.last_name', '');
                        $pname   = trim("$pfirst $plast");

                        $goalTitle = (string)$getProp($a, 'ndis_goal.title', '');
                        $desc   = (string)$getProp($a, 'description', '');

                        $finish = $getProp($a, 'finish_time', null);
                        $start  = $getProp($a, 'start_time', null);
                        $adate  = (string)$getProp($a, 'activity_date', '');
                        $whenStr = $finish ? $safeFormatDate($finish, 'M d, Y H:i')
                            : ($start ? $safeFormatDate($start, 'M d, Y H:i')
                                : ($adate ? $safeFormatDate($adate.' 00:00:00', 'M d, Y') : ''));

                        // Progress updates: support single or multiple
                        $puRaw   = $getProp($a, 'progress_update', null);
                        $puItems = [];
                        if ($puRaw instanceof \Traversable || is_array($puRaw)) {
                            foreach ($puRaw as $item) {
                                if ($item) { $puItems[] = $item; }
                            }
                        } elseif ($puRaw) {
                            $puItems[] = $puRaw;
                        }
                        ?>
                        <li class="update-card">
                            <!-- TOP ROW: participant + date + status -->
                            <header class="update-head">
                                <div class="update-person">
                                    <div class="update-participant">
                                        <?= h($pname !== '' ? $pname : __('Unknown participant')) ?>
                                    </div>
                                    <?php if ($whenStr): ?>
                                        <div class="update-date"><?= h($whenStr) ?></div>
                                    <?php endif; ?>
                                </div>
                                <span class="<?= h($statusClass) ?>"><?= h($statusLabel) ?></span>
                            </header>

                            <!-- Activity & goal subtitle -->
                            <div class="update-sub">
                                <strong class="update-activity"><?= h($title) ?></strong>
                                <?php if ($goalTitle !== ''): ?>
                                    <span class="dot">•</span>
                                    <span class="update-goal"><?= h($goalTitle) ?></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($desc !== ''): ?>
                                <p class="update-desc"><?= h($desc) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($puItems)): ?>
                                <div class="update-notes">
                                    <div class="update-notes__title">
                                        <?= __('Shift Notes') ?>
                                    </div>

                                    <!-- scrollable shift-notes box -->
                                    <div class="update-notes__list">
                                        <?php foreach ($puItems as $pu): ?>
                                            <?php
                                            $puTitle  = (string)$getProp($pu, 'title', '');
                                            $sp  = (string)$getProp($pu, 'support_provided', '');
                                            $ow  = (string)$getProp($pu, 'overall_wellbeing', '');
                                            $ptg = (string)$getProp($pu, 'progress_toward_goals', '');
                                            $cc  = (string)$getProp($pu, 'concerns', '');
                                            $at  = (string)$getProp($pu, 'action_taken', '');
                                            $ns  = (string)$getProp($pu, 'next_steps', '');

                                            $sections = [
                                                __('Support Provided')      => $sp,
                                                __('Overall Wellbeing')     => $ow,
                                                __('Progress Toward Goals') => $ptg,
                                                __('Concerns')              => $cc,
                                                __('Action Taken')          => $at,
                                                __('Next Steps')            => $ns,
                                            ];
                                            ?>
                                            <div class="shift-note-group">
                                                <?php if ($puTitle !== ''): ?>
                                                    <div class="shift-note-group__title"><?= h($puTitle) ?></div>
                                                <?php endif; ?>

                                                <?php foreach ($sections as $labelText => $val): ?>
                                                    <?php if (trim($val) === '') continue; ?>
                                                    <div class="shift-note">
                                                        <div class="shift-note__label"><?= h($labelText) ?></div>
                                                        <div class="shift-note__body"><?= nl2br(h($val)) ?></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="update-actions">
                                <a class="btn btn-sm outline"
                                   href="<?= $this->Url->build([
                                       'controller' => 'Activities',
                                       'action'     => 'view',
                                       (int)$getProp($a,'id',0),
                                       '?'          => ['origin' => $dashboardOrigin],
                                   ]) ?>">
                                    <?= __('View Activity') ?>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </section>


    <!-- Linked participants + active goals -->
        <section class="gdb-linked">
            <div class="section-heading">
                <h2 class="section-h2"><?= __('Your Linked Participants') ?></h2>
            </div>

            <div class="card card--flush gdb-linked-card">
                <?php
                $hasParticipants = (is_array($participants) && count($participants) > 0)
                    || (is_object($participants) && method_exists($participants, 'count') && $participants->count() > 0);
                ?>
                <?php if (!$hasParticipants): ?>
                    <div class="empty-state">
                        <p class="muted"><?= __('No linked participants were found for your account.') ?></p>
                    </div>
                <?php else: ?>
                    <!-- 🔽 scrollable area -->
                    <div class="gdb-linked-scroll">
                        <?php foreach ($participants as $p): ?>
                    <?php
                    $pfn = (string)($p->first_name ?? '');
                    $pln = (string)($p->last_name ?? '');
                    $pname = trim("$pfn $pln");
                    $pGoals = (array)($p->ndis_goals ?? []);

                    $activeGoals = [];
                    foreach ($pGoals as $g) {
                        $gs = (string)($g->status ?? '');
                        if (in_array($gs, $activeStatuses, true)) $activeGoals[] = $g;
                    }
                    $pid = (int)($p->id ?? 0);
                    ?>
                            <?php
                            $pfn   = (string)($p->first_name ?? '');
                            $pln   = (string)($p->last_name ?? '');
                            $pname = trim("$pfn $pln");
                            $pGoals = (array)($p->ndis_goals ?? []);

                            // Build displayable goals:
                            // - include active statuses (planned / in_progress / on_hold)
                            // - ALSO include completed/done/complete IF a “show on dashboard” flag is set on the goal
                            $displayGoals = [];
                            foreach ($pGoals as $g) {
                                $gs = strtolower((string)($g->status ?? ''));
                                $showFlag = (int)($g->show_on_participant_dashboard
                                    ?? $g->show_on_dashboard
                                    ?? $g->show_on_guardian_dashboard
                                    ?? 0);

                                if (in_array($gs, $activeStatuses, true)) {
                                    $displayGoals[] = $g;
                                    continue;
                                }
                                if (($gs === 'completed' || $gs === 'done' || $gs === 'complete') && $showFlag) {
                                    $displayGoals[] = $g;
                                }
                            }
                            $pid = (int)($p->id ?? 0);
                        // Optional meta line: gender + age if you have them on the entity
                        $gender   = (string)($p->gender ?? '');
                        $ageYears = $p->age_years ?? null; // e.g. computed in query; otherwise this will just be null
                        $metaBits = [];
                        if ($gender !== '')   { $metaBits[] = ucfirst($gender); }
                        if ($ageYears)        { $metaBits[] = $ageYears . ' ' . __('years old'); }
                        $metaLine = implode(' • ', $metaBits);

                        // Avatar initial
                        $avatarBase = $pfn !== '' ? $pfn : ($pname !== '' ? $pname : (string)$pid);
                        $initial    = mb_strtoupper(mb_substr($avatarBase, 0, 1, 'UTF-8'), 'UTF-8');
                        ?>
                        <article class="linked-person linked-person--card">
                            <div class="lp-avatar">
                                <span><?= h($initial) ?></span>
                            </div>

                            <div class="lp-main">
                                <div class="lp-header-row">
                                    <div class="lp-name-meta">
                                        <h4 class="lp-name">
                                            <?= h($pname !== '' ? $pname : ('#'.$pid)) ?>
                                        </h4>
                                        <?php if ($metaLine !== ''): ?>
                                            <div class="lp-meta"><?= h($metaLine) ?></div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="lp-actions-top">
                                        <a href="#"
                                           class="btn btn-sm outline"
                                           data-pv-open
                                           data-pv-id="<?= $pid ?>"
                                           data-pv-tab="overview"
                                           data-pv-only="overview">
                                            <?= __('Open profile') ?>
                                        </a>
                                    </div>
                                </div>

                                <?php if (empty($displayGoals)): ?>
                                    <p class="muted" style="margin-top:8px;">
                                        <?= __('No goals to display for this participant.') ?>
                                    </p>
                                <?php else: ?>
                                    <?php foreach ($displayGoals as $idx => $g): ?>
                                        <?php
                                        // --- PROGRESS (robust) ---
                                        // Prefer controller-supplied counters when present; fall back to activities list.
                                        $ta = (int)($g->total_activities ?? 0);
                                        $ca = (int)($g->completed_activities ?? 0);

                                        if ($ta > 0) {
                                            $totalActivities     = $ta;
                                            $completedActivities = max(0, min($ca, $ta));
                                        } else {
                                            $activities = $g->activities;
                                            if ($activities instanceof \Traversable) {
                                                $activities = iterator_to_array($activities);
                                            } elseif (!is_array($activities)) {
                                                $activities = (array)$activities;
                                            }
                                            $totalActivities     = count($activities);
                                            $completedActivities = 0;
                                            $doneStatuses = ['done','completed','complete'];
                                            foreach ($activities as $a) {
                                                $st = strtolower(trim((string)($a->status ?? '')));
                                                if (in_array($st, $doneStatuses, true)) {
                                                    $completedActivities++;
                                                }
                                            }
                                        }

                                        // Use precomputed progress_pct if provided; otherwise derive from counts.
                                        $pp = (int)($g->progress_pct ?? (
                                        $totalActivities > 0 ? round($completedActivities * 100 / $totalActivities) : 0
                                        ));

                                        // If goal itself is marked completed, force 100%.
                                        if (in_array(strtolower((string)($g->status ?? '')),
                                            ['completed','complete','done'], true)) {
                                            $pp = 100;
                                        }
                                        $pp = max(0, min(100, $pp)); // clamp

                                        $gt      = (string)($g->title ?? '(Untitled)');
                                        $gs      = (string)($g->status ?? '');
                                        $desc    = (string)($g->description ?? '');
                                        $tdate   = $g->target_date ?? null;
                                        $tdateStr = $safeFormatDate($tdate);
                                        ?>
                                        <div class="lp-goal-block">
                                            <div class="lp-goal-title">
                                                <?= __('GOAL {0} – {1}', $idx + 1, $gt) ?>
                                            </div>

                                            <?php if ($desc !== ''): ?>
                                                <div class="lp-goal-desc"><?= h($desc) ?></div>
                                            <?php endif; ?>

                                            <div class="lp-progress-label">
                                                <?= __('Progress {0}%', max(0, min(100, $pp))) ?>
                                            </div>
                                            <div class="lp-progress-bar"
                                                 role="progressbar"
                                                 aria-valuemin="0"
                                                 aria-valuemax="100"
                                                 aria-valuenow="<?= max(0, min(100, $pp)) ?>">
                                                <div class="lp-progress-fill" style="width: <?= max(0, min(100, $pp)) ?>%;"></div>
                                            </div>

                                            <div class="lp-goal-meta-row">
                                                <?php if ($totalActivities > 0): ?>
                                                    <span><?= __('Activities: {0}/{1}', $completedActivities, $totalActivities) ?></span>
                                                <?php endif; ?>
                                                <?php if ($tdateStr !== ''): ?>
                                                    <span>• <?= __('Target: {0}', $tdateStr) ?></span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="lp-goal-link-row">
                                                <?= $this->Html->link(
                                                    __('Open goal'),
                                                    [
                                                        'controller' => 'NdisGoals',
                                                        'action'     => 'view',
                                                        (int)($g->id ?? 0),
                                                        '?'          => ['back' => $dashboardOrigin],
                                                    ],
                                                    ['class' => 'link-underline lp-goal-link']
                                                ) ?>
                                                <a href="#"
                                                   class="link-underline lp-goal-link-secondary"
                                                   data-pv-open
                                                   data-pv-id="<?= $pid ?>"
                                                   data-pv-tab="goals"
                                                   data-pv-only="goals">
                                                    <?= __('View all goals') ?>
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                <?php endif; ?>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>



    <!-- PV MODAL -->
    <div id="pvModal" class="modal-overlay" data-onclose="closePVModalViaHistory" style="display:none;">
        <div class="modal-content modal-xl">
            <header class="modal-header center-title">
                <h2 class="modal-title"><?= __('Participant Detail') ?></h2>
                <button
                    type="button"
                    class="modal-close ico-btn"
                    data-close-modal="pvModal"
                    aria-label="<?= h(__('Close')) ?>"
                    title="<?= h(__('Close')) ?>"><?= $this->Html->image('icons/close.png', ['alt' => '']) ?></button>
            </header>
            <div id="pvModalBody" class="modal-body is-pv"></div>
        </div>
    </div>
</section>



<script>
    (() => {
        function msOpen(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.show === 'function') { MS.show(el); return; }
            if (typeof MS.open === 'function') { MS.open(el); return; }
            el.style.display = 'flex';
        }
        function msClose(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.close === 'function') { MS.close(el); return; }
            if (typeof MS.hide  === 'function') { MS.hide(el);  return; }
            el.style.display = 'none';
        }

        function activatePVTab(root, tab){
            if (!root || !tab) return;
            const t = tab.toLowerCase();
            const tabs   = root.querySelectorAll('.pvm-tab');
            const panels = root.querySelectorAll('.pvm-panel');

            tabs.forEach(btn => {
                const isTarget = (btn.getAttribute('data-tab') || '').toLowerCase() === t;
                btn.classList.toggle('is-active', isTarget);
                btn.setAttribute('aria-selected', isTarget ? 'true' : 'false');
            });
            panels.forEach(panel => {
                const shouldShow = (panel.id || '').toLowerCase() === ('pv-' + t);
                if (shouldShow) { panel.removeAttribute('hidden'); panel.style.display = ''; }
                else { panel.setAttribute('hidden', ''); panel.style.display = 'none'; }
            });

            root.querySelector('[data-tab="'+t+'"]')?.click?.();
            root.querySelector('[data-pv-tab="'+t+'"]')?.click?.();
        }
        function restrictPVTo(root, only){
            if (!root || !only) return;
            const keep = only.toLowerCase();
            root.querySelectorAll('.pvm-tab').forEach(btn => {
                const t = (btn.getAttribute('data-tab') || '').toLowerCase();
                if (t !== keep) btn.remove();
                else { btn.classList.add('is-active'); btn.setAttribute('aria-selected','true'); }
            });
            root.querySelectorAll('.pvm-panel').forEach(panel => {
                const isKeep = (panel.id || '').toLowerCase() === ('pv-' + keep);
                if (!isKeep) panel.remove();
                else { panel.hidden = false; panel.style.display = ''; }
            });
        }

        const PV_STORE_KEY = 'gd_pv_state';

        function writePVToSession(pv){ try { sessionStorage.setItem(PV_STORE_KEY, JSON.stringify(pv || {})); } catch{} }
        function readPVFromSession(){
            try { const v = JSON.parse(sessionStorage.getItem(PV_STORE_KEY) || '{}'); return v && v.id ? v : null; } catch { return null; }
        }
        function clearPVSession(){ try { sessionStorage.removeItem(PV_STORE_KEY); } catch{} }

        function urlWithPV(url, pv){
            const u = new URL(url, location.origin);
            if (pv && pv.id){
                u.searchParams.set('pv', String(pv.id));
                if (pv.tab)  u.searchParams.set('tab', pv.tab);
                if (pv.only) u.searchParams.set('only', pv.only);
            }
            return u.pathname + u.search + u.hash;
        }
        function removePVFromUrl(url){
            const u = new URL(url, location.origin);
            u.searchParams.delete('pv'); u.searchParams.delete('tab'); u.searchParams.delete('only');
            return u.pathname + u.search + u.hash;
        }
        function readPVFromUrl(){
            const u = new URL(location.href);
            const id = u.searchParams.get('pv');
            if (!id) return null;
            return {
                id,
                tab: (u.searchParams.get('tab') || '').toLowerCase() || 'overview',
                only: (u.searchParams.get('only') || '').toLowerCase() || ''
            };
        }

        function setPVState(pv, push=true){
            writePVToSession(pv);
            const href = urlWithPV(location.href, pv);
            const state = Object.assign({}, history.state || {}, { pv });
            if (push) history.pushState(state, '', href);
            else history.replaceState(state, '', href);
        }
        function clearPVState(){
            clearPVSession();
            const href = removePVFromUrl(location.href);
            const state = Object.assign({}, history.state || {});
            delete state.pv;
            history.pushState(state, '', href);
        }

        let pvFetchCtl = null;
        function openPVById(pid, tab, only, {remember=true, pushState=true} = {}){
            const body  = document.getElementById('pvModalBody');
            const shell = document.getElementById('pvModal');
            if (!body || !shell || !pid) return;

            if (remember){
                setPVState({ id: String(pid), tab: (tab||'').toLowerCase(), only: (only||'').toLowerCase() }, pushState);
            }

            try { pvFetchCtl?.abort(); } catch {}
            body.innerHTML = '<div style="padding:16px;">Loading…</div>';
            msOpen(shell);

            let url = '<?= $this->Url->build(['controller' => 'Participants', 'action' => 'view', '__ID__']) ?>'
                .replace('__ID__', String(pid)) + '?modal=1';
            if (tab) url += '&tab=' + encodeURIComponent(tab);

            pvFetchCtl = new AbortController();
            const ctl = pvFetchCtl;

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                signal: ctl.signal,
                credentials: 'same-origin'
            })
                .then(async (r) => {
                    const html = await r.text().catch(()=>'');

                    if (!r.ok) {
                        const detail = html ? (' — ' + html.slice(0, 400)) : '';
                        throw new Error('HTTP ' + r.status + ' ' + r.statusText + detail);
                    }
                    return html;
                })
                .then((html) => {
                    if (ctl !== pvFetchCtl) return;
                    if (!html || !/<\w+/i.test(html)) throw new Error('Empty PV response.');
                    body.innerHTML = html;
                    if (only) restrictPVTo(body, only);
                    if (tab)  activatePVTab(body, tab);
                })
                .catch((err) => {
                    if (ctl !== pvFetchCtl) return;
                    console.error('[PV] load failed:', err);
                    body.innerHTML = '<div style="padding:16px;color:#b91c1c;"><?= h(__('Couldn’t load participant.')) ?></div>';
                });
        }

        function closePV(){
            msClose(document.getElementById('pvModal'));
            clearPVState();
        }

        window.__openPVById = openPVById;

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-pv-open]');
            if (!btn) return;
            e.preventDefault();
            const id   = btn.getAttribute('data-pv-id');
            const tab  = (btn.getAttribute('data-pv-tab')  || '').toLowerCase();
            const only = (btn.getAttribute('data-pv-only') || '').toLowerCase();
            openPVById(id, tab, only, {remember:true, pushState:true});
        });

        document.addEventListener('click', (e) => {
            const closer = e.target.closest('[data-close-modal="pvModal"]');
            if (closer) closePV();
            const overlay = document.getElementById('pvModal');
            if (e.target === overlay && overlay?.classList.contains('modal-overlay')) closePV();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closePV();
        });

        window.addEventListener('DOMContentLoaded', () => {
            const fromUrl = readPVFromUrl();
            const fromStore = readPVFromSession();
            const pv = fromUrl || fromStore;
            if (pv && pv.id){
                openPVById(pv.id, pv.tab, pv.only, {remember:true, pushState:!!fromUrl});
            }
        });

        window.addEventListener('popstate', () => {
            const pv = readPVFromUrl();
            if (pv && pv.id){
                openPVById(pv.id, pv.tab, pv.only, {remember:false, pushState:false});
                writePVToSession(pv);
            } else {
                msClose(document.getElementById('pvModal'));
                clearPVSession();
            }
        });
    })();
</script>

<style>

    :root {
        --gdb-panel-height: 360px;
    }

    .gdb-linked-card {
        max-height: var(--gdb-panel-height);
        display: flex;
        flex-direction: column;
    }

    .gdb-linked-card .gdb-linked-scroll {
        margin-top: 4px;
        overflow-y: auto;
        padding-right: 4px;
    }



    .gdb-shell{
        display:flex;
        flex-direction:column;
        gap:16px;
        align-items:stretch;
    }
    .gdb-main.has-news{
        display:grid;
        grid-template-columns: 500px minmax(0, 1fr);
        gap:18px;
        align-items:flex-start;
    }

    .gdb-main.has-news > .gdb-news{    grid-column:1; }
    .gdb-main.has-news > .gdb-linked{
        grid-column: 2;
        order: 1;
    }
    .gdb-main.has-news > .gdb-updates{
        grid-column: 1 / -1;   /* span from left to right – both columns */
        order: 2;              /* come after the top row */
    }
    @media (max-width:980px){
        .gdb-main.has-news{
            grid-template-columns:1fr;
        }
        .gdb-main.has-news > *{
            grid-column:1 !important;
            order: initial;
        }
    }

    .gdb-updates .update-participant {
        font-size: 1.6rem;
        font-weight: 700;
    }
    .gdb-updates .update-date {
        font-size: 0.95rem;
    }
    .gdb-updates .update-activity {
        font-size: 1.05rem;
        font-weight: 600;
    }
    .gdb-updates .update-goal {
        font-size: 0.95rem;
    }

    .gdb-updates .update-desc {
        font-size: 1.15rem;
        line-height: 1.5;
    }
    .gdb-updates .update-notes__title {
        font-size: 1.1rem;
        font-weight: 600;
    }

    .gdb-updates .shift-note__label {
        font-size: 1rem;
    }

    .gdb-updates .shift-note__body {
        font-size: 1.25rem;
        line-height: 1.45;
    }

    /* "View Activity" button text */
    .gdb-updates .update-actions .btn {
        font-size: 0.95rem;
    }
    .gdb-title{margin:0}
    .gdb-greeting h2{margin:.25rem 0 0}
    .muted{color:#6b7280}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:12px}


    /* Buttons (compact) */
    .btn{
        display:inline-block;
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:6px 10px;
        text-decoration:none;
        line-height:1.1;
        height:auto;
        min-height:0
    }
    .btn-sm{
        padding:4px 8px;
        font-size:.9rem;
        line-height:1.1;
        height:auto;
        min-height:0
    }
    .outline{background:#fff;color:#111;border:1px solid #e5e7eb}
    .brown{background:#8B5E3C;border-color:#8B5E3C;color:#fff}
    .brown:hover{filter:brightness(0.96)}

    .section-title{font-weight:700}

    /* Goal card */
    .goal-card{ padding:14px; }
    .goal-card__head{
        display:flex; align-items:center; justify-content:space-between; gap:10px;
    }
    .goal-card__title{ margin:0; font-size:1.05rem; }
    .goal-card__desc{ margin:6px 0 8px; color:#6b7280; }

    /* Progress, stronger + easy to scan */
    .goal-card__progress{
        display:flex; align-items:center; gap:12px; margin-top:2px;
    }
    .goal-card__bar{
        position:relative; flex:1; height:12px; border-radius:999px;
        background:#eef2f7; overflow:hidden; box-shadow:inset 0 0 0 1px rgba(0,0,0,.04);
    }
    .goal-card__bar>span{
        position:absolute; inset:0 auto 0 0; height:100%;
        background:#22c55e;
        border-radius:999px;
    }
    .goal-card__pct{
        min-width:3ch; text-align:right; font-weight:700; color:#111827;
    }

    /* Meta facts row */
    .goal-card__meta{
        display:flex; flex-wrap:wrap; gap:10px 16px;
        list-style:none; padding:0; margin:8px 0 0;
        color:#6b7280; font-size:.9rem;
    }

    .goal-card__actions{ margin-top:10px; }

    .section-heading{
        display:flex; justify-content:space-between; align-items:flex-end;
        margin-top:6px; margin-bottom:8px;
    }
    .section-h2{
        margin:0;
        font-size:1.7rem;
        line-height:1.25;
        font-weight:700;
        color: #603e0a;
    }
    .link-underline{
        font-size:1.3rem;
        font-weight:600;
        color:#8B5E3C;
        text-decoration:underline;
        text-underline-offset:2px;
    }
    .link-underline:hover{
        text-decoration-thickness:2px;
        filter:brightness(0.95);
    }
    .link-underline:focus-visible{
        outline:2px solid #8B5E3C;
        outline-offset:2px;
    }
    .card--flush{ padding:8px; }
    /* Card itself: fixed height, everything inside can scroll */
    .gdb-updates-card {
        max-height: 360px;          /* tweak this value if you want taller/shorter */
        display: flex;
        flex-direction: column;
    }

    /* Scroll area inside the card (only the list scrolls, heading stays fixed) */
    .gdb-updates-card .updates-scroll {
        margin-top: 4px;
        overflow-y: auto;
        padding-right: 4px;         /* small gutter so scrollbar doesn't hug text */
    }

    /* Make the updates list a single column, top-to-bottom */
    .updates-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;     /* 1 column only */
        gap: 12px;
    }

    /* Recent updates – new top row layout */
    .update-card{
        border:1px solid #eef2f7;
        border-radius:12px;
        padding:14px;
        background:#fff;
    }

    .update-head{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:10px;
    }

    .update-person{
        display:flex;
        flex-direction:column;
        gap:2px;
    }

    .update-participant{
        font-weight:700;
        font-size:1rem;
        color:#111827;
    }

    .update-date{
        font-size:.85rem;
        color:#6b7280;
    }

    .update-sub{
        margin-top:.35rem;
        font-size:.95rem;
        display:flex;
        flex-wrap:wrap;
        gap:4px;
        align-items:center;
    }

    .update-activity{
        font-size:.95rem;
    }

    .update-goal{
        color:#64748b;
    }

    .update-desc{
        margin:.55rem 0 0;
        font-size:.95rem;
        color:#111827;
    }

    /* Shift notes container: single box with internal scroll */
    .update-notes{
        margin-top:.6rem;
        background:#f8fafc;
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:10px;
    }

    .update-notes__title{
        font-weight:600;
        font-size:.9rem;
        color:#111827;
    }

    .update-notes__list{
        margin-top:6px;
        max-height:160px;      /* scroll inside this box */
        overflow-y:auto;
        display:flex;
        flex-direction:column;
        gap:8px;
    }

    /* one progress-update (if multiple they stack) */
    .shift-note-group{
        padding:4px 0;
        border-top:1px dashed #e5e7eb;
    }
    .shift-note-group:first-child{
        border-top:none;
        padding-top:0;
    }
    .shift-note-group__title{
        font-size:.88rem;
        font-weight:600;
        color:#4b5563;
        margin-bottom:4px;
    }

    /* each field inside the group */
    .shift-note{
        background:#fff;
        border-radius:8px;
        border:1px solid #e5e7eb;
        padding:7px 9px;
    }

    .shift-note__label{
        font-size:.8rem;
        font-weight:600;
        color:#4b5563;
        margin-bottom:2px;
    }

    .shift-note__body{
        font-size:.9rem;
        color:#111827;
        word-break:break-word;
    }

    .update-actions{
        margin-top:.6rem;
    }

    .dot{ color:#cad2e1; }

    .linked-person{
        border-top:1px solid #eee;
        padding-top:12px;
        margin-top:12px;
    }
    .linked-person__head{
        display:flex; justify-content:space-between; align-items:center; gap:12px;
    }
    .linked-person__title{
        display:flex; align-items:center; gap:8px;
    }
    .linked-goals-grid{
        display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr));
        gap:12px; margin-top:10px;
    }

    .update-meta{
        margin-top:.25rem;
        font-size:.9rem;
        color:#6b7280;
        display:flex;
        gap:6px;
        align-items:center;
    }

    .update-desc{
        margin:.6rem 0 0;
        font-size:1rem;
        color:#111827;
    }

    .update-notes{
        margin-top:.6rem; background:#f8fafc; border:1px solid #eef2f7;
        border-radius:8px; padding:10px;
    }
    .update-notes__title{ font-weight:600; margin-bottom:4px; }
    .update-notes__body{ color:#111827; }

    .empty-state{ padding:16px; text-align:left; }

    @media (max-width:640px){
        .section-heading{ flex-direction:column; align-items:flex-start; gap:8px; }
    }

    .progress{
        display:flex;
        align-items:center;
        gap:8px;
        margin-top:2px
    }
    .progress .bar{
        position:relative;
        flex:1;
        height:8px;
        background:#f1f5f9;
        border-radius:999px;
        overflow:hidden
    }
    .progress .bar>span{
        position:absolute;
        left:0;
        top:0;
        bottom:0;
        background:#10b981;
        border-radius:999px
    }
    .sr-only{
        position:absolute;
        width:1px;
        height:1px;
        padding:0;
        margin:-1px;
        overflow:hidden;
        clip:rect(0,0,0,0);
        white-space:nowrap;
        border:0;
    }
    .progress .percent{font-size:.9rem;color:#374151}

    .gdb-shell{
        display:grid;
        grid-template-columns: 1fr;
        gap:16px;
        align-items:start;
        padding-bottom: 56px;
    }
    .gdb-shell > .gdb-header{ grid-column: 1 / -1; }

    .gdb-shell.has-news{ grid-template-columns: 320px 1fr; }
    .gdb-shell.has-news > .gdb-news{    grid-column: 1; }
    .gdb-shell.has-news > .gdb-updates{ grid-column: 2; }
    .gdb-shell.has-news > .gdb-linked{  grid-column: 2; }

    .gdb-shell .card + .card{ margin-top:0 !important; }
    .gdb-shell > .gdb-updates,
    .gdb-shell > .gdb-linked{ margin:0 !important; }

    @media (max-width:980px){
        .gdb-shell,
        .gdb-shell.has-news{ grid-template-columns:1fr; }
        .gdb-shell > *{ grid-column:1 !important; }
    }

    .news-slide{
        flex:0 0 540px; /* width of each “page” in the strip */
        display:grid;
        grid-template-columns:minmax(0, 1.7fr) minmax(0, 1.1fr);
        gap:14px;
        align-items:stretch;
    }
    @media (max-width:900px){
        .news-slide{
            flex:0 0 100%;
            grid-template-columns:1fr;
        }
    }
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

    /* Linked participant card layout (Mia-style) */
    .gdb-linked .card--flush{
        background: transparent;
        border: none;
        padding: 0;
    }

    .linked-person--card{
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 16px 18px;
        margin-bottom: 14px;
        border-radius: 18px;
        border: 1px solid #e5e7eb;
        background: #fff;
        box-shadow: 0 10px 24px rgba(15,23,42,.04);
    }

    .lp-avatar{
        width: 54px;
        height: 54px;
        border-radius: 999px;
        background: #f5e3c4;          /* warm beige like your mock */
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.2rem;
        color: #4a3b25;
        flex-shrink: 0;
        overflow: hidden;
    }

    .lp-main{
        flex: 1;
        min-width: 0;
    }

    .lp-header-row{
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 6px;
    }

    .lp-name-meta{
        min-width: 0;
    }

    .lp-name{
        margin: 0;
        font-size: 1.1rem;
        font-weight: 700;
        color: #111827;
    }

    .lp-meta{
        margin-top: 2px;
        font-size: .9rem;
        color: #6b7280;
    }

    .lp-actions-top .btn{
        font-size: .85rem;
    }

    /* Goal block inside the card */
    .lp-goal-block + .lp-goal-block{
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e5e7eb;
    }

    .lp-goal-title{
        margin-top: 6px;
        font-weight: 700;
        font-size: .96rem;
        color: #111827;
    }

    .lp-goal-desc{
        margin-top: 2px;
        font-size: .9rem;
        color: #9ca3af;
    }

    .lp-progress-label{
        margin-top: 10px;
        font-size: .9rem;
        color: #374151;
    }

    /* Long rounded progress bar (outer beige, inner darker bar) */
    .lp-progress-bar{
        margin-top: 4px;
        width: 100%;
        height: 16px;
        border-radius: 999px;
        background: #d6c29a;          /* light beige */
        overflow: hidden;
        box-shadow: inset 0 0 0 1px rgba(0,0,0,.04);
    }

    .lp-progress-fill{
        height: 100%;
        border-radius: 999px;
        background: #7b684c;          /* darker brown/olive */
    }

    .lp-goal-meta-row{
        margin-top: 6px;
        font-size: .85rem;
        color: #6b7280;
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }

    .lp-goal-link-row{
        margin-top: 6px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .lp-goal-link,
    .lp-goal-link-secondary{
        font-size: .85rem;
    }

    /* hover */
    .news-card:hover{
        transform:translateY(-3px);
        box-shadow:0 22px 45px rgba(15,23,42,.18);
    }
    .news-card:hover .news-card__img-wrap img{
        transform:scale(1.05);
    }

    /* smaller widths: narrower cards so still ~3 visible */
    @media (max-width:768px){
        .news-card{
            flex:0 0 240px;
        }
    }
    @media (max-width:520px){
        .news-card{
            flex:0 0 210px;
        }
    }

    .g-news-thumb img{
        width:84px;
        height:64px;
        object-fit:cover;
        border-radius:8px;
        display:block
    }

    .pill{
        background: transparent;
        color: inherit;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: .85rem;
        font-weight: 600;
        line-height: 1;
        border: 1px solid transparent;
        box-shadow: 0 0 0 1px rgba(0,0,0,.03) inset;
    }

    .update-card .pill.pill--planned{
        background:#e0e7ff !important; color:#3730a3 !important; border-color:#c7d2fe !important;
    }
    .update-card .pill.pill--in_progress{
        background:#d1fae5 !important; color:#065f46 !important; border-color:#a7f3d0 !important;
    }
    .update-card .pill.pill--on_hold{
        background:#fef3c7 !important; color:#92400e !important; border-color:#fde68a !important;
    }
    .update-card .pill.pill--completed{
        background:#dcfce7 !important; color:#166534 !important; border-color:#bbf7d0 !important;
    }
    .update-card .pill.pill--scheduled{
        background:#e0f2fe !important; color:#075985 !important; border-color:#bae6fd !important;
    }
    .update-card .pill.pill--cancelled{
        background:#fee2e2 !important; color:#991b1b !important; border-color:#fecaca !important;
    }
    .update-card .pill.pill--default{
        background:#e5e7eb !important; color:#374151 !important; border-color:#d1d5db !important;
    }


    /* === EXTRA UNIQUE RULES FROM SECOND BLOCK (NO DUPLICATES) === */

    /* Wrap container — keeps it small + right aligned */
    .gdb-search-wrap {
        display: flex;
        justify-content: flex-end;
        margin: 12px 0 16px;
    }

    /* Search pill */
    .gdb-search {
        display: flex;
        align-items: center;
        gap: 8px;
        width: clamp(200px, 30vw, 360px);  /* smaller, doesn’t span whole page */
        padding: 6px 12px;
        border: 1px solid #e0e0e0;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 1px 3px rgba(0,0,0,.05);
    }

    /* Icon */
    .gdb-search__icon {
        width: 27px;
        height: 27px;
        object-fit: contain;
        opacity: .7;
    }

    /* Input */
    .gdb-search__input {
        flex: 1;
        border: none;
        outline: none;
        font-size: 15px;
        color: #333;
        background: transparent;
    }
    .gdb-search__input::placeholder {
        color: #999;
    }

    /* Layout grid (separate from .gdb-shell) */
    .gdb-grid {
        display:grid;
        grid-template-columns: 1fr;
        gap: clamp(12px, 2vw, 18px);
    }
    @media (min-width: 980px) {
        .gdb-grid {
            grid-template-columns: 1fr 1fr;
            align-items:start;
        }
    }

    /* Left card content inside card */
    .gdb-person {
        display:flex;
        gap:12px;
        align-items:center;
        margin-bottom:12px;
    }
    .gdb-person__avatar img {
        width:52px;
        height:52px;
        border-radius:50%;
        display:block;
    }
    .gdb-person__name {
        font-weight:700;
        font-size: clamp(1.05rem,.9rem + .5vw,1.25rem);
    }
    .gdb-goal__title {
        margin: 6px 0;
    }
</style>
