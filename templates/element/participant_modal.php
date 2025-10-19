<?php
$csrf = (string)($this->request->getAttribute('csrfToken') ?? '');
$allGuardians = $allGuardians ?? [];

$fullName = trim(($participant->first_name ?? '') . ' ' . ($participant->last_name ?? ''));
$dobText  = $participant->date_of_birth ? $participant->date_of_birth->i18nFormat('dd MMM yyyy') : '—';
$goals    = $participant->ndis_goals ?? [];

$identity = $this->request->getAttribute('identity');
$role = strtolower((string)($identity?->get('role') ?? ''));

$roleKey = preg_replace('/[^a-z]/', '', $role);

// goal status pill
$statusClass = function($s){
    return match($s){
        'completed'   => 'chip chip-green',
        'in_progress' => 'chip chip-blue',
        'on_hold'     => 'chip chip-grey',
        'planned'     => 'chip chip-red',
        default       => 'chip chip-grey',
    };
};

// activity status label (pretty) + class (for small pill)
$prettyStatus = function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done'        => __('Completed'),
        'cancelled'   => __('Cancelled'),
        'on_hold'     => __('On Hold'),
        default       => (string)$s,
    };
};
$actStatusClass = fn(?string $s): string =>
    'st-' . preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$s));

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

        <?php if ($roleKey === 'admin'): ?> <!-- 只有 admin 能看到 Connections 按钮 -->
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
                    $total = (int)($g->total_milestones ?? 0);
                    $done  = (int)($g->completed_milestones ?? 0);
                    $pct   = $total > 0 ? max(0, min(100, (int)round($done * 100 / $total)))
                        : (($g->status === 'completed') ? 100 : 0);
                    $gid   = (int)$g->id;
                    $acts  = $activitiesByGoal[$gid] ?? [];
                    $actCount = is_array($acts) ? count($acts)
                        : (method_exists($acts, 'count') ? (int)$acts->count() : count((array)$acts));
                    $hasActs = $actCount > 0;
                    $showOnDash = (bool)($g->show_on_dashboard ?? false);
                    $viewUrl = $this->Url->build(['controller'=>'NdisGoals','action'=>'view',$g->id]);
                    $endpoint = $this->Url->build([
                        'prefix'     => false,
                        'controller' => 'NdisGoals',
                        'action'     => 'toggleDashboard',
                        (int)$g->id
                    ], ['_full' => true]);
                    ?>
                    <article class="pvm-goal">
                        <div class="pvm-goal-top">
                            <a class="pvm-goal-title-link" href="<?= $viewUrl ?>">
                                <div class="pvm-goal-title"><?= h($g->title ?: __('Goal')) ?></div>
                            </a>
                            <div class="pvm-goal-right">
                                <?php if ($roleKey === 'admin'): ?>
                                    <label class="dash-toggle" title="<?= h(__('Show this goal on participant dashboard')) ?>">
                                        <input
                                            type="checkbox"
                                            class="js-toggle-dashboard"
                                            data-goal-id="<?= (int)$g->id ?>"
                                            data-endpoint="<?= h($endpoint) ?>"
                                            <?php if ($showOnDash): ?>checked<?php endif; ?>
                                            aria-label="<?= h(__('Show on participant dashboard')) ?>">
                                        <span class="dash-toggle-text"><?= __('Show on participant dashboard') ?></span>
                                    </label>
                                <?php endif; ?>

                                <span class="<?= $statusClass($g->status) ?>"><?= h($g->status_label ?? ucfirst((string)$g->status)) ?></span>

                                <a class="pvm-goal-arrow" href="<?= $viewUrl ?>" aria-label="<?= h(__('View goal')) ?>">
                                    <span class="pvm-open" aria-hidden="true">›</span>
                                </a>
                            </div>
                        </div>

                        <div class="pvm-progress">
                            <div class="pvm-bar"><span style="width:<?= $pct ?>%"></span></div>
                        </div>
                    </article>

                    <div class="pvm-goal-acts">
                        <div class="pvm-goal-acts__head">
                            <h4 class="sub-title" style="margin:0;"><?= __('Recent activities') ?></h4>
                            <div class="goal-actions">
                                <?php if ($roleKey !== 'guardian'): ?>
                                    <?= $this->Html->link(
                                        __('New Activity'),
                                        ['controller'=>'Activities','action'=>'add','?' => [
                                            'modal'   => 1,
                                            'goal_id' => $gid,
                                            'view'    => 'cards',
                                            'back'    => $this->request->getRequestTarget(), // graceful fallback
                                        ]],
                                        [
                                            'class'          => 'btn rf-btn primary js-open-activity-add',
                                            'data-view'      => 'cards',
                                            'data-participant' => (int)$participant->id,
                                            'data-goal'        => (int)$gid,
                                            'aria-haspopup'     => 'dialog',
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
                                    $labelPretty = $prettyStatus($a->status ?? '');
                                    $updateUrl   = $this->Url->build(['controller' => 'Activities', 'action' => 'updateStatus', $a->id]);
                                    ?>
                                    <li class="pvm-act-li">
                                        <span class="pill <?= h($actStatusClass($a->status ?? '')) ?>">
                                            <?= h($labelPretty) ?>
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

                                        <?php if ($roleKey !== 'guardian'): ?>
                                            <span class="muted" style="margin-left:10px;"><?= __('Update status') ?>:</span>
                                            <select
                                                class="form-select status-dropdown"
                                                data-id="<?= (int)$a->id ?>"
                                                data-url="<?= $updateUrl ?>"
                                                aria-label="<?= h(__('Change status for {0}', $a->title ?: ('ACT-'.$a->id))) ?>"
                                                style="min-width:160px;margin-left:6px;">
                                                <option value="scheduled"   <?= $a->status==='scheduled'   ? 'selected' : '' ?>><?= __('Scheduled') ?></option>
                                                <option value="in_progress" <?= $a->status==='in_progress' ? 'selected' : '' ?>><?= __('In Progress') ?></option>
                                                <option value="done"        <?= $a->status==='done'        ? 'selected' : '' ?>><?= __('Completed') ?></option>
                                                <option value="cancelled"   <?= $a->status==='cancelled'   ? 'selected' : '' ?>><?= __('Cancelled') ?></option>
                                                <option value="on_hold"     <?= $a->status==='on_hold'     ? 'selected' : '' ?>><?= __('On Hold') ?></option>
                                            </select>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <?php if ($roleKey === 'admin'): ?> <!-- 只有 admin 渲染 Connections 整个分区 -->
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
    .pvm-panel[hidden]{display:none}
    .pvm-goal { margin-bottom: 12px; }

    .pvm-goal-top{ display:flex; align-items:center; gap:12px; }
    .pvm-goal-title-link{ text-decoration:none; color:inherit; flex:1; min-width:0; }
    .pvm-goal-title{ font-weight:600; }
    .pvm-goal-right{ display:flex; align-items:center; gap:12px; margin-left:8px; }
    .pvm-goal-arrow{ text-decoration:none; color:inherit; display:flex; align-items:center; }
    .pvm-open{ font-size:1.25rem; line-height:1; opacity:.7; }

    .pvm-goal-acts { padding:10px 12px 4px; border-top:1px dashed #eee; }
    .pvm-goal-acts__head{ display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;}
    .pvm-act-ul{ list-style:none; padding:0; margin:0; }
    .pvm-act-li{ display:flex; gap:8px; align-items:center; padding:6px 0; flex-wrap:wrap; }
    .pill{ padding:2px 8px; border-radius:12px; font-size:.75rem; }
    .st-in-progress{ background:#e7f3ff; }
    .st-scheduled{ background:#f0f4f8; }
    .st-done{ background:#e9f9ef; }
    .st-cancelled{ background:#fdecec; }
    .pvm-act-li .date{ color:#666; }
    .pvm-act-li .time{ color:#999; }

    .goal-actions .btn{ margin-left:6px; }

    .dash-toggle{ display:flex; align-items:center; gap:6px; font-size:.85rem; white-space:nowrap; }
    .dash-toggle input[type="checkbox"]{ transform: scale(1.05); cursor:pointer; }
    .dash-toggle-text{ opacity:.85; }

    .toast {
        position: fixed; right: 16px; bottom: 16px;
        background: #222; color: #fff; padding: 8px 12px; border-radius: 8px;
        opacity: 0; pointer-events:none; transition: opacity .2s ease-in-out;
        z-index: 9999; font-size:.85rem;
    }
    .toast.show { opacity: .95; }
    .toast.error { background: #b00020; }
</style>

<!-- Tabs + deep-link persistence -->
<script>
    (function () {
        const shell  = document.querySelector('.pvm-shell');
        const pid    = shell?.getAttribute('data-participant-id') || '';
        const tabs   = document.querySelectorAll('.pvm-tab');
        const panels = document.querySelectorAll('.pvm-panel');
        const STORE_KEY = pid ? `pvm:lastTab:${pid}` : '';

        function tabExists(tabName){
            return !!document.getElementById('pv-' + tabName);
        }

        function showTab(tabName){
            // safety: if missing (e.g., Connections hidden for SW), fallback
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

<!-- Preserve back link when opening activity -->
<script>
    (function(){
        function buildBack(){
            return location.pathname + location.search + location.hash;
        }
        function withBack(href){
            try{
                const u = new URL(href, window.location.origin);
                if (!u.origin || u.origin === window.location.origin) {
                    u.searchParams.set('back', buildBack());
                }
                return u.toString();
            }catch(e){
                return href;
            }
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

<!-- Assign guardian modal open -->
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

<!-- Assign support worker modal open -->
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

<!-- Toggle goal show_on_dashboard -->
<script>
    (function(){
        function getCsrf(){
            const m = document.querySelector('meta[name="csrfToken"]');
            return (m && m.content) || <?= json_encode($csrf) ?>;
        }
        async function postToggle(url, checked){
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': getCsrf(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ checked: !!checked })
            });
            let text = '';
            try { text = await res.clone().text(); } catch(e){}
            let data = {};
            try { data = JSON.parse(text); } catch(e){}
            if (!res.ok || data.success !== true) {
                throw new Error('HTTP ' + res.status + (text ? (' ' + text) : ''));
            }
            return data;
        }
        async function handle(el){
            const url = el.getAttribute('data-endpoint');
            if (!url) { console.warn('[toggleDashboard] missing endpoint'); return; }
            const want = !!el.checked;
            try{
                await postToggle(url, want);
            }catch(e){
                console.error('[toggleDashboard]', e);
                el.checked = !want;
                alert('Save failed: ' + e.message);
            }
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

<!-- Status dropdown handler (same behavior as Activities page) -->
<script>
    (function(){
        const csrf = <?= json_encode($csrf, JSON_UNESCAPED_SLASHES) ?>;

        function attachStatusHandlers(scope){
            (scope || document).querySelectorAll('.status-dropdown').forEach(function(sel){
                if (sel.dataset.bound === '1') return;
                sel.dataset.bound = '1';
                sel.setAttribute('data-original', sel.value);

                sel.addEventListener('mousedown', e => e.stopPropagation());
                sel.addEventListener('click',     e => e.stopPropagation());

                sel.addEventListener('change', function(){
                    const id = this.dataset.id;
                    const url = this.dataset.url;
                    const newStatus = this.value;
                    const original  = this.getAttribute('data-original') || '';
                    const label     = this.options[this.selectedIndex]?.text || newStatus;

                    const aria = this.getAttribute('aria-label') || '';
                    const subject = aria.replace(/^<?= addslashes(__('Change status for')) ?>\s*/i, '').trim();

                    const message = subject
                        ? `<?= addslashes(__('Change status for')) ?> ${subject} <?= addslashes(__('to')) ?> "${label}"?`
                        : `<?= addslashes(__('Change status to')) ?> "${label}"?`;

                    const doUpdate = async () => {
                        try {
                            const res = await fetch(url, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-Token': csrf
                                },
                                body: JSON.stringify({ status: newStatus })
                            });
                            const ct = res.headers.get('content-type') || '';
                            if (!ct.includes('application/json')) {
                                const text = await res.text();
                                throw new Error(`Non-JSON response (HTTP ${res.status}). ${text.slice(0,200)}`);
                            }
                            const data = await res.json();
                            if (!res.ok || !data?.success) {
                                throw new Error(data?.message || `HTTP ${res.status}`);
                            }
                            const next = new URL(window.location.href);
                            next.searchParams.set('flash', 'status-updated');
                            window.location.assign(next.toString());
                        } catch (err) {
                            alert('<?= addslashes(__('Update failed:')) ?> ' + (err?.message || 'Unknown'));
                            try { this.value = original; } catch (_) {}
                        }
                    };

                    const modal = document.getElementById('appConfirmModal');
                    const msgEl = document.getElementById('appConfirmText');
                    const okBtn = document.getElementById('appConfirmOk');

                    if (modal && msgEl && okBtn) {
                        msgEl.textContent = message;
                        const titleEl   = modal.querySelector('.modal-header h3');
                        const prevTitle = titleEl?.textContent;
                        const prevOkTxt = okBtn?.textContent;
                        if (titleEl) titleEl.textContent = '<?= addslashes(__('Confirm status update')) ?>';
                        if (okBtn)   okBtn.textContent   = '<?= addslashes(__('Update')) ?>';

                        const closeModal = () => { modal.style.display = 'none'; };
                        const restore = () => {
                            if (titleEl && typeof prevTitle === 'string') titleEl.textContent = prevTitle;
                            if (okBtn   && typeof prevOkTxt === 'string') okBtn.textContent   = prevOkTxt;
                            document.removeEventListener('click', onClose);
                            document.removeEventListener('keydown', onEsc);
                            okBtn?.removeEventListener('click', onOk);
                        };
                        const onClose = (ev) => {
                            if (ev.target === modal || ev.target.closest?.('[data-close-modal="appConfirmModal"]')) {
                                try { sel.value = original; } catch (_) {}
                                restore(); closeModal();
                            }
                        };
                        const onEsc = (ev) => {
                            if (ev.key === 'Escape') {
                                try { sel.value = original; } catch (_) {}
                                restore(); closeModal();
                            }
                        };
                        const onOk = async () => {
                            document.removeEventListener('click', onClose);
                            document.removeEventListener('keydown', onEsc);
                            restore(); closeModal();
                            await doUpdate();
                        };

                        document.addEventListener('click', onClose);
                        document.addEventListener('keydown', onEsc);
                        okBtn?.addEventListener('click', onOk, { once: true });
                        modal.style.display = 'flex';
                    } else {
                        if (window.confirm(message)) {
                            doUpdate();
                        } else {
                            try { this.value = original; } catch (_) {}
                        }
                    }
                });
            });
        }

        attachStatusHandlers(document);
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
        async function openActivityAddModal(params){
            document.getElementById('activityAddModal')?.remove();
            const addBase = <?= json_encode($this->Url->build(['controller'=>'Activities','action'=>'add']), JSON_UNESCAPED_SLASHES) ?>;
            const view = encodeURIComponent(params?.view || 'cards');
            const pid  = Number(params?.participant || 0) || 0;
            const gid  = Number(params?.goal || 0) || 0;
            const backUrl = encodeURIComponent(window.location.href);
            const qs = ['modal=1','view='+view, pid?('participant_id='+pid):'', gid?('goal_id='+gid):'', 'back='+backUrl]
                .filter(Boolean).join('&');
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
            }
        }
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.js-open-activity-add');
            if (!btn) return;
            if (e.metaKey || e.ctrlKey) return; // allow new tab
            e.preventDefault();
            openActivityAddModal({
                view: btn.getAttribute('data-view') || 'cards',
                participant: btn.getAttribute('data-participant') || '0',
                goal: btn.getAttribute('data-goal') || '0'
            });
        });
    })();
</script>


