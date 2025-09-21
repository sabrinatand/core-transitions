<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Account[] $participants
 * @var array<int,array{id:int,label:string}> $allGuardians
 */
$this->assign('title', __('Participant ⇆ Guardian Links'));
$csrf = $this->request->getAttribute('csrfToken');
?>

    <section class="container">
        <header class="rf-header" style="margin-bottom:12px;">
            <h1 class="rf-title"><?= __('Participant ⇆ Guardian Links') ?></h1>
        </header>

        <div class="gp-grid">
            <?php foreach ($participants as $p): ?>
                <?php
                $participantLabel = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
                if ($participantLabel === '') {
                    $participantLabel = $p->email;
                }
                /** @var array<int,array{guardian_id:int,first_name:?string,last_name:?string,email:string,relationship:?string}>|null $pg */
                $pg = $p->participant_guardians ?? null;
                ?>
                <article class="card gp-card" data-participant-id="<?= (int)$p->id ?>">
                    <div class="gp-card-head">
                        <div>
                            <h3 class="gp-title"><?= h($participantLabel) ?></h3>
                            <div class="muted">#<?= (int)$p->id ?></div>
                        </div>

                        <button
                            class="btn rf-btn small js-open-add"
                            data-participant-id="<?= (int)$p->id ?>"
                            data-participant-name="<?= h($participantLabel) ?>"
                            type="button">
                            + <?= __('Add Guardian') ?>
                        </button>
                    </div>

                    <ul class="gp-list" id="list-<?= (int)$p->id ?>">
                        <?php if (empty($pg) && empty($p->guardians)): ?>
                            <li class="muted"><?= __('No guardians yet.') ?></li>
                        <?php else: ?>
                            <?php if (!empty($pg)): ?>
                                <?php foreach ($pg as $row):
                                    $gid  = (int)($row['guardian_id'] ?? 0);
                                    $name = trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? ''));
                                    $rel  = $row['relationship'] ?? null;
                                    ?>
                                    <li class="gp-item" data-gid="<?= $gid ?>">
                                        <div class="gp-left">
                                            <strong><?= h($name !== '' ? $name : ($row['email'] ?? '')) ?></strong>
                                            <?php if ($rel): ?><span class="chip"><?= h($rel) ?></span><?php endif; ?>
                                        </div>
                                        <div class="gp-right">
                                            <a class="menu-item" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',$gid]) ?>">
                                                <?= __('View') ?>
                                            </a>
                                            <button class="link danger js-remove"
                                                    data-account-id="<?= $gid ?>"
                                                    data-participant-id="<?= (int)$p->id ?>"
                                                    type="button"><?= __('Remove') ?></button>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: // legacy $p->guardians fallback ?>
                                <?php foreach ($p->guardians as $g):
                                    $gid = (int)$g->id;
                                    $rel = $g->_joinData->relationship ?? null;
                                    $name = trim((string)($g->first_name ?? '') . ' ' . (string)($g->last_name ?? ''));
                                    ?>
                                    <li class="gp-item" data-gid="<?= $gid ?>">
                                        <div class="gp-left">
                                            <strong><?= h($name !== '' ? $name : (string)$g->email) ?></strong>
                                            <?php if ($rel): ?><span class="chip"><?= h($rel) ?></span><?php endif; ?>
                                        </div>
                                        <div class="gp-right">
                                            <a class="menu-item" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',$gid]) ?>">
                                                <?= __('View') ?>
                                            </a>
                                            <button class="link danger js-remove"
                                                    data-account-id="<?= $gid ?>"
                                                    data-participant-id="<?= (int)$p->id ?>"
                                                    type="button"><?= __('Remove') ?></button>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <style>
        /* Page (cards) styling – keep here */
        .gp-grid{ display:grid; gap:14px; grid-template-columns: repeat(auto-fill, minmax(320px,1fr)); }
        .gp-card{ padding:14px; }
        .gp-card-head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
        .gp-title{ margin:0 0 2px; font-size:1.15rem; }
        .gp-list{ list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px; }
        .gp-item{ display:flex; justify-content:space-between; align-items:center; padding:10px 12px; border:1px solid #e5e7eb; border-radius:10px; background:#fff; }
        .gp-left{ display:flex; align-items:center; gap:8px; }
        .gp-right{ display:flex; align-items:center; gap:10px; }
        .link{ background:none; border:0; padding:0; color:#2563eb; cursor:pointer; }
        .link.danger{ color:#b91c1c; }
        .chip{ display:inline-flex; align-items:center; padding:2px 8px; border-radius:999px; background:#e5e7eb; font-size:.85rem; }
        .muted{ color:#6b7280; }
    </style>

<?php
// Include the modal + its JS/CSS via element
echo $this->element('assign_guardian_modal', [
    'csrf'         => $csrf,
    'allGuardians' => $allGuardians,
]);
