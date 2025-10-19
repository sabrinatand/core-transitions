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

    <section class="card gdb-news" style="margin-top:18px;">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;"><?= __('News & Events') ?></h3>
            <?= $this->Html->link(
                __('View All'),
                ['controller' => 'NewsEvents', 'action' => 'index'],
                ['class' => 'btn btn-sm outline']
            ) ?>
        </div>

        <?php if (empty($newsEvents) || !$newsEvents->count()): ?>
            <p class="muted" style="margin-top:6px;"><?= __('No news yet.') ?></p>
        <?php else: ?>
            <ul class="g-news-list">
                <?php foreach ($newsEvents as $n):
                    $href  = $this->Url->build(['controller'=>'NewsEvents','action'=>'view',$n->slug]);
                    $src   = $n->image_path ? ltrim((string)$n->image_path, '/') : 'placeholder-news.png';
                    $alt   = $n->image_alt ?: $n->title;
                    ?>
                    <li class="g-news-item">
                        <a href="<?= $href ?>" class="g-news-thumb">
                            <?= $this->Html->image($src, ['alt' => $alt, 'loading' => 'lazy']) ?>
                        </a>
                        <div class="g-news-info">
                            <a href="<?= $href ?>" class="g-news-title"><?= h($n->title) ?></a>
                            <div class="g-news-meta">
                                <?= $n->created?->i18nFormat('d MMM y') ?>
                                <?php if ($n->kind === 'event'): ?>
                                    <span class="pill" style="margin-left:6px;"><?= __('Event') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- Recent Updates -->
    <?php
    if (!isset($getProp) || !is_callable($getProp)) {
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
    }
    if (!isset($safeFormatDate) || !is_callable($safeFormatDate)) {
        $safeFormatDate = function($v, string $fmtPHP = 'M d, Y H:i'): string {
            if (is_object($v) && method_exists($v, 'i18nFormat')) {
                try { return $v->i18nFormat('MMM d, y HH:mm'); } catch (\Throwable $e) {}
            }
            if (is_object($v) && method_exists($v, 'format')) {
                try { return $v->format($fmtPHP); } catch (\Throwable $e) {}
            }
            if (is_string($v) && $v !== '') {
                $ts = @strtotime($v);
                if ($ts !== false) return date($fmtPHP, $ts);
            }
            return '';
        };
    }
    $label = $label ?? function($status): string {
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
    ?>

    <section class="card gdb-updates" style="margin-top:0">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;"><?= __('Recent Updates') ?></h3>
            <?= $this->Html->link(
                __('Show All Updates'),
                ['controller' => 'Pages', 'action' => 'recentUpdates'],
                ['class' => 'btn btn-sm outline']
            ) ?>
        </div>

        <?php if (empty($previewUpdates)): ?>
            <p class="muted" style="margin-top:6px;"><?= __('No recent updates available.') ?></p>
        <?php else: ?>
            <ul class="updates-list" style="list-style:none;padding:0;margin:12px 0;display:grid;gap:10px;">
                <?php foreach ($previewUpdates as $a): ?>
                    <?php
                    $title   = (string)$getProp($a, 'title', __('(Untitled Activity)'));
                    $status  = (string)$getProp($a, 'status', '');
                    $statusLabel = $label($status);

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
                    <li class="update-card" style="border:1px solid #eef2f7;border-radius:12px;padding:10px;">
                        <div class="update-head" style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                            <div class="update-title" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <strong><?= h($title) ?></strong>
                                <?php if ($goalTitle !== ''): ?>
                                    <span class="muted">• <?= h($goalTitle) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="pill" style="background:#f1f5f9;border-radius:999px;padding:2px 8px;font-size:.85rem;">
                                <?= h($statusLabel) ?>
                            </span>
                        </div>

                        <div class="update-sub muted" style="margin-top:.25rem;font-size:.9rem;">
                            <span><?= h($whenStr ?: '—') ?></span>
                            <?php if ($pname !== ''): ?> • <span><?= h($pname) ?></span><?php endif; ?>
                        </div>

                        <?php if ($desc !== ''): ?>
                            <p class="update-desc" style="margin:.5rem 0 0;"><?= h($desc) ?></p>
                        <?php endif; ?>

                        <?php if ($notesHtml !== ''): ?>
                            <div class="update-notes" style="margin-top:.5rem;background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:8px;">
                                <div class="update-notes__title" style="font-weight:600;margin-bottom:4px">
                                    <?= __('Shift Notes') ?><?php if ($puTitle !== ''): ?> — <?= h($puTitle) ?><?php endif; ?>
                                </div>
                                <div class="update-notes__body"><?= $notesHtml ?></div>
                            </div>
                        <?php endif; ?>

                        <div class="update-actions" style="margin-top:.5rem">
                            <a class="btn btn-sm outline"
                               href="<?= $this->Url->build(['controller'=>'Activities','action'=>'view',(int)$getProp($a,'id',0)]) ?>">
                                <?= __('View Activity') ?>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- Linked participants + active goals -->
    <section class="card gdb-linked"  style="margin-top:0">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;"><?= __('Your Linked Participants') ?></h3>
        </div>

        <?php
        $hasParticipants = (is_array($participants) && count($participants) > 0)
            || (is_object($participants) && method_exists($participants, 'count') && $participants->count() > 0);
        ?>
        <?php if (!$hasParticipants): ?>
            <p class="muted"><?= __('No linked participants were found for your account.') ?></p>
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
                <article style="border-top:1px solid #eee; padding-top:12px; margin-top:12px;">
                    <header style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <h4 style="margin:0;"><?= h($pname !== '' ? $pname : ('#'.$pid)) ?></h4>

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

                        <!-- View All Goals → Goals only -->
                        <a href="#"
                           class="btn btn-sm brown"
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
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;margin-top:10px;">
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
                                <div class="mini-goal card" style="padding:12px;">
                                    <div style="display:flex;justify-content:space-between;gap:8px;">
                                        <strong><?= h($gt) ?></strong>
                                        <span class="muted"><?= h($label($gs)) ?></span>
                                    </div>

                                    <?php if ($desc !== ''): ?>
                                        <p class="muted" style="margin:6px 0 8px;"><?= h($desc) ?></p>
                                    <?php endif; ?>

                                    <div class="progress">
                                        <div class="bar"><span style="width: <?= max(0,min(100,$pp)) ?>%"></span></div>
                                        <div class="percent"><?= max(0,min(100,$pp)) ?>%</div>
                                    </div>

                                    <div class="progress-meta" style="display:flex;gap:12px;font-size:12px;color:#666;margin-top:6px;">
                                        <?php if ($tMil > 0): ?>
                                            <span><?= __('Milestones: {0}/{1}', $cMil, $tMil) ?></span>
                                        <?php elseif ($tAct > 0): ?>
                                            <span><?= __('Activities: {0}/{1}', $cAct, $tAct) ?></span>
                                        <?php endif; ?>
                                        <?php if ($tdateStr !== ''): ?>
                                            <span><?= __('Target: {0}', $tdateStr) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div style="margin-top:8px;">
                                        <?= $this->Html->link(
                                            __('Open goal'),
                                            ['controller' => 'NdisGoals', 'action' => 'view', (int)($g->id ?? 0)],
                                            ['class' => 'btn btn-sm outline']
                                        ) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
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
                title="<?= h(__('Close')) ?>"><?= $this->Html->image('close.png', ['alt' => '']) ?></button>
        </header>
        <div id="pvModalBody" class="modal-body is-pv"></div>
    </div>
</div>

<style>
    .gdb-title{margin:0}
    .gdb-greeting h2{margin:.25rem 0 0}
    .muted{color:#6b7280}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:12px}

    /* Compact buttons */
    .btn{
        display:inline-block;
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:6px 10px;
        text-decoration:none;
        line-height:1.1;
        height:auto;
        min-height:0;
    }
    .btn-sm{
        padding:4px 8px;
        font-size:.9rem;
        line-height:1.1;
        height:auto;
        min-height:0;
    }
    .outline{background:#fff;color:#111;border:1px solid #e5e7eb}
    .brown{background:#8B5E3C;border-color:#8B5E3C;color:#fff}
    .brown:hover{filter:brightness(0.96)}

    .section-title{font-weight:700}
    .pill{background:#f1f5f9;border-radius:999px;padding:2px 8px;font-size:.85rem}
    .updates-list .update-card{border:1px solid #eef2f7;border-radius:12px;padding:10px}
    .update-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
    .update-title{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
    .update-sub{margin-top:.25rem;font-size:.9rem}
    .update-desc{margin:.5rem 0 0}
    .update-notes{margin-top:.5rem;background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:8px}
    .update-actions{margin-top:.5rem}
    .progress{display:flex;align-items:center;gap:8px;margin-top:2px}
    .progress .bar{position:relative;flex:1;height:8px;background:#f1f5f9;border-radius:999px;overflow:hidden}
    .progress .bar > span{position:absolute;left:0;top:0;bottom:0;background:#10b981;border-radius:999px}
    .progress .percent{font-size:.9rem;color:#374151}

    /*news and events*/
    /* Make the page body (inside the shell) a 2-column grid */
    .gdb-shell > .container{
        display:grid;
        grid-template-columns: 320px 1fr;  /* left sidebar | right content */
        gap:16px;
        align-items:start;
        margin-top:18px;
    }

    /* Assume the three big cards are direct children of .container in this order:
       1) News card  2) Recent Updates  3) Linked Participants
       Place #1 in the left column; #2 and #3 stack in the right column. */
    .gdb-shell > .container > .card:nth-of-type(1){ grid-column: 1; }
    .gdb-shell > .container > .card:nth-of-type(2){ grid-column: 2; }
    .gdb-shell > .container > .card:nth-of-type(3){ grid-column: 2; }

    /* Mobile: stack everything */
    @media (max-width: 980px){
        .gdb-shell > .container{ grid-template-columns: 1fr; }
        .gdb-shell > .container > .card:nth-of-type(1),
        .gdb-shell > .container > .card:nth-of-type(2),
        .gdb-shell > .container > .card:nth-of-type(3){
            grid-column: 1;
        }
    }

    /* Optional niceties for the news list (if you use it) */
    .g-news-list{list-style:none;margin:12px 0 0;padding:0;display:grid;gap:10px}
    .g-news-item{display:grid;grid-template-columns:84px 1fr;gap:10px;align-items:center}
    .g-news-thumb img{width:84px;height:64px;object-fit:cover;border-radius:8px;display:block}
    .g-news-title{font-weight:700;text-decoration:none;color:inherit}
    .g-news-title:hover{text-decoration:underline}
    .g-news-meta{color:#6b7280;font-size:.9rem}


</style>

<style>
/*    news and events*/
    /* 2-col layout: left = News, right = Updates + Linked Participants stacked */
    .gdb-shell{
        display: grid;
        grid-template-columns: 320px 1fr;
        column-gap: 16px;
        row-gap: 0;                /* no vertical gap between rows */
        align-items: start;
    }

    /* ensure header spans both columns (if used) */
    .gdb-shell > .gdb-header{ grid-column: 1 / -1; }

    /* place the three cards */
    .gdb-shell > .gdb-news{    grid-column: 1; }
    .gdb-shell > .gdb-updates{ grid-column: 2; }
    .gdb-shell > .gdb-linked{  grid-column: 2; }

    .gdb-shell > .gdb-updates,
    .gdb-shell > .gdb-linked{
        margin: 0 !important;                /* frameworks often add margin to .card */
    }

    /* some CSS libs add .card + .card { margin-top: … } — override it here */
    .gdb-shell .card + .card{ margin-top: 0 !important; }

    /* also remove heading block margins that can push the card edges */
    .gdb-shell h3,
    .gdb-shell .section-title{ margin-top: 0 !important; margin-bottom: 8px; }

    /* mobile: stack everything */
    @media (max-width: 980px){
        .gdb-shell{
            grid-template-columns: 1fr;
        }
        .gdb-shell > *{ grid-column: 1 !important; }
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
