<?php
/**
 * Guardian Dashboard (progress aligned with index/view)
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

    <!-- Search -->
    <form class="gdb-search-wrap" method="get">
        <input type="hidden" name="participant_id" value="<?= (int)($selectedParticipantId ?? 0) ?>">
        <div class="gdb-search">
            <?= $this->Html->image('search.png', ['alt' => 'Search', 'class' => 'gdb-search__icon']) ?>
            <input
                type="search"
                name="q"
                value="<?= h($q) ?>"
                placeholder="Search"
                aria-label="Search photos"
                class="gdb-search__input">
        </div>
    </form>

    <div class="gdb-grid">
        <!-- LEFT: Participant + Primary Goal -->
        <section class="card gdb-left">
            <div class="gdb-person">
                <div class="gdb-person__avatar">
                    <?= $this->Html->image('avatars/placeholder.png', ['alt' => 'Avatar']) ?>
                </div>
                <div>
                    <div class="gdb-person__name">
                        <?php
                        $pname = $selectedParticipant
                            ? trim((string)($selectedParticipant->first_name ?? '') . ' ' . (string)($selectedParticipant->last_name ?? ''))
                            : 'Participant';
                        echo h($pname);
                        ?>
                    </div>
                    <div class="gdb-person__meta muted">Age &amp; gender placeholder</div>
                </div>
            </div>

            <div class="gdb-goal">
                <h3 class="gdb-goal__title">
                    <?php
                    $pgTitle = $primaryGoal?->title ?? null;
                    echo $pgTitle ? h('GOAL – ' . $pgTitle) : __('No active goals yet');
                    ?>
                </h3>
                <p class="muted">
                    <?php
                    $pgDesc = $primaryGoal?->description ?? '';
                    echo $pgDesc !== '' ? h($pgDesc) : __('Goal description here.');
                    ?>
                </p>

                <?php
                $basisLabel = $basis === 'milestones'
                    ? __('Milestones')
                    : ($basis === 'activities' ? __('Activities') : __('Status'));
                ?>
                <div class="gdb-progress">
                    <div class="gdb-progress__bar"><span style="width: <?= max(0,min(100,$pct)) ?>%"></span></div>
                    <div class="gdb-progress__meta">
                        <?= __('Progress {0}%', max(0,min(100,$pct))) ?>
                        <?php if ($basis === 'milestones' && $total): ?>
                            • <?= $basisLabel ?>: <?= (int)$done ?>/<?= (int)$total ?>
                        <?php elseif ($basis === 'activities' && $total): ?>
                            • <?= $basisLabel ?>: <?= (int)$done ?>/<?= (int)$total ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?= $this->Html->link(
                    __('View All Goals'),
                    ['controller' => 'NdisGoals', 'action' => 'index', '?' => ['participant_id' => $selectedParticipantId ?: null]],
                    ['class' => 'btn btn-sm gdb-cta']
                ) ?>
            </div>
        </section>

        <!-- RIGHT: Photo Album -->
        <section class="card gdb-right">
            <div class="gdb-right__head">
                <h3 class="section-title"><?= __('Photo Album') ?></h3>

                <form class="gdb-filter" method="get">
                    <label class="sr-only" for="pFilter">Filter by participant</label>
                    <select id="pFilter" name="participant_id" class="gdb-select" onchange="this.form.submit()">
                        <option value=""><?= __('All Participant') ?></option>
                        <?php foreach ((array)$participantOptions as $p): ?>
                            <?php
                            $pid = (int)($p->id ?? 0);
                            $name = trim((string)($p->first_name ?? '') . ' ' . (string)($p->last_name ?? ''));
                            ?>
                            <option value="<?= $pid ?>" <?= ($pid === (int)$selectedParticipantId) ? 'selected' : '' ?>>
                                <?= h($name ?: ('#'.$pid)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($q !== ''): ?>
                        <input type="hidden" name="q" value="<?= h($q) ?>">
                    <?php endif; ?>
                </form>
            </div>

            <div class="gdb-album">
                <?php if (!empty($photoAlbum)): ?>
                    <?php foreach ($photoAlbum as $photo): ?>
                        <?php
                        $caption = (string)$getProp($photo, 'caption', 'Untitled');
                        $uploadedAt = $getProp($photo, 'uploaded_at', null);
                        $uploadedStr = $safeFormatDate($uploadedAt);
                        ?>
                        <article class="gdb-photo">
                            <a class="gdb-photo__thumb" href="#">
                                <?= $this->Html->image('placeholder.jpg', ['alt' => '']) ?>
                            </a>
                            <div class="gdb-photo__meta">
                                <div class="gdb-photo__title"><?= h($caption) ?></div>
                                <div class="gdb-photo__date muted"><?= h($uploadedStr) ?></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="muted" style="padding:8px 0;"><?= __('No photos found.') ?></div>
                <?php endif; ?>
            </div>
        </section>
    </div>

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

    <section class="card" style="margin-top:18px;">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;"><?= __('Recent Updates') ?></h3>
            <?= $this->Html->link(
                __('Open Recent Updates'),
                ['controller' => 'Pages', 'action' => 'recentUpdates'],
                ['class' => 'btn btn-sm']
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

                    // hasOne ProgressUpdate => property: progress_update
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
                            <a class="btn btn-sm"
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
    <section class="card" style="margin-top:18px;">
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
                ?>
                <article style="border-top:1px solid #eee; padding-top:12px; margin-top:12px;">
                    <header style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                        <h4 style="margin:0;"><?= h($pname !== '' ? $pname : ('#'.(int)($p->id ?? 0))) ?></h4>
                        <?= $this->Html->link(
                            __('Open profile'),
                            ['controller' => 'Participants', 'action' => 'view', (int)($p->id ?? 0)],
                            ['class' => 'btn-sm outline']
                        ) ?>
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
                                            ['class' => 'btn-sm']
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

<style>
    .gdb-title{margin:0}
    .gdb-greeting h2{margin:.25rem 0 0}
    .muted{color:#6b7280}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:12px}
    .btn{display:inline-block;border:1px solid #e5e7eb;border-radius:10px;padding:6px 10px;text-decoration:none}
    .btn-sm{padding:4px 8px;font-size:.9rem}
    .outline{background:#fff}
    .gdb-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px}
    .gdb-person{display:flex;gap:10px;align-items:center}
    .gdb-person__avatar img{width:48px;height:48px;border-radius:999px;object-fit:cover}
    .gdb-goal__title{margin:.25rem 0}
    .gdb-progress__bar{position:relative;height:8px;background:#f1f5f9;border-radius:999px;overflow:hidden}
    .gdb-progress__bar > span{position:absolute;left:0;top:0;bottom:0;background:#3b82f6;border-radius:999px}
    .gdb-progress__meta{margin-top:.35rem;font-size:.92rem;color:#374151}
    .gdb-right__head{display:flex;justify-content:space-between;align-items:center}
    .gdb-filter{display:flex;gap:8px;align-items:center}
    .gdb-select{border:1px solid #e5e7eb;border-radius:10px;padding:6px 8px}
    .gdb-album{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin-top:10px}
    .gdb-photo__thumb img{width:100%;height:120px;object-fit:cover;border-radius:10px;border:1px solid #eee}
    .section-title{font-weight:700}
    .pill{background:#f1f5f9;border-radius:999px;padding:2px 8px;font-size:.85rem}
    .updates-list .update-card{border:1px solid #eef2f7;border-radius:12px;padding:10px}
    .update-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
    .update-title{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
    .update-sub{margin-top:.25rem;font-size:.9rem}
    .update-desc{margin:.5rem 0 0}
    .update-notes{margin-top:.5rem;background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:8px}
    .update-notes__title{font-weight:600;margin-bottom:4px}
    .update-actions{margin-top:.5rem}
    .progress{display:flex;align-items:center;gap:8px;margin-top:2px}
    .progress .bar{position:relative;flex:1;height:8px;background:#f1f5f9;border-radius:999px;overflow:hidden}
    .progress .bar > span{position:absolute;left:0;top:0;bottom:0;background:#10b981;border-radius:999px}
    .progress .percent{font-size:.9rem;color:#374151}
    @media (max-width: 900px){ .gdb-grid{grid-template-columns:1fr} }
</style>

