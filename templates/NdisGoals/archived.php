<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 * @var string|null $role
 * @var array|null $canEditFor
 * @var array|null $canDeleteFor
 * @var \App\Model\Entity\Participant[]|array|null $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 */

$this->assign('title', __('NDIS Goals'));

// helpers/pills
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

$role         = $role         ?? '';
$canEditFor   = $canEditFor   ?? [];
$canDeleteFor = $canDeleteFor ?? [];
$inArchived   = true; // this is the archived page
?>
<section class="goals-shell container">
    <header class="goals-head">
        <h1 class="goals-title"><?= __('NDIS Goals') ?></h1>
    </header>

    <div class="tabs-bar">
        <nav class="tabs-nav" role="tablist" aria-label="<?= __('Goal filters') ?>">
            <?php $isActiveTab = false; ?>
            <?= $this->Html->link(
                __('Active Goals'),
                ['action' => 'index'],
                ['class' => 'tab-link' . ($isActiveTab ? ' is-active' : ''), 'role' => 'tab', 'aria-current' => $isActiveTab ? 'page' : null]
            ) ?>
            <?= $this->Html->link(
                __('Archived Goals'),
                ['action' => 'archived'],
                ['class' => 'tab-link is-active', 'role' => 'tab', 'aria-current' => 'page']
            ) ?>
        </nav>
    </div>

    <?php if (!empty($ndisGoals)): ?>
        <div class="goals-grid">
            <?php foreach ($ndisGoals as $g): ?>
                <?php
                $pid    = $g->participant_id ?? null;
                $pidKey = $pid === null ? null : (string)$pid;

                $canEdit = (!empty($g->can_edit))
                    || ($canEditFor['*'] ?? false)
                    || ($pid !== null && ($canEditFor[$pid] ?? false));

                $canDelete = ($role === 'admin')
                    || ($canDeleteFor['*'] ?? false)
                    || ($pidKey !== null && ($canDeleteFor[$pidKey] ?? false));

                $total = (int)($g->total_milestones ?? 0);
                $done  = (int)($g->completed_milestones ?? 0);
                $pct   = $total > 0 ? max(0, min(100, (int)round($done * 100 / $total)))
                    : (($g->status === 'completed') ? 100 : 0);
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
                                    <?= $this->Html->image('settings.png', ['alt' => 'Settings', 'class' => 'menu-icon']) ?>
                                </button>

                                <div class="menu-pop" id="menu-<?= (int)$g->id ?>" role="menu" tabindex="-1">
                                    <div class="menu-list">
                                        <?= $this->Html->link(__('View'), ['action' => 'view', $g->id], ['role' => 'menuitem', 'class' => 'menu-item']) ?>

                                        <?php if ($canEdit): ?>
                                            <!-- Use modal editor (same UX as Active page) -->
                                            <a href="#" class="menu-item js-open-edit" role="menuitem" data-goal-id="<?= (int)$g->id ?>">
                                                <?= __('Edit') ?>
                                            </a>

                                            <!-- Archived page shows UNARCHIVE -->
                                            <?= $this->Form->postLink(
                                                __('Unarchive'),
                                                ['action' => 'unarchive', $g->id],
                                                [
                                                    'class'   => 'menu-item',
                                                    'role'    => 'menuitem',
                                                    'confirm' => __('Restore this goal to Active list?'),
                                                ]
                                            ) ?>
                                        <?php endif; ?>

                                        <?php if ($canDelete): ?>
                                            <!-- Delete only on Archived page; style in red -->
                                            <?= $this->Form->postLink(
                                                __('Delete'),
                                                ['action' => 'delete', $g->id],
                                                [
                                                    'class'   => 'menu-item danger',
                                                    'role'    => 'menuitem',
                                                    'confirm' => __('Are you sure you want to permanently delete this goal: "{0}"? This action cannot be undone.', [$g->title]),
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

                <!-- Inline edit template for this goal (same element used on index page) -->
                <template id="edit-tpl-<?= (int)$g->id ?>">
                    <?= $this->element('edit_form', [
                        'ndisGoal'          => $g,
                        'participants'      => $participants ?? [],
                        'lockedParticipant' => $lockedParticipant ?? null,
                    ]) ?>
                </template>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card empty"><?= __('No archived goals.') ?></div>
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

<!-- Shared Edit Modal (matches the one on index page) -->
<div id="goalEditModal" class="modal-overlay" style="display:none;">
    <div class="modal-content modal-lg">
        <header class="modal-header">
            <h2 style="margin:0;"><?= __('Edit Goal') ?></h2>
            <button type="button" class="modal-close" aria-label="<?= __('Close') ?>" data-close-modal="goalEditModal">×</button>
        </header>
        <div class="modal-body" id="goalEditBody"></div>
    </div>
</div>

<script>
    (function(){
        function show(id){ const el=document.getElementById(id); if(el) el.style.display='flex'; }
        function hide(id){ const el=document.getElementById(id); if(el) el.style.display='none'; }

        // ---------- Page-level flash banner (same as index) ----------
        function ensureFlashRoot(){
            let r = document.querySelector('.flash-banner-root');
            if (!r) {
                r = document.createElement('div');
                r.className = 'flash-banner-root';
                r.style.position = 'fixed';
                r.style.top = '12px';
                r.style.left = '50%';
                r.style.transform = 'translateX(-50%)';
                r.style.zIndex = '2000'; // keep above overlays
                document.body.appendChild(r);
            }
            return r;
        }
        function showFlash(type, message){
            const root = ensureFlashRoot();
            const el = document.createElement('div');
            el.className = 'flash-banner ' + (type === 'error' ? 'error' : 'success');
            el.textContent = message || 'Saved.';
            el.style.background   = (type === 'error') ? '#fef2f2' : '#ecfdf5';
            el.style.border       = '1px solid ' + ((type === 'error') ? '#ef4444' : '#10b981');
            el.style.color        = (type === 'error') ? '#7f1d1d' : '#065f46';
            el.style.padding      = '10px 12px';
            el.style.borderRadius = '10px';
            el.style.boxShadow    = '0 6px 18px rgba(0,0,0,.06)';
            el.style.fontWeight   = '600';
            ensureFlashRoot().appendChild(el);
            setTimeout(()=> el.remove(), 3500);
        }
        // restore any persisted flash after a reload
        (function restoreFlash(){
            const raw = sessionStorage.getItem('ndisgoal_flash');
            if (!raw) return;
            try {
                const f = JSON.parse(raw);
                if (f && f.ts && (Date.now() - f.ts) < 8000) {
                    showFlash(f.t || 'success', f.m || 'Saved.');
                }
            } catch(_) {}
            sessionStorage.removeItem('ndisgoal_flash');
        })();
        // popup will dispatch this on success; show it here and persist briefly
        window.addEventListener('ndisgoal:flash', (e) => {
            const d = e.detail || {};
            const payload = { t: d.type || 'success', m: d.message || 'Saved.', ts: Date.now() };
            sessionStorage.setItem('ndisgoal_flash', JSON.stringify(payload));
            showFlash(payload.t, payload.m);
            setTimeout(()=> sessionStorage.removeItem('ndisgoal_flash'), 5000);
        });

        // Hooks used by the popup edit_form
        window.refreshGoalsList = function(){ location.reload(); };
        window.closeGoalEditModal = function(){ hide('goalEditModal'); };

        // ---------- Menu behaviour ----------
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.menu-btn');
            const insideMenu = e.target.closest('.menu-pop');

            if (!btn && !insideMenu) {
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
                return;
            }
            if (btn) {
                const pop = btn.parentElement.querySelector('.menu-pop');
                if (pop) {
                    pop.classList.toggle('open');
                    (pop.querySelector('.menu-item') || pop).focus();
                }
                e.stopPropagation();
                return;
            }
            if (insideMenu && e.target.closest('.menu-item')) {
                setTimeout(() => {
                    document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
                }, 0);
            }
        });

        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape'){
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
                hide('goalEditModal');
            }
        });

        // ---------- Modal open/close ----------
        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal]');
            if (closeBtn) hide(closeBtn.getAttribute('data-close-modal'));
            if (e.target.classList && e.target.classList.contains('modal-overlay')) {
                hide(e.target.id);
            }
        });

        // ---------- Open inline edit form ----------
        document.addEventListener('click', function(e){
            const editBtn = e.target.closest('.js-open-edit');
            if (!editBtn) return;
            e.preventDefault();

            document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));

            const goalId = editBtn.getAttribute('data-goal-id');
            const tpl    = document.getElementById('edit-tpl-' + goalId);
            const body   = document.getElementById('goalEditBody');

            if (tpl && body) {
                body.innerHTML = '';
                body.appendChild(tpl.content.cloneNode(true));
                show('goalEditModal');
            }
        });
    })();
</script>

