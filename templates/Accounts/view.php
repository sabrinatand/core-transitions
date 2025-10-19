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
$isSuper = !empty($account->is_super_admin);

$roleChipClass = $isSuper
    ? 'chip chip-red'
    : match ($account->role) {
        'admin'         => 'chip chip-red',
        'supportworker' => 'chip chip-blue',
        'participant'   => 'chip chip-green',
        'guardian'      => 'chip chip-grey',
        default         => 'chip',
    };

$roleText = $isSuper ? __('Super Admin') : ($roleLabels[$account->role] ?? $account->role);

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
                    <?= $this->Html->link(
                        '<span class="material-symbols-outlined" aria-hidden="true">delete</span><span>' . h(__('Delete')) . '</span>',
                        ['action' => 'delete', $account->id],
                        [
                            'class'              => 'btn danger-btn',   // keep your existing button look
                            'escape'             => false,

                            // 🔔 use custom confirm modal
                            'data-confirm'       => true,
                            'data-title'         => __('Delete account?'),
                            'data-message'       => __(
                                'Are you sure you want to delete “{0}”? This cannot be undone.',
                                $displayName !== '' ? $displayName : ('#' . (int)$account->id)
                            ),

                            // match the brown pill styles you used elsewhere
                            'data-ok-label'      => __('Delete'),
                            'data-ok-class'      => 'btn-brown',
                            'data-cancel-label'  => __('Cancel'),
                            'data-cancel-class'  => 'btn-outline-brown',

                            // icon in the modal
                            'data-icon'          => $this->Url->image('icons/delete-bin.png'),

                            // the handler will submit as POST after confirmation
                            'data-method'        => 'post',
                        ]
                    ) ?>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </header>


    <article class="accv-card">
        <div class="accv-avatar" aria-hidden="true"><?= h($initial) ?></div>

        <div class="accv-header">
            <h2 class="accv-name">
                <?= h($displayName) ?>
                <span class="status-dot <?= $account->is_active ? 'on' : 'off' ?>"
                      title="<?= $account->is_active ? h(__('Active')) : h(__('Inactive')) ?>"></span>
            </h2>
            <div class="accv-sub">
    <span
        class="<?= h($roleChipClass) ?>"
        style="<?= $isSuper ? 'background:#fccaca;color:#5e1d1d;border:none;' : '' ?>"
    ><?= h($isSuper ? __('Super Admin') : ($roleLabels[$account->role] ?? $account->role)) ?></span>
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
                                try { $dob = new FrozenDate($dob); } catch (\Throwable $e) { }
                            }

                            echo h($dob instanceof FrozenDate ? $dob->format('j F Y') : (string)$account->date_of_birth);
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($account->diagnosis)): ?>
                <hr class="accv-sep" />
                <div class="block">
                    <div class="label"><?= __('Diagnosis') ?></div>
                    <blockquote class="accv-note">
                        <?= $this->Text->autoParagraph(h($account->diagnosis)); ?>
                    </blockquote>
                </div>
            <?php endif; ?>

            <?php if (!empty($account->notes)): ?>
                <hr class="accv-sep" />
                <div class="block">
                    <div class="label"><?= __('Notes') ?></div>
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

            <hr class="accv-sep" />
            <div class="accv-meta">
                <div class="meta-row">
                    <span class="meta-label"><?= __('Created') ?>:</span>
                    <span class="meta-value"><?= $fmtTime($account->created) ?></span>
                </div>
                <div class="meta-row">
                    <span class="meta-label"><?= __('Modified') ?>:</span>
                    <span class="meta-value"><?= $fmtTime($account->modified) ?></span>
                </div>
            </div>

        </div>
    </article>
</section>

<style>
    .accv-shell.container { padding: 14px 0 20px; }
    .accv-head{ display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:28px; }
    .btn.back-btn{ display:inline-flex; align-items:center; gap:6px; }
    .btn.act-btn, .btn.danger-btn{ display:inline-flex; align-items:center; gap:6px; margin-left:6px; }

    .accv-card{ background:#fff; border:1px solid #eee; border-radius:12px; padding:14px; position:relative; }

    .accv-avatar{
        position:absolute;
        width:60px; height:60px; border-radius:999px; background:#e5e7eb;
        display:flex; align-items:center; justify-content:center; font-weight:600;
        box-shadow:0 6px 18px rgba(0,0,0,.06);
        top: -20px;                    /* keep it “perched” on the card rim */
        left: 18px;
        font-size: 1.6rem;
    }

    .accv-header{ padding-left:108px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-bottom:28px; }
    .accv-name{ margin:0; font-size:2.2rem; line-height:1.2; display:flex; align-items:center; gap:10px; }
    .status-dot{ width:10px; height:10px; border-radius:999px; display:inline-block; }
    .status-dot.on{ background:#10b981; }
    .status-dot.off{ background:#9ca3af; }
    .accv-sub{ display:flex; align-items:center; gap:6px; }

    .accv-meta{
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        text-align: right;
        gap: 4px;
        font-style: italic;
        font-size: 1.2rem;
        color: #9AA0A6;
    }
    .accv-meta .meta-row{
        display:inline-flex;
        align-items:baseline;
        gap:8px;
    }
    .accv-meta .meta-label,
    .accv-meta .meta-value{
        font-weight:600;
        color:#929595;
    }

    @media (max-width: 600px){
        .accv-head{ margin-bottom: 20px; }
        .accv-avatar{ width: 64px; height: 64px; top: -32px; }
        .accv-header{ padding-left: 92px; }
    }
    .accv-body{ margin-top:10px; }
    .field-grid{
        display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px;
    }
    .field .label,
    .block .label {
        color: #7f8693;
        font-weight: 600;
        font-size: 1.3rem;
        margin-bottom: 4px;
    }
    @media (min-width: 900px){
        .field .label,
        .block .label {
            font-size: clamp(1.3rem, 0.95rem + 0.2vw, 1.15rem);
        }
    }
    .field .value{ font-weight:600; margin-bottom:3px; }

    .accv-sep{ border:none; border-top:1px solid #eee; margin:12px 0; }
    .block-title{ font-weight:700; margin-bottom:8px; }

    .accv-note{
        background:#f9fafb;
        border-left:3px solid #e5e7eb;
        padding:8px 10px;
        border-radius:6px;

        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;}

    /* Assignment block */
    .assign-grid{
        display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px;
    }

    .wrap-ellipsis{ max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
</style>



