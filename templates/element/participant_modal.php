<?php
/** @var \App\Model\Entity\Participant $participant */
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

$normalizePeople = function(array $items): array {
    $out = [];
    foreach ($items as $it) {
        // Direct account
        if (isset($it->id) && (isset($it->email) || isset($it->first_name) || isset($it->last_name))) {
            $name = trim((string)($it->first_name ?? '') . ' ' . (string)($it->last_name ?? ''));
            $out[] = [
                'id'    => (int)$it->id,
                'name'  => $name,
                'email' => $it->email ?? null,
            ];
            continue;
        }
        // Join entity -> account
        $acc = $it->account ?? $it->guardian ?? $it->support_worker ?? null;
        if ($acc && isset($acc->id)) {
            $name = trim((string)($acc->first_name ?? '') . ' ' . (string)($acc->last_name ?? ''));
            $out[] = [
                'id'    => (int)$acc->id,
                'name'  => $name,
                'email' => $acc->email ?? null,
            ];
            continue;
        }
        // Very flat rows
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

// include the CSS file you add in step 2
echo $this->Html->css('participant-view');
?>
<div class="pvm-grid">
    <aside class="pvm-left">
        <div class="pvm-avatar" aria-hidden="true"><?= $initial ?></div>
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

        <div class="pvm-field">
            <div class="pvm-field-label"><?= __('Guardians') ?></div>

            <?php if (empty($guardianRows)): ?>
                <div class="pvm-note muted"><?= __('No guardian connected') ?></div>
                <?= $this->Html->link(
                    __('Connect guardian'),
                    ['controller'=>'GuardiansParticipants','action'=>'add','?' => ['participant_id'=>$participant->id]],
                    ['class'=>'btn rf-btn pvm-connect-btn']
                ) ?>
            <?php else: ?>
                <ul class="pvm-people">
                    <?php foreach ($guardianRows as $g): ?>
                        <li>
                            <a class="pvm-person"
                               href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',$g['id']]) ?>">
                                <span class="pvm-person-name"><?= h($g['name'] ?: $g['email']) ?></span>
                                <?php if (!empty($g['email'])): ?>
                                    <span class="pvm-person-email"><?= h($g['email']) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <!-- Hide the connect button when at least one guardian exists -->
            <?php endif; ?>
        </div>

        <div class="pvm-field">
            <div class="pvm-field-label"><?= __('Support Workers') ?></div>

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
                            <a class="pvm-person"
                               href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',$s['id']]) ?>">
                                <span class="pvm-person-name"><?= h($s['name'] ?: $s['email']) ?></span>
                                <?php if (!empty($s['email'])): ?>
                                    <span class="pvm-person-email"><?= h($s['email']) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <!-- Hide the connect button when at least one SW exists -->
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
