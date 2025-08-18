<?php
/**
 * Guardian Dashboard (placeholder-safe)
 * Variables may be absent; we provide defaults to avoid warnings.
 *
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Guardian Dashboard');

/* ---------- Safe defaults ---------- */
$guardian               = $guardian               ?? null;
$participantOptions     = $participantOptions     ?? [];
$selectedParticipant    = $selectedParticipant    ?? null;
$selectedParticipantId  = $selectedParticipantId  ?? null;
$primaryGoal            = $primaryGoal            ?? null;
$goalProgress           = $goalProgress           ?? ['pct'=>0,'done'=>0,'total'=>0];
$photoAlbum             = $photoAlbum             ?? [];
$q                      = $q                      ?? '';

$greetName = $guardian->name
    ?? ($this->request->getAttribute('identity')?->get('first_name') ?? 'Guardian');

$pct   = (int)($goalProgress['pct']   ?? 0);
$done  = (int)($goalProgress['done']  ?? 0);
$total = (int)($goalProgress['total'] ?? 0);
?>
<section class="gdb-shell container">
    <header class="gdb-header">
        <h1 class="gdb-title">Guardian Dashboard</h1>
        <div class="gdb-greeting">
            <h2>Hi, <?= h($greetName) ?>!</h2>
            <p class="muted">Here’s what’s happening today.</p>
        </div>
    </header>

    <!-- Compact search -->
    <form class="gdb-search-wrap" method="get">
        <input type="hidden" name="participant_id" value="<?= (int)($selectedParticipantId ?? 0) ?>">
        <div class="gdb-search">
            <?= $this -> Html -> image('search.png', ['alt' => 'Search', 'class' => 'gdb-search__icon']) ?>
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
        <!-- LEFT: Participant + Goal -->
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

        <!-- RIGHT: Photo Album -->
        <section class="card gdb-right">
            <div class="gdb-right__head">
                <h3 class="section-title"><?= __('Photo Album') ?></h3>

                <!-- Filter lives INSIDE the card header -->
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
</section>
