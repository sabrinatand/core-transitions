<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Participant $participant
 */
$this->assign('title', h(trim(($participant->first_name ?? '').' '.($participant->last_name ?? ''))));
$fullName = trim(($participant->first_name ?? '').' '.($participant->last_name ?? ''));

$goals = $participant->ndis_goals ?? [];
$acts  = $participant->activities ?? [];
$ups   = $participant->progress_updates ?? [];
$current = $this->request->getRequestTarget();
$backUrl = $this->request->getQuery('redirect');
if (!is_string($backUrl) || $backUrl === '' || $backUrl === $current) {
    $ref = $this->request->referer(true);
    if (is_string($ref) && $ref !== '' && $ref !== $current) {
        $backUrl = $ref;
    } else {
        $backUrl = ['action' => 'index'];
    }
}
if ($this->request->is('ajax') || $this->request->getQuery('modal')) {
    echo $this->element('participant_modal', compact('participant'));
    return;
}

// Role checks (used to show/hide toolbar actions)
$identity = $this->request->getAttribute('identity');
$role     = strtolower((string)($identity?->get('role') ?? ''));
$isAdmin  = $role === 'admin';
$isSW     = $role === 'supportworker';
?>

<section class="pv-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backUrl,
            ['escape' => false, 'class' => 'rf-back-link', 'rel' => 'prev']
        ) ?>
        <h1 class="rf-title"><?= h($fullName ?: __('Participant')) ?></h1>
        <div></div>
    </header>

    <div class="pv-toolbar card">
        <div class="pv-tabs" role="tablist">
            <a href="#pv-goals"      class="pv-tab" role="tab"><?= __('Goals') ?> <span class="count"><?= count($goals) ?></span></a>
            <a href="#pv-activities" class="pv-tab" role="tab"><?= __('Activities') ?> <span class="count"><?= count($acts) ?></span></a>
            <a href="#pv-notes"      class="pv-tab active" role="tab"><?= __('Progress Updates') ?> <span class="count"><?= count($ups) ?></span></a>
        </div>

        <div class="pv-tools">
            <?php if ($isAdmin || $isSW): ?>
                <?= $this->Html->link(
                    '+ ' . __('Add Goal'),
                    ['controller' => 'NdisGoals','action' => 'add', $participant->id],
                    ['class' => 'btn rf-btn']
                ) ?>
                <?= $this->Html->link(
                    '+ ' . __('Add Activity'),
                    ['controller' => 'Activities','action' => 'add','?' => ['participant_id' => $participant->id]],
                    ['class' => 'btn rf-btn primary']
                ) ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="pv-grid">
        <div id="pv-notes" class="pv-card card">
            <div class="pv-headrow">
                <h3 class="pv-subtitle"><?= __('Progress Updates') ?></h3>
                <?= $this->Html->link(
                    '+ ' . __('New Update'),
                    ['controller' => 'ProgressUpdates','action' => 'add','?' => ['participant_id' => $participant->id]],
                    ['class' => 'btn rf-btn']
                ) ?>
            </div>

            <?php if (empty($ups)): ?>
                <div class="empty muted"><?= __('No progress updates yet.') ?></div>
            <?php else: ?>
                <ul class="pv-notes">
                    <?php foreach ($ups as $u): ?>
                        <li class="pv-note">
                            <div class="pv-note-date">
                                <?php
                                $dt  = $u->created ?? null;
                                $day = $dt ? $dt->format('M j, Y') : '—';
                                ?>
                                <div class="muted"><?= h($day) ?></div>
                            </div>
                            <div class="pv-note-main">
                                <div class="pv-note-title">
                                    <?= $u->hasValue('milestone') ? h($u->milestone->title) : __('Update') ?>
                                </div>
                                <?php if (!empty($u->notes)): ?>
                                    <p class="pv-note-text"><?= h(mb_strimwidth($u->notes, 0, 260, '…')) ?></p>
                                <?php endif; ?>
                                <div class="pv-note-actions">
                                    <?= $this->Html->link(__('Open'), ['controller'=>'ProgressUpdates','action'=>'view',$u->id], ['class'=>'btn rf-btn']) ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- RIGHT: Overview + Goals & Activities digest -->
        <aside class="pv-side">
            <div class="pv-card card">
                <h3 class="pv-subtitle"><?= __('Overview') ?></h3>
                <div class="pv-kv"><span><?= __('Email') ?></span><strong><?= $participant->hasValue('account') ? h($participant->account->email) : '—' ?></strong></div>
                <?php $dobText = $participant->date_of_birth ? $participant->date_of_birth->i18nFormat('dd MMM yyyy') : '—'; ?>
                <div class="pv-kv"><span><?= __('DOB') ?></span><strong><?= h($dobText) ?></strong></div>

                <?php if (!empty($participant->diagnosis)): ?>
                    <div class="pv-notesbox">
                        <div class="muted" style="font-weight:700;"><?= __('Diagnosis') ?></div>
                        <blockquote><?= $this->Text->autoParagraph(h($participant->diagnosis)) ?></blockquote>
                    </div>
                <?php endif; ?>
            </div>

            <div id="pv-goals" class="pv-card card">
                <h3 class="pv-subtitle"><?= __('Goals') ?></h3>
                <?php if (empty($goals)): ?>
                    <div class="empty muted"><?= __('No goals yet.') ?></div>
                <?php else: ?>
                    <ul class="pv-mini">
                        <?php foreach ($goals as $g): ?>
                            <li>
                                <?= $this->Html->link(h($g->title), ['controller'=>'NdisGoals','action'=>'view',$g->id]) ?>
                                <?php if (!empty($g->status_label)): ?>
                                    <span class="chip chip-grey"><?= h($g->status_label) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div id="pv-activities" class="pv-card card">
                <h3 class="pv-subtitle"><?= __('Activities') ?></h3>
                <?php if (empty($acts)): ?>
                    <div class="empty muted"><?= __('No activities yet.') ?></div>
                <?php else: ?>
                    <ul class="pv-mini">
                        <?php foreach ($acts as $a): ?>
                            <li>
                                <?= $this->Html->link(h($a->description ?: __('Activity #') . $a->id), ['controller'=>'Activities','action'=>'view',$a->id]) ?>
                                <span class="muted">· <?= h($a->activity_date ?: '—') ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
