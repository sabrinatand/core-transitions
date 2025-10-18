<?php
$csrf = (string)($this->request->getAttribute('csrfToken') ?? '');
$allGuardians = $allGuardians ?? [];

$fullName = trim(($participant->first_name ?? '') . ' ' . ($participant->last_name ?? ''));
$dobText  = $participant->date_of_birth ? $participant->date_of_birth->i18nFormat('dd MMM yyyy') : '—';
$goals    = $participant->ndis_goals ?? [];

// Use the name if present, otherwise "Participant"
$subject = trim($fullName) !== '' ? $fullName : __('Participant');

// Nice possessive: “James’ details” (if ends with s) vs “Sabrina’s details”
$possessive = preg_match('/s$/i', $subject) ? ($subject . '’') : ($subject . '’s');
$pageTitle  = sprintf(__('%s details'), $possessive);

// Set the <title> (layout) and optional page heading block
$this->assign('title', $pageTitle);

// If your layout prints a `page_heading` block, set it too:
$this->start('page_heading');
?>
<h1 class="topbar__title"><?= h($pageTitle) ?></h1>
<?php
$this->end();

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

echo $this->Html->css('support');
?>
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

        <?php if ($role !== 'guardian'): ?>
            <button id="tab-connections" type="button" class="pvm-tab"
                    data-tab="connections" aria-controls="pv-connections" aria-selected="false">
                <?= __('Connections') ?>
            </button>
        <?php endif; ?>
    </aside>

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

                <?php if ($role === 'admin'): ?>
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
                    $total = (int)($g->total_milestones ?? 0);
                    $done  = (int)($g->completed_milestones ?? 0);
                    $pct   = $total > 0 ? max(0, min(100, (int)round($done * 100 / $total)))
                        : (($g->status === 'completed') ? 100 : 0);
                    $gid   = (int)$g->id;
                    $acts  = $activitiesByGoal[$gid] ?? [];
                    $actCount = is_array($acts) ? count($acts)
                        : (method_exists($acts, 'count') ? (int)$acts->count() : count((array)$acts));
                    $hasActs = $actCount > 0;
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

                    <div class="pvm-goal-acts">
                        <div class="pvm-goal-acts__head">
                            <h4 class="sub-title" style="margin:0;"><?= __('Recent activities') ?></h4>
                            <div class="goal-actions">
                                <?php if ($role !== 'guardian'): ?>
                                    <?= $this->Html->link(
                                        __('New Activity'),
                                        ['controller'=>'Activities','action'=>'add','?' => ['goal_id'=>$gid,'view'=>'cards']],
                                        [
                                            'class'=>'btn rf-btn primary js-new-activity',
                                            'data-participant-id' => (int)$participant->id,
                                        ]
                                    ) ?>
                                <?php endif; ?>

                                <?php if ($hasActs): ?>
                                    <?= $this->Html->link(
                                        __('View'),
                                        ['controller'=>'Activities','action'=>'index','?' => ['goal_id'=>$gid,'view'=>'cards']],
                                        ['class'=>'btn rf-btn', 'aria-label'=>__('View activities for this goal')]
                                    ) ?>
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
                                        <a class="title js-activity-view" href="<?= $this->Url->build(['controller'=>'Activities','action'=>'view',$a->id]) ?>">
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
                        <?php foreach ($guardianRows as $g): ?>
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
                            <li class="sw-item" data-swid="<?= (int)$s['id'] ?>">
                                <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$s['id']]) ?>">
                                    <span class="pvm-person-name"><?= h($s['name'] ?: $s['email']) ?></span>
                                    <?php if (!empty($s['email'])): ?><span class="pvm-person-email"><?= h($s['email']) ?></span><?php endif; ?>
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
    .pvm-panel[hidden]{display:none}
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
    /* tabs: keep last tab per participant + sync hash */
    (function(){
        const shell  = document.querySelector('.pvm-shell');
        const pid    = shell?.getAttribute('data-participant-id') || '';
        const tabs   = document.querySelectorAll('.pvm-tab');
        const panels = document.querySelectorAll('.pvm-panel');
        const STORE_KEY = pid ? `pvm:lastTab:${pid}` : '';

        function showTab(tabName){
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
            if (m && m[2]) return m[2].toLowerCase();
            if (STORE_KEY) {
                try {
                    const saved = sessionStorage.getItem(STORE_KEY);
                    if (saved) return saved;
                }catch(e){}
            }
            return 'overview';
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
        function buildBack(){
            return location.pathname + location.search + location.hash;
        }
        function withBack(href){
            const u = new URL(href, window.location.origin);
            if (!u.origin || u.origin === window.location.origin) {
                u.searchParams.set('back', buildBack());
            }
            return u.toString();
        }

        document.addEventListener('click', function(e){
            // New Activity
            const newBtn = e.target.closest('a.js-new-activity');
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

            // Activity 标题
            const a = e.target.closest('a.js-activity-view');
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
            const btn = e.target.closest('.js-open-assign-guardian');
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
            const btn = e.target.closest('.js-open-assign-sw');
            if (!btn) return;
            openSWAssign(btn.getAttribute('data-participant-id'), btn.getAttribute('data-participant-name') || '');
        });
    })();
</script>
