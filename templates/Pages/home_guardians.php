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
    <header class="gdb-header">
        <?php $this->start('page_heading'); ?>
        <h1 class="topbar__title">Guardian Dashboard<span class="muted" style="font-size:1.1rem;" data-accounts-counter>
        <?php $this->end(); ?>
        <div class="gdb-greeting">
            <h2>Hi, <?= h($greetName) ?>!</h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>
    </header>

    <!-- News & Events -->

<!--    <section class="card gdb-news" style="margin-top:18px;">-->
<!--        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center;">-->
<!--            <h3 style="margin:0;">--><?php //= __('News & Events') ?><!--</h3>-->
<!--            --><?php //= $this->Html->link(
//                __('View All'),
//                ['controller' => 'NewsEvents', 'action' => 'index'],
//                ['class' => 'btn btn-sm outline']
//            ) ?>
<!--        </div>-->
<!---->
<!--        --><?php //if (empty($newsEvents) || !$newsEvents->count()): ?>
<!--            <p class="muted" style="margin-top:6px;">--><?php //= __('No news yet.') ?><!--</p>-->
<!--        --><?php //else: ?>
<!--            <ul class="g-news-list">-->
<!--                --><?php //foreach ($newsEvents as $n):
//                    $href  = $this->Url->build(['controller'=>'NewsEvents','action'=>'view',$n->slug]);
//                    $src   = $n->image_path ? ltrim((string)$n->image_path, '/') : 'placeholder-news.png';
//                    $alt   = $n->image_alt ?: $n->title;
//                    ?>
<!--                    <li class="g-news-item">-->
<!--                        <a href="--><?php //= $href ?><!--" class="g-news-thumb">-->
<!--                            --><?php //= $this->Html->image($src, ['alt' => $alt, 'loading' => 'lazy']) ?>
<!--                        </a>-->
<!--                        <div class="g-news-info">-->
<!--                            <a href="--><?php //= $href ?><!--" class="g-news-title">--><?php //= h($n->title) ?><!--</a>-->
<!--                            <div class="g-news-meta">-->
<!--                                --><?php //= $n->created?->i18nFormat('d MMM y') ?>
<!--                                --><?php //if ($n->kind === 'event'): ?>
<!--                                    <span class="pill" style="margin-left:6px;">--><?php //= __('Event') ?><!--</span>-->
<!--                                --><?php //endif; ?>
<!--                            </div>-->
<!--                        </div>-->
<!--                    </li>-->
<!--                --><?php //endforeach; ?>
<!--            </ul>-->
<!--        --><?php //endif; ?>
<!--    </section>-->

    <!-- Recent Updates -->
    <!-- Recent Updates -->
    <section class="gdb-updates">
        <div class="section-heading">
            <h2 class="section-h2"><?= __('Recent Updates') ?></h2>
            <a class="link-underline"
               href="<?= $this->Url->build(['controller' => 'Pages', 'action' => 'recentUpdates']) ?>">
                <?= __('Show All Updates') ?>
            </a>
        </div>

        <div class="card card--flush">
            <?php if (empty($previewUpdates)): ?>
                <div class="empty-state">
                    <p class="muted"><?= __('No recent updates available.') ?></p>
                </div>
            <?php else: ?>
                <ul class="updates-list">
                    <?php foreach ($previewUpdates as $a): ?>
                        <?php
                        $title   = (string)$getProp($a, 'title', __('(Untitled Activity)'));
                        $status  = (string)$getProp($a, 'status', '');
                        $rawStatus = (string)$getProp($a, 'status', '');
                        $slug = strtolower(trim($rawStatus));

// map common variants → canonical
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
                        $pu       = $getProp($a, 'progress_update', null);
                        $puTitle  = $pu ? (string)$getProp($pu, 'title', '') : '';
                        $parts    = [];
                        if ($pu) {
                            $sp  = (string)$getProp($pu, 'support_provided', '');
                            $ow  = (string)$getProp($pu, 'overall_wellbeing', '');
                            $ptg = (string)$getProp($pu, 'progress_toward_goals', '');
                            $cc  = (string)$getProp($pu, 'concerns', '');
                            $at  = (string)$getProp($pu, 'action_taken', '');
                            $ns  = (string)$getProp($pu, 'next_steps', '');
                            if ($sp  !== '') $parts[] = 'Support Provided: '      . $sp;
                            if ($ow  !== '') $parts[] = 'Overall Wellbeing: '     . $ow;
                            if ($ptg !== '') $parts[] = 'Progress Toward Goals: ' . $ptg;
                            if ($cc  !== '') $parts[] = 'Concerns: '              . $cc;
                            if ($at  !== '') $parts[] = 'Action Taken: '          . $at;
                            if ($ns  !== '') $parts[] = 'Next Steps: '            . $ns;
                        }
                        $notesHtml = $parts ? nl2br(h(implode("\n", $parts))) : '';
                        $finish = $getProp($a, 'finish_time', null);
                        $start  = $getProp($a, 'start_time', null);
                        $adate  = (string)$getProp($a, 'activity_date', '');
                        $whenStr = $finish ? $safeFormatDate($finish, 'M d, Y H:i')
                            : ($start ? $safeFormatDate($start, 'M d, Y H:i')
                                : ($adate ? $safeFormatDate($adate.' 00:00:00', 'M d, Y') : ''));
                        ?>
                        <li class="update-card">
                            <header class="update-head">
                                <div class="update-title">
                                    <strong class="update-activity"><?= h($title) ?></strong>
                                    <?php if ($goalTitle !== ''): ?>
                                        <span class="dot">•</span>
                                        <span class="update-goal"><?= h($goalTitle) ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="<?= h($statusClass) ?>"><?= h($statusLabel) ?></span>

                            </header>

                            <div class="update-meta">
                                <span><?= h($whenStr ?: '—') ?></span>
                                <?php if ($pname !== ''): ?><span class="dot">•</span><span><?= h($pname) ?></span><?php endif; ?>
                            </div>

                            <?php if ($desc !== ''): ?>
                                <p class="update-desc"><?= h($desc) ?></p>
                            <?php endif; ?>

                            <?php if ($notesHtml !== ''): ?>
                                <div class="update-notes">
                                    <div class="update-notes__title">
                                        <?= __('Shift Notes') ?><?php if ($puTitle !== ''): ?> — <?= h($puTitle) ?><?php endif; ?>
                                    </div>
                                    <div class="update-notes__body"><?= $notesHtml ?></div>
                                </div>
                            <?php endif; ?>

                            <div class="update-actions">
                                <a class="btn btn-sm outline"
                                   href="<?= $this->Url->build(['controller'=>'Activities','action'=>'view',(int)$getProp($a,'id',0)]) ?>">
                                    <?= __('View Activity') ?>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>


    <!-- Linked participants + active goals -->
    <section class="gdb-linked">
        <div class="section-heading">
            <h2 class="section-h2"><?= __('Your Linked Participants') ?></h2>
        </div>

        <div class="card card--flush">
            <?php
            $hasParticipants = (is_array($participants) && count($participants) > 0)
                || (is_object($participants) && method_exists($participants, 'count') && $participants->count() > 0);
            ?>
            <?php if (!$hasParticipants): ?>
                <div class="empty-state">
                    <p class="muted"><?= __('No linked participants were found for your account.') ?></p>
                </div>
            <?php else: ?>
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
                    <article class="linked-person">
                        <header class="linked-person__head">
                            <div class="linked-person__title">
                                <h4><?= h($pname !== '' ? $pname : ('#'.$pid)) ?></h4>

                                <!-- Open profile → Overview only -->
                                <a href="#"
                                   class="btn btn-sm outline"
                                   data-pv-open
                                   data-pv-id="<?= $pid ?>"
                                   data-pv-tab="overview"
                                   data-pv-only="overview">
                                    <?= __('Open profile') ?>
                                </a>
                            </div>

                            <!-- View All Goals → Goals only (underline link style) -->
                            <a href="#"
                               class="link-underline"
                               data-pv-open
                               data-pv-id="<?= $pid ?>"
                               data-pv-tab="goals"
                               data-pv-only="goals">
                                <?= __('View All Goals') ?>
                            </a>
                        </header>

                        <?php if (empty($activeGoals)): ?>
                            <p class="muted" style="margin-top:6px;"><?= __('No active goals available for this participant.') ?></p>
                        <?php else: ?>
                            <div class="linked-goals-grid">
                                <?php foreach ($activeGoals as $g): ?>
                                    <?php
                                    if (isset($g->progress_pct)) {
                                        $pp = (int)max(0, min(100, (int)$g->progress_pct));
                                    } else {
                                        $tm = (int)($g->total_milestones ?? 0);
                                        $cm = (int)($g->completed_milestones ?? 0);
                                        $ta = (int)($g->total_activities ?? 0);
                                        $ca = (int)($g->completed_activities ?? 0);
                                        if ($tm > 0)       $pp = (int)round($cm * 100 / $tm);
                                        elseif ($ta > 0)   $pp = (int)round($ca * 100 / $ta);
                                        else               $pp = ((string)$g->status === 'completed') ? 100 : 0;
                                    }
                                    $tMil = (int)($g->total_milestones ?? 0);
                                    $cMil = (int)($g->completed_milestones ?? 0);
                                    $tAct = (int)($g->total_activities ?? 0);
                                    $cAct = (int)($g->completed_activities ?? 0);
                                    $gt   = (string)($g->title ?? '(Untitled)');
                                    $gs   = (string)($g->status ?? '');
                                    $desc = (string)($g->description ?? '');
                                    $tdate = $g->target_date ?? null;
                                    $tdateStr = $safeFormatDate($tdate);
                                    ?>
                                    <div class="goal-card card">
                                        <header class="goal-card__head">
                                            <h5 class="goal-card__title"><?= h($gt) ?></h5>
                                            <span class="pill pill--<?= h(preg_replace('/[^a-z0-9]+/i','_', strtolower($gs ?: 'default'))) ?>">
      <?= h($label($gs)) ?>
    </span>
                                        </header>

                                        <?php if ($desc !== ''): ?>
                                            <p class="goal-card__desc"><?= h($desc) ?></p>
                                        <?php endif; ?>

                                        <div class="goal-card__progress" aria-label="<?= __('Progress') ?>">
                                            <div class="goal-card__bar" role="progressbar"
                                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= max(0,min(100,$pp)) ?>">
                                                <span style="width: <?= max(0,min(100,$pp)) ?>%"></span>
                                            </div>
                                            <div class="goal-card__pct"><?= max(0,min(100,$pp)) ?>%</div>
                                        </div>

                                        <ul class="goal-card__meta">
                                            <?php if ($tMil > 0): ?>
                                                <li><?= __('Milestones: {0}/{1}', $cMil, $tMil) ?></li>
                                            <?php elseif ($tAct > 0): ?>
                                                <li><?= __('Activities: {0}/{1}', $cAct, $tAct) ?></li>
                                            <?php endif; ?>
                                            <?php if ($tdateStr !== ''): ?>
                                                <li><?= __('Target: {0}', $tdateStr) ?></li>
                                            <?php endif; ?>
                                        </ul>

                                        <div class="goal-card__actions">
                                            <?= $this->Html->link(
                                                __('Open goal'),
                                                ['controller' => 'NdisGoals', 'action' => 'view', (int)($g->id ?? 0)],
                                                ['class' => 'link-underline']
                                            ) ?>
                                        </div>
                                    </div>

                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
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

<style>
    /* ====== Base / utilities ====== */
    .gdb-title{margin:0}
    .gdb-greeting h2{margin:.25rem 0 0}
    .muted{color:#6b7280}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:12px}

    /* Buttons (compact) */
    .btn{display:inline-block;border:1px solid #e5e7eb;border-radius:10px;padding:6px 10px;
        text-decoration:none;line-height:1.1;height:auto;min-height:0}
    .btn-sm{padding:4px 8px;font-size:.9rem;line-height:1.1;height:auto;min-height:0}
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
        background:#22c55e; /* readable green */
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


    /* Actions */
    .goal-card__actions{ margin-top:10px; }

    /* Reuse your colored “pill” status chips (already defined) */

    /* Section heading sits OUTSIDE the card to clarify hierarchy */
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
    /* Card wrapper without heavy inner padding so items feel connected to heading */
    .card--flush{ padding:8px; }

    /* Update list layout */
    .updates-list{ list-style:none; padding:0; margin:0; display:grid; gap:12px; }
    .update-card{
        border:1px solid #eef2f7; border-radius:12px; padding:14px;
        background:#fff;
    }
    .update-head{ display:flex; justify-content:space-between; align-items:flex-start; gap:10px; }
    .update-title{ display:flex; gap:6px; align-items:center; flex-wrap:wrap; }
    .update-activity{ font-size:1.05rem; }
    .update-goal{ color:#64748b; }
    .dot{ color:#cad2e1; }
    /* Linked participants spacing to match card content look */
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


    /* Meta row directly under title */
    .update-meta{ margin-top:.25rem; font-size:.9rem; color:#6b7280; display:flex; gap:6px; align-items:center; }

    /* Body text hierarchy */
    .update-desc{ margin:.6rem 0 0; font-size:1rem; color:#111827; }

    /* Notes block */
    .update-notes{
        margin-top:.6rem; background:#f8fafc; border:1px solid #eef2f7;
        border-radius:8px; padding:10px;
    }
    .update-notes__title{ font-weight:600; margin-bottom:4px; }
    .update-notes__body{ color:#111827; }

    /* Empty state */
    .empty-state{ padding:16px; text-align:left; }

    /* Keep “Show All Updates” from cramping on small widths */
    @media (max-width:640px){
        .section-heading{ flex-direction:column; align-items:flex-start; gap:8px; }
    }

    /* Updates list */
    .updates-list .update-card{border:1px solid #eef2f7;border-radius:12px;padding:10px}
    .update-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
    .update-title{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
    .update-sub{margin-top:.25rem;font-size:.9rem}
    .update-desc{margin:.5rem 0 0}
    .update-notes{margin-top:.5rem;background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:8px}
    .update-actions{margin-top:.5rem}

    /* Progress bar */
    .progress{display:flex;align-items:center;gap:8px;margin-top:2px}
    .progress .bar{position:relative;flex:1;height:8px;background:#f1f5f9;border-radius:999px;overflow:hidden}
    .progress .bar>span{position:absolute;left:0;top:0;bottom:0;background:#10b981;border-radius:999px}
    .progress .percent{font-size:.9rem;color:#374151}

    /* ====== Layout: full-width by default; 2-col only when .has-news ====== */
    .gdb-shell{
        display:grid;
        grid-template-columns: 1fr;          /* full width when no news */
        gap:16px;
        align-items:start;
    }
    .gdb-shell > .gdb-header{ grid-column: 1 / -1; }

    /* Toggle this class via JS only if a .gdb-news card exists */
    .gdb-shell.has-news{ grid-template-columns: 320px 1fr; }
    .gdb-shell.has-news > .gdb-news{    grid-column: 1; }
    .gdb-shell.has-news > .gdb-updates{ grid-column: 2; }
    .gdb-shell.has-news > .gdb-linked{  grid-column: 2; }

    /* Remove vertical gaps some frameworks add between stacked cards */
    .gdb-shell .card + .card{ margin-top:0 !important; }
    .gdb-shell > .gdb-updates,
    .gdb-shell > .gdb-linked{ margin:0 !important; }

    /* Mobile: always single column */
    @media (max-width:980px){
        .gdb-shell,
        .gdb-shell.has-news{ grid-template-columns:1fr; }
        .gdb-shell > *{ grid-column:1 !important; }
    }

    /* ====== Optional niceties for News list (if you unhide it later) ====== */
    .g-news-list{list-style:none;margin:12px 0 0;padding:0;display:grid;gap:10px}
    .g-news-item{display:grid;grid-template-columns:84px 1fr;gap:10px;align-items:center}
    .g-news-thumb img{width:84px;height:64px;object-fit:cover;border-radius:8px;display:block}
    .g-news-title{font-weight:700;text-decoration:none;color:inherit}
    .g-news-title:hover{text-decoration:underline}
    .g-news-meta{color:#6b7280;font-size:.9rem}

    /* Reset any theme pill background/text */
    .pill{
        background: transparent !important;
        color: inherit !important;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: .85rem;
        font-weight: 600;
        line-height: 1;
        border: 1px solid transparent;
        box-shadow: 0 0 0 1px rgba(0,0,0,.03) inset;
    }

    /* Make sure our variants always win (higher specificity + !important) */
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

</style>


<script>
    (() => {
        /* ---------- Modal helpers ---------- */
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

        /* ---------- Tab helpers inside injected PV ---------- */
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

            // Nudge any JS-driven tabs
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

        /* ---------- Persist/restore PV state ---------- */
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

        /* ---------- PV open/close + fetch ---------- */
        let pvFetchCtl = null;
        function openPVById(pid, tab, only, {remember=true, pushState=true} = {}){
            const body  = document.getElementById('pvModalBody');
            const shell = document.getElementById('pvModal');
            if (!body || !shell || !pid) return;

            // Remember state so back/refresh re-opens
            if (remember){
                setPVState({ id: String(pid), tab: (tab||'').toLowerCase(), only: (only||'').toLowerCase() }, pushState);
            }

            try { pvFetchCtl?.abort(); } catch {}
            body.innerHTML = '<div style="padding:16px;">Loading…</div>';
            msOpen(shell);

            // Build URL for Participants::view($id) modal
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
                    if (!r.ok) throw new Error('HTTP ' + r.status + ' ' + r.statusText + ' — ' + html.slice(0,400));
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

        // Expose for debugging if needed
        window.__openPVById = openPVById;

        /* ---------- Event bindings ---------- */
        // Click to open
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-pv-open]');
            if (!btn) return;
            e.preventDefault();
            const id   = btn.getAttribute('data-pv-id');
            const tab  = (btn.getAttribute('data-pv-tab')  || '').toLowerCase();
            const only = (btn.getAttribute('data-pv-only') || '').toLowerCase();
            openPVById(id, tab, only, {remember:true, pushState:true});
        });

        // Close buttons / overlay / Esc
        document.addEventListener('click', (e) => {
            const closer = e.target.closest('[data-close-modal="pvModal"]');
            if (closer) closePV();
            const overlay = document.getElementById('pvModal');
            if (e.target === overlay && overlay?.classList.contains('modal-overlay')) closePV();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closePV();
        });

        // Restore PV on load (URL first, then session)
        window.addEventListener('DOMContentLoaded', () => {
            const fromUrl = readPVFromUrl();
            const fromStore = readPVFromSession();
            const pv = fromUrl || fromStore;
            if (pv && pv.id){
                // If URL had no pv but session did, don't push new history; just open.
                openPVById(pv.id, pv.tab, pv.only, {remember:true, pushState:!!fromUrl});
            }
        });

        // Handle back/forward within dashboard: open/close according to URL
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
