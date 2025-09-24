<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var mixed $backUrl
 */

$this->assign('title', h($ndisGoal->title));

$chipForStatus = fn (?string $s) => match ($s) {
    'planned'     => 'chip chip-red',
    'in_progress' => 'chip chip-blue',
    'on_hold'     => 'chip chip-grey',
    'completed'   => 'chip chip-green',
    default       => 'chip',
};

$totalActivities = count($ndisGoal->activities ?? []);
$completedActivities = count(array_filter($ndisGoal->activities ?? [], fn($a) => $a->status === 'done'));
$progressPercent = $totalActivities > 0 ? (int)round($completedActivities * 100 / $totalActivities) : 0;

$identity = $this->request->getAttribute('identity');
$isAdmin = strtolower((string)($identity?->get('role'))) === 'admin';
$isGuardian = strtolower((string)($identity?->get('role'))) === 'guardian';
$isArchived = (int)($ndisGoal->is_archived ?? 0) === 1;

$backSafe = $backUrl ?? $this->request->referer(true) ?: ['controller' => 'NdisGoals', 'action' => 'index'];
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            ['escape'=>false,'class'=>'rf-back-link','aria-label'=>__('Back'),
                'onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>

        <h1 class="rf-title"><?= h($ndisGoal->title) ?></h1>

        <div class="rf-actions" style="display:flex;gap:10px;">
            <?php if (!$isGuardian): ?>
                <?= $this->Html->link(
                    __('Add Activity'),
                    ['controller' => 'Activities','action' => 'add','?' => ['goal_id' => $ndisGoal->id]],
                    ['class' => 'btn rf-btn primary']
                ) ?>
                <button type="button" class="btn rf-btn primary" onclick="openGoalEditModal()">
                    <?= __('Edit Goal') ?>
                </button>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <?php if ($isArchived): ?>
                    <?= $this->Form->postLink(
                        __('Unarchive'),
                        ['controller' => 'NdisGoals', 'action' => 'unarchive', $ndisGoal->id],
                        [
                            'class' => 'btn rf-btn',
                            'confirm' => __('Restore this goal to the Active list?')
                        ]
                    ) ?>
                <?php else: ?>
                    <?= $this->Form->postLink(
                        __('Archive'),
                        ['controller' => 'NdisGoals', 'action' => 'archive', $ndisGoal->id],
                        [
                            'class' => 'btn rf-btn',
                            'confirm' => __('Archive this goal? You can restore it from the Archived tab.')
                        ]
                    ) ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!$isGuardian): ?>
        <div id="goalEditModal" class="modal-overlay" style="display:none;">
            <div class="modal-content modal-lg">
                <header class="modal-header">
                    <h2 style="margin:0;"><?= __('Edit Goal') ?></h2>
                    <button type="button" class="modal-close" data-close-modal="goalEditModal">×</button>
                </header>
                <div class="modal-body">
                    <?= $this->element('edit_form', ['ndisGoal' => $ndisGoal]) ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="pul-grid">
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Goal Overview') ?></h4>

            <div class="pul-info">
                <p><strong><?= __('Participant: ') ?></strong>
                    <?php if ($ndisGoal->hasValue('participant')): ?>
                        <?= $this->Html->link(
                            h(trim(($ndisGoal->participant->first_name ?? '') . ' ' . ($ndisGoal->participant->last_name ?? ''))),
                            ['controller'=>'Participants','action'=>'view',$ndisGoal->participant->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('Not Available') ?>
                    <?php endif; ?>
                </p>

                <p><strong><?= __('Status: ') ?></strong>
                    <span class="<?= $chipForStatus($ndisGoal->status) ?>">
                        <?= h($ndisGoal->status_label ?? ucfirst((string)$ndisGoal->status)) ?>
                    </span>
                </p>
            </div>

            <div class="pul-info">
                <p><strong><?= __('Target Date: ') ?></strong> <?= h($ndisGoal->target_date) ?: '—' ?></p>
                <p><strong><?= __('Goal ID: ') ?></strong> <?= $this->Number->format($ndisGoal->id) ?></p>
                <p><strong><?= __('Created: ') ?></strong> <?= h($ndisGoal->created) ?></p>
                <p><strong><?= __('Modified: ') ?></strong> <?= h($ndisGoal->modified) ?></p>
            </div>

            <div class="pul-info">
                <h4 class="pul-subtitle" style="margin-top:8px;"><?= __('Activity Progress') ?></h4>
                <?php if ($totalActivities > 0): ?>
                    <p><?= __('{0}/{1} activities completed', $completedActivities, $totalActivities) ?></p>
                    <div class="progress-bar-container" style="background:#eee;border-radius:6px;overflow:hidden;width:100%;max-width:400px;height:20px;">
                        <div class="progress-bar-fill"
                             style="background:#4caf50;width:<?= $progressPercent ?>%;height:100%;transition:width .3s;">
                        </div>
                    </div>
                    <small><?= $progressPercent ?>%</small>
                <?php else: ?>
                    <p class="muted"><?= __('No activities yet') ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Description') ?></h4>
            <blockquote class="pul-notes">
                <?= $this->Text->autoParagraph(h($ndisGoal->description)); ?>
            </blockquote>
        </div>

        <!-- Activities Section -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Activities') ?></h4>
            <?php if (!empty($ndisGoal->activities)): ?>
                <ul class="pvm-people">
                    <?php foreach ($ndisGoal->activities as $a): ?>
                        <li>
                            <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Activities','action'=>'view',$a->id]) ?>">
                                <span class="pvm-person-name"><?= h($a->title ?: __('(Untitled Activity)')) ?></span>
                                <?php if (!empty($a->status)): ?>
                                    <span class="chip <?= $chipForStatus($a->status) ?>">
                                        <?= h(ucfirst((string)$a->status)) ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted"><?= __('No activities linked to this goal yet.') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="rf-actions" style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <?= $this->Html->link(
            __('Back'),
            $backSafe,
            ['class'=>'btn rf-btn','onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>
    </div>
</section>

<script>
    function openGoalEditModal(){ document.getElementById('goalEditModal').style.display = 'flex'; }
    document.addEventListener('click', function(e){
        const closer = e.target.closest('[data-close-modal]');
        if(!closer) return;
        e.preventDefault();
        const id = closer.getAttribute('data-close-modal');
        const modal = document.getElementById(id);
        if (modal) modal.style.display = 'none';
    });
    document.addEventListener('click', function(e){
        if (e.target.classList && e.target.classList.contains('modal-overlay')){
            e.target.style.display = 'none';
        }
    });
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape'){ document.getElementById('goalEditModal').style.display = 'none'; }
    });
</script>



<style>
    .rf-form input,
    .rf-form textarea,
    .rf-form select {
        background-color:#fff;
        background-image:none;
        background-repeat:no-repeat;
    }
    .rf-form .rf-input,
    .rf-form .rf-textarea,
    .rf-form select {
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:8px 12px;
        font-size:1rem;
        color:#111827;
    }
    .rf-form select{
        -webkit-appearance:none; -moz-appearance:none; appearance:none;
        padding-right:2rem;
    }
    .rf-form select::-ms-expand{ display:none; }
    .rf-form input:focus,
    .rf-form textarea:focus,
    .rf-form select:focus{
        outline:0;
        border-color:#7c3aed;
        box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }
</style>
