<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 * @var string|null $role
 * @var array|null $canEditFor
 * @var array|null $canDeleteFor
 */
$this->assign('title', __('NDIS Goals'));

$__newGoal = new \App\Model\Entity\NdisGoal();
$__participants = $participants ?? [];
$__lockedParticipant = $lockedParticipant ?? null;

$this->assign('title', __('NDIS Goals'));

$chipForStatus = fn (?string $s) => match ($s) {
    'planned'     => 'chip chip-red',
    'in_progress' => 'chip chip-blue',
    'on_hold'     => 'chip chip-grey',
    'completed'   => 'chip chip-green',
    default       => 'chip',
};
$chipForDifficulty = fn (?string $d) => match (strtolower((string)$d)) {
    'easy'   => 'chip chip-green',
    'medium' => 'chip chip-orange',
    'hard'   => 'chip chip-red',
    default  => 'chip',
};

$short = function (?string $t, int $limit = 110): string {
    $t = trim((string)$t);
    if ($t === '') return '—';
    return mb_strwidth($t) > $limit ? rtrim(mb_strimwidth($t, 0, $limit, '…')) : $t;
};
?>
<section class="goals-shell container">
    <header class="goals-head">
        <h1 class="goals-title"><?= __('NDIS Goals') ?></h1>
        <?php?>
    </header>

    <?php if (empty($ndisGoals) && ($role ?? '') !== 'participant'): ?>
        <div class="goals-grid">
            <a class="goal-add card js-open-create" href="<?= $this->Url->build(['action' => 'add']) ?>" aria-label="<?= __('Create Goal') ?>">
                <div class="goal-add__icon" aria-hidden="true"><?= $this->Html->image('plus.png',['alt'=>'','aria-hidden'=>'true','style'=>'width:44px;height:44px;']) ?></div>
                <div class="goal-add__text"><?= __('New goal') ?></div>
            </a>

        </div>
    <?php elseif (!empty($ndisGoals)): ?>
        <div class="goals-grid">
            <?php if (($role ?? '') !== 'participant'): ?>
                <a class="goal-add card js-open-create" href="<?= $this->Url->build(['action' => 'add']) ?>" aria-label="<?= __('Create Goal') ?>">
                    <div class="goal-add__icon" aria-hidden="true">+</div>
                    <div class="goal-add__text"><?= __('New goal') ?></div>
                </a>

            <?php endif; ?>
            <?php
            $progressClassFor = fn (?string $s) => match ($s) {
                'completed'   => 'gp--green',
                'in_progress' => 'gp--blue',
                'on_hold'     => 'gp--paused',
                'planned'     => 'gp--muted',
                default       => 'gp--muted',
            };

            $difficultyClassFor = fn (?string $d) => match (strtolower((string)$d)) {
                'easy'   => 'dif--easy',
                'medium' => 'dif--med',
                'hard'   => 'dif--hard',
                default  => 'dif--med',
            };
            ?>

            <?php foreach ($ndisGoals as $g): ?>
                <?php
                $pid = $g->participant_id ?? null;

                $canEdit   = (($canEditFor['*'] ?? false) || ($pid !== null && ($canEditFor[$pid] ?? false)));
                $canDelete = (($role ?? null) === 'admin')
                    || ($canDeleteFor['*'] ?? false)
                    || ($pid !== null && ($canDeleteFor[$pid] ?? false));

                $total = (int)($g->total_milestones ?? 0);
                $done  = (int)($g->completed_milestones ?? 0);
                if ($total > 0) {
                    $pct = max(0, min(100, (int)round($done * 100 / $total)));
                } else {
                    $pct = ($g->status === 'completed') ? 100 : 0;
                }
                ?>
                <article class="goal-card card" data-goal-id="<?= (int)$g->id ?>">
                    <div class="goal-main">
                        <div class="goal-row">
                            <h3 class="goal-title"><?= h($g->title) ?></h3>

                            <div class="menu">
                                <button
                                    class="menu-btn"
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    aria-controls="menu-<?= (int)$g->id ?>"
                                    title="<?= __('Actions') ?>"
                                >
                                    <?= $this->Html->image('settings.png', [
                                        'alt'   => 'Settings',
                                        'class' => 'menu-icon'
                                    ]) ?>
                                </button>

                                <div class="menu-pop" id="menu-<?= (int)$g->id ?>" role="menu" tabindex="-1">
                                    <div class="menu-list">
                                        <?= $this->Html->link(__('View'), ['action' => 'view', $g->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                        <?= $this->Html->link(
                                            __('Add Activity'),
                                            ['controller' => 'Activities', 'action' => 'add', '?' => ['goal_id' => $g->id]],
                                            ['role' => 'menuitem', 'class' => 'menu-item']
                                        ) ?>
                                        <?php if ($canEdit): ?>
                                            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $g->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>
                                        <?php endif; ?>
                                        <?php if ($canDelete): ?>
                                            <?= $this->Form->postLink(
                                                __('Delete'),
                                                ['action' => 'delete', $g->id],
                                                [
                                                    'class'   => 'menu-item danger',
                                                    'role'    => 'menuitem',
                                                    'confirm' => __('Are you sure you want to delete this goal ({0})? This action can not be undone.', $g->title),
                                                ]
                                            ) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="goal-desc"><?= h($short($g->description ?? null)) ?></p>

                        <div class="goal-tags">
                            <span class="<?= $chipForStatus($g->status) ?>">
                                <?= h($g->status_label ?? ucfirst((string)$g->status)) ?>
                            </span>
                            <span class="<?= $chipForDifficulty($g->difficulty) ?>">
                                <?= h(ucfirst((string)$g->difficulty)) ?>
                            </span>
                        </div>

                        <div class="goal-progress">
                            <div class="gp-bar"><span style="width: <?= $pct ?>%"></span></div>
                            <div class="gp-meta">
                                <strong><?= $pct ?>%</strong>
                                <?php if ($total > 0): ?>
                                    <span><?= __('Milestones: {0}/{1}', $done, $total) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="paginator">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(
                __('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')
            ) ?></p>
    </div>
</section>

<div id="goalCreateModal" class="modal-overlay" style="display:none;">
    <div class="modal-content modal-lg">
        <header class="modal-header">
            <h2 style="margin:0;"><?= __('Create new goal') ?></h2>
            <button type="button" class="modal-close" aria-label="<?= __('Close') ?>" data-close-modal="goalCreateModal">×</button>
        </header>
        <div class="modal-body">
            <?= $this->element('add_form', [
                'ndisGoal'          => $ndisGoal ?? $this->fetch('ndisGoal') ?? (new \App\Model\Entity\NdisGoal()),
                'participants'      => $participants ?? ($this->fetch('participants') ?? []),
                'lockedParticipant' => $lockedParticipant ?? null,
            ]) ?>
        </div>
    </div>
</div>


<script>
    (function(){
        function show(id){ const el=document.getElementById(id); if(el) el.style.display='flex'; }
        function hide(id){ const el=document.getElementById(id); if(el) el.style.display='none'; }

        document.addEventListener('click', function(e){
            const openBtn = e.target.closest('.js-open-create');
            if(openBtn){
                e.preventDefault();
                show('goalCreateModal');
                return;
            }
            const closeBtn = e.target.closest('[data-close-modal]');
            if(closeBtn){
                hide(closeBtn.getAttribute('data-close-modal'));
            }
            if(e.target.classList.contains('modal-overlay')){
                hide(e.target.id);
            }
        });

        document.addEventListener('keydown', function(e){
            if(e.key === 'Escape'){ hide('goalCreateModal'); }
        });

        function updateCharHint(el){
            const name = el.getAttribute('name');
            const max  = parseInt(el.getAttribute('maxlength') || '0', 10);
            const hint = document.querySelector(`.char-hint[data-for="${name}"]`);
            if (!hint || !max) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            const remaining = max - el.value.length;
            hint.textContent = `${remaining} characters remaining`;
            hint.classList.toggle('too-long', remaining < 0);
        }
        document.querySelectorAll('#goalCreateModal input[maxlength], #goalCreateModal textarea[maxlength]').forEach(el=>{
            ['input','paste','change'].forEach(evt => el.addEventListener(evt, ()=>updateCharHint(el)));
            updateCharHint(el);
        });
    })();
    (function () {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.menu-btn');
            document.querySelectorAll('.menu-pop').forEach(m => m.classList.remove('open'));

            if (btn) {
                const pop = btn.parentElement.querySelector('.menu-pop');
                if (pop) {
                    pop.classList.add('open');
                    (pop.querySelector('.menu-item') || pop).focus();
                    e.stopPropagation();
                }
            }
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            }
        });
    })();
</script>
