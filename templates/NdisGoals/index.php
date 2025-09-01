<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\NdisGoal> $ndisGoals
 * @var string|null $role
 * @var array|null $canEditFor   // e.g. ['*' => true] or [<participant_id> => true]
 * @var array|null $canDeleteFor // e.g. ['*' => true] or [<participant_id> => true]
 * @var \App\Model\Entity\Participant[]|array|null $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 */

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
$rawDiff  = $g->difficulty ?? $g->difficulty_level ?? null;
$diffKey  = strtolower((string)$rawDiff);

if ($diffKey !== '' && ctype_digit($diffKey)) {
    $diffKey = ['1' => 'easy', '2' => 'medium', '3' => 'hard'][$diffKey] ?? '';
}

$diffLabel = $diffKey ? ucfirst($diffKey) : null;

$role         = $role         ?? '';
$canEditFor   = $canEditFor   ?? [];
$canDeleteFor = $canDeleteFor ?? [];
$inArchived   = ($this->request->getParam('action') === 'archived');
?>
<section class="goals-shell container">
    <header class="goals-head">
        <h1 class="goals-title"><?= __('NDIS Goals') ?></h1>
    </header>

    <div class="tabs-bar">
        <nav class="tabs-nav" role="tablist" aria-label="<?= __('Goal filters') ?>">
            <?php $isActiveTab = !$inArchived; ?>
            <?= $this->Html->link(
                __('Active Goals'),
                ['action' => 'index'],
                ['class' => 'tab-link' . ($isActiveTab ? ' is-active' : ''), 'role' => 'tab', 'aria-current' => $isActiveTab ? 'page' : null]
            ) ?>
            <?= $this->Html->link(
                __('Archived Goals'),
                ['action' => 'archived'],
                ['class' => 'tab-link' . ($inArchived ? ' is-active' : ''), 'role' => 'tab', 'aria-current' => $inArchived ? 'page' : null]
            ) ?>
        </nav>

        <?php if ($role !== 'participant'): ?>
            <!-- Use js-open-create if you want the modal; or remove that class to go to /add page -->
            <a href="<?= $this->Url->build(['action'=>'add']) ?>"
               class="btn goals-btn primary js-open-create tabs-add"
               aria-label="<?= __('Create Goal') ?>">
                <?= __('New goal') ?>
            </a>
        <?php endif; ?>
    </div>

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
                <article
                    class="goal-card card"
                    data-goal-id="<?= (int)$g->id ?>"
                    data-href="<?= $this->Url->build(['action' => 'view', $g->id]) ?>"
                    tabindex="0" role="link"
                    aria-label="<?= h(sprintf(__('Open goal: %s'), $g->title)) ?>"
                >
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
                                    <?= $this->Html->image('dots.png', ['alt' => 'Settings', 'class' => 'menu-icon']) ?>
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
                                            <a href="#" class="menu-item js-open-edit" role="menuitem" data-goal-id="<?= (int)$g->id ?>">
                                                <?= __('Edit') ?>
                                            </a>

                                            <?php if ($inArchived): ?>
                                                <?= $this->Form->postLink(
                                                    __('Unarchive'),
                                                    ['action' => 'unarchive', $g->id],
                                                    ['class' => 'menu-item', 'role' => 'menuitem', 'confirm' => __('Restore this goal to Active list?')]
                                                ) ?>
                                            <?php else: ?>
                                                <?= $this->Form->postLink(
                                                    __('Archive'),
                                                    ['action' => 'archive', $g->id],
                                                    ['class' => 'menu-item', 'role' => 'menuitem', 'confirm' => __('Archive this goal? You can restore it from Archived tab.')]
                                                ) ?>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php
                                        // NOTE: No Delete option on index page
                                        ?>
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

                <template id="edit-tpl-<?= (int)$g->id ?>">
                    <?= $this->element('edit_form', [
                        'ndisGoal'          => $g,
                        'participants'      => $participants ?? [],
                        'lockedParticipant' => $lockedParticipant ?? null,
                    ]) ?>
                </template>
            <?php endforeach; ?>
        </div>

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
    document.addEventListener('click', function(e){
        const card = e.target.closest('.goal-card');
        if (!card) return;

        if (e.target.closest('a, button, input, textarea, select, [role="button"], .menu, .menu-pop')) {
            return;
        }

        const href = card.getAttribute('data-href');
        if (!href) return;

        if (e.metaKey || e.ctrlKey) {
            window.open(href, '_blank');
        } else {
            window.location.assign(href);
        }
    });

    document.addEventListener('auxclick', function(e){
        if (e.button !== 1) return; // only middle mouse
        const card = e.target.closest('.goal-card');
        if (!card) return;
        if (e.target.closest('a, button, input, textarea, select, [role="button"], .menu, .menu-pop')) {
            return;
        }
        const href = card.getAttribute('data-href');
        if (href) window.open(href, '_blank');
    });

    document.addEventListener('keydown', function(e){
        if (!(e.key === 'Enter' || e.key === ' ')) return;
        const card = e.target.closest('.goal-card[tabindex]');
        if (!card) return;
        const href = card.getAttribute('data-href');
        if (!href) return;
        e.preventDefault();
        window.location.assign(href);
    });

    (function(){
        function show(id){ const el=document.getElementById(id); if(el) el.style.display='flex'; }
        function hide(id){ const el=document.getElementById(id); if(el) el.style.display='none'; }

        // ----- Flash banner (page-level) -----
        function ensureFlashRoot(){
            let r = document.querySelector('.flash-banner-root');
            if (!r) {
                r = document.createElement('div');
                r.className = 'flash-banner-root';
                r.style.position = 'fixed';
                r.style.top = '12px';
                r.style.left = '50%';
                r.style.transform = 'translateX(-50%)';
                r.style.zIndex = '2000';
                document.body.appendChild(r);
            }
            return r;
        }
        function showFlash(type, message){
            const root = ensureFlashRoot();
            const el = document.createElement('div');
            el.className = 'flash-banner ' + (type === 'error' ? 'error' : 'success');
            el.textContent = message || 'Saved.';
            // minimal inline style (match your look & feel)
            el.style.background   = (type === 'error') ? '#fef2f2' : '#ecfdf5';
            el.style.border       = '1px solid ' + ((type === 'error') ? '#ef4444' : '#10b981');
            el.style.color        = (type === 'error') ? '#7f1d1d' : '#065f46';
            el.style.padding      = '10px 12px';
            el.style.borderRadius = '10px';
            el.style.boxShadow    = '0 6px 18px rgba(0,0,0,.06)';
            el.style.fontWeight   = '600';
            root.appendChild(el);
            setTimeout(()=> el.remove(), 3500);
        }
        // Show any persisted flash after a reload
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
        // Listen for popup's success broadcast; persist so it survives reloads
        window.addEventListener('ndisgoal:flash', (e) => {
            const d = e.detail || {};
            const payload = { t: d.type || 'success', m: d.message || 'Saved.', ts: Date.now() };
            sessionStorage.setItem('ndisgoal_flash', JSON.stringify(payload));
            showFlash(payload.t, payload.m);
            // If we don't reload, clear the stored flash shortly so it doesn't reappear later
            setTimeout(()=> sessionStorage.removeItem('ndisgoal_flash'), 5000);
        });

        // Provide a simple list refresh hook used by the popup (will reload)
        window.refreshGoalsList = function(){ location.reload(); };
        // Provide a close hook used by the popup
        window.closeGoalEditModal = function(){ hide('goalEditModal'); };

        // ----- Existing behaviours -----
        document.addEventListener('click', function(e){
            const openBtn = e.target.closest('.js-open-create');
            if(openBtn){ e.preventDefault(); show('goalCreateModal'); }
        });

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.menu-btn');
            document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            if (btn) {
                const pop = btn.parentElement.querySelector('.menu-pop');
                if (pop) {
                    pop.classList.add('open');
                    (pop.querySelector('.menu-item') || pop).focus();
                    e.stopPropagation();
                }
            }
        });

        document.addEventListener('click', function(e){
            const editBtn = e.target.closest('.js-open-edit');
            if(!editBtn) return;
            e.preventDefault();

            document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));

            const goalId = editBtn.getAttribute('data-goal-id');
            const tpl    = document.getElementById('edit-tpl-' + goalId);
            const body   = document.getElementById('goalEditBody');

            if(tpl && body){
                body.innerHTML = '';
                body.appendChild(tpl.content.cloneNode(true));
                show('goalEditModal');
            }
        });

        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest('[data-close-modal]');
            if(closeBtn){ hide(closeBtn.getAttribute('data-close-modal')); }
            if(e.target.classList && e.target.classList.contains('modal-overlay')){ hide(e.target.id); }
        });

        document.addEventListener('keydown', function(e){
            if (e.key === 'Escape'){
                hide('goalCreateModal');
                hide('goalEditModal');
                document.querySelectorAll('.menu-pop.open').forEach(m => m.classList.remove('open'));
            }
        });
    })();
</script>

