<?php
/**
 * @var \App\Model\Entity\Participant $participant
 * Expects $participant with associations like:
 * - NdisGoals
 * - (any of) Guardians / guardian_participants
 * - (any of) SupportWorkers / participant_support_workers
 */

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

$initial = strtoupper(mb_substr($participant->first_name ?: $participant->last_name ?: $fullName, 0, 1));

/**
 * Normalize guardians/support workers into a simple list:
 * [['id'=>int,'label'=>string,'email'=>string|null,'relationship'=>string|null], ...]
 */
$normalizePeople = function(array $items, string $role = ''): array {
    $out = [];
    foreach ($items as $it) {
        // Case A: direct Account entity (belongsToMany('Guardians'/'SupportWorkers'))
        if (isset($it->id) && (isset($it->email) || isset($it->first_name) || isset($it->last_name))) {
            $name = trim((string)($it->first_name ?? '') . ' ' . (string)($it->last_name ?? ''));
            $label = $name !== '' ? $name : (string)($it->email ?? '');
            $out[] = [
                'id' => (int)$it->id,
                'label' => $label,
                'email' => $it->email ?? null,
                'relationship' => $it->_joinData->relationship ?? null,
            ];
            continue;
        }

        // Case B: join entity (e.g., GuardiansParticipant / ParticipantSupportWorker)
        // Try common property names that may hold the Account
        $acc = $it->account ?? $it->guardian ?? $it->support_worker ?? null;
        if ($acc && isset($acc->id)) {
            $name  = trim((string)($acc->first_name ?? '') . ' ' . (string)($acc->last_name ?? ''));
            $label = $name !== '' ? $name : (string)($acc->email ?? '');
            $out[] = [
                'id' => (int)$acc->id,
                'label' => $label,
                'email' => $acc->email ?? null,
                'relationship' => $it->relationship ?? $it->_joinData->relationship ?? null,
            ];
            continue;
        }

        // Case C: very flat rows (fallback)
        if (isset($it->id) || isset($it->participant_id) || isset($it->account_id)) {
            $id = (int)($it->id ?? $it->account_id ?? $it->participant_id ?? 0);
            $name = trim((string)($it->first_name ?? '') . ' ' . (string)($it->last_name ?? ''));
            $label = $name !== '' ? $name : (string)($it->email ?? '');
            if ($id > 0 && $label !== '') {
                $out[] = [
                    'id' => $id,
                    'label' => $label,
                    'email' => $it->email ?? null,
                    'relationship' => $it->relationship ?? $it->_joinData->relationship ?? null,
                ];
            }
        }
    }

    // Optional: filter by role text if you pass Accounts with role; harmless if absent.
    if ($role !== '') {
        $out = array_values(array_filter($out, fn($r) => true)); // keep as-is; role filter skipped safely
    }
    return $out;
};

// Guardians: support either $participant->guardians OR $participant->guardian_participants
$guardianRows = [];
if (!empty($participant->guardians)) {
    $guardianRows = $normalizePeople((array)$participant->guardians, 'guardian');
} elseif (!empty($participant->guardian_participants)) {
    $guardianRows = $normalizePeople((array)$participant->guardian_participants, 'guardian');
}

// Support Workers: support either $participant->support_workers OR $participant->participant_support_workers
$supportRows = [];
if (!empty($participant->support_workers)) {
    $supportRows = $normalizePeople((array)$participant->support_workers, 'supportworker');
} elseif (!empty($participant->participant_support_workers)) {
    $supportRows = $normalizePeople((array)$participant->participant_support_workers, 'supportworker');
}
?>
<div class="pvm-grid">
    <aside class="pvm-left">
        <div class="pvm-avatar" aria-hidden="true"><?= $initial ?></div>
        <h2 class="pvm-name"><?= h($fullName ?: __('Participant')) ?></h2>
        <div class="pvm-dob"><strong><?= __('Date of Birth') ?>:</strong> <?= h($dobText) ?></div>

        <h3 class="pvm-sec"><?= __('Diagnosis') ?></h3>
        <div class="pvm-box"><?= $participant->diagnosis ? nl2br(h($participant->diagnosis)) : '—' ?></div>

        <h3 class="pvm-sec"><?= __('Notes') ?></h3>
        <div class="pvm-box"><?= $participant->notes ? nl2br(h($participant->notes)) : '—' ?></div>

        <!-- Guardians -->
        <h3 class="pvm-sec" style="margin-top:14px;"><?= __('Guardians') ?></h3>
        <?php if (empty($guardianRows)): ?>
            <div class="pvm-callout pvm-callout--warn">
                <span class="pvm-ico" aria-hidden="true"></span>
                <?= __('No guardian connected') ?>
            </div>
        <?php else: ?>
            <ul class="pvm-box" style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;">
                <?php foreach ($guardianRows as $g): ?>
                    <li style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <div>
                            <div><strong><?= h($g['label']) ?></strong></div>
                            <?php if (!empty($g['email'])): ?>
                                <div class="muted" style="font-size:.9rem;"><?= h($g['email']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?php if (!empty($g['relationship'])): ?>
                                <span class="chip"><?= h($g['relationship']) ?></span>
                            <?php endif; ?>
                            <?= $this->Html->link(
                                __('View'),
                                ['controller'=>'Accounts','action'=>'view',$g['id']],
                                ['class'=>'link']
                            ) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="pvm-guardian" style="margin-top:8px;">
            <?= $this->Html->link(
                __('Connect guardian'),
                ['controller'=>'GuardiansParticipants','action'=>'add','?' => ['participant_id'=>$participant->id]],
                ['class'=>'btn rf-btn']
            ) ?>
        </div>

        <!-- Support Workers -->
        <h3 class="pvm-sec" style="margin-top:16px;"><?= __('Support Workers') ?></h3>
        <?php if (empty($supportRows)): ?>
            <div class="pvm-callout pvm-callout--info">
                <span class="pvm-ico" aria-hidden="true"></span>
                <?= __('No support worker connected') ?>
            </div>
        <?php else: ?>
            <ul class="pvm-box" style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;">
                <?php foreach ($supportRows as $s): ?>
                    <li style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <div>
                            <div><strong><?= h($s['label']) ?></strong></div>
                            <?php if (!empty($s['email'])): ?>
                                <div class="muted" style="font-size:.9rem;"><?= h($s['email']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?= $this->Html->link(
                                __('View'),
                                ['controller'=>'Accounts','action'=>'view',$s['id']],
                                ['class'=>'link']
                            ) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="pvm-guardian" style="margin-top:8px;">
            <?= $this->Html->link(
                __('Connect support worker'),
                ['controller'=>'ParticipantSupportWorkers','action'=>'add','?' => ['participant_id'=>$participant->id]],
                ['class'=>'btn rf-btn']
            ) ?>
        </div>
    </aside>

    <!-- RIGHT: goals list -->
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
