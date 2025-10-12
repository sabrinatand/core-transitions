<?php
/**
 * View: participants_modal — merged (ui_v2 layout + your context-aware SW opener)
 *
 * Keeps:
 *  - ui_v2 styling/structure (tabs, pvm-shell) from main
 *  - main functionality: normalizer, bridges
 *  - your improvement: SW modal opener passes context='profile' to SWCombo.resetForParticipant
 */

$csrf = (string)($this->request->getAttribute('csrfToken') ?? '');
$allGuardians = $allGuardians ?? []; // keep empty-safe

$fullName = trim(($participant->first_name ?? '') . ' ' . ($participant->last_name ?? ''));
$dobText  = $participant->date_of_birth ? $participant->date_of_birth->i18nFormat('dd MMM yyyy') : '—';
$goals    = $participant->ndis_goals ?? [];

$identity = $this->request->getAttribute('identity');
$role = strtolower((string)($identity?->get('role') ?? ''));

$statusClass = function($s){
    return match($s){
        'completed'   => 'chip chip-green',
        'in_progress' => 'chip chip-blue',
        'on_hold'     => 'chip chip-grey',
        'planned'     => 'chip chip-red',
        default       => 'chip chip-grey',
    };
};

/** ---- normalize related people ---- */
$normalizePeople = function(array $items): array {
    $out = [];
    foreach ($items as $it) {
        // Direct account
        if (isset($it->id) && (isset($it->email) || isset($it->first_name) || isset($it->last_name))) {
            $name = trim((string)($it->first_name ?? '') . ' ' . (string)($it->last_name ?? ''));
            $out[] = ['id' => (int)$it->id, 'name' => $name, 'email' => $it->email ?? null];
            continue;
        }
        // Join entity -> account
        $acc = $it->account ?? $it->guardian ?? $it->support_worker ?? null;
        if ($acc && isset($acc->id)) {
            $name = trim((string)($acc->first_name ?? '') . ' ' . (string)($acc->last_name ?? ''));
            $out[] = ['id' => (int)$acc->id, 'name' => $name, 'email' => $acc->email ?? null];
            continue;
        }
        // Flat rows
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

$guardianRows = [];
if (!empty($participant->guardians)) {
    $guardianRows = $normalizePeople((array)$participant->guardians);
} elseif (!empty($participant->guardian_participants)) {
    $guardianRows = $normalizePeople((array)$participant->guardian_participants);
}

$supportRows = [];
if (!empty($participant->support_workers)) {
    $supportRows = $normalizePeople((array)$participant->support_workers);
} elseif (!empty($participant->participant_support_workers)) {
    $supportRows = $normalizePeople((array)$participant->participant_support_workers);
}

$initial = strtoupper(mb_substr($participant->first_name ?: ($participant->last_name ?: $fullName), 0, 1));

/** Keep ui_v2 look; include main’s CSS */
echo $this->Html->css('support');
?>

<div class="pvm-shell">
    <!-- LEFT: tabs (ui_v2) -->
    <aside class="pvm-side" role="tablist" aria-label="<?= h(__('Participant sections')) ?>">
        <button id="tab-overview"    type="button" class="pvm-tab is-active"
                data-tab="overview"   aria-controls="pv-overview"    aria-selected="true">
            <?= __('Overview') ?>
        </button>

        <button id="tab-goals"       type="button" class="pvm-tab"
                data-tab="goals"      aria-controls="pv-goals"       aria-selected="false">
            <?= __('Goals') ?>
        </button>

        <?php if ($role !== 'guardian'): ?>
            <button id="tab-connections" type="button" class="pvm-tab"
                    data-tab="connections" aria-controls="pv-connections" aria-selected="false">
                <?= __('Connections') ?>
            </button>
        <?php endif; ?>
    </aside>

    <!-- RIGHT: panels -->
    <main class="pvm-main">
        <!-- Overview -->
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

        <!-- Goals -->
        <section id="pv-goals" class="pvm-panel" role="tabpanel" aria-labelledby="tab-goals" hidden>
            <div class="pvm-right-head">
                <h3 class="pvm-sec"><?= __('Goals') ?></h3>

                <?php
                $identity = $this->request->getAttribute('identity');
                $role = strtolower((string)($identity?->get('role') ?? ''));
                ?>

                <?php if ($role !== 'guardian'): ?>
                    <button
                        type="button"
                        class="pvm-add js-open-goal-add"
                        data-participant-id="<?= (int)$participant->id ?>"
                        title="<?= h(__('Add Goal')) ?>"
                        aria-label="<?= h(__('Add Goal')) ?>"
                        style="background:none;border:none;padding:0;cursor:pointer;"
                    >
                        <?= $this->Html->image('add.png', ['alt'=>'', 'class'=>'pvm-plus']) ?>
                    </button>
                <?php endif; ?>
            </div>


            <?php if (empty($goals)): ?>
                <div class="empty muted"><?= __('No goals yet.') ?></div>
            <?php else: ?>
                <?php foreach ($goals as $g):
                    $total = (int)($g->total_milestones ?? 0);
                    $done  = (int)($g->completed_milestones ?? 0);
                    $pct   = $total > 0 ? max(0, min(100, (int)round($done * 100 / $total)))
                        : (($g->status === 'completed') ? 100 : 0);
                    ?>
                    <article class="pvm-goal">
                        <a class="pvm-goal-link" href="<?= $this->Url->build(['controller'=>'NdisGoals','action'=>'view',$g->id]) ?>">
                            <div class="pvm-goal-top">
                                <div class="pvm-goal-title"><?= h($g->title ?: __('Goal')) ?></div>
                                <span class="<?= $statusClass($g->status) ?>"><?= h($g->status_label ?? ucfirst((string)$g->status)) ?></span>
                                <span class="pvm-open" aria-hidden="true">›</span>
                            </div>
                            <div class="pvm-progress">
                                <div class="pvm-bar"><span style="width:<?= $pct ?>%"></span></div>
                            </div>
                        </a>
                    </article>
                    <?php
                    $gid  = (int)$g->id;
                    $acts = $activitiesByGoal[$gid] ?? [];
                    ?>
                    <div class="pvm-goal-acts">
                        <div class="pvm-goal-acts__head">
                            <h4 class="sub-title" style="margin:0;"><?= __('Recent activities') ?></h4>
                            <?php
//                            $gid  = (int)$g->id;
//                            $acts = $activitiesByGoal[$gid] ?? [];
                            $actCount = is_array($acts)
                                ? count($acts)
                                : (method_exists($acts, 'count') ? (int)$acts->count() : count((array)$acts));
                            $hasActs = $actCount > 0;
                            ?>
                            <div class="goal-actions">
                                <?php if ($role !== 'guardian'): ?>
                                    <?= $this->Html->link(
                                        __('New Activity'),
                                        ['controller'=>'Activities','action'=>'add','?' => ['goal_id'=>$gid,'view'=>'cards']],
                                        ['class'=>'btn rf-btn primary']
                                    ) ?>
                                <?php endif; ?>

                                <?php if ($hasActs): ?>
                                    <?= $this->Html->link(
                                        __('View'),
                                        ['controller'=>'Activities','action'=>'index','?' => ['goal_id'=>$gid,'view'=>'cards']],
                                        ['class'=>'btn rf-btn', 'aria-label'=>__('View activities for this goal')]
                                    ) ?>
                                <?php else: ?>
                                    <span class="btn rf-btn is-disabled"
                                          aria-disabled="true"
                                          tabindex="-1"
                                          title="<?= h(__('No activities yet')) ?>">
                                        <?= __('View') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (count($acts) === 0): ?>
                            <div class="muted"><?= __('No activities yet for this goal.') ?></div>
                        <?php else: ?>
                            <ul class="pvm-act-ul">
                                <?php foreach ($acts as $a): ?>
                                    <?php
                                    $label = match ((string)$a->status) {
                                        'scheduled'   => __('Scheduled'),
                                        'in_progress' => __('In Progress'),
                                        'done'        => __('Completed'),
                                        'cancelled'   => __('Cancelled'),
                                        default       => (string)$a->status,
                                    };
                                    ?>
                                    <li class="pvm-act-li">
                    <span class="pill st-<?= h(preg_replace('/[^a-z0-9]+/','-', strtolower((string)$a->status))) ?>">
                        <?= h($label) ?>
                    </span>
                                        <span class="date">
                        <?= $a->activity_date ? h($a->activity_date->i18nFormat('dd MMM yyyy')) : '—' ?>
                    </span>
                                        <a class="title" href="<?= $this->Url->build(['controller'=>'Activities','action'=>'view',$a->id]) ?>">
                                            <?= h($a->title ?: ('ACT-'.$a->id)) ?>
                                        </a>
                                        <span class="time">
                        <?php if ($a->start_time || $a->finish_time): ?>
                            (<?= h(($a->start_time ?: '—') . ' – ' . ($a->finish_time ?: '—')) ?>)
                        <?php endif; ?>
                    </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
        <?php if ($role !== 'guardian'): ?>
        <!-- Connections -->
        <section id="pv-connections" class="pvm-panel" role="tabpanel" aria-labelledby="tab-connections" hidden>
            <!-- Guardians -->
            <h3 class="pvm-conn-title"><?= __('Guardian') ?></h3>

            <?php if (empty($guardianRows)): ?>
                <div class="pvm-note muted"><?= __('No guardian connected') ?></div>
                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-guardian"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>">
                    <?= __('Connect guardian') ?>
                </button>
                <ul class="pvm-people" id="list-<?= (int)$participant->id ?>"></ul>
            <?php else: ?>
                <ul class="pvm-people" id="list-<?= (int)$participant->id ?>">
                    <?php foreach ($guardianRows as $g): ?>
                        <li class="gp-item" data-gid="<?= (int)$g['id'] ?>">
                            <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$g['id']]) ?>">
                                <span class="pvm-person-name"><?= h($g['name'] ?: $g['email']) ?></span>
                                <?php if (!empty($g['email'])): ?><span class="pvm-person-email"><?= h($g['email']) ?></span><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-guardian"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>"
                    style="margin-top:8px;">
                    <?= __('Connect another guardian') ?>
                </button>
            <?php endif; ?>

            <!-- Support Workers -->
            <h3 class="pvm-conn-title" style="margin-top:16px;"><?= __('Support Worker') ?></h3>

            <?php if (empty($supportRows)): ?>
                <div class="pvm-note muted"><?= __('No support worker connected') ?></div>
                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-sw"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>">
                    <?= __('Connect support worker') ?>
                </button>
                <ul class="pvm-people" id="swlist-<?= (int)$participant->id ?>"></ul>
            <?php else: ?>
                <ul class="pvm-people" id="swlist-<?= (int)$participant->id ?>">
                    <?php foreach ($supportRows as $s): ?>
                        <li class="sw-item" data-swid="<?= (int)$s['id'] ?>">
                            <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$s['id']]) ?>">
                                <span class="pvm-person-name"><?= h($s['name'] ?: $s['email']) ?></span>
                                <?php if (!empty($s['email'])): ?><span class="pvm-person-email"><?= h($s['email']) ?></span><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-sw"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>"
                    style="margin-top:8px;">
                    <?= __('Connect another support worker') ?>
                </button>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </main>
</div>

<!-- Prevent hidden panels flashing -->
<style>.pvm-panel[hidden]{display:none}
    .pvm-goal { margin-bottom: 12px; }
    .pvm-goal-acts { padding:10px 12px 4px; border-top:1px dashed #eee; }
    .pvm-goal-acts__head{ display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;}
    .pvm-act-ul{ list-style:none; padding:0; margin:0; }
    .pvm-act-li{ display:flex; gap:8px; align-items:center; padding:6px 0; }
    .pill{ padding:2px 8px; border-radius:12px; font-size:.75rem; }
    .st-in-progress{ background:#e7f3ff; }
    .st-scheduled{ background:#f0f4f8; }
    .st-done{ background:#e9f9ef; }
    .st-cancelled{ background:#fdecec; }
    .pvm-act-li .date{ color:#666; }
    .pvm-act-li .time{ color:#999; }
    .goal-actions .btn{ margin-left:6px; }
</style>

<script>
    /** Simple tab switcher for ui_v2 layout */
    (function(){
        const tabs = document.querySelectorAll('.pvm-tab');
        const panels = document.querySelectorAll('.pvm-panel');
        tabs.forEach(btn=>{
            btn.addEventListener('click', ()=>{
                const target = btn.getAttribute('data-tab');
                tabs.forEach(b=>{ b.classList.toggle('is-active', b===btn); b.setAttribute('aria-selected', b===btn ? 'true':'false'); });
                panels.forEach(p=>{
                    const show = p.id === 'pv-'+target;
                    if (show) p.removeAttribute('hidden'); else p.setAttribute('hidden','');
                });
            });
        });
    })();
</script>

<script>
    /**
     * Bridge: open the already-loaded element modal when “Connect guardian” is clicked.
     * Requires the assign_guardian_modal element to be included once on the host page.
     */
    (function(){
        function openAssign(pid, pname){
            const m = document.getElementById('assignModal');
            if (!m) { console.warn('[assign_guardian_modal] Not found on page. Include the element on participants index.'); return; }
            if (m.parentElement !== document.body) document.body.appendChild(m);

            const pidInput = document.getElementById('am_participant_id');
            const label    = document.getElementById('am_participant_label');
            const relInput = document.getElementById('am_relationship');

            if (pidInput) pidInput.value = String(pid || '');
            if (label)    label.textContent = '<?= addslashes(__('Participant:')) ?> ' +
                (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');
            if (relInput) relInput.value = '';

            // Show modal, then prep combo
            m.style.display = 'flex';
            if (window.GuardianCombo && typeof window.GuardianCombo.resetForParticipant === 'function') {
                window.GuardianCombo.resetForParticipant(String(pid || ''));
            }
            if (window.GuardianCombo && typeof window.GuardianCombo.openInitialListForParticipant === 'function') {
                window.GuardianCombo.openInitialListForParticipant(String(pid || ''));
            }
        }

        document.addEventListener('click', (e)=>{
            const btn = e.target.closest('.js-open-assign-guardian');
            if (!btn) return;
            openAssign(btn.getAttribute('data-participant-id'), btn.getAttribute('data-participant-name') || '');
        });
    })();
</script>

<script>
    /**
     * Bridge: open the already-loaded SW element modal when “Connect support worker” is clicked.
     * Requires the assign_support_worker_modal element to be included once on the host page.
     *
     * NOTE (from your branch): pass context='profile' to SWCombo.resetForParticipant so the modal
     * renders compact list items (no chips/remove) on the participant profile.
     */
    (function(){
        function openSWAssign(pid, pname){
            const m = document.getElementById('assignSWModal');
            if (!m) { console.warn('[assign_support_worker_modal] Not found on page. Include the element on participants index.'); return; }
            if (m.parentElement !== document.body) document.body.appendChild(m);

            const pidInput = document.getElementById('psw_participant_id');
            const label    = document.getElementById('psw_participant_label');
            if (pidInput) pidInput.value = String(pid || '');
            if (label)    label.textContent = '<?= addslashes(__('Participant:')) ?> ' +
                (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');

            // *** merged behavior: pass 'profile' here ***
            if (window.SWCombo && typeof window.SWCombo.resetForParticipant === 'function') {
                window.SWCombo.resetForParticipant(String(pid || ''), 'profile');
            }
            m.style.display = 'flex';
            if (window.SWCombo && typeof window.SWCombo.openInitialListForParticipant === 'function') {
                window.SWCombo.openInitialListForParticipant(String(pid || ''));
            }
        }

        document.addEventListener('click', (e)=>{
            const btn = e.target.closest('.js-open-assign-sw');
            if (!btn) return;
            openSWAssign(btn.getAttribute('data-participant-id'), btn.getAttribute('data-participant-name') || '');
        });
    })();
</script>
