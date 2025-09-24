<?php
/**
 * @var \App\View\AppView $this
 * @var iterable|null $updates
 * @var bool|null $hasNextPage
 * @var int|null $page
 */

$this->assign('title', __('Recent Updates'));

$updates      = $updates ?? [];
$hasNextPage  = (bool)($hasNextPage ?? false);
$page         = max(1, (int)($page ?? 1));

$get = function($obj, string $path, $fallback = null) {
    $parts = explode('.', $path);
    $cur = $obj;
    foreach ($parts as $p) {
        if (is_array($cur) && array_key_exists($p, $cur)) { $cur = $cur[$p]; continue; }
        if (is_object($cur) && isset($cur->$p))            { $cur = $cur->$p; continue; }
        return $fallback;
    }
    return $cur;
};

$label = function($status): string {
    return match ((string)$status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed', 'done' => __('Completed'),
        'scheduled'   => __('Scheduled'),
        'cancelled'   => __('Cancelled'),
        default       => ucfirst((string)$status),
    };
};


$fmt = function($v, string $phpFmt = 'M d, Y H:i'): string {
    if (is_object($v) && method_exists($v, 'i18nFormat')) {
        try { return $v->i18nFormat('MMM d, y HH:mm'); } catch (\Throwable $e) {}
    }
    if (is_object($v) && method_exists($v, 'format')) {
        try { return $v->format($phpFmt); } catch (\Throwable $e) {}
    }
    if (is_string($v) && $v !== '') {
        $ts = @strtotime($v);
        if ($ts !== false) return date($phpFmt, $ts);
    }
    return '';
};
?>
<section class="container">
    <header style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <h1 style="margin:0;"><?= __('Recent Updates') ?></h1>
        <a class="btn" href="<?= $this->Url->build(['controller'=>'Pages','action'=>'home']) ?>">
            &larr; <?= __('Back to Dashboard') ?>
        </a>
    </header>

    <div style="margin-top:12px;">
        <?php if (empty($updates) || !is_iterable($updates)): ?>
            <div class="muted"><?= __('No recent updates available.') ?></div>
        <?php else: ?>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:10px;">
                <?php foreach ($updates as $a): ?>
                    <?php
                    $title  = (string)$get($a, 'title', __('(Untitled Activity)'));
                    $status = (string)$get($a, 'status', '');
                    $statusLabel = $label($status);

                    $pf = (string)$get($a, 'participant.first_name', '');
                    $pl = (string)$get($a, 'participant.last_name', '');
                    $pname = trim("$pf $pl");

                    $goalTitle = (string)$get($a, 'ndis_goal.title', '');
                    $desc = (string)$get($a, 'description', '');

                    $pu = null;
                    if (isset($a->progress_update) && $a->progress_update) {
                        $pu = $a->progress_update;
                    } elseif (!empty($a->progress_updates) && is_iterable($a->progress_updates)) {
                        foreach ($a->progress_updates as $row) { $pu = $row; break; }
                    }

                    $puTitle = $pu ? (string)($pu->title ?? '') : '';

                    $noteParts = [];
                    if ($pu) {
                        if (!empty($pu->support_provided))       $noteParts[] = 'Support Provided: '       . $pu->support_provided;
                        if (!empty($pu->overall_wellbeing))      $noteParts[] = 'Overall Wellbeing: '      . $pu->overall_wellbeing;
                        if (!empty($pu->progress_toward_goals))  $noteParts[] = 'Progress Toward Goals: '  . $pu->progress_toward_goals;
                        if (!empty($pu->concerns))               $noteParts[] = 'Concerns: '               . $pu->concerns;
                        if (!empty($pu->action_taken))           $noteParts[] = 'Action Taken: '           . $pu->action_taken;
                        if (!empty($pu->next_steps))             $noteParts[] = 'Next Steps: '             . $pu->next_steps;
                    }
                    $notesHtml = $noteParts ? nl2br(h(implode("\n", $noteParts))) : '';

                    $finish = $get($a, 'finish_time', null);
                    $start  = $get($a, 'start_time', null);
                    $adate  = (string)$get($a, 'activity_date', '');
                    $whenStr = $finish ? $fmt($finish)
                        : ($start ? $fmt($start)
                            : ($adate ? $fmt($adate.' 00:00:00', 'M d, Y') : ''));
                    ?>
                    <li style="border:1px solid #eef2f7;border-radius:12px;padding:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <strong><?= h($title) ?></strong>
                                <?php if ($goalTitle !== ''): ?>
                                    <span class="muted">• <?= h($goalTitle) ?></span>
                                <?php endif; ?>
                            </div>
                            <span style="background:#f1f5f9;border-radius:999px;padding:2px 8px;font-size:.85rem;">
                                <?= h($statusLabel) ?>
                            </span>
                        </div>

                        <div class="muted" style="margin-top:.25rem;font-size:.9rem;">
                            <span><?= h($whenStr ?: '—') ?></span>
                            <?php if ($pname !== ''): ?> • <span><?= h($pname) ?></span><?php endif; ?>
                        </div>

                        <?php if ($desc !== ''): ?>
                            <p style="margin:.5rem 0 0;"><?= h($desc) ?></p>
                        <?php endif; ?>

                        <?php if ($notesHtml !== ''): ?>
                            <div style="margin-top:.5rem;background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:8px;">
                                <div style="font-weight:600;margin-bottom:4px">
                                    <?= __('Shift Notes') ?>
                                    <?php if ($puTitle !== ''): ?>
                                        — <?= h($puTitle) ?>
                                    <?php endif; ?>
                                </div>
                                <div><?= $notesHtml ?></div>
                            </div>
                        <?php endif; ?>

                        <div style="margin-top:.5rem">
                            <a class="btn btn-sm"
                               href="<?= $this->Url->build(['controller'=>'Activities','action'=>'view',(int)($a->id ?? 0)]) ?>">
                                <?= __('View Activity') ?>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($hasNextPage): ?>
                <div style="margin-top:10px">
                    <a class="btn btn-sm"
                       href="<?= $this->Url->build(['controller'=>'Pages','action'=>'recentUpdates','?' => ['page' => $page + 1]]) ?>">
                        <?= __('Load more') ?>
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<style>
    .muted{color:#6b7280}
    .btn{display:inline-block;border:1px solid #e5e7eb;border-radius:10px;padding:6px 10px;text-decoration:none}
    .btn-sm{padding:4px 8px;font-size:.9rem}
</style>

