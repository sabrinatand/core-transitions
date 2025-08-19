<?php
/**
 * Guardian Dashboard
 * Keeps your existing layout, then adds a list of all linked children + active goals.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Guardian|null $guardian
 * @var \Cake\Datasource\ResultSetInterface|\App\Model\Entity\Participant[]|array $participants
 * @var array $participantOptions
 * @var \App\Model\Entity\Participant|null $selectedParticipant
 * @var int|string|null $selectedParticipantId
 * @var \App\Model\Entity\NdisGoal|null $primaryGoal
 * @var array{pct:int,done:int,total:int} $goalProgress
 * @var iterable $photoAlbum
 * @var string $q
 */

$this->assign('title', 'Guardian Dashboard');

$greetName = $guardian->name
    ?? ($this->request->getAttribute('identity')?->get('first_name') ?? 'Guardian');

$pct   = (int)($goalProgress['pct']   ?? 0);
$done  = (int)($goalProgress['done']  ?? 0);
$total = (int)($goalProgress['total'] ?? 0);

$participants = $participants ?? [];
$participantOptions = $participantOptions ?? [];

$label = function(string $status): string {
    return match ($status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed'   => __('Completed'),
        default       => h($status),
    };
};
$activeStatuses = ['planned','in_progress','on_hold'];
?>
<section class="gdb-shell container">
    <header class="gdb-header">
        <h1 class="gdb-title">Guardian Dashboard</h1>
        <div class="gdb-greeting">
            <h2>Hi, <?= h($greetName) ?>!</h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>
    </header>

    <!-- Compact search (kept) -->
    <form class="gdb-search-wrap" method="get">
        <input type="hidden" name="participant_id" value="<?= (int)($selectedParticipantId ?? 0) ?>">
        <div class="gdb-search">
            <?= $this->Html->image('search.png', ['alt' => 'Search', 'class' => 'gdb-search__icon']) ?>
            <input
                type="search"
                name="q"
                value="<?= h($q ?? '') ?>"
                placeholder="Search"
                aria-label="Search photos"
                class="gdb-search__input">
        </div>
    </form>

    <div class="gdb-grid">
        <!-- LEFT: Participant + Goal (kept) -->
        <section class="card gdb-left">
            <div class="gdb-person">
                <div class="gdb-person__avatar">
                    <img src="/img/avatars/placeholder.png" alt="">
                </div>
                <div>
                    <div class="gdb-person__name">
                        <?= $selectedParticipant
                            ? h(trim(($selectedParticipant->first_name ?? '') . ' ' . ($selectedParticipant->last_name ?? '')))
                            : 'Participant' ?>
                    </div>
                    <div class="gdb-person__meta muted">Age &amp; gender placeholder</div>
                </div>
            </div>

            <div class="gdb-goal">
                <h3 class="gdb-goal__title">
                    <?= $primaryGoal ? h('GOAL – ' . $primaryGoal->title) : __('No active goals yet') ?>
                </h3>
                <p class="muted">
                    <?= $primaryGoal && !empty($primaryGoal->description) ? h($primaryGoal->description) : __('Goal description here.') ?>
                </p>

                <div class="gdb-progress">
                    <div class="gdb-progress__bar"><span style="width: <?= $pct ?>%"></span></div>
                    <div class="gdb-progress__meta">
                        <?= __('Progress {0}%', $pct) ?>
                        <?php if ($total): ?> • <?= __('Milestones: {0}/{1}', $done, $total) ?><?php endif; ?>
                    </div>
                </div>

                <?= $this->Html->link(
                    __('View All Goals'),
                    ['controller' => 'NdisGoals', 'action' => 'index', '?' => ['participant_id' => $selectedParticipantId ?: null]],
                    ['class' => 'btn btn-sm gdb-cta']
                ) ?>
            </div>
        </section>

        <!-- RIGHT: Photo Album (kept) -->
        <section class="card gdb-right">
            <div class="gdb-right__head">
                <h3 class="section-title"><?= __('Photo Album') ?></h3>

                <form class="gdb-filter" method="get">
                    <label class="sr-only" for="pFilter">Filter by participant</label>
                    <select id="pFilter" name="participant_id" class="gdb-select" onchange="this.form.submit()">
                        <option value=""><?= __('All Participant') ?></option>
                        <?php foreach ($participantOptions as $p): ?>
                            <option value="<?= (int)$p->id ?>"
                                <?= ((int)$p->id === (int)$selectedParticipantId) ? 'selected' : '' ?>>
                                <?= h(trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($q)): ?>
                        <input type="hidden" name="q" value="<?= h($q) ?>">
                    <?php endif; ?>
                </form>
            </div>

            <div class="gdb-album">
                <?php if (!empty($photoAlbum)): ?>
                    <?php foreach ($photoAlbum as $photo): ?>
                        <article class="gdb-photo">
                            <a class="gdb-photo__thumb" href="#">
                                <img src="/img/placeholder.jpg" alt="">
                            </a>
                            <div class="gdb-photo__meta">
                                <div class="gdb-photo__title"><?= h($photo->caption ?? 'Untitled') ?></div>
                                <div class="gdb-photo__date muted"><?= h($photo->uploaded_at?->format('d M Y') ?? '') ?></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="muted" style="padding:8px 0;"><?= __('No photos found.') ?></div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- NEW: Linked participants + active goals -->
    <section class="card" style="margin-top:18px;">
        <div class="section-title" style="display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;"><?= __('Your Linked Participants') ?></h3>
        </div>

        <?php if (!$participants || count($participants) === 0): ?>
            <p class="muted"><?= __('No linked participants were found for your account.') ?></p>
        <?php else: ?>
            <?php foreach ($participants as $p): ?>
                <?php
                // Current active goals
                $activeGoals = array_values(array_filter((array)$p->ndis_goals,
                    fn($g) => in_array((string)$g->status, $activeStatuses, true)));
                ?>
                <article style="border-top:1px solid #eee; padding-top:12px; margin-top:12px;">
                    <header style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
                        <h4 style="margin:0;">
                            <?= h($p->first_name . ' ' . $p->last_name) ?>
                        </h4>
                        <?= $this->Html->link(
                            __('Open profile'),
                            ['controller' => 'Participants', 'action' => 'view', $p->id],
                            ['class' => 'btn-sm outline']
                        ) ?>
                    </header>

                    <?php if (empty($activeGoals)): ?>
                        <p class="muted" style="margin-top:6px;">
                            <?= __('No active goals available for this participant.') ?>
                        </p>
                    <?php else: ?>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;margin-top:10px;">
                            <?php foreach ($activeGoals as $g): ?>
                                <?php
                                $total = (int)($g->total_milestones ?? 0);
                                $done  = (int)($g->completed_milestones ?? 0);
                                $pct   = $total > 0 ? (int)round($done * 100 / $total) : 0;
                                ?>
                                <div class="mini-goal card" style="padding:12px;">
                                    <div style="display:flex;justify-content:space-between;gap:8px;">
                                        <strong><?= h($g->title) ?></strong>
                                        <span class="muted"><?= $label((string)$g->status) ?></span>
                                    </div>
                                    <?php if (!empty($g->description)): ?>
                                        <p class="muted" style="margin:6px 0 8px;"><?= h($g->description) ?></p>
                                    <?php endif; ?>

                                    <div class="progress">
                                        <div class="bar"><span style="width: <?= $pct ?>%"></span></div>
                                        <div class="percent"><?= $pct ?>%</div>
                                    </div>

                                    <div class="progress-meta" style="display:flex;gap:12px;font-size:12px;color:#666;margin-top:6px;">
                                        <span><?= __('Milestones: {0}/{1}', $done, $total) ?></span>
                                        <?php if (!empty($g->target_date)): ?>
                                            <span><?= __('Target: {0}', $this->Time->i18nFormat($g->target_date, 'MMM d, y')) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div style="margin-top:8px;">
                                        <?= $this->Html->link(
                                            __('Open goal'),
                                            ['controller' => 'NdisGoals', 'action' => 'view', $g->id],
                                            ['class' => 'btn-sm']
                                        ) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</section>

<style>
    .progress { display:flex; align-items:center; gap:8px; }
    .progress .bar { position:relative; flex: 1 1 auto; height:8px; background:#eee; border-radius:999px; overflow:hidden; }
    .progress .bar > span { position:absolute; left:0; top:0; bottom:0; width:0; background:#b08b57; }
    .progress .percent { font-size:12px; color:#444; min-width:38px; text-align:right; }
    .btn-sm { display:inline-block; padding:6px 10px; border-radius:8px; background:#b08b57; color:#fff; text-decoration:none; font-size:12px; }
    .btn-sm.outline { background:#fff; color:#333; border:1px solid #ccc; }
    .card { border:1px solid #eee; border-radius:12px; padding:14px 16px; background:#fff; }
    .muted { color:#666; }
</style>
