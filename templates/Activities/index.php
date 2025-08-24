<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface|\App\Model\Entity\Activity[] $activities
 * @var \App\Model\Entity\Participant $participant
 * @var \Cake\Collection\CollectionInterface $goalOptions
 * @var \Cake\Collection\CollectionInterface|null $participantOptions  // optional (admin/SW)
 * @var string|null $from
 * @var string|null $to
 * @var int|string|null $goalId
 */

$this->assign('title', 'Activities');

// who’s looking?
$role = strtolower((string)($this->Identity?->get('role') ?? ''));
$isParticipant   = $role === 'participant';
$isSupportWorker = $role === 'supportworker';
$isAdmin         = $role === 'admin';

// which view?
$viewMode  = (string)($this->request->getQuery('view') ?? 'cards'); // 'cards'|'table'
$showTable = $viewMode === 'table';
$toggleTo  = $showTable ? 'cards' : 'table';

// convenience
$backTarget = $isParticipant
    ? ['controller' => 'Pages','action' => 'display','home_participants']
    : ['controller' => 'Pages','action' => 'display','home']; // adjust if you want role-specific homes
?>
<section class="container">

    <header style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <h2 style="margin:0"><?= $showTable ? __('Activities (Table)') : __('Recent Activities') ?></h2>

            <!-- view toggle -->
            <?= $this->Html->link(
                $showTable ? __('Card view') : __('Table view'),
                ['?' => array_merge($this->request->getQueryParams(), ['view' => $toggleTo])],
                ['class' => 'button outline', 'style'=>'padding:.35rem .7rem']
            ) ?>
        </div>

        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <?= $this->Html->link(__('Back to Dashboard'), $backTarget, ['class' => 'button outline']) ?>

            <?php if ($isAdmin || $isSupportWorker): ?>
                <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'button']) ?>
            <?php endif; ?>
        </div>
    </header>

    <?php
    // Pretty label + class for status
    $prettyStatus = function (?string $s): string {
        $s = (string)$s;
        return match ($s) {
            'scheduled'   => __('Scheduled'),
            'in_progress' => __('In Progress'),
            'done'        => __('Completed'),
            'cancelled'   => __('Cancelled'),
            default       => h($s),
        };
    };
    $statusClass = function (?string $s): string {
        $s = strtolower((string)$s);
        return 'st-' . preg_replace('/[^a-z0-9]+/', '-', $s);
    };
    ?>

    <!-- Filters -->
    <form id="filters" method="get" style="display:flex; gap:8px; flex-wrap:wrap; margin:.75rem 0 1rem">
        <?php
        // keep current view when filtering
        foreach (['view' => $viewMode] as $k => $v) {
            echo $this->Form->hidden($k, ['value'=>$v]);
        }
        ?>

        <?php if (!$isParticipant && !empty($participantOptions)): ?>
            <label>Participant
                <select name="participant_id">
                    <?php
                    $currentPid = (int)($this->request->getQuery('participant_id') ?? ($participant->id ?? 0));
                    foreach ($participantOptions as $p) {
                        $pid = (int)$p->id;
                        $name = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
                        $sel = $pid === $currentPid ? 'selected' : '';
                        echo "<option value=\"{$pid}\" {$sel}>".h($name ?: ('#'.$pid))."</option>";
                    }
                    ?>
                </select>
            </label>
        <?php endif; ?>

        <label>From
            <input type="datetime-local" name="from" value="<?= h($from ?? '') ?>">
        </label>
        <label>To
            <input type="datetime-local" name="to" value="<?= h($to ?? '') ?>">
        </label>

        <label>Goal
            <select name="goal_id">
                <option value=""><?= __('All goals') ?></option>
                <?php foreach ($goalOptions ?? [] as $g): ?>
                    <option value="<?= (int)$g->id ?>" <?= ((string)$goalId === (string)$g->id) ? 'selected' : '' ?>>
                        <?= h($g->title) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <button class="button" type="submit"><?= __('Apply') ?></button>
    </form>

    <?php if ($showTable): ?>

        <!-- ======= TABLE VIEW (from scaffold) ======= -->
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th><?= $this->Paginator->sort('id') ?></th>
                    <th><?= $this->Paginator->sort('goal_id', __('Goal')) ?></th>
                    <th><?= $this->Paginator->sort('milestone_id', __('Milestone')) ?></th>
                    <th><?= $this->Paginator->sort('support_worker_id', __('Support Worker')) ?></th>
                    <th><?= $this->Paginator->sort('participant_id', __('Participant')) ?></th>
                    <th><?= $this->Paginator->sort('location') ?></th>
                    <td>
                        <?php if (!empty($activity->status)): ?>
                            <span class="pill status <?= $statusClass($activity->status) ?>">
                                <?= $prettyStatus($activity->status) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <th><?= $this->Paginator->sort('activity_date', __('When')) ?></th>
                    <th><?= $this->Paginator->sort('created') ?></th>
                    <th><?= $this->Paginator->sort('modified') ?></th>
                    <?php if ($isAdmin || $isSupportWorker): ?>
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
                                <?= $this->Html->link($activity->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $activity->goal->id]) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($activity->hasValue('milestone') && $activity->milestone): ?>
                                <?= $this->Html->link($activity->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $activity->milestone->id]) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($activity->hasValue('support_worker') && $activity->support_worker): ?>
                                <?= $this->Html->link(
                                    trim($activity->support_worker->first_name . ' ' . ($activity->support_worker->last_name ?? '')),
                                    ['controller' => 'SupportWorkers', 'action' => 'view', $activity->support_worker->id]
                                ) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($activity->hasValue('participant') && $activity->participant): ?>
                                <?= $this->Html->link(
                                    trim($activity->participant->first_name . ' ' . ($activity->participant->last_name ?? '')),
                                    ['controller' => 'Participants', 'action' => 'view', $activity->participant->id]
                                ) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= h($activity->location) ?></td>
                        <td><?= h($activity->activity_date) ?></td>
                        <td><?= h($activity->created) ?></td>
                        <td><?= h($activity->modified) ?></td>

                        <?php if ($isAdmin || $isSupportWorker): ?>
                            <td class="actions">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $activity->id]) ?>
                                <?= $this->Html->link(__('Edit'), ['action' => 'edit', $activity->id]) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['action' => 'delete', $activity->id],
                                    [
                                        'method' => 'delete',
                                        'confirm' => __('Are you sure you want to delete # {0}?', $activity->id),
                                    ]
                                ) ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>

        <!-- ======= CARD VIEW (friendly list for participants) ======= -->
        <div id="activity-list">
            <?php if (empty($activities) || $activities->count() === 0): ?>
                <div class="muted"><?= __('No recent activities found.') ?></div>
            <?php else: ?>
                <?php foreach ($activities as $a): ?>
                    <?php
                    // pick a simple title
                    $title = $a->milestone->title
                        ?? $a->goal->title
                        ?? __('Activity #{0}', $a->id);
                    ?>
                    <article class="card" data-id="<?= (int)$a->id ?>"
                             data-at="<?= h(($a->activity_date instanceof \Cake\I18n\FrozenTime)
                                 ? $a->activity_date->i18nFormat("yyyy-MM-dd'T'HH:mm:ss")
                                 : (string)$a->activity_date) ?>">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                            <h3 style="margin:0"><?= h($title) ?></h3>

                            <?php if (!empty($a->status)): ?>
                                <span class="pill status <?= $statusClass($a->status) ?>">
                                    <?= $prettyStatus($a->status) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="muted" style="margin:.25rem 0">
                            <?= h($a->activity_date instanceof \Cake\I18n\FrozenTime
                                ? $a->activity_date->i18nFormat('d MMM y, h:mm a')
                                : (string)$a->activity_date) ?>
                            <?php if ($a->goal): ?> • <?= __('Goal: {0}', h($a->goal->title)) ?><?php endif; ?>
                            <?php if ($a->milestone): ?> • <?= __('Milestone: {0}', h($a->milestone->title)) ?><?php endif; ?>
                            <?php if (!empty($a->location)): ?> • <?= __('Location: {0}', h($a->location)) ?><?php endif; ?>
                        </div>

                        <?php if (!empty($a->description)): ?>
                            <p><?= nl2br(h($a->description)) ?></p>
                        <?php endif; ?>

                        <?php if ($isAdmin || $isSupportWorker): ?>
                            <div style="margin-top:.35rem; display:flex; gap:.5rem; flex-wrap:wrap">
                                <?= $this->Html->link(__('View'), ['action' => 'view', $a->id], ['class'=>'btn-sm outline']) ?>
                                <?= $this->Html->link(__('Edit'), ['action' => 'edit', $a->id], ['class'=>'btn-sm outline']) ?>
                                <?= $this->Form->postLink(
                                    __('Delete'),
                                    ['action' => 'delete', $a->id],
                                    ['confirm' => __('Delete activity #{0}?', $a->id), 'class'=>'btn-sm danger']
                                ) ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- (Optional) lightweight polling – harmless if /Activities/feed isn’t implemented -->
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
                            card.className = 'card';
                            card.dataset.id = item.id;
                            card.dataset.at = item.activity_date ?? '';

                            const title = item.milestone?.title || item.goal?.title || `Activity #${item.id}`;

                            card.innerHTML = `
                          <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                            <h3 style="margin:0"></h3>
                          </div>
                          <div class="muted" style="margin:.25rem 0"></div>
                          ${item.description ? `<p></p>` : ``}
                        `;
                            card.querySelector('h3').textContent = title;
                            const meta = [];
                            if(item.activity_date){ meta.push(new Date(item.activity_date).toLocaleString()); }
                            if(item.goal?.title){ meta.push('<?= __('Goal') ?>: ' + item.goal.title); }
                            if(item.milestone?.title){ meta.push('<?= __('Milestone') ?>: ' + item.milestone.title); }
                            if(item.location){ meta.push('<?= __('Location') ?>: ' + item.location); }
                            card.querySelector('.muted').textContent = meta.join(' • ');
                            if(item.description){ card.querySelector('p').textContent = item.description; }

                            listEl.prepend(card);
                        }
                    }catch(e){ /* silent */ }
                }
                setInterval(poll, 30000); // 30s
            })();
        </script>

    <?php endif; ?>

    <?= $this->element('pagination') ?>
</section>

<style>
    .card { background:#fff;padding:12px 14px;border-radius:10px;border:1px solid #eee;margin-bottom:.75rem }
    .pill { font-size:.85rem; border:1px solid #ddd; border-radius:999px; padding:.15rem .6rem }
    .btn-sm { font-size:.9rem; padding:.25rem .55rem; border:1px solid #ddd; border-radius:6px; text-decoration:none }
    .btn-sm.outline { background:#fff }
    .btn-sm.danger { color:#b00; border-color:#b00 }
    @media (max-width:640px){ form#filters label{display:flex;flex-direction:column} }
</style>
