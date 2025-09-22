<?php
/**
 * View: participants_modal
 *
 * Renders the participant detail (for the modal) and integrates the
 * /templates/element/assign_guardian_modal.php popup so clicking
 * “Connect guardian” opens that element-bound modal.
 *
 * Expects (from controller action that renders the modal):
 * - \App\Model\Entity\Participant $participant
 * - array<int,array{id:int,label:string}> $allGuardians  (for the combobox)
 *
 * NOTE: Do NOT include the assign_guardian_modal element here.
 *       It must be included once on the host page (participants index)
 *       to avoid double-binding/const re-declare issues.
 */

$csrf = (string)($this->request->getAttribute('csrfToken') ?? '');
$allGuardians = $allGuardians ?? []; // keep empty-safe

$fullName = trim(($participant->first_name ?? '') . ' ' . ($participant->last_name ?? ''));
$dobText  = $participant->date_of_birth ? $participant->date_of_birth->i18nFormat('dd/MM/yyyy') : '—';
$goals    = $participant->ndis_goals ?? [];

$statusClass = function($s){
    return match($s){
        'completed'   => 'chip chip-green',
        'in_progress' => 'chip chip-blue',
        'on_hold'     => 'chip chip-grey',
        'planned'     => 'chip chip-red',
        default       => 'chip chip-grey',
    };
};

// helpers to normalize related lists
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

echo $this->Html->css('support');
?>

<div class="pvm-shell">

    <aside class="pvm-side" role="tablist">
        <button id="tab-overview"    type="button" class="pvm-tab is-active"
                data-tab="overview"   aria-controls="pv-overview"    aria-selected="true">Overview</button>

        <button id="tab-goals"       type="button" class="pvm-tab"
                data-tab="goals"      aria-controls="pv-goals"       aria-selected="false">Goals</button>

        <button id="tab-connections" type="button" class="pvm-tab"
                data-tab="connections" aria-controls="pv-connections" aria-selected="false">Connections</button>
    </aside>



    <main class="pvm-main">
        <section id="pv-overview"    class="pvm-panel">
            <?php
            $fullName = trim(($participant->first_name ?? '') . ' ' . ($participant->last_name ?? ''));
            $dobText  = $participant->date_of_birth ? $participant->date_of_birth->i18nFormat('dd MMM yyyy') : '—';
            ?>
            <header class="pv-head">
                <div class="pv-avatar" aria-hidden="true">
                    <?= strtoupper(mb_substr($participant->first_name ?: ($participant->last_name ?: $fullName), 0, 1)) ?>
                </div>
                <div>
                    <h2 class="pv-title"><?= h($fullName ?: __('Participant')) ?></h2>
                    <div class="pv-sub"><?= __('Date of Birth') ?>: <?= h($dobText) ?></div>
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
        <section id="pv-goals"       class="pvm-panel" hidden>
            <div class="pvm-right-head">
                <h3 class="pvm-sec"><?= __('Goals') ?></h3>
                <?= $this->Html->link(
                    $this->Html->image('plus.png', ['alt'=>'', 'class'=>'pvm-plus']),
                    ['controller'=>'NdisGoals','action'=>'add','?' => ['participant_id'=>$participant->id]],
                    ['escape'=>false, 'class'=>'pvm-add', 'title'=>__('Add Goal'), 'aria-label'=>__('Add Goal')]
                ) ?>
            </div>

            <?php if (empty($participant->ndis_goals)): ?>
                <div class="empty muted"><?= __('No goals yet.') ?></div>
            <?php else: ?>
                <?php foreach ($participant->ndis_goals as $g):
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
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section id="pv-connections" class="pvm-panel" hidden>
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
                        <li>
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

            <h3 class="pvm-conn-title" style="margin-top:16px;"><?= __('Support Worker') ?></h3>

            <?php if (empty($supportRows)): ?>
                <div class="pvm-note muted"><?= __('No support worker connected') ?></div>
                <?= $this->Html->link(
                    __('Connect support worker'),
                    ['controller'=>'ParticipantSupportWorkers','action'=>'add','?' => ['participant_id'=>$participant->id]],
                    ['class'=>'btn rf-btn pvm-connect-btn']
                ) ?>
            <?php else: ?>
                <ul class="pvm-people">
                    <?php foreach ($supportRows as $s): ?>
                        <li>
                            <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$s['id']]) ?>">
                                <span class="pvm-person-name"><?= h($s['name'] ?: $s['email']) ?></span>
                                <?php if (!empty($s['email'])): ?><span class="pvm-person-email"><?= h($s['email']) ?></span><?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</div>
<style>
    .pvm-panel[hidden]{ display: none; }
</style>
<script>
    (function () {
        function keyFrom(btn){
            return btn.dataset.tab || (btn.getAttribute('aria-controls') || '').replace(/^pv-/, '');
        }

        function activate(shell, key) {
            const panels = shell.querySelectorAll('.pvm-panel');
            const tabs   = shell.querySelectorAll('.pvm-tab');
            const targetId = 'pv-' + key;


            tabs.forEach(t => {
                const on = (t.dataset.tab === key) ||
                    ((t.getAttribute('aria-controls')||'').replace(/^pv-/, '') === key);
                t.classList.toggle('is-active', on);
                t.setAttribute('aria-selected', on ? 'true' : 'false');
            });

            panels.forEach(p => { p.hidden = (p.id !== targetId); });
        }



        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.pvm-tab');
            if (!btn) return;
            const shell = btn.closest('.pvm-shell');
            if (!shell) return;
            e.preventDefault();
            activate(shell, keyFrom(btn));
        });

        // initial state
        document.querySelectorAll('.pvm-shell').forEach(shell => activate(shell, 'overview'));
    })();
</script>
