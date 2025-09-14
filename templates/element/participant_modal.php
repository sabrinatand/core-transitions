<?php
/**
 * @var \App\Model\Entity\Participant $participant
 * This element expects a fully-loaded $participant with associations:
 * NdisGoals (optionally totals), Activities, ProgressUpdates, Account (email)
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

        <div class="pvm-guardian">
            <div class="pvm-callout pvm-callout--warn">
                <span class="pvm-ico" aria-hidden="true"></span>
                <?= __('No guardian connected') ?>
            </div>
            <?= $this->Html->link(
                __('Connect guardian'),
                ['controller'=>'GuardiansParticipants','action'=>'add','?' => ['participant_id'=>$participant->id]],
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
