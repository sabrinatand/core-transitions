<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface|\App\Model\Entity\Activity[] $activities
 * @var \App\Model\Entity\Participant|null $participant
 * @var \Cake\Collection\CollectionInterface $goalOptions
 * @var \Cake\Collection\CollectionInterface|null $participantOptions
 * @var string|null $from
 * @var string|null $to
 * @var int|string|null $goalId
 */

$this->assign('title', __('Activities'));

$identity = $this->request->getAttribute('identity');
$authz    = $this->request->getAttribute('authorization');

// Inline, helper-free permission check
$can = function (string $ability, $resource) use ($authz, $identity): bool {
    if (!$authz || !$identity || !is_object($resource)) {
        return false;
    }
    return (bool)$authz->can($identity, $ability, $resource);
};

$role = strtolower((string)($identity?->get('role') ?? ''));
$isParticipant   = $role === 'participant';
$isSupportWorker = $role === 'supportworker';
$isAdmin         = $role === 'admin';

$viewMode  = (string)($this->request->getQuery('view') ?? 'cards'); // 'cards'|'table'
$showTable = $viewMode === 'table';
$toggleTo  = $showTable ? 'cards' : 'table';

$prettyStatus = function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done'        => __('Completed'),
        'cancelled'   => __('Cancelled'),
        default       => (string)$s,
    };
};
$statusClass = function (?string $s): string {
    $s = strtolower((string)$s);
    return 'st-' . preg_replace('/[^a-z0-9]+/', '-', $s);
};
?>

<section class="rf-shell container act-shell">
    <header class="rf-header act-head">
        <h1 class="rf-title"><?= $showTable ? __('Activities (Table)') : __('Recent Activities') ?></h1>

        <div class="act-actions">
            <?= $this->Html->link(
                $showTable ? __('Card view') : __('Table view'),
                ['?' => array_merge($this->request->getQueryParams(), ['view' => $toggleTo])],
                ['class' => 'btn rf-btn view-toggle']
            ) ?>

            <?php if ($isAdmin || $isSupportWorker): ?>
                <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
            <?php endif; ?>
        </div>
    </header>

    <!-- Filters -->
    <div class="rf-card act-filters">
        <?= $this->Form->create(null, ['type' => 'get', 'id' => 'filters', 'class' => 'rf-form']) ?>
        <?= $this->Form->hidden('view', ['value' => $viewMode]) ?>

        <div class="rf-row rf-gap">
            <?php if (!$isParticipant && !empty($participantOptions)): ?>
                <div class="rf-col rf-col-4">
                    <label class="rf-label" for="participant_id"><?= __('Participant') ?></label>
                    <div class="rf-select-wrapper">
                        <select id="participant_id" name="participant_id" class="rf-input">
                            <?php
                            $currentPid = (int)($this->request->getQuery('participant_id') ?? ($participant->id ?? 0));
                            ?>
                            <option value="" <?= $currentPid === 0 ? 'selected' : '' ?>>
                                <?= __('All participants') ?>
                            </option>
                            <?php foreach ($participantOptions as $p):
                                $pid  = (int)$p->id;
                                $name = trim(($p->first_name ?? '').' '.($p->last_name ?? ''));
                                $sel  = $pid === $currentPid ? 'selected' : '';
                                ?>
                                <option value="<?= $pid ?>" <?= $sel ?>>
                                    <?= h($name ?: ('#'.$pid)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                    </div>
                </div>
            <?php endif; ?>

            <div class="rf-col rf-col-4 rf-col-6-md">
                <label class="rf-label" for="from"><?= __('From') ?></label>
                <input id="from" type="datetime-local" name="from"
                       value="<?= h($from ?? '') ?>"
                       class="rf-input"
                       min="1000-01-01T00:00"
                       max="9999-12-31T23:59">
            </div>

            <div class="rf-col rf-col-4 rf-col-6-md">
                <label class="rf-label" for="to"><?= __('To') ?></label>
                <input id="to" type="datetime-local" name="to"
                       value="<?= h($to ?? '') ?>"
                       class="rf-input"
                       min="1000-01-01T00:00"
                       max="9999-12-31T23:59">
            </div>

            <div class="rf-col rf-col-6 rf-col-4-md">
                <label class="rf-label" for="goal_id"><?= __('Goal') ?></label>
                <div class="rf-select-wrapper">
                    <select id="goal_id" name="goal_id" class="rf-input">
                        <option value=""><?= __('All goals') ?></option>
                        <?php foreach ($goalOptions ?? [] as $g): ?>
                            <option
                                value="<?= (int)$g->id ?>"
                                data-pid="<?= (int)($g->participant_id ?? 0) ?>"
                                <?= ((string)$goalId === (string)$g->id) ? 'selected' : '' ?>>
                                <?= h($g->title) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>

            <div class="rf-col rf-col-6 rf-col-4-md act-filter-cta">
                <label class="rf-label" style="visibility:hidden">.</label>
                <div style="display:flex; gap:8px;">
                    <button class="btn rf-btn primary" type="submit"><?= __('Apply') ?></button>
                    <?= $this->Html->link(
                        __('Clear'),
                        ['action' => 'index', '?' => ['view' => $viewMode]],
                        ['class' => 'btn rf-btn']
                    ) ?>
                </div>
            </div>
        </div>
        <?= $this->Form->end() ?>
    </div>

    <!-- Enforce 4-digit year on filter inputs + link Participant/Goal selects -->
    <script>
        (function(){
            function enforceFourDigitYear(input){
                const v = input.value || "";
                const m = v.match(/^(-?\d+)(.*)$/);
                if (m) {
                    let y = m[1];
                    if (y.length > 4) {
                        input.value = y.slice(0,4) + (m[2] || "");
                    }
                }
                const year = (input.value || "").slice(0,4);
                const yNum = parseInt(year, 10);
                if (input.value && (!/^\d{4}/.test(input.value) || isNaN(yNum) || yNum < 1000 || yNum > 9999)) {
                    input.setCustomValidity('<?= __('Year must be exactly 4 digits (1000–9999).') ?>');
                } else {
                    input.setCustomValidity('');
                }
            }
            ['from','to'].forEach(id=>{
                const el = document.getElementById(id);
                if (!el) return;
                el.addEventListener('input', () => enforceFourDigitYear(el));
                el.addEventListener('blur',  () => enforceFourDigitYear(el));
                enforceFourDigitYear(el);
            });

            // ----- Link participant <-> goal filters -----
            const pSel = document.getElementById('participant_id'); // may not exist for participants
            const gSel = document.getElementById('goal_id');

            if (gSel) {
                // Snapshot all goal options once
                const allGoalOpts = Array.from(gSel.options).map(o => ({
                    value: o.value,
                    text:  o.textContent,
                    pid:   o.getAttribute('data-pid') || '',
                }));

                function rebuildGoals(pid){
                    const prev = gSel.value;
                    const match = (opt) => opt.value === '' || pid === '' || String(opt.pid) === String(pid);

                    // Determine if previously selected goal still valid under new pid
                    const prevStillValid = allGoalOpts.some(o => o.value === prev && match(o));

                    // Build new list (always keep "All goals")
                    const newOpts = [];
                    const placeholder = allGoalOpts.find(o => o.value === '');
                    if (placeholder) newOpts.push(placeholder);
                    allGoalOpts.forEach(o => {
                        if (o.value === '') return;
                        if (match(o)) newOpts.push(o);
                    });

                    // Rebuild <select>
                    gSel.innerHTML = '';
                    newOpts.forEach(o => {
                        const opt = document.createElement('option');
                        opt.value = o.value;
                        opt.textContent = o.text;
                        if (o.pid) opt.setAttribute('data-pid', o.pid);
                        gSel.appendChild(opt);
                    });

                    // Restore selection if valid, else clear to placeholder
                    gSel.value = prevStillValid ? prev : '';
                }

                function onParticipantChange(){
                    const pid = pSel ? (pSel.value || '') : '';
                    rebuildGoals(pid);
                }

                function onGoalChange(){
                    const sel = gSel.options[gSel.selectedIndex];
                    if (!sel) return;
                    const pid = sel.getAttribute('data-pid') || '';
                    // If participant select exists and a concrete goal is chosen, sync the participant
                    if (pSel && pid) {
                        pSel.value = pid;
                        rebuildGoals(pid);
                    }
                }

                // Init: filter goals based on current participant (or show all if none)
                onParticipantChange();

                pSel && pSel.addEventListener('change', onParticipantChange);
                gSel.addEventListener('change', onGoalChange);
            }
        })();
    </script>

    <?php if ($showTable): ?>
        <!-- TABLE VIEW -->
        <div class="table-responsive card">
            <table>
                <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('goal_id', __('Goal')) ?></th>
                    <th><?= $this->Paginator->sort('milestone_id', __('Milestone')) ?></th>
                    <th><?= $this->Paginator->sort('support_worker_id', __('Support Worker')) ?></th>
                    <th><?= $this->Paginator->sort('participant_id', __('Participant')) ?></th>
                    <th><?= $this->Paginator->sort('location', __('Location')) ?></th>
                    <th><?= $this->Paginator->sort('status', __('Status')) ?></th>
                    <th><?= $this->Paginator->sort('activity_date', __('When')) ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <?php if ($isAdmin || $isSupportWorker || $isParticipant): ?>
                        <th class="actions"><?= __('Actions') ?></th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td><?= $this->Number->format($activity->id) ?></td>

                        <td>
                            <?php if ($activity->hasValue('goal') && $activity->goal): ?>
                                <?= $this->Html->link(
                                    $activity->goal->title,
                                    ['controller'=>'NdisGoals','action'=>'view',$activity->goal->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($activity->hasValue('milestone') && $activity->milestone): ?>
                                <?= $this->Html->link(
                                    $activity->milestone->title,
                                    ['controller'=>'Milestones','action'=>'view',$activity->milestone->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($activity->hasValue('support_worker') && $activity->support_worker): ?>
                                <?= $this->Html->link(
                                    trim($activity->support_worker->first_name.' '.($activity->support_worker->last_name ?? '')),
                                    ['controller'=>'SupportWorkers','action'=>'view',$activity->support_worker->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($activity->hasValue('participant') && $activity->participant): ?>
                                <?= $this->Html->link(
                                    trim($activity->participant->first_name.' '.($activity->participant->last_name ?? '')),
                                    ['controller'=>'Participants','action'=>'view',$activity->participant->id]
                                ) ?>
                            <?php endif; ?>
                        </td>

                        <td><?= h($activity->location) ?></td>

                        <td>
                            <?php if (!empty($activity->status)): ?>
                                <span class="pill status <?= $statusClass($activity->status) ?>">
                                    <?= $prettyStatus($activity->status) ?>
                                </span>
                            <?php endif; ?>
                        </td>

                        <td><?= h($activity->activity_date) ?></td>
                        <td><?= h($activity->created) ?></td>
                        <td><?= h($activity->modified) ?></td>

                        <?php if ($isAdmin || $isSupportWorker ): ?>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $activity->id]) ?>

                                <?php if ($can('edit', $activity)) : ?>
                                    <?= $this->Html->link(__('Edit'), ['action' => 'edit', $activity->id]) ?>
                                <?php endif; ?>

                                <?php if ($can('delete', $activity)) : ?>
                                    <?= $this->Form->postLink(
                                        __('Delete'),
                                        ['action' => 'delete', $activity->id],
                                        ['confirm' => __('Are you sure you want to delete # {0}?', $activity->id)]
                                    ) ?>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <!-- CARD VIEW -->
        <div id="activity-list" class="act-cards">
            <?php if (empty($activities) || $activities->count() === 0): ?>
                <div class="card empty"><?= __('No recent activities found.') ?></div>
            <?php else: ?>
                <?php foreach ($activities as $a): ?>
                    <?php
                    $title = $a->milestone->title
                        ?? $a->goal->title
                        ?? __('Activity #{0}', $a->id);
                    ?>
                    <article class="card act-card"
                             data-id="<?= (int)$a->id ?>"
                             data-at="<?= h(($a->activity_date instanceof \Cake\I18n\FrozenTime)
                                 ? $a->activity_date->i18nFormat("yyyy-MM-dd'T'HH:mm:ss")
                                 : (string)$a->activity_date) ?>">

                        <div class="act-card__top">
                            <h3 class="act-card__title"><?= h($title) ?></h3>
                            <?php if (!empty($a->status)): ?>
                                <span class="pill status <?= $statusClass($a->status) ?>">
                                    <?= $prettyStatus($a->status) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="act-card__meta muted">
                            <?= h($a->activity_date instanceof \Cake\I18n\FrozenTime
                                ? $a->activity_date->i18nFormat('d MMM y, h:mm a')
                                : (string)$a->activity_date) ?>
                            <?php if ($a->goal): ?> • <?= __('Goal: {0}', h($a->goal->title)) ?><?php endif; ?>
                            <?php if ($a->milestone): ?> • <?= __('Milestone: {0}', h($a->milestone->title)) ?><?php endif; ?>
                            <?php if (!empty($a->location)): ?> • <?= __('Location: {0}', h($a->location)) ?><?php endif; ?>
                        </div>

                        <?php if (!empty($a->description)): ?>
                            <p class="act-card__desc"><?= nl2br(h($a->description)) ?></p>
                        <?php endif; ?>

                        <?php if ($isAdmin || $isSupportWorker || $isParticipant): ?>
                            <div class="act-card__actions">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $a->id], ['class'=>'btn rf-btn']) ?>

                                <?php if ($can('edit', $a)) : ?>
                                    <?= $this->Html->link(__('Edit'), ['action' => 'edit', $a->id], ['class'=>'btn rf-btn']) ?>
                                <?php endif; ?>

                                <?php if ($can('delete', $a)) : ?>
                                    <?= $this->Form->postLink(
                                        __('Delete'),
                                        ['action' => 'delete', $a->id],
                                        ['confirm' => __('Delete activity #{0}?', $a->id), 'class'=>'btn rf-btn danger-soft']
                                    ) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <script>
            (() => {
                const listEl = document.getElementById('activity-list');
                function latestISO(){
                    const first = listEl?.querySelector('article');
                    return first ? first.dataset.at : '';
                }
                function paramsWithAfter(){
                    const form = document.getElementById('filters');
                    const p = new URLSearchParams(new FormData(form));
                    const after = latestISO();
                    if(after) p.set('after', after);
                    return p.toString();
                }
                async function poll(){
                    try{
                        const url = '<?= $this->Url->build(['controller'=>'Activities','action'=>'feed','_ext'=>'json']) ?>?' + paramsWithAfter();
                        const res = await fetch(url, {headers:{'Accept':'application/json'}});
                        if(!res.ok) return;
                        const data = await res.json();
                        if(!data.items || !data.items.length) return;

                        for(const item of data.items){
                            const card = document.createElement('article');
                            card.className = 'card act-card';
                            card.dataset.id = item.id;
                            card.dataset.at = item.occurred_at ?? '';
                            const title = item.milestone?.title || item.goal?.title || `Activity #${item.id}`;
                            card.innerHTML = `
                                <div class="act-card__top">
                                    <h3 class="act-card__title"></h3>
                                </div>
                                <div class="act-card__meta muted"></div>
                                ${item.description ? `<p class="act-card__desc"></p>` : ``}
                            `;
                            card.querySelector('.act-card__title').textContent = title;
                            const meta = [];
                            if(item.occurred_at){ meta.push(new Date(item.occurred_at).toLocaleString()); }
                            if(item.goal?.title){ meta.push('<?= __('Goal') ?>: ' + item.goal.title); }
                            if(item.milestone?.title){ meta.push('<?= __('Milestone') ?>: ' + item.milestone.title); }
                            if(item.location){ meta.push('<?= __('Location') ?>: ' + item.location); }
                            card.querySelector('.act-card__meta').textContent = meta.join(' • ');
                            if(item.description){ card.querySelector('.act-card__desc').textContent = item.description; }
                            listEl.prepend(card);
                        }
                    }catch(e){ /* silent */ }
                }
                setInterval(poll, 30000);
            })();
        </script>
    <?php endif; ?>

    <?= $this->element('pagination') ?>
</section>
