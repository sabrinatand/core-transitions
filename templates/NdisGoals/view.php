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

$totalActivities      = count($ndisGoal->activities ?? []);
$completedActivities  = count(array_filter($ndisGoal->activities ?? [], fn($a) => $a->status === 'done'));
$progressPercent      = $totalActivities > 0 ? (int)round($completedActivities * 100 / $totalActivities) : 0;

$identity    = $this->request->getAttribute('identity');
$isAdmin     = strtolower((string)($identity?->get('role'))) === 'admin';
$isGuardian  = strtolower((string)($identity?->get('role'))) === 'guardian';
$isArchived  = (int)($ndisGoal->is_archived ?? 0) === 1;

$backSafe = $backUrl ?? $this->request->referer(true) ?: ['controller' => 'NdisGoals', 'action' => 'index'];
?>

<?= $this->Html->css('rf-form', ['block' => true]) ?>
<?= $this->Html->script('goal-edit-form', ['block' => true]) ?>

<head>
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
</head>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            ['escape'=>false,'class'=>'rf-back-link','aria-label'=>__('Back'),
                'onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>

        <h1 class="rf-title" id="goalPageTitle"><?= h($ndisGoal->title) ?></h1>

        <div class="rf-actions" style="display:flex;gap:10px;">
            <?php if (!$isGuardian): ?>
                <?= $this->Html->link(
                    __('Add Activity'),
                    ['controller' => 'Activities','action' => 'add','?' => ['goal_id' => $ndisGoal->id]],
                    ['class' => 'btn rf-btn primary']
                ) ?>
                <?php
                $editUrl = $this->Url->build(['controller'=>'NdisGoals','action'=>'edit',$ndisGoal->id,'?' => ['modal'=>1]]);
                ?>
                <a href="<?= h($editUrl) ?>"
                   class="btn rf-btn primary js-goal-edit"
                   data-edit-url="<?= h($editUrl) ?>"><?= __('Edit Goal') ?></a>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <?php if ($isArchived): ?>
                    <?= $this->Form->postLink(
                        __('Unarchive'),
                        ['controller' => 'NdisGoals', 'action' => 'unarchive', $ndisGoal->id],
                        ['class' => 'btn rf-btn','confirm' => __('Restore this goal to the Active list?')]
                    ) ?>

                    <?php
                    // When deleting from the view of an archived goal, go back to Archived list.
                    $redir = $this->Url->build(
                        ['controller' => 'NdisGoals', 'action' => 'archived'],
                        ['fullBase' => true]
                    );
                    ?>
                    <?= $this->Form->postLink(
                        __('Delete'),
                        ['controller' => 'NdisGoals', 'action' => 'delete', $ndisGoal->id, '?' => ['redirect' => $redir]],
                        ['class' => 'btn rf-btn danger','confirm' => __('Delete this goal permanently?')]
                    ) ?>
                <?php else: ?>
                    <?= $this->Form->postLink(
                        __('Archive'),
                        ['controller' => 'NdisGoals', 'action' => 'archive', $ndisGoal->id],
                        ['class' => 'btn rf-btn','confirm' => __('Archive this goal? You can restore it from the Archived tab.')]
                    ) ?>
                    <!-- No Delete button when not archived -->
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </header>

    <!-- Shared modal shell (same as index) -->
    <div id="goalEditModal" class="rf-modal" aria-hidden="true">
        <div class="rf-modal__backdrop" data-close-modal="goalEditModal"></div>
        <div class="rf-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="goalEditModalTitle">
            <div class="rf-modal__head">
                <h3 id="goalEditModalTitle" class="rf-modal__title"><?= h(__('Edit Goal')) ?></h3>
                <button type="button" class="rf-modal__close" title="<?= h(__('Close')) ?>" data-close-modal="goalEditModal">×</button>
            </div>
            <div class="rf-modal__body" id="goalEditModalBody"><!-- edit_form will be injected here --></div>
        </div>
    </div>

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

        <!-- Activities -->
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
    // ---- Goal Edit Modal (same behavior as index) ----
    function openGoalEditModal(){ document.getElementById('goalEditModal')?.classList.add('open'); }
    function closeGoalEditModal(){
        const m = document.getElementById('goalEditModal');
        if (!m) return;
        m.classList.remove('open');
        const body = document.getElementById('goalEditModalBody');
        if (body) body.innerHTML = '';
    }
    window.closeGoalEditModal = closeGoalEditModal;

    // Load form via AJAX when clicking Edit
    document.addEventListener('click', async (e) => {
        const a = e.target.closest('.js-goal-edit');
        if (!a) return;
        e.preventDefault();

        const url = a.getAttribute('data-edit-url') || a.getAttribute('href');
        if (!url) return;

        const body = document.getElementById('goalEditModalBody');
        if (!body) return;
        body.innerHTML = '<div style="padding:10px"><?= h(__('Loading…')) ?></div>';
        openGoalEditModal();

        try {
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const html = await res.text();
            body.innerHTML = html;
            if (window.initGoalEditForm) window.initGoalEditForm(body);
        } catch {
            body.innerHTML = '<div style="color:#b91c1c;padding:10px"><?= h(__('Could not load the form.')) ?></div>';
        }
    });

    // Close modal on backdrop / close button
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-close-modal="goalEditModal"]');
        if (btn) closeGoalEditModal();
    });

    // After successful save from edit_form.php → reload to reflect changes (e.g., title)
    window.addEventListener('ndisgoal:updated', () => { location.reload(); });
</script>

<style>
    /* Use the same modal shell styles as index (kept here in case the page loads without the global CSS cache) */
    .rf-modal{position:fixed; inset:0; display:none; z-index:1000;}
    .rf-modal.open{display:block;}
    .rf-modal__backdrop{position:absolute; inset:0; background:rgba(0,0,0,.35);}
    .rf-modal__dialog{
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        position:relative; margin:6vh auto; max-width:680px; width:92%;
        background:#fff; border-radius:12px; box-shadow:0 10px 30px rgba(0,0,0,.2); overflow:hidden;
    }
    .rf-modal__head{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid #eee6d9;}
    .rf-modal__title{font-size:1.6rem; line-height:1.25; margin:0;}
    .rf-modal__close{
        appearance:none; border:0; background:transparent; color:#374151;
        font-size:22px; line-height:1; width:32px; height:32px; display:inline-flex;
        align-items:center; justify-content:center; border-radius:8px; cursor:pointer;
    }
    .rf-modal__close:hover{ color:#111827; background:transparent; }
    .rf-modal__close:active{ transform: translateY(0.5px); }
    .rf-modal__close:focus-visible{ outline:2px solid rgba(17,24,39,.35); outline-offset:2px; }
    .rf-modal__body{ overflow:auto; padding-right:12px; }
</style>
