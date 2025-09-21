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

// include any page CSS you already use for this view
echo $this->Html->css('participant-view');
?>

<div class="pvm-grid">
    <aside class="pvm-left">
        <div class="pvm-avatar" aria-hidden="true"><?= h($initial) ?></div>
        <h2 class="pvm-name"><?= h($fullName ?: __('Participant')) ?></h2>
        <div class="pvm-dob"><strong><?= __('Date of Birth') ?>:</strong> <?= h($dobText) ?></div>

        <div class="pvm-field">
            <div class="pvm-field-label"><?= __('Diagnosis') ?></div>
            <div class="pvm-field-value"><?= $participant->diagnosis ? nl2br(h($participant->diagnosis)) : '—' ?></div>
        </div>

        <div class="pvm-field">
            <div class="pvm-field-label"><?= __('Notes') ?></div>
            <div class="pvm-field-value"><?= $participant->notes ? nl2br(h($participant->notes)) : '—' ?></div>
        </div>

        <!-- Guardians section -->
        <div class="pvm-field">
            <div class="pvm-field-label"><?= __('Guardians') ?></div>

            <?php if (empty($guardianRows)): ?>
                <div class="pvm-note muted"><?= __('No guardian connected') ?></div>

                <!-- This button triggers the (global) element modal -->
                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-guardian"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>"
                >
                    <?= __('Connect guardian') ?>
                </button>

                <!-- Provide empty UL so the element JS can find #list-<pid> -->
                <ul class="pvm-people" id="list-<?= (int)$participant->id ?>"></ul>

            <?php else: ?>
                <ul class="pvm-people" id="list-<?= (int)$participant->id ?>">
                    <?php foreach ($guardianRows as $g): ?>
                        <li class="gp-item" data-gid="<?= (int)$g['id'] ?>">
                            <a class="pvm-person"
                               href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$g['id']]) ?>">
                                <span class="pvm-person-name"><?= h($g['name'] ?: $g['email']) ?></span>
                                <?php if (!empty($g['email'])): ?>
                                    <span class="pvm-person-email"><?= h($g['email']) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-guardian"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>"
                    style="margin-top:8px;"
                >
                    <?= __('Connect another guardian') ?>
                </button>
            <?php endif; ?>
        </div>

        <!-- Support workers (UPDATED to mirror guardian logic) -->
        <div class="pvm-field">
            <div class="pvm-field-label"><?= __('Support Workers') ?></div>

            <?php if (empty($supportRows)): ?>
                <div class="pvm-note muted"><?= __('No support worker connected') ?></div>

                <!-- Button that triggers the (global) SW element modal -->
                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-sw"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>"
                >
                    <?= __('Connect support worker') ?>
                </button>

                <!-- Provide empty UL so the element JS can find #swlist-<pid> -->
                <ul class="pvm-people" id="swlist-<?= (int)$participant->id ?>"></ul>

            <?php else: ?>
                <ul class="pvm-people" id="swlist-<?= (int)$participant->id ?>">
                    <?php foreach ($supportRows as $s): ?>
                        <li class="sw-item" data-swid="<?= (int)$s['id'] ?>">
                            <a class="pvm-person"
                               href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$s['id']]) ?>">
                                <span class="pvm-person-name"><?= h($s['name'] ?: $s['email']) ?></span>
                                <?php if (!empty($s['email'])): ?>
                                    <span class="pvm-person-email"><?= h($s['email']) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <button
                    type="button"
                    class="btn rf-btn pvm-connect-btn js-open-assign-sw"
                    data-participant-id="<?= (int)$participant->id ?>"
                    data-participant-name="<?= h($fullName) ?>"
                    style="margin-top:8px;"
                >
                    <?= __('Connect another support worker') ?>
                </button>
            <?php endif; ?>
        </div>

    </aside>

    <main class="pvm-right">
        <div class="pvm-right-head">
            <h3 class="pvm-sec"><?= __('Goals') ?></h3>
            <?= $this->Html->link(
                $this->Html->image('plus.png', ['alt'=>'', 'class'=>'pvm-plus']),
                ['controller'=>'NdisGoals','action'=>'add','?' => ['participant_id'=>$participant->id]],
                ['escape'=>false, 'class'=>'pvm-add', 'title'=>__('Add Goal'), 'aria-label'=>__('Add Goal')]
            ) ?>
        </div>

        <?php if (empty($goals)): ?>
            <div class="empty muted"><?= __('No goals yet.') ?></div>
        <?php else: ?>
            <?php foreach ($goals as $g): ?>
                <?php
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
    </main>
</div>

<script>
    /**
     * Bridge: open the already-loaded element modal when “Connect guardian” is clicked.
     * Requires the assign_guardian_modal element to be included once on the host page.
     */
    (function(){
        const $ = (sel, root=document)=>root.querySelector(sel);

        function getAssignModal(){ return document.getElementById('assignModal'); }

        function ensureAtBodyRoot(){
            const m = getAssignModal();
            if (m && m.parentElement !== document.body) {
                document.body.appendChild(m);
            }
        }

        function openAssign(pid, pname){
            // Ensure the modal is in <body>
            const m = document.getElementById('assignModal');
            if (m && m.parentElement !== document.body) document.body.appendChild(m);
            if (!m) {
                console.warn('[assign_guardian_modal] Not found on page. Include the element on participants index.');
                return;
            }

            // Fill fields
            const pidInput = document.getElementById('am_participant_id');
            const label    = document.getElementById('am_participant_label');
            const relInput = document.getElementById('am_relationship');

            if (pidInput) pidInput.value = String(pid || '');
            if (label)    label.textContent = '<?= addslashes(__('Participant:')) ?> ' +
                (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');
            if (relInput) relInput.value = '';

            // Show modal first
            m.style.display = 'flex';

            // Then reset & open the initial list (the element code suppresses the initial outside click)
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
            const pid   = btn.getAttribute('data-participant-id');
            const pname = btn.getAttribute('data-participant-name') || '';
            openAssign(pid, pname);
        });
    })();
</script>

<script>
    /**
     * Bridge: open the already-loaded SW element modal when “Connect support worker” is clicked.
     * Requires the assign_support_worker_modal element to be included once on the host page.
     */
    (function(){
        const $ = (sel, root=document)=>root.querySelector(sel);

        function openSWAssign(pid, pname){
            // Ensure the modal is present (must be included once on the host page)
            const m = document.getElementById('assignSWModal');
            if (!m) {
                console.warn('[assign_support_worker_modal] Not found on page. Include the element on participants index.');
                return;
            }
            if (m.parentElement !== document.body) document.body.appendChild(m);

            // Fill fields
            const pidInput = document.getElementById('psw_participant_id');
            const label    = document.getElementById('psw_participant_label');
            if (pidInput) pidInput.value = String(pid || '');
            if (label)    label.textContent = '<?= addslashes(__('Participant:')) ?> ' +
                (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');

            // Reset & open initial list, then show the modal
            if (window.SWCombo && typeof window.SWCombo.resetForParticipant === 'function') {
                window.SWCombo.resetForParticipant(String(pid || ''));
            }
            m.style.display = 'flex';
            if (window.SWCombo && typeof window.SWCombo.openInitialListForParticipant === 'function') {
                window.SWCombo.openInitialListForParticipant(String(pid || ''));
            }
        }

        document.addEventListener('click', (e)=>{
            const btn = e.target.closest('.js-open-assign-sw');
            if (!btn) return;
            const pid   = btn.getAttribute('data-participant-id');
            const pname = btn.getAttribute('data-participant-name') || '';
            openSWAssign(pid, pname);
        });
    })();
</script>

