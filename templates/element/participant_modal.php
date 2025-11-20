<?php
$csrf = (string)($this->request->getAttribute('csrfToken') ?? '');
$allGuardians = $allGuardians ?? [];

$fullName = trim(($participant->first_name ?? '') . ' ' . ($participant->last_name ?? ''));
$dobText  = $participant->date_of_birth ? $participant->date_of_birth->i18nFormat('dd MMM yyyy') : '—';
$goals    = $participant->ndis_goals ?? [];

$identity = $this->request->getAttribute('identity');

$rawRole = strtolower(trim((string)($identity?->get('role') ?? '')));
$norm = preg_replace('/[\s_]+/', '', $rawRole);

$map = [
    'administrator'  => 'admin',
    'admins'         => 'admin',
    'superadmin'     => 'admin',
    'siteadmin'      => 'admin',
    'systemadmin'    => 'admin',
    'supportworker'  => 'supportworker',
    'supportstaff'   => 'supportworker',
    'guardian'       => 'guardian',
    'participant'    => 'participant',
];
if (!isset($map[$norm]) && str_starts_with($norm, 'admin')) {
    $map[$norm] = 'admin';
}

$roleKey = $map[$norm] ?? $norm;

$statusClass = function($s){
    $v = strtolower((string)$s);
    return match($v){
        'completed', 'done' => 'chip chip-green',
        'in_progress'       => 'chip chip-blue',
        'on_hold'           => 'chip chip-grey',
        'planned', 'scheduled' => 'chip chip-red',
        default             => 'chip chip-grey',
    };
};

$prettyStatus = function (?string $s): string {
    return match (strtolower((string)$s)) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done', 'completed' => __('Completed'),
        'cancelled'   => __('Cancelled'),
        'on_hold'     => __('On Hold'),
        default       => (string)$s,
    };
};

$actStatusClass = function (?string $s): string {
    $v = strtolower((string)$s);
    if ($v === 'completed' || $v === 'done') return 'st-done';
    return 'st-' . preg_replace('/[^a-z0-9]+/', '-', $v);
};

$isCompleted = fn(?string $s): bool => in_array(strtolower((string)$s), ['done','completed'], true);

/**
 * Extract a shift-note (progress-update) id if it is explicitly linked.
 * This only looks at shift_note / shift_notes relations.
 */
$extractShift = function($a): array {
    $id = 0;

    // 1) explicit shift_note_id
    if (!empty($a->shift_note_id)) {
        $id = (int)$a->shift_note_id;
    }

    // 2) has single shift_note relation
    if ($id <= 0 && !empty($a->shift_note?->id)) {
        $id = (int)$a->shift_note->id;
    }

    // 3) has shift_notes collection
    if ($id <= 0 && !empty($a->shift_notes)) {
        $arr = is_array($a->shift_notes)
            ? $a->shift_notes
            : (is_iterable($a->shift_notes) ? iterator_to_array($a->shift_notes) : []);
        foreach ($arr as $sn) {
            if (!empty($sn->id)) {
                $id = (int)$sn->id;
                break;
            }
        }
    }

    // 4) fallback: use first progress_update as "shift note"
    if ($id <= 0 && !empty($a->progress_update?->id)) {
        $id = (int)$a->progress_update->id;
    }

    if ($id <= 0 && !empty($a->progress_updates)) {
        $arr = is_array($a->progress_updates)
            ? $a->progress_updates
            : (is_iterable($a->progress_updates) ? iterator_to_array($a->progress_updates) : []);
        foreach ($arr as $pu) {
            if (!empty($pu->id)) {
                $id = (int)$pu->id;
                break;
            }
        }
    }

    return ['has' => $id > 0, 'id' => $id];
};


/**
 * Determine if an activity already has a shift note.
 *
 * Rules:
 * - If there is an explicit shift_note / shift_notes relation -> true
 * - Otherwise, only if the activity is in a completed state AND there are progress_updates
 */
$hasShiftNote = function($a) use ($extractShift, $isCompleted): bool {
    $shift = $extractShift($a);
    if ($shift['has']) {
        return true;
    }

    if (!$isCompleted($a->status ?? null)) {
        return false;
    }

    if (isset($a->progress_updates_count) && (int)$a->progress_updates_count > 0) {
        return true;
    }

    if (!empty($a->progress_updates)) {
        $arr = is_array($a->progress_updates)
            ? $a->progress_updates
            : (is_iterable($a->progress_updates) ? iterator_to_array($a->progress_updates) : []);
        if (count(array_filter($arr, fn($row) => !empty($row->id))) > 0) {
            return true;
        }
    }

    return false;
};

$normalizePeople = function(array $items): array {
    $out = [];
    foreach ($items as $it) {
        if (isset($it->id) && (isset($it->email) || isset($it->first_name) || isset($it->last_name))) {
            $name = trim((string)($it->first_name ?? '') . ' ' . (string)($it->last_name ?? ''));
            $out[] = ['id' => (int)$it->id, 'name' => $name, 'email' => $it->email ?? null];
            continue;
        }
        $acc = $it->account ?? $it->guardian ?? $it->support_worker ?? null;
        if ($acc && isset($acc->id)) {
            $name = trim((string)($acc->first_name ?? '') . ' ' . (string)($acc->last_name ?? ''));
            $out[] = ['id' => (int)$acc->id, 'name' => $name, 'email' => $acc->email ?? null];
            continue;
        }
        if (isset($it->id) || isset($it->account_id)) {
            $id    = (int)($it->id ?? $it->account_id);
            $name  = trim((string)($it->first_name ?? '') . ' ' . (string)($it->last_name ?? ''));
            $email = $it->email ?? null;
            if ($id > 0 && ($name !== '' || $email)) {
                $out[] = ['id'=>$id,'name'=>$name,'email'=>$email];
            }
        }
    }
    return $out;
};

$guardianRows = !empty($participant->guardians)
    ? $normalizePeople((array)$participant->guardians)
    : (!empty($participant->guardian_participants) ? $normalizePeople((array)$participant->guardian_participants) : []);

$supportRows = !empty($participant->support_workers)
    ? $normalizePeople((array)$participant->support_workers)
    : (!empty($participant->participant_support_workers) ? $normalizePeople((array)$participant->participant_support_workers) : []);

$initial = strtoupper(mb_substr($participant->first_name ?: ($participant->last_name ?: $fullName), 0, 1));

$goalUpdateBase = rtrim(
        $this->Url->build([
            'controller' => 'NdisGoals',
            'action'     => 'complete',
        ], ['escape' => false]),
        '/'
    ) . '/';

echo $this->Html->css('support');
?>
<div class="pvm-flash">
    <?= $this->Flash->render() ?>
</div>
<div class="pvm-shell" data-participant-id="<?= (int)$participant->id ?>">
    <aside class="pvm-side" role="tablist" aria-label="<?= h(__('Participant sections')) ?>">
        <button id="tab-overview" type="button" class="pvm-tab is-active"
                data-tab="overview" aria-controls="pv-overview" aria-selected="true">
            <?= __('Overview') ?>
        </button>

        <button id="tab-goals" type="button" class="pvm-tab"
                data-tab="goals" aria-controls="pv-goals" aria-selected="false">
            <?= __('Goals') ?>
        </button>

        <?php if ($roleKey === 'admin'): ?>
            <button id="tab-connections" type="button" class="pvm-tab"
                    data-tab="connections" aria-controls="pv-connections" aria-selected="false">
                <?= __('Connections') ?>
            </button>
        <?php endif; ?>
    </aside>

    <main class="pvm-main">
        <section id="pv-overview" class="pvm-panel" role="tabpanel" aria-labelledby="tab-overview">
            <header class="pv-head">
                <div class="pv-avatar" aria-hidden="true"><?= h($initial) ?></div>
                <div>
                    <h2 class="pv-title"><?= h($fullName ?: __('Participant')) ?></h2>
                    <div class="pv-sub"><strong><?= __('Date of Birth') ?>:</strong> <?= h($dobText) ?></div>
                </div>
            </header>

            <div class="pv-grid">
                <div class="pv-field">
                    <div class="pv-label"><?= __('Diagnosis') ?></div>
                    <div class="pv-value"><?= $participant->diagnosis ? nl2br(h($participant->diagnosis)) : '—' ?></div>
                </div>

                <div class="pv-field">
                    <div class="pv-label"><?= __('Notes') ?></div>
                    <div class="pv-value"><?= $participant->notes ? nl2br(h($participant->notes)) : '—' ?></div>
                </div>
            </div>
        </section>

        <section id="pv-goals" class="pvm-panel" role="tabpanel" aria-labelledby="tab-goals" hidden>
            <div class="pvm-right-head">
                <h3 class="pvm-sec"><?= __('Goals') ?></h3>

                <?php if ($roleKey === 'admin'): ?>
                    <button
                        type="button"
                        class="pvm-add js-open-goal-add"
                        data-participant-id="<?= (int)$participant->id ?>"
                        title="<?= h(__('Add Goal')) ?>"
                        aria-label="<?= h(__('Add Goal')) ?>"
                        style="background:none;border:none;padding:0;cursor:pointer;">
                        <?= $this->Html->image('add.png', ['alt'=>'', 'class'=>'pvm-plus']) ?>
                    </button>
                <?php endif; ?>
            </div>

            <?php if (empty($goals)): ?>
                <div class="empty muted"><?= __('No goals yet.') ?></div>
            <?php else: ?>
                <?php foreach ($goals as $g):
                    $gid = (int)$g->id;

                    $rawActs = $activitiesByGoal[$gid] ?? [];
                    if (is_array($rawActs)) {
                        $acts = $rawActs;
                    } elseif (is_iterable($rawActs)) {
                        $acts = [];
                        foreach ($rawActs as $__a) {
                            $acts[] = $__a;
                        }
                    } else {
                        $acts = [];
                    }

                    // NEW: sort activities ("nodes") without relying on required date/time
                    if (!empty($acts)) {
                        // helper: convert any date/time-ish value to a timestamp, or fallback
                        $asTs = function ($value, ?int $fallback = null): ?int {
                            if ($value === null || $value === '') {
                                return $fallback;
                            }
                            $str = (string)$value; // works for FrozenDate/FrozenTime as well
                            $t   = strtotime($str);
                            return $t !== false ? $t : $fallback;
                        };

                        usort($acts, function ($a, $b) use ($isCompleted, $asTs) {
                            $aDone = $isCompleted($a->status ?? null);
                            $bDone = $isCompleted($b->status ?? null);

                            // 1) Incomplete activities first, completed afterwards
                            if ($aDone && !$bDone) {
                                return 1;
                            }
                            if (!$aDone && $bDone) {
                                return -1;
                            }

                            // 2) Both NOT completed: order by activity_date (if present), then id
                            if (!$aDone && !$bDone) {
                                $aDateTs = $asTs($a->activity_date ?? null, null);
                                $bDateTs = $asTs($b->activity_date ?? null, null);

                                // At least one has a date → dated before undated
                                if ($aDateTs !== null || $bDateTs !== null) {
                                    if ($aDateTs === null) {
                                        return 1; // a has no date → after b
                                    }
                                    if ($bDateTs === null) {
                                        return -1; // b has no date → after a
                                    }
                                    if ($aDateTs < $bDateTs) {
                                        return -1;
                                    }
                                    if ($aDateTs > $bDateTs) {
                                        return 1;
                                    }
                                }

                                // Same date or both undated → stable fallback on id
                                return ((int)($a->id ?? 0)) <=> ((int)($b->id ?? 0));
                            }

                            // 3) Both completed: order by completion time (approx. modified → created), then id
                            $aTs = $asTs($a->modified ?? $a->created ?? null, 0);
                            $bTs = $asTs($b->modified ?? $b->created ?? null, 0);

                            if ($aTs !== $bTs) {
                                // older completion first; flip signs if you ever want "latest completed at top"
                                return $aTs <=> $bTs;
                            }

                            return ((int)($a->id ?? 0)) <=> ((int)($b->id ?? 0));
                        });
                    }

                    $actTotal = count($acts);
                    $actDone  = 0;
                    foreach ($acts as $__a) {
                        if ($isCompleted($__a->status ?? null)) {
                            $actDone++;
                        }
                    }
                    $allDone = ($actTotal > 0 && $actDone === $actTotal);
                    $anyDone = ($actDone > 0);

                    $goalStatusRaw = strtolower((string)($g->status ?? ''));
                    $goalStatus = $goalStatusRaw;

                    if (!in_array($goalStatus, ['done','completed','cancelled'], true) && $anyDone) {
                        $goalStatus = 'in_progress';
                    }

                    $goalIsCompleted = in_array($goalStatus, ['done','completed'], true);

                    $progressPct = $actTotal > 0 ? max(0, min(100, (int)round($actDone * 100 / $actTotal))) : 0;

                    $showOnDash = (bool)($g->show_on_dashboard ?? false);
                    // Build a back/entry that preserves the PV hash so Goal view returns to the Goals tab.
                    $__base = rtrim($this->Url->build('/', ['escape' => false]), '/');
                    $__pIndex = $this->Url->build(['controller' => 'Participants', 'action' => 'index'], ['escape' => false]);
                    $__pIndex = preg_replace('#^' . preg_quote($__base, '#') . '#', '', $__pIndex);
                    $__pIndex = '/' . ltrim($__pIndex, '/'); // now root-relative, no app base
                    $__goalsBack = $__pIndex . '#pv/' . (int)$participant->id . '/goals';

                    $viewUrl = $this->Url->build([
                        'controller' => 'NdisGoals',
                        'action'     => 'view',
                        $g->id,
                        '?'          => [
                            // both carry the hash; server will decode and use it in the Back link
                            'back'  => $__goalsBack,
                            'entry' => $__goalsBack,
                        ]
                    ]);
                    $endpoint = $this->Url->build([
                        'prefix'     => false,
                        'controller' => 'NdisGoals',
                        'action'     => 'toggleDashboard',
                        (int)$g->id
                    ], ['_full' => true]);

                    $goalChipLabel = match ($goalStatus) {
                        'scheduled'   => __('Scheduled'),
                        'in_progress' => __('In Progress'),
                        'done', 'completed' => __('Completed'),
                        'on_hold'     => __('On Hold'),
                        'cancelled'   => __('Cancelled'),
                        default       => $g->status_label ?? ucfirst((string)$goalStatus),
                    };

                    $canCompleteGoal =
                        in_array($roleKey, ['admin','supportworker'], true)
                        && $allDone
                        && !in_array($goalStatus, ['done','completed'], true);
                    ?>
                    <article class="goal-card" aria-labelledby="goal-ttl-<?= $gid ?>">
                        <header class="goal-card__head">
                            <div class="goal-card__title-wrap">
                                <a class="goal-card__title-link" href="<?= $viewUrl ?>">
                                    <h4 id="goal-ttl-<?= $gid ?>" class="goal-card__title"><?= h($g->title ?: __('Goal')) ?></h4>
                                </a>
                            </div>

                            <div class="goal-card__topright">
                                <?php if ($canCompleteGoal): ?>
                                    <button
                                        type="button"
                                        class="btn rf-btn primary js-complete-goal"
                                        data-goal-id="<?= (int)$g->id ?>"
                                        data-goal-title="<?= h($g->title ?: __('Goal')) ?>">
                                        <?= __('Complete goal') ?>
                                    </button>
                                <?php endif; ?>
                                <span class="<?= $statusClass($goalStatus) ?>">
                                    <?= h($goalChipLabel) ?>
                                </span>
                            </div>

                            <div class="goal-card__meta-left"></div>
                            <div class="goal-card__meta-right">
                                <?php if (in_array($roleKey, ['admin', 'supportworker'], true)): ?>
                                    <label class="pd-toggle">
                                        <input
                                            type="checkbox"
                                            class="js-toggle-dashboard"
                                            data-goal-id="<?= (int)$g->id ?>"
                                            data-endpoint="<?= h($endpoint) ?>"
                                            <?= $showOnDash ? 'checked' : '' ?>
                                            aria-label="<?= h(__('Show on participant dashboard')) ?>">
                                        <?= __('Show on participant dashboard') ?>
                                    </label>
                                <?php endif; ?>
                            </div>
                        </header>

                        <div class="goal-card__progress" role="group" aria-label="<?= h(__('Goal progress')) ?>">
                            <div class="pvm-bar"><span style="width:<?= $progressPct ?>%"></span></div>
                            <div class="goal-card__progress-label">
                                <?= $actTotal ? h("{$actDone}/{$actTotal} " . __('activities')) : h(__('No activities yet')) ?>
                            </div>
                        </div>

                        <div class="goal-card__subhead">
                            <h5 class="goal-card__subttl"><?= __('Activities') ?></h5>
                            <div class="goal-card__cta">
                                <?php if ($roleKey !== 'guardian'): ?>
                                    <?php if (!empty($goalIsCompleted)): ?>
                                        <button
                                            type="button"
                                            class="btn rf-btn is-disabled"
                                            disabled
                                            aria-disabled="true"
                                            title="<?= h(__('Goal is completed')) ?>">
                                            <?= __('New Activity') ?>
                                        </button>
                                    <?php else: ?>
                                        <?= $this->Html->link(
                                            __('New Activity'),
                                            ['controller'=>'Activities','action'=>'add','?' => [
                                                'modal'=>1,'goal_id'=>$gid,'view'=>'cards','back'=>$this->request->getRequestTarget()
                                            ]],
                                            [
                                                'class' => 'btn rf-btn primary js-open-activity-add',
                                                'data-view' => 'cards',
                                                'data-participant' => (int)$participant->id,
                                                'data-goal' => (int)$gid,
                                                'aria-haspopup' => 'dialog'
                                            ]
                                        ) ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($actTotal === 0): ?>
                            <div class="empty muted"><?= __('No activities yet for this goal.') ?></div>
                        <?php else: ?>
                            <ul class="act-list" aria-label="<?= h(__('Activities list')) ?>">

                                <?php
                                // Build a base-prefixed Participants index and a stable PV Goals hash
                                $participantsIndex = rtrim(
                                    $this->Url->build(['controller' => 'Participants', 'action' => 'index'], ['escape' => false]),
                                    '/'
                                );

                                $pvId   = isset($participant->id) ? (int)$participant->id : 0;
                                $anchor = $pvId ? "#pv/{$pvId}/goals" : '';

                                // Prefer inbound ?back=..., otherwise force the goals tab for this participant
                                $backNow = (string)($this->getRequest()->getQuery('back') ?: ($participantsIndex . $anchor));
                                ?>

                                <?php foreach ($acts as $a): ?>
                                    <?php
                                    if (!empty($_GET['debug_shift']) && $_GET['debug_shift'] == $a->id) {
                                        debug($a);
                                    }

                                    $labelPretty = $prettyStatus($a->status ?? '');

                                    $completeUrl = $this->Url->build(
                                        [
                                            'controller' => 'Activities',
                                            'action'     => 'complete',
                                            (int)$a->id,
                                            '?'          => ['back' => $backNow] // now defined above the loop
                                        ],
                                        ['escape' => false]
                                    );

                                    $shift       = $extractShift($a);
                                    $actDump     = $a->toArray();
                                    ?>
                                    <script>
                                        console.log('activity <?= (int)$a->id ?> SUMMARY', {
                                            hasShiftNote: <?= $hasShiftNote($a) ? 'true' : 'false' ?>,
                                            shiftExtracted: {
                                                has: <?= $shift['has'] ? 'true' : 'false' ?>,
                                                id: <?= (int)$shift['id'] ?>
                                            },
                                            status: <?= json_encode($a->status ?? null) ?>,
                                            shift_note_id: <?= json_encode($a->shift_note_id ?? null) ?>,
                                            progress_updates_count: <?= json_encode($a->progress_updates_count ?? null) ?>
                                        });
                                        console.log('activity <?= (int)$a->id ?> RAW', <?= json_encode($actDump, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>);
                                    </script>
                                <?php




                                $addShiftUrl = $this->Url->build([
                                    'controller' => 'Activities',
                                    'action'     => 'addShiftNote',
                                    (int)$a->id,
                                    '?'          => ['modal' => 1, 'back' => $backNow]
                                ]);

                                if ($shift['has']) {
                                    $viewShiftUrl = $this->Url->build([
                                        'controller' => 'ProgressUpdates',
                                        'action'     => 'view',
                                        (int)$shift['id'],
                                        '?'          => ['back' => $backNow],
                                    ]);
                                } else {
                                    $viewShiftUrl = $this->Url->build([
                                        'controller' => 'Activities',
                                        'action'     => 'view',
                                        (int)$a->id,
                                        '?'          => ['back' => $backNow]
                                    ]);
                                }
                                $doneLike = $isCompleted($a->status ?? null);
                                ?>
                                    <li class="act-row"
                                        data-activity-id="<?= (int)$a->id ?>"
                                        data-status="<?= h($a->status ?? '') ?>"
                                        <?php if ($shift['id']): ?>
                                            data-progress-id="<?= (int)$shift['id'] ?>"
                                        <?php endif; ?>
                                    >
                                        <div class="act-row__left">
                                            <span class="pill <?= h($actStatusClass($a->status ?? '')) ?>"><?= h($labelPretty) ?></span>
                                        </div>

                                        <div class="act-row__main">
                                            <a class="act-row__title js-activity-view" href="<?= $this->Url->build(['controller'=>'Activities','action'=>'view',$a->id]) ?>">
                                                <?php if (!empty($a->is_milestone)): ?>
                                                    <span class="milestone-icon"
                                                          aria-label="<?= h(__('Milestone')) ?>"
                                                          title="<?= h(__('Milestone')) ?>">
                                                        ★
                                                    </span>
                                                <?php endif; ?>
                                                <?= h($a->title ?: ('ACT-'.$a->id)) ?>
                                            </a>

                                            <div class="act-row__meta">
                                                <span class="meta-badge">
                                                    <?= $a->activity_date ? h($a->activity_date->i18nFormat('dd MMM yyyy')) : '—' ?>
                                                </span>
                                                <?php if ($a->start_time || $a->finish_time): ?>
                                                    <span class="meta-badge">
                                                        <?= h(($a->start_time ?: '—') . '–' . ($a->finish_time ?: '—')) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($a->location)): ?>
                                                    <span class="meta-text"><?= h($a->location) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if ($roleKey !== 'guardian'): ?>
                                            <div class="act-row__right">
                                                <?php if (!$doneLike): ?>
                                                    <button
                                                        type="button"
                                                        class="btn rf-btn primary js-complete-activity"
                                                        data-id="<?= (int)$a->id ?>"
                                                        data-url="<?= h($completeUrl) ?>"
                                                        data-title="<?= h($a->title ?: ('ACT-'.$a->id)) ?>">
                                                        <?= __('Complete activity') ?>
                                                    </button>
                                                <?php else: ?>
                                                    <?php if ($hasShiftNote($a)): ?>
                                                        <a class="btn rf-btn js-open-shift-view" href="<?= $viewShiftUrl ?>" aria-haspopup="dialog">
                                                            <?= __('View Shift Note') ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <a class="btn rf-btn primary js-open-shift-add" href="<?= $addShiftUrl ?>" aria-haspopup="dialog">
                                                            <?= __('Add Shift Note') ?>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <?php if ($roleKey === 'admin'): ?>
            <section id="pv-connections" class="pvm-panel" role="tabpanel" aria-labelledby="tab-connections" hidden>
                <h3 class="pvm-conn-title"><?= __('Guardian') ?></h3>

                <?php if (empty($guardianRows)): ?>
                    <div class="pvm-note muted"><?= __('No guardian connected') ?></div>
                    <button type="button" class="btn rf-btn pvm-connect-btn js-open-assign-guardian"
                            data-participant-id="<?= (int)$participant->id ?>"
                            data-participant-name="<?= h($fullName) ?>">
                        <?= __('Connect guardian') ?>
                    </button>
                    <ul class="pvm-people" id="list-<?= (int)$participant->id ?>"></ul>
                <?php else: ?>
                    <ul class="pvm-people" id="list-<?= (int)$participant->id ?>">
                        <?php foreach ($normalizePeople((array)$participant->guardians) as $g): ?>
                            <li class="gp-item" data-gid="<?= (int)$g['id'] ?>">
                                <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$g['id']]) ?>">
                                    <span class="pvm-person-name"><?= h($g['name'] ?: $g['email']) ?></span>
                                    <?php if (!empty($g['email'])): ?><span class="pvm-person-email"><?= h($g['email']) ?></span><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn rf-btn pvm-connect-btn js-open-assign-guardian"
                            data-participant-id="<?= (int)$participant->id ?>"
                            data-participant-name="<?= h($fullName) ?>" style="margin-top:8px;">
                        <?= __('Connect another guardian') ?>
                    </button>
                <?php endif; ?>

                <h3 class="pvm-conn-title" style="margin-top:16px;"><?= __('Support Worker') ?></h3>
                <?php if (empty($supportRows)): ?>
                    <div class="pvm-note muted"><?= __('No support worker connected') ?></div>
                    <button type="button" class="btn rf-btn pvm-connect-btn js-open-assign-sw"
                            data-participant-id="<?= (int)$participant->id ?>"
                            data-participant-name="<?= h($fullName) ?>">
                        <?= __('Connect support worker') ?>
                    </button>
                    <ul class="pvm-people" id="swlist-<?= (int)$participant->id ?>"></ul>
                <?php else: ?>
                    <ul class="pvm-people" id="swlist-<?= (int)$participant->id ?>">
                        <?php foreach ($supportRows as $s): ?>
                            <li class="sw-item" data-swid="<?= (int)($s['id'] ?? $s->id) ?>">
                                <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)($s['id'] ?? $s->id)]) ?>">
                                    <span class="pvm-person-name">
                                        <?= h($s['name'] ?? $s->name ?? ($s['email'] ?? $s->email ?? '')) ?>
                                    </span>
                                    <?php if (!empty($s['email'] ?? $s->email)): ?>
                                        <span class="pvm-person-email"><?= h($s['email'] ?? $s->email) ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn rf-btn pvm-connect-btn js-open-assign-sw"
                            data-participant-id="<?= (int)$participant->id ?>"
                            data-participant-name="<?= h($fullName) ?>" style="margin-top:8px;">
                        <?= __('Connect another support worker') ?>
                    </button>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</div>

<style>
    #pvModalBody{
        max-block-size: 90dvh;
        block-size: 90dvh;
        display: flex;
        flex-direction: column;
        min-block-size: 0;
    }
    .pvm-panel[hidden]{display:none}
    .pill{ padding:2px 8px; border-radius:12px; font-size:.95rem;color:#605e5b; }
    .st-in-progress{ background:#e7f3ff; }
    .st-scheduled{ background:#f0f4f8; }
    .st-done{ background:#e9f9ef; }
    .st-cancelled{ background:#fdecec; }
    .pvm-act-li .date{ color:#666; }
    .pvm-act-li .time{ color:#999; }
    .goal-actions .btn{ margin-left:6px; }
    .dash-toggle{ display:flex; align-items:center; gap:6px; font-size:1.1rem; white-space:nowrap; }
    .dash-toggle input[type="checkbox"]{ transform: scale(1.05); cursor:pointer; }
    .dash-toggle-text{ opacity:.85; }

    .pvm-shell{
        display: grid;
        grid-template-columns: 300px 1fr;
        block-size: 100%;
        min-block-size: 0; }

    @media (max-width: 880px){
        #pvModalBody .pvm-shell{
            grid-template-columns: 1fr;
            grid-template-rows: auto 1fr;
        }

        #pvModalBody .pvm-side{
            grid-row: 1;
            background: transparent;
            border-right: 0;
            border-bottom: 1px solid #eee6d9;
            padding: 10px 12px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            overflow: hidden;
        }

        #pvModalBody .pvm-side .pvm-tab{
            width: 100%;
            height: 44px;
            padding: 0 10px;
            border-radius: 999px;
            background: #F6F2EA;
            color: #3b2f1c;
            font-weight: 700;
            white-space: nowrap;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #pvModalBody .pvm-side .pvm-tab:hover{ background:#EFE6D7; }
        #pvModalBody .pvm-side .pvm-tab.is-active,
        #pvModalBody .pvm-side .pvm-tab[aria-selected="true"]{
            background:#7a5a2e;
            color:#fff;
        }

        #pvModalBody .pvm-main{
            grid-row: 2;
            padding: 16px;
            overflow: auto;
        }
    }
    .pvm-side{
        block-size: 100%;
        overflow: auto;
        display:flex;
        flex-direction:column;
        gap:14px;
        background:#f7f4ef;
        border-right:1px solid #eee6d9;
        padding:16px; }
    .pvm-side .pvm-tab{ display:flex; align-items:center; justify-content:center; height:48px; padding:0 16px; width:100%; border:1px solid transparent; border-radius:14px; background:#f3efe7; color:#3b2f1c; font-weight:700; letter-spacing:.04em; text-transform:uppercase; cursor:pointer; transition:background .18s, color .18s, transform .12s, box-shadow .18s; }
    .pvm-side .pvm-tab:hover{ background:#ece4d5; }
    .pvm-side .pvm-tab.is-active, .pvm-side .pvm-tab[aria-selected="true"]{ background:#7a5a2e; color:#fff; border-color:transparent; }
    .pvm-side .pvm-tab:focus-visible{ outline:3px solid #d6c6a8; outline-offset:2px; }
    .pvm-main{ padding:18px; overflow:auto }
    .pv-head{ display:flex; align-items:center; gap:12px; margin-bottom:12px; }
    .pv-avatar{ width:60px; height:60px; border-radius:999px; background:#e9e2d6; border:2px solid #fff; display:grid; place-items:center; font:800 24px/1 "Poppins", system-ui; color:#5B4424; box-shadow:0 2px 6px rgba(0,0,0,.06); }
    .pv-title{ margin:0; font-weight:800; }
    .pv-sub{ color:#6B5E52; font-size:14px; }
    .pv-grid{ display:grid; gap:12px; grid-template-columns:1fr; max-width:760px; }
    .pvm-sec{ font-size:20px; font-weight:800; color:#5b4631; letter-spacing:.02em; text-transform:uppercase; margin:16px 0 6px; }
    .pv-label, .pvm-field-label{ font-size:12px; font-weight:800; color:#7b6a56; text-transform:uppercase; letter-spacing:.06em; margin:0 0 4px; }
    .pv-value, .pvm-field-value{ font-size:16px; line-height:1.55; color:#2b2a28; font-weight:500; white-space:pre-wrap; overflow-wrap:anywhere; }

    .goal-card{ background:#fff;border:1px solid #E8E0D6;border-radius:16px; padding:16px;margin:14px 0 18px; }
    .goal-card__head{ display:grid; grid-template-columns: 1fr auto; grid-template-rows:auto auto; column-gap:12px; row-gap:10px; align-items:center; }
    .goal-card__title-wrap{ grid-column:1/2; grid-row:1/2; }
    .goal-card__topright{ grid-column:2/3; grid-row:1/2; display:flex; align-items:center; gap:12px; justify-content:flex-end; justify-self:end; }
    .goal-card__meta-left{ grid-column:1/2; grid-row:2/3; }
    .goal-card__meta-right{ grid-column:2/3; grid-row:2/3; display:flex; justify-content:flex-end; margin-top:8px; }
    @media (max-width:560px){ .goal-card__meta-right{ justify-content:flex-start; margin-top:6px; } }
    .goal-card__title{ margin:0;font:800 22px/1.25 "Poppins",system-ui;color: #353232
    }
    .goal-card__title-link{ color:inherit;text-decoration:none }
    .goal-card__title-link:focus-visible{ outline:3px solid #cdb898;outline-offset:3px;border-radius:10px }
    .goal-card__view{ display:inline-flex; align-items:center; justify-content:center; width:36px;height:36px;border-radius:10px;text-decoration:none;color:#6B5E52;background:#F6F2EA }
    .goal-card__view:hover{ background:#EFE6D7 }
    /* progress: bar on top, count underneath (left-aligned) */
    .goal-card__progress{
        margin-top:10px;
        display:block;          /* overrides any flex row from other sheets */
    }
    .pvm-bar{ height:12px; border-radius:999px; background:#f2ede6; border:1px solid #e6e0d6; overflow:hidden; }
    .pvm-bar>span{ display:block; height:100%; background:#6b5125; }
    .goal-card__progress .pvm-bar{ height:14px }
    .goal-card__progress-label{
        margin-top:6px;
        font-weight:700;
        color:#6B5E52;
        font-size:1.4rem;
        text-align:left;        /* guard against global center/right rules */
        display:block;          /* ensures it sits on its own line */
    }

    .goal-card__subhead{ margin-top:14px; display:flex; align-items:center; justify-content:space-between; gap:10px; border-top:1px solid #bcb3a9; padding-top:10px; }
    .goal-card__subttl{ margin:0; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#6B5E52; font-size:1.6rem; }

    .act-list{ list-style:none; margin:8px 0 0; padding:0; display:grid; gap:8px }
    .act-row{ display:grid; grid-template-columns:auto 1fr auto; gap:12px; align-items:center; padding:10px 8px; border-radius:12px; background:#FAF8F4; border:1px solid #EEE6D9; }
    @media(max-width:760px){ .act-row{ grid-template-columns:1fr; align-items:start } }
    .act-row__left{ display:flex; align-items:center }
    .act-row__main{ min-width:0 }
    .act-row__title{ display:inline-block; margin:0 0 2px; font:700 18px/1.3 "Poppins",system-ui; color:#2B2B2B; text-decoration:none; }
    .act-row__title:hover{ text-decoration:underline }
    .act-row__meta{ display:flex; flex-wrap:wrap; gap:8px; color:#6B5E52 }
    .meta-badge{ display:inline-flex; align-items:center; gap:6px; padding:4px 8px; border-radius:999px; border:1px solid #E6E0D6; background:#FFF }
    .meta-text{ opacity:.9 }
    .act-row__right{ display:flex; align-items:center; gap:8px }
    /* Disabled/greyed CTA when goal is completed */
    .btn[disabled],
    .rf-btn[disabled],
    .rf-btn.is-disabled {
        opacity: .55;
        cursor: not-allowed;
        pointer-events: none;
    }

</style>
<!-- Safety net v3: normalise /participants URL & fragment -->
<script>
    (function(){
        // App base once (no trailing slash), e.g. "/team009-app_fit3048"
        var BASE = <?= json_encode($this->Url->build('/', ['escape' => false])) ?>.replace(/\/+$/, '');
        var path = location.pathname;

        // Only run on the Participants index (any base prefix OK)
        if (!/\/participants\/?$/.test(path)) return;

        // 1) If the base accidentally appears twice at the start, collapse it to one.
        //    Example: "/base/base/participants" -> "/base/participants"
        (function deDupeBase(){
            var twice = BASE + BASE + '/';
            if (path.indexOf(twice) === 0) {
                var fixedPath = path.replace(BASE + BASE, BASE);
                history.replaceState(null, '', fixedPath + location.search + location.hash);
                path = fixedPath; // continue with cleaned path
            }
        })();

        var u = new URL(location.href);

        // Robust decode to unwrap %2523 -> %23 -> '#'
        function multiDecode(s){
            var v = s || '';
            for (var i = 0; i < 3; i++) {
                try {
                    var d = decodeURIComponent(v);
                    if (d === v) break;
                    v = d;
                } catch (e) { break; }
            }
            return v;
        }

        // Keep only "#pv/<id>/<tab>" and drop any trailing "&entry=..." junk
        function cleanHash(h){
            if (!h) return '';
            var m = h.match(/^#pv\/\d+\/[A-Za-z0-9_-]+/);
            return m ? m[0] : '';
        }

        var hadEntry  = u.searchParams.has('entry');
        var hashNow   = u.hash || '';
        var candidate = cleanHash(hashNow);

        if (!candidate && hadEntry) {
            var e = multiDecode(u.searchParams.get('entry') || '');
            var hp = e.indexOf('#');
            if (hp !== -1) candidate = cleanHash(e.slice(hp));
        }
        if (!candidate) {
            var last = sessionStorage.getItem('pv:last') || '';
            candidate = cleanHash(last);
        }
        if (candidate) sessionStorage.setItem('pv:last', candidate);

        // Also fix the case where the fragment itself has "&entry="
        var badFrag = /[?&]entry=/.test(hashNow);

        if (hadEntry || badFrag || /\bentry=/.test(location.search)) {
            var clean = path + (candidate || '');
            // Compare against the FULL current URL parts so we actually drop ?entry=...
            var current = location.pathname + location.search + location.hash;
            if (clean !== current) {
                history.replaceState(null, '', clean);
                setTimeout(function(){
                    window.dispatchEvent(new HashChangeEvent('hashchange'));
                }, 0);
            }
        }
    })();
</script>

<script>
    (function(){
        if (window.__PV_TOAST_ADAPTER__) return;
        window.__PV_TOAST_ADAPTER__ = true;

        window.emitGlobalToast = function(type, message){
            try {
                if (typeof window.appToast === 'function') return window.appToast(message, type);
                if (window.App?.toast) return window.App.toast({ type, message });
                if (window.app?.toast) return window.app.toast({ type, message });
                if (typeof window.flashToast === 'function') return window.flashToast(type, message);
                if (window.rftoast) {
                    if (typeof window.rftoast[type] === 'function') return window.rftoast[type](message);
                    if (typeof window.rftoast === 'function') return window.rftoast(message);
                }
                if (typeof window.showToast === 'function') return window.showToast(message, type);

                document.dispatchEvent(new CustomEvent('global:toast', { detail: { type, message }}));

                if (process?.env?.NODE_ENV !== 'production') alert(message);
            } catch (e) {  }
        };
    })();
</script>
<script>
    // shared redirect helper so both "complete activity" and "shift-note" use the same logic
    window.handleAppRedirect = function (redirect) {
        if (!redirect) return;

        // Always work with the app's BASE *PATH* (no protocol/host).
        const APP_BASE_RAW  = <?= json_encode($this->Url->build('/', ['escape' => false])) ?>;
        const APP_BASE_PATH = (() => {
            try { return new URL(APP_BASE_RAW, window.location.origin).pathname.replace(/\/+$/, ''); }
            catch (_) { return (APP_BASE_RAW || '').replace(/\/+$/, ''); }
        })();

        function go(target) {
            const current = location.pathname + location.search + location.hash;
            const targetNoOrigin = target.replace(location.origin, '');
            if (targetNoOrigin === current) {
                setTimeout(() => location.reload(), 30);
            } else {
                window.location.href = target;
            }
        }

        // If redirect is /participants/view/<id>?tab=..., convert to PV hash.
        try {
            const a = new URL(redirect, location.origin);
            const m = a.pathname.match(/\/participants\/view\/(\d+)/);
            if (m) {
                const pid = m[1];
                const tab = (new URLSearchParams(a.search).get('tab') || 'overview').toLowerCase();
                const target = APP_BASE_PATH + '/participants#pv/' + pid + '/' + tab;

                const onParticipantsIndex =
                    location.pathname.replace(/\/+$/, '') === (APP_BASE_PATH + '/participants');

                go(target);
                if (onParticipantsIndex) setTimeout(() => location.reload(), 30);
                return;
            }
        } catch (_) { /* fall through */ }

        // Ensure the base path is added at most once.
        const withBaseOnce = (p) => {
            if (!p) return APP_BASE_PATH + '/';
            if (/^https?:\/\//i.test(p)) return p;           // absolute URL -> leave as-is
            if (!p.startsWith('/')) p = '/' + p.replace(/^\/+/, '');

            // Collapse "/base/base/..." → "/base/..."
            const twice = APP_BASE_PATH + APP_BASE_PATH + '/';
            while (p.startsWith(twice)) {
                p = p.replace(APP_BASE_PATH + APP_BASE_PATH, APP_BASE_PATH);
            }

            if (p.startsWith(APP_BASE_PATH + '/')) return p; // already base-prefixed
            return APP_BASE_PATH + p;                        // prefix once
        };

        go(withBaseOnce(redirect));
    };
</script>

<script>
    (function () {
        const shell  = document.querySelector('.pvm-shell');
        const pid    = shell?.getAttribute('data-participant-id') || '';
        const tabs   = document.querySelectorAll('.pvm-tab');
        const panels = document.querySelectorAll('.pvm-panel');
        const STORE_KEY = pid ? `pvm:lastTab:${pid}` : '';

        function tabExists(tabName){ return !!document.getElementById('pv-' + tabName); }

        function showTab(tabName){
            if (!tabExists(tabName)) tabName = 'overview';
            const targetId = 'pv-' + tabName;
            tabs.forEach(b=>{
                const on = b.getAttribute('data-tab') === tabName;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach(p=>{
                const show = p.id === targetId;
                if (show) p.removeAttribute('hidden'); else p.setAttribute('hidden','');
            });
            if (STORE_KEY) { try{ sessionStorage.setItem(STORE_KEY, tabName); }catch(e){} }
            if (pid) {
                const want = '#pv/' + pid + '/' + tabName;
                if (location.hash !== want) history.replaceState(null, '', want);
            }
        }

        function getInitialTab(){
            const m = location.hash.match(/^#pv\/(\d+)(?:\/([a-z]+))?$/i);
            let candidate = (m && m[2]) ? m[2].toLowerCase() : '';
            if (!candidate && STORE_KEY) {
                try { candidate = (sessionStorage.getItem(STORE_KEY) || '').toLowerCase(); } catch(e){}
            }
            if (!candidate || !tabExists(candidate)) candidate = 'overview';
            return candidate;
        }

        tabs.forEach(btn=>{
            btn.addEventListener('click', ()=>{
                const tab = btn.getAttribute('data-tab');
                if (tab) showTab(tab);
            });
        });

        showTab(getInitialTab());
    })();
</script>

<script>
    (function(){
        function buildBack(){ return location.pathname + location.search + location.hash; }
        function withBack(href){
            try{
                const u = new URL(href, window.location.origin);
                if (!u.origin || u.origin === window.location.origin) { u.searchParams.set('back', buildBack()); }
                return u.toString();
            }catch(e){ return href; }
        }

        document.addEventListener('click', function(e){
            const newBtn = e.target.closest && e.target.closest('a.js-new-activity');
            if (newBtn) {
                e.preventDefault();
                const shell = document.querySelector('.pvm-shell');
                const pid   = newBtn.getAttribute('data-participant-id') || shell?.getAttribute('data-participant-id') || '';
                if (pid) {
                    const want = '#pv/' + pid + '/goals';
                    history.replaceState({ pvId:String(pid), tab:'goals' }, '', want);
                    try{ sessionStorage.setItem(`pvm:lastTab:${pid}`, 'goals'); }catch(e){}
                }
                window.location.assign(withBack(newBtn.href));
                return;
            }

            const a = e.target.closest && e.target.closest('a.js-activity-view');
            if (a) {
                e.preventDefault();
                window.location.assign(withBack(a.href));
            }
        });
    })();
</script>

<script>
    (function(){
        function openAssign(pid, pname){
            const m = document.getElementById('assignModal');
            if (!m) { console.warn('[assign_guardian_modal] Not found on page.'); return; }
            if (m.parentElement !== document.body) document.body.appendChild(m);
            const pidInput = document.getElementById('am_participant_id');
            const label    = document.getElementById('am_participant_label');
            const relInput = document.getElementById('am_relationship');
            if (pidInput) pidInput.value = String(pid || '');
            if (label)    label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');
            if (relInput) relInput.value = '';
            m.style.display = 'flex';
            window.GuardianCombo?.resetForParticipant?.(String(pid || ''));
            window.GuardianCombo?.openInitialListForParticipant?.(String(pid || ''));
        }
        document.addEventListener('click', (e)=>{
            const btn = e.target.closest && e.target.closest('.js-open-assign-guardian');
            if (!btn) return;
            openAssign(btn.getAttribute('data-participant-id'), btn.getAttribute('data-participant-name') || '');
        });
    })();
</script>

<script>
    (function(){
        function openSWAssign(pid, pname){
            const m = document.getElementById('assignSWModal');
            if (!m) { console.warn('[assign_support_worker_modal] Not found on page.'); return; }
            if (m.parentElement !== document.body) document.body.appendChild(m);
            const pidInput = document.getElementById('psw_participant_id');
            const label    = document.getElementById('psw_participant_label');
            if (pidInput) pidInput.value = String(pid || '');
            if (label) label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');
            window.SWCombo?.resetForParticipant?.(String(pid || ''), 'profile');
            m.style.display = 'flex';
            window.SWCombo?.openInitialListForParticipant?.(String(pid || ''));
        }
        document.addEventListener('click', (e)=>{
            const btn = e.target.closest && e.target.closest('.js-open-assign-sw');
            if (!btn) return;
            openSWAssign(btn.getAttribute('data-participant-id'), btn.getAttribute('data-participant-name') || '');
        });
    })();
</script>

<script>
    (function(){
        function getCsrf(){
            const m = document.querySelector('meta[name="csrfToken"]');
            return (m && m.content) || <?= json_encode($csrf) ?>;
        }
        async function postToggle(url, checked){
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCsrf(), 'Accept': 'application/json' },
                body: JSON.stringify({ checked: !!checked })
            });
            let text = ''; try { text = await res.clone().text(); } catch(e){}
            let data = {}; try { data = JSON.parse(text); } catch(e){}
            if (!res.ok || data.success !== true) throw new Error('HTTP ' + res.status + (text ? (' ' + text) : ''));
            return data;
        }
        async function handle(el){
            const url = el.getAttribute('data-endpoint'); if (!url) return;
            const want = !!el.checked;
            try{ await postToggle(url, want); }
            catch(e){ console.error('[toggleDashboard]', e); el.checked = !want; alert('Save failed: ' + e.message); }
        }

        document.addEventListener('change', function(e){
            const el = e.target && e.target.closest && e.target.closest('.js-toggle-dashboard');
            if (!el) return;
            handle(el);
        }, true);

        document.addEventListener('click', function(e){
            const el = e.target && e.target.closest && e.target.closest('.js-toggle-dashboard');
            if (!el) return;
            if (el.__lock__) return;
            el.__lock__ = true;
            setTimeout(()=>{ el.__lock__ = false; }, 0);
            handle(el);
        }, true);
    })();
</script>

<script>
    (function(){
        if (window.__COMPLETE_HANDLER_BOUND__) return;
        window.__COMPLETE_HANDLER_BOUND__ = true;
        window.__COMPLETE_CLICK_LOCK__ = false;

        const CSRF =
            (document.querySelector('meta[name="csrfToken"]')?.content) || <?= json_encode($csrf) ?>;
        const GOAL_UPDATE_BASE = <?= json_encode($goalUpdateBase, JSON_UNESCAPED_SLASHES) ?>;

        const APP_BASE = <?= json_encode($this->Url->build('/', ['escape' => false])) ?>.replace(/\/+$/, '');
        const APP_BASE_PATH = (() => {
            try { return new URL(APP_BASE, location.origin).pathname.replace(/\/+$/, ''); }
            catch (_) { return (APP_BASE || '').replace(/\/+$/, ''); }
        })();

        window.openPVById = async function (participantId, tab) {
            if (!participantId) return;

            const params = new URLSearchParams();
            params.set('modal', '1');
            if (tab) params.set('tab', tab);

            const url = APP_BASE + '/participants/view/' + encodeURIComponent(participantId) + '?' + params.toString();

            const container =
                document.querySelector('#pvModalBody .pvm-shell') ||
                document.querySelector('.pvm-shell');

            const res = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                },
                credentials: 'same-origin'
            });

            const html = await res.text();
            if (!res.ok || !html) {
                console.warn('[openPVById] failed to reload participant modal', res.status, html.slice(0, 200));
                return;
            }

            const tmp = document.createElement('div');
            tmp.innerHTML = html;
            const freshShell = tmp.querySelector('.pvm-shell');

            if (container && freshShell) {
                container.replaceWith(freshShell);
            } else if (container) {
                container.innerHTML = html;
            }

            if (tab) {
                const btn = document.querySelector('.pvm-tab[data-tab="' + tab + '"]');
                if (btn) btn.click();
            }
        };


        function pvRefreshCurrentWithFallback(){
            const shell = document.querySelector('#pvModalBody .pvm-shell');
            const before = shell ? shell.innerHTML : '';
            let usedPartial = false;
            const pidEl = document.querySelector('#pvModalBody .pvm-shell');
            const pid   = pidEl?.getAttribute('data-participant-id') || '';
            const active = document.querySelector('#pvModalBody [data-tab].is-active');
            const tab = active?.getAttribute('data-tab') || '';

            if (pid && typeof window.openPVById === 'function') {
                usedPartial = true;
                try { window.openPVById(pid, tab || undefined); } catch (_) {}
            }

            setTimeout(()=> {
                const nowShell = document.querySelector('#pvModalBody .pvm-shell');
                const after = nowShell ? nowShell.innerHTML : '';
                if (!nowShell || before === after) {
                    if (!usedPartial) { location.reload(); }
                    else { location.reload(); }
                }
            }, 600);
        }

        async function postComplete(url, statusValue){
            const form = new URLSearchParams();
            form.set('status', statusValue || 'done');

            // Copy ?back=... from the URL into the POST body as well (some stacks ignore query on POST)
            try {
                const u = new URL(url, window.location.origin);
                const backParam = u.searchParams.get('back');
                if (backParam) form.set('back', backParam);
            } catch (_) {}

            const res = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': CSRF,
                    'Accept': 'application/json, text/html;q=0.9, */*;q=0.1'
                },
                body: form
            });

            const ct = res.headers.get('content-type') || '';
            if (ct.includes('application/json')) {
                return await res.json();
            }
            return { success: res.ok, redirect: res.redirected ? res.url : null };
        }

        document.addEventListener('click', async function(e){
            const btn = e.target.closest?.('.js-complete-activity, .js-complete-goal');
            if (!btn) return;

            if (e.__completeHandled) return;
            e.__completeHandled = true;

            if (window.__COMPLETE_CLICK_LOCK__) { e.preventDefault(); return; }
            window.__COMPLETE_CLICK_LOCK__ = true;
            setTimeout(()=>{ window.__COMPLETE_CLICK_LOCK__ = false; }, 350);

            e.preventDefault();
            e.stopImmediatePropagation?.();

            const isGoal = btn.classList.contains('js-complete-goal');

            const url = isGoal
                ? (GOAL_UPDATE_BASE + encodeURIComponent(btn.getAttribute('data-goal-id') || ''))
                : (btn.getAttribute('data-url') || '');

            const title = isGoal
                ? (btn.getAttribute('data-goal-title') || '')
                : (btn.getAttribute('data-title') || '');

            const askMsg = title
                ? (isGoal
                        ? <?= json_encode(__('Mark goal “{0}” as Completed?', '___'), JSON_UNESCAPED_UNICODE) ?>.replace('___', title)
                        : <?= json_encode(__('Mark activity “{0}” as Completed?', '___'), JSON_UNESCAPED_UNICODE) ?>.replace('___', title)
                )
                : (isGoal
                        ? <?= json_encode(__('Mark this goal as Completed?'), JSON_UNESCAPED_UNICODE) ?>
                        : <?= json_encode(__('Mark this activity as Completed?'), JSON_UNESCAPED_UNICODE) ?>
                );

            if (!url) return;

            const doComplete = async () => {
                try {
                    const data = await postComplete(url, 'done');

                    if (!isGoal) {
                        try {
                            document.dispatchEvent(new CustomEvent('activity:completed', {
                                detail: { activityId: data?.activity_id || null, title }
                            }));
                        } catch (err) {
                            console.warn('[activity:completed listener error]', err);
                        }
                    }

                    if (isGoal) {
                        let target = data && data.redirect ? String(data.redirect) : '';

                        if (!target) {

                            target = APP_BASE_PATH + '/participants';
                        }

                        if (target.indexOf('#') !== -1) {
                            target = target.split('#')[0];
                        }

                        window.location.href = target;
                        return;
                    }

                    if (data.redirect) {
                        window.handleAppRedirect(data.redirect);
                    } else {
                        const shell = document.querySelector('#pvModalBody .pvm-shell, .pvm-shell');
                        const pid = shell && shell.getAttribute('data-participant-id');
                        const activeTabEl = document.querySelector('#pvModalBody .pvm-tab.is-active, .pvm-tab.is-active');
                        const tab = (activeTabEl && activeTabEl.getAttribute('data-tab')) || 'goals';

                        if (pid) {
                            const target = APP_BASE + '/participants#pv/' + encodeURIComponent(pid) + '/' + tab;
                            window.location.href = target;
                            setTimeout(function () {
                                try { window.location.reload(); } catch (e) {}
                            }, 40);
                        } else {
                            pvRefreshCurrentWithFallback();
                        }
                    }

                } catch (err) {
                    console.error('[complete-activity-or-goal]', err);
                    emitGlobalToast('error', (err?.message || 'Error'));
                    alert('Update failed: ' + (err?.message || 'Unknown'));
                }
            };


            if (window.appConfirm && typeof window.appConfirm === 'function') {
                const cfg = {
                    title: isGoal
                        ? <?= json_encode(__('Confirm goal completion')) ?>
                        : <?= json_encode(__('Confirm completion')) ?>,
                    message: askMsg,
                    okText: isGoal
                        ? <?= json_encode(__('Complete goal')) ?>
                        : <?= json_encode(__('Complete')) ?>,
                    onOk: doComplete,
                    onConfirm: doComplete,
                    ok: doComplete
                };

                const maybePromise = window.appConfirm(cfg);
                if (maybePromise && typeof maybePromise.then === 'function') {
                    maybePromise.then((res) => {
                        if (res !== false) doComplete();
                    });
                }
            } else {
                showNiceConfirm({
                    title: isGoal
                        ? <?= json_encode(__('Confirm goal completion')) ?>
                        : <?= json_encode(__('Confirm completion')) ?>,
                    message: askMsg,
                    okText: isGoal
                        ? <?= json_encode(__('Complete goal')) ?>
                        : <?= json_encode(__('Complete')) ?>,
                    cancelText: <?= json_encode(__('Cancel')) ?>
                }).then((ok) => { if (ok) doComplete(); });
            }
        }, true);
    })();
</script>

<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(el);
            else if (typeof MS.open==='function') MS.open(el);
            else if (el) el.style.display='flex';
        }
        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src){ s.src = old.src; s.async = false; document.body.appendChild(s); }
                else { s.text = old.textContent || ''; document.body.appendChild(s); }
            });
        }

        window.__ACT_ADD_INFLIGHT__ = window.__ACT_ADD_INFLIGHT__ || false;
        window.__ACT_ADD_CLICK_LOCK__ = window.__ACT_ADD_CLICK_LOCK__ || false;

        async function openActivityAddModal(params){
            if (window.__ACT_ADD_INFLIGHT__) return;
            window.__ACT_ADD_INFLIGHT__ = true;

            document.getElementById('activityAddModal')?.remove();

            const addBase = <?= json_encode($this->Url->build(['controller'=>'Activities','action'=>'add']), JSON_UNESCAPED_SLASHES) ?>;
            const view = encodeURIComponent(params?.view || 'cards');
            const pid  = Number(params?.participant || 0) || 0;
            const gid  = Number(params?.goal || 0) || 0;
            const backUrl = encodeURIComponent(window.location.href);
            const qs = [
                'modal=1',
                'view=' + view,
                pid ? ('participant_id=' + pid) : '',
                gid ? ('goal_id=' + gid) : '',
                'redirect=' + backUrl,
                'back=' + backUrl
            ].filter(Boolean).join('&');
            const url = addBase + (addBase.includes('?') ? '&' : '?') + qs;

            try{
                const r = await fetch(url, { headers:{'X-Requested-With':'XMLHttpRequest','Accept':'text/html'}, credentials:'same-origin' });
                const html = await r.text();
                if(!r.ok || !html) throw new Error('HTTP '+r.status);

                const tmp = document.createElement('div'); tmp.innerHTML = html.trim();
                const modal = tmp.querySelector('#activityAddModal');
                if(!modal) throw new Error('Modal HTML not found (#activityAddModal)');

                modal.setAttribute('data-remove-on-close','true');
                document.body.appendChild(modal);
                runScripts(tmp); runScripts(modal);

                if (typeof window.initActivityAddModal === 'function') {
                    try { window.initActivityAddModal(modal); } catch(e){ console.warn(e); }
                }
                msOpen(modal);
            } catch (err){
                console.error('[AddActivityModal] load failed:', err);
                const fallback = addBase + (addBase.includes('?') ? '&' : '?')
                    + (pid?('participant_id='+pid+'&'):'') + (gid?('goal_id='+gid+'&'):'') + 'back=' + encodeURIComponent(window.location.href);
                window.location.assign(fallback);
            } finally {
                setTimeout(()=>{ window.__ACT_ADD_INFLIGHT__ = false; }, 250);
            }
        }

        if (!window.__ACT_ADD_HANDLER_BOUND__) {
            window.__ACT_ADD_HANDLER_BOUND__ = true;

            document.addEventListener('click', function(e){
                const btn = e.target.closest && e.target.closest('.js-open-activity-add');
                if (!btn) return;

                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

                if (window.__ACT_ADD_CLICK_LOCK__) { e.preventDefault(); e.stopImmediatePropagation?.(); return; }
                window.__ACT_ADD_CLICK_LOCK__ = true;
                setTimeout(()=>{ window.__ACT_ADD_CLICK_LOCK__ = false; }, 300);

                e.preventDefault();
                e.stopPropagation();

                const reenable = (()=>{
                    const prev = btn.getAttribute('aria-disabled');
                    btn.setAttribute('aria-disabled','true');
                    btn.style.pointerEvents = 'none';
                    return ()=>{ if (prev===null) btn.removeAttribute('aria-disabled'); else btn.setAttribute('aria-disabled', prev);
                        btn.style.pointerEvents = ''; };
                })();

                openActivityAddModal({
                    view: btn.getAttribute('data-view') || 'cards',
                    participant: btn.getAttribute('data-participant') || '0',
                    goal: btn.getAttribute('data-goal') || '0'
                }).finally(reenable);
            }, true);
        }
    })();
</script>

<script>
    (function(){
        const PU_VIEW_BASE = <?= json_encode($this->Url->build(['controller' => 'ProgressUpdates', 'action' => 'view'], ['escape' => false])) ?> + '/';

        async function fetchAndOpenModal(url, modalIdCandidates){
            modalIdCandidates.forEach(id => document.getElementById(id)?.remove());

            const res = await fetch(url, {
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html'},
                credentials: 'same-origin'
            });
            const html = await res.text();
            if(!res.ok || !html) throw new Error('HTTP ' + res.status);

            const tmp = document.createElement('div');
            tmp.innerHTML = html.trim();

            const modal = modalIdCandidates
                .map(id => tmp.querySelector('#'+id))
                .find(el => !!el) || tmp.querySelector('[role="dialog"]');

            if(!modal) throw new Error('Modal HTML not found in response');

            modal.setAttribute('data-remove-on-close','true');
            document.body.appendChild(modal);

            tmp.querySelectorAll('script').forEach(old=>{
                const s=document.createElement('script');
                [...old.attributes].forEach(a=>s.setAttribute(a.name,a.value));
                s.text = old.textContent || '';
                document.body.appendChild(s);
            });

            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(modal);
            else if (typeof MS.open==='function') MS.open(modal);
            else modal.style.display='flex';
        }

        function swapRowToView(row, viewUrl) {
            if (!row) return;

            const right = row.querySelector('.act-row__right');
            if (right) {
                right.innerHTML = '';
                const a = document.createElement('a');
                a.className = 'btn rf-btn js-open-shift-view';
                a.href = viewUrl || '#';
                a.setAttribute('aria-haspopup', 'dialog');
                a.textContent = <?= json_encode(__('View Shift Note')) ?>;
                right.appendChild(a);
            }

            const status = (row.getAttribute('data-status') || '').toLowerCase();
            const doneLike = status === 'done' || status === 'completed';
            if (doneLike) {
                const pill = row.querySelector('.pill');
                if (pill) pill.textContent = <?= json_encode(__('Completed')) ?>;
            }

            if (doneLike) {
                row.setAttribute('data-status', 'done');
            }
        }

        function isDoneStatus(row) {
            const s = (row.getAttribute('data-status') || '').toLowerCase();
            return s === 'done' || s === 'completed';
        }

        function normalizeExistingShiftButtons() {
            document.querySelectorAll('.act-row').forEach(row => {
                if (!isDoneStatus(row)) return;

                const existingView =
                    row.querySelector('a.js-open-shift-view') ||
                    row.querySelector('a[href*="/activities/viewShiftNote"]') ||
                    row.querySelector('a[href*="/progress-updates/view/"]');

                if (existingView) {
                    swapRowToView(row, existingView.getAttribute('href'));
                    return;
                }

                const pid = row.getAttribute('data-progress-id');
                if (pid && /^\d+$/.test(pid)) {
                    swapRowToView(row, PU_VIEW_BASE + pid);
                }
            });
        }

        normalizeExistingShiftButtons();

        document.addEventListener('click', async function(e){
            const addBtn  = e.target.closest?.('.js-open-shift-add');
            const viewBtn = e.target.closest?.('.js-open-shift-view');
            if (!addBtn && !viewBtn) return;

            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

            const href = (addBtn || viewBtn).getAttribute('href');

            if (viewBtn) {
                e.preventDefault();
                window.location.assign(href);
                return;
            }

            e.preventDefault();
            try{
                await fetchAndOpenModal(href, [
                    'shiftNoteAddModal',
                    'view_shift_note_modal',
                    'shiftNoteModal',
                    'shiftNoteViewModal',
                    'activityNoteModal'
                ]);
            }catch(err){
                console.error('[ShiftNoteModal]', err);
                window.location.assign(href);
            }
        }, true);

        if (window.__SHIFT_CREATED_HANDLER_BOUND__ === 'pvm-shift-handler-v5') {
        } else {
            window.__SHIFT_CREATED_HANDLER_BOUND__ = 'pvm-shift-handler-v5';

            const EVENT_NAMES = [
                'shift-note:created',
                'shiftNote:created',
                'progress-update:created',
                'progressUpdate:created',
                'activity:created',
                'activity:added',
                'activity:saved'
            ];

            const APP_BASE = <?= json_encode($this->Url->build('/', ['escape' => false])) ?>.replace(/\/+$/, '');

            function detectPageContext() {
                const path = location.pathname.replace(/\/+$/, '');
                if (path.indexOf('/participants') === 0) return 'participants';
                if (path.indexOf('/activities') === 0) return 'activities';
                if (
                    path.indexOf('/ndis-goals') === 0 ||
                    path.indexOf('/ndisgoal') === 0 ||
                    path.indexOf('/ndis_goals') === 0
                ) return 'ndisgoals';
                return 'other';
            }

            function forceReloadSamePlace(target) {
                const currentNoOrigin = location.pathname + location.search + location.hash;
                const targetNoOrigin  = target.replace(location.origin, '');
                if (currentNoOrigin === targetNoOrigin) {
                    setTimeout(function () { location.reload(); }, 30);
                } else {
                    window.location.href = target;
                }
            }

            const handler = function (e) {
                const d = e.detail || {};

                e.preventDefault();

                const activityId =
                    d.activityId ||
                    d.activity_id ||
                    d.activityID ||
                    (d.activity && d.activity.id) ||
                    null;

                let viewUrl =
                    d.viewUrl ||
                    d.view_url ||
                    null;

                if (!viewUrl && d.progress_update_id) {
                    viewUrl = PU_VIEW_BASE + d.progress_update_id;
                }

                if (activityId) {
                    const row = document.querySelector('.act-row[data-activity-id="' + activityId + '"]');
                    if (row && typeof swapRowToView === 'function') {
                        swapRowToView(row, viewUrl || '#');
                    }
                }

                emitGlobalToast('success', <?= json_encode(__('Saved successfully.')) ?>);

                const redirect = d.redirect || d.redirectUrl || null;
                if (redirect) {
                    if (typeof window.handleAppRedirect === 'function') {
                        window.handleAppRedirect(redirect);
                    } else {
                        const tgt = redirect.startsWith('/') ? (APP_BASE + redirect) : redirect;
                        forceReloadSamePlace(tgt);
                    }
                    return;
                }

                const context = d.context || detectPageContext();

                if (context === 'participants') {
                    const shell = document.querySelector('#pvModalBody .pvm-shell, .pvm-shell');
                    const pid   = shell && shell.getAttribute('data-participant-id');
                    if (pid) {
                        const activeTabEl = document.querySelector('#pvModalBody .pvm-tab.is-active, .pvm-tab.is-active');
                        const tab = (activeTabEl && activeTabEl.getAttribute('data-tab')) || 'goals';
                        const target = APP_BASE + '/participants#pv/' + encodeURIComponent(pid) + '/' + tab;
                        forceReloadSamePlace(target);
                        return;
                    }
                    location.reload();
                    return;
                }

                if (context === 'activities') {
                    location.reload();
                    return;
                }

                if (context === 'ndisgoals') {
                    location.reload();
                    return;
                }

                location.reload();
            };

            EVENT_NAMES.forEach(function (name) {
                document.addEventListener(name, handler);
            });
        }
    })();
</script>

<script>
    (function () {
        if (window.__PVM_EVENT_DEBUG__) return;
        window.__PVM_EVENT_DEBUG__ = true;

        const WATCH = [
            'shift-note:created',
            'shiftNote:created',
            'progress-update:created',
            'progressUpdate:created',
            'activity:created',
            'activity:added',
            'activity:saved'
        ];

        console.log('[PVM-DBG] event sniffer attached. Will log:', WATCH);

        WATCH.forEach((name) => {
            document.addEventListener(name, function (e) {
                const shell = document.querySelector('#pvModalBody .pvm-shell, .pvm-shell');
                const pid   = shell && shell.getAttribute('data-participant-id');
                const activeTabEl = document.querySelector('#pvModalBody .pvm-tab.is-active, .pvm-tab.is-active');
                const tab = activeTabEl && activeTabEl.getAttribute('data-tab');

                console.log(
                    '%c[PVM-DBG] event → ' + name,
                    'background: #222; color: #0f0; padding:2px 4px;',
                    {
                        detail: e.detail,
                        participantIdOnScreen: pid || null,
                        tabOnScreen: tab || null,
                        location: window.location.href,
                        hash: window.location.hash
                    }
                );
            }, true);
        });
    })();
</script>

<script>
    (function(){
        if (window.showNiceConfirm) return;

        window.showNiceConfirm = function({title, message, okText='OK', cancelText='Cancel'}) {
            return new Promise((resolve) => {
                const overlay = document.createElement('div');
                overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;z-index:5000;';
                const box = document.createElement('div');
                box.style.cssText = 'background:#fff;border-radius:12px;min-width:320px;max-width:90vw;padding:16px;box-shadow:0 10px 30px rgba(0,0,0,.2);';
                box.innerHTML = `
        <div style="font-weight:800;font-size:1.2rem;margin-bottom:8px;">${title || 'Confirm'}</div>
        <div style="margin-bottom:14px;color:#374151;">${message || ''}</div>
        <div style="display:flex;gap:8px;justify-content:flex-end;">
          <button type="button" data-act="cancel" class="btn rf-btn">${cancelText}</button>
          <button type="button" data-act="ok" class="btn rf-btn primary">${okText}</button>
        </div>`;
                overlay.appendChild(box);
                document.body.appendChild(overlay);

                function close(v){ try{ document.body.removeChild(overlay); }catch(_){} resolve(v); }
                overlay.addEventListener('click', (e)=>{ if(e.target===overlay) close(false); });
                box.querySelector('[data-act="cancel"]').addEventListener('click', ()=> close(false));
                box.querySelector('[data-act="ok"]').addEventListener('click', ()=> close(true));
            });
        };
    })();
</script>









