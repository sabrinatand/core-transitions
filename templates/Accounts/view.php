<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 * @var \App\Model\Entity\ParticipantSupportWorker|null $assignment
 * @var \Cake\I18n\FrozenTime|\DateTimeInterface|string|null $assignedAt
 * @var \Cake\I18n\FrozenTime|\DateTimeInterface|string|null $updatedAt
 * @var \App\Model\Entity\Participant|null $linkParticipant
 * @var bool|null $linkIsActive
 */
use Cake\I18n\FrozenDate;

$this->assign('title', __('Account'));

$displayName = trim((string)($account->first_name ?? '') . ' ' . (string)($account->last_name ?? ''));
if ($displayName === '') {
    $displayName = ucfirst((string)strtok((string)$account->email, '@'));
}
$initial = strtoupper(mb_substr($displayName !== '' ? $displayName : (string)$account->email, 0, 1));

$roleLabels = [
    'admin'         => __('Admin'),
    'guardian'      => __('Guardian'),
    'participant'   => __('Participant'),
    'supportworker' => __('Support Worker'),
];
$roleChipClass = match ($account->role) {
    'admin'         => 'chip chip-red',
    'supportworker' => 'chip chip-blue',
    'participant'   => 'chip chip-green',
    'guardian'      => 'chip chip-grey',
    default         => 'chip',
};

$fmtTime = function ($v, string $fallback = '—') {
    if ($v instanceof \Cake\I18n\DateTimeInterface) {
        return $v->i18nFormat('d/M/yy, h:mm a');
    }
    if ($v instanceof \DateTimeInterface) {
        return (new \Cake\I18n\FrozenTime($v->format('Y-m-d H:i:s')))->i18nFormat('d/M/yy, h:mm a');
    }
    $s = trim((string)$v);
    return $s !== '' ? h($s) : $fallback;
};
$fmtDate = function ($v, string $fallback = '—') {
    if ($v instanceof \Cake\I18n\DateInterface) {
        return $v->i18nFormat('d/M/yy');
    }
    if ($v instanceof \DateTimeInterface) {
        return (new \Cake\I18n\FrozenDate($v->format('Y-m-d')))->i18nFormat('d/M/yy');
    }
    $s = trim((string)$v);
    return $s !== '' ? h($s) : $fallback;
};

$fmtDateOrdinal = function ($v, string $fallback = '—') {
    if ($v instanceof \DateTimeInterface) {
        return h((new FrozenDate($v->format('Y-m-d')))->format('jS F Y')); // e.g. 22nd March 2026
    }
    $s = trim((string)$v);
    if ($s === '') return $fallback;
    try {
        return h((new FrozenDate($s))->format('jS F Y'));
    } catch (\Throwable $e) {
        return h($s);
    }
};
?>

<link rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,600,0,0" />

<section class="accv-shell container">
    <header class="accv-head">
        <div class="accv-left">
            <?= $this->Html->link(
                '<span class="material-symbols-outlined" aria-hidden="true">arrow_back</span><span>' . h(__('Back')) . '</span>',
                $this->request->referer(true),
                ['class' => 'btn back-btn', 'escape' => false]
            ) ?>
        </div>

        <div class="accv-right">
            <?php if ($this->Identity->get('role') === 'admin'): ?>
                <?= $this->Html->link(
                    '<span class="material-symbols-outlined" aria-hidden="true">edit</span><span>' . h(__('Edit')) . '</span>',
                    ['action' => 'edit', $account->id],
                    ['class' => 'btn act-btn', 'escape' => false]
                ) ?>

                <?php if (empty($account->is_super_admin)): ?>
                    <?= $this->Form->postLink(
                        '<span class="material-symbols-outlined" aria-hidden="true">delete</span><span>' . h(__('Delete')) . '</span>',
                        ['action' => 'delete', $account->id],
                        [
                            'class'   => 'btn danger-btn',
                            'escape'  => false,
                            'confirm' => __('Are you sure you want to delete # {0}?', $account->id),
                        ]
                    ) ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </header>

    <div class="accv-hero" aria-hidden="true"></div>

    <article class="accv-card">
        <div class="accv-avatar" aria-hidden="true"><?= h($initial) ?></div>

        <div class="accv-header">
            <h2 class="accv-name">
                <?= h($displayName) ?>
                <span class="status-dot <?= $account->is_active ? 'on' : 'off' ?>"
                      title="<?= $account->is_active ? h(__('Active')) : h(__('Inactive')) ?>"></span>
            </h2>
            <div class="accv-sub">
                <span class="<?= $roleChipClass ?>"><?= h($roleLabels[$account->role] ?? $account->role) ?></span>
            </div>
        </div>

        <div class="accv-body">
            <div class="field-grid">
                <div class="field">
                    <div class="label"><?= __('Email address') ?></div>
                    <div class="value wrap-ellipsis"><?= h($account->email) ?></div>
                </div>

                <div class="field">
                    <div class="label"><?= __('Status') ?></div>
                    <div class="value"><?= $account->is_active ? __('Active') : __('Inactive') ?></div>
                </div>

                <?php if (!empty($account->date_of_birth)): ?>
                    <div class="field">
                        <div class="label"><?= __('Date of Birth') ?></div>
                        <div class="value">
                            <?php

                            $dob = $account->date_of_birth;

                            if ($dob instanceof \DateTimeInterface) {
                                $dob = new FrozenDate($dob->format('Y-m-d'));
                            } elseif (is_string($dob) && $dob !== '') {
                                try { $dob = new FrozenDate($dob); } catch (\Throwable $e) {}
                            }

                            echo h($dob instanceof FrozenDate ? $dob->format('jS F Y') : (string)$account->date_of_birth);
                            ?>
                        </div>
                    </div>
                <?php endif; ?>


                <?php if ($displayName !== ''): ?>
                    <div class="field">
                        <div class="label"><?= __('Name') ?></div>
                        <div class="value"><?= h($displayName) ?></div>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <div class="label"><?= __('Created') ?></div>
                    <div class="value"><?= $fmtTime($account->created) ?></div>
                </div>

                <div class="field">
                    <div class="label"><?= __('Modified') ?></div>
                    <div class="value"><?= $fmtTime($account->modified) ?></div>
                </div>
            </div>

            <?php if (!empty($account->diagnosis)): ?>
                <hr class="accv-sep" />
                <div class="block">
                    <div class="block-title"><?= __('Diagnosis') ?></div>
                    <blockquote class="accv-note">
                        <?= $this->Text->autoParagraph(h($account->diagnosis)); ?>
                    </blockquote>
                </div>
            <?php endif; ?>

            <?php if (!empty($account->notes)): ?>
                <hr class="accv-sep" />
                <div class="block">
                    <div class="block-title"><?= __('Notes') ?></div>
                    <blockquote class="accv-note">
                        <?= $this->Text->autoParagraph(h($account->notes)); ?>
                    </blockquote>
                </div>
            <?php endif; ?>

            <?php
            if (!empty($assignment)):
                $startDate = $assignment->start_date ?? null;
                $endDate   = $assignment->end_date ?? null;

                $p = $linkParticipant ?? null;
                $pName = $p
                    ? (trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: ('#' . (int)$p->id))
                    : '';
                $pUrl  = $p ? $this->Url->build(['controller' => 'Participants', 'action' => 'view', $p->id]) : '#';

                $statusClass = ($linkIsActive === null) ? 'chip'
                    : ($linkIsActive ? 'chip chip-green' : 'chip chip-grey');
                ?>
                <hr class="accv-sep" />
                <div class="block">
                    <div class="block-title"><?= __('Support Worker Assignment') ?></div>

                    <div class="assign-grid">
                        <div class="field">
                            <div class="label"><?= __('Participant') ?></div>
                            <div class="value">
                                <?php if ($p): ?>
                                    <?= $this->Html->link(h($pName), $pUrl) ?>
                                    <span class="muted">#<?= (int)$p->id ?></span>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="field">
                            <div class="label"><?= __('Assigned') ?></div>
                            <div class="value"><?= $fmtTime($assignedAt) ?></div>
                        </div>

                        <div class="field">
                            <div class="label"><?= __('Updated') ?></div>
                            <div class="value"><?= $fmtTime($updatedAt) ?></div>
                        </div>

                        <div class="field">
                            <div class="label"><?= __('Start') ?></div>
                            <div class="value"><?= $fmtDate($startDate) ?></div>
                        </div>

                        <div class="field">
                            <div class="label"><?= __('End') ?></div>
                            <div class="value"><?= $fmtDate($endDate) ?></div>
                        </div>
                    </div>

                    <?php if (!empty($assignment->notes)): ?>
                        <blockquote class="accv-note" style="margin-top:8px;">
                            <?= $this->Text->autoParagraph(h($assignment->notes)) ?>
                        </blockquote>
                    <?php endif; ?>
                </div>
            <?php endif; // end assignment ?>
        </div>
    </article>
</section>

<style>
    .accv-shell.container { padding: 10px 0 20px; }
    .accv-head{ display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:10px; }
    .btn.back-btn{ display:inline-flex; align-items:center; gap:6px; }
    .btn.act-btn, .btn.danger-btn{ display:inline-flex; align-items:center; gap:6px; margin-left:6px; }

    .accv-hero{ height:56px; background:linear-gradient(90deg,#f8fafc,#fff); border-radius:12px; margin-bottom:12px; }
    .accv-card{ background:#fff; border:1px solid #eee; border-radius:12px; padding:14px; position:relative; }

    .accv-avatar{
        position:absolute; top:-22px; left:16px;
        width:44px; height:44px; border-radius:999px; background:#e5e7eb;
        display:flex; align-items:center; justify-content:center; font-weight:700; font-size:1.1rem;
        box-shadow:0 6px 18px rgba(0,0,0,.06);
    }

    .accv-header{ padding-left:62px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
    .accv-name{ margin:0; font-size:1.6rem; line-height:1.2; display:flex; align-items:center; gap:8px; }
    .status-dot{ width:10px; height:10px; border-radius:999px; display:inline-block; }
    .status-dot.on{ background:#10b981; }
    .status-dot.off{ background:#9ca3af; }
    .accv-sub{ display:flex; align-items:center; gap:6px; }

    .accv-body{ margin-top:10px; }
    .field-grid{
        display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px;
    }
    .field .label{ color:#6b7280; font-size:.95rem; margin-bottom:2px; }
    .field .value{ font-weight:600; }

    .accv-sep{ border:none; border-top:1px solid #eee; margin:12px 0; }
    .block-title{ font-weight:700; margin-bottom:8px; }

    .accv-note{
        background:#f9fafb;
        border-left:3px solid #e5e7eb;
        padding:8px 10px;
        border-radius:6px;

        /* ensure wrapping */
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;

    .chip{ display:inline-flex; align-items:center; gap:6px; padding:2px 8px; border-radius:999px; background:#f3f4f6; }
    .chip-blue{ background:#dbeafe; }
    .chip-green{ background:#dcfce7; }
    .chip-red{ background:#fee2e2; }
    .chip-grey{ background:#e5e7eb; }

    /* Assignment block */
    .assign-grid{
        display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px;
    }

    .wrap-ellipsis{ max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
</style>



