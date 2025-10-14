<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var mixed $backUrl
 */

$this->assign('title', h($activity->title ?: ('ACT-' . (string)$activity->id)));

$activityCode  = 'ACT-' . (string)$activity->id;
$activityTitle = (string)($activity->title ?? '');
$activityLabel = $activityTitle !== '' ? ($activityTitle . ' (' . $activityCode . ')') : $activityCode;

$authz    = $this->request->getAttribute('authorization');
$identity = $this->request->getAttribute('identity');
$can = function (string $ability) use ($authz, $identity, $activity): bool {
    return $authz && $identity ? (bool)$authz->can($identity, $ability, $activity) : false;
};

$prettyStatus = fn(?string $s): string => match ((string)$s) {
    'scheduled'   => __('Scheduled'),
    'in_progress' => __('In Progress'),
    'done'        => __('Completed'),
    'cancelled'   => __('Cancelled'),
    default       => (string)$s,
};
$chipForStatus = fn(?string $s): string => match ((string)$s) {
    'scheduled'   => 'chip chip-blue',
    'in_progress' => 'chip chip-blue',
    'done'        => 'chip chip-green',
    'cancelled'   => 'chip chip-grey',
    default       => 'chip',
};

$pName = $activity->participant
    ? trim(($activity->participant->first_name ?? '') . ' ' . ($activity->participant->last_name ?? ''))
    : null;
$sName = $activity->support_worker
    ? trim(($activity->support_worker->first_name ?? '') . ' ' . ($activity->support_worker->last_name ?? ''))
    : null;

$backSafe    = $backUrl ?? $this->request->referer(true) ?: ['controller' => 'Activities', 'action' => 'index'];
$statusLabel = $activity->status_label ?? $prettyStatus($activity->status);

$AU_TZ = 'Australia/Melbourne';

$fmtDate = function ($v) use ($AU_TZ): string {
    if (empty($v)) return '—';
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('dd MMM yyyy', $AU_TZ);
        }
        $t = strtotime((string)$v);
        return $t ? (new \Cake\I18n\FrozenTime($t))->i18nFormat('dd MMM yyyy', $AU_TZ) : (string)$v;
    } catch (\Throwable $e) {
        return (string)$v;
    }
};
$fmtTime = function ($v) use ($AU_TZ): string {
    if (empty($v)) return '—';
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('h:mm a', $AU_TZ);
        }
        $t = strtotime((string)$v);
        return $t ? (new \Cake\I18n\FrozenTime($t))->i18nFormat('h:mm a', $AU_TZ) : (string)$v;
    } catch (\Throwable $e) {
        return (string)$v;
    }
};
$fmtDateTime = function ($v) use ($AU_TZ): string {
    if (empty($v)) return '—';
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('dd MMM yyyy, h:mm a', $AU_TZ);
        }
        $t = strtotime((string)$v);
        return $t ? (new \Cake\I18n\FrozenTime($t))->i18nFormat('dd MMM yyyy, h:mm a', $AU_TZ) : (string)$v;
    } catch (\Throwable $e) {
        return (string)$v;
    }
};
?>
<section class="rf-shell container">

    <!-- Header -->
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            ['escape'=>false,'class'=>'rf-back-link','aria-label'=>__('Back'),
                'onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>

        <h1 class="rf-title">
            <?= h($activity->title ?: $activityCode) ?>
            <?php if ($activity->is_milestone): ?>
                <span class="chip chip-blue" style="margin-left:8px;"><?= __('Milestone') ?></span>
            <?php endif; ?>
        </h1>

        <div class="rf-actions" style="display:flex;gap:10px;">
            <?php if ($can('edit')): ?>
                <a href="<?= $this->Url->build(['action'=>'edit', $activity->id]) ?>"
                   class="btn rf-btn primary js-open-activity-edit"
                   data-activity-id="<?= (int)$activity->id ?>">
                    <?= __('Edit Activity') ?>
                </a>
            <?php endif; ?>

            <?php if ($can('delete')): ?>
                <?= $this->Form->postLink(
                    __('Delete'),
                    ['action' => 'delete', $activity->id],
                    [
                        'class'   => 'btn rf-btn',
                        'confirm' => __('Are you sure you want to delete activity {0}?', $activityLabel)
                    ]
                ) ?>
            <?php endif; ?>

        </div>
    </header>

    <!-- Shift Note (hasOne) -->
    <div class="pul-card">
        <h4 class="pul-subtitle"><?= __('Shift Note') ?></h4>

        <?php if ($activity->progress_update): ?>
            <?php $update = $activity->progress_update; ?>
            <div style="padding:8px;border-bottom:1px solid #eee;margin-bottom:12px;">
                <p><strong><?= h($update->title ?: __('(No title)')) ?></strong></p>
                <p class="muted" style="font-size:.9rem;">
                    <?= __('By: ') ?>
                    <?= $update->account
                        ? h(($update->account->first_name ?? '') . ' ' . ($update->account->last_name ?? ''))
                        : __('Unknown Support Worker') ?>
                    • <?= h($fmtDateTime($update->created)) ?>
                </p>
                <p class="muted" style="font-size:.9rem;">
                    <strong><?= __('Date: ') ?></strong><?= h($fmtDate($activity->activity_date)) ?>
                </p>

                <?php if ($update->support_provided): ?>
                    <p><?= h(mb_strimwidth($update->support_provided, 0, 120, '…')) ?></p>
                <?php endif; ?>

                <div style="margin-top:6px;display:flex;gap:8px;">
                    <?= $this->Html->link(__('View'), [
                        'controller' => 'ProgressUpdates',
                        'action' => 'view',
                        $update->id,
                        '?' => ['redirect' => $this->request->getRequestTarget()]
                    ], ['class'=>'btn rf-btn small']) ?>

                    <?php if ($can('edit')): ?>
                        <?= $this->Html->link(__('Edit'), [
                            'controller' => 'ProgressUpdates',
                            'action' => 'edit',
                            $update->id
                        ], ['class'=>'btn rf-btn small']) ?>
                    <?php endif; ?>

                    <?php if ($can('delete')): ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['controller' => 'ProgressUpdates', 'action' => 'delete', $update->id],
                            [
                                'class' => 'btn rf-btn small danger',
                                'confirm' => __('Are you sure you want to delete shift note #{0}?', $update->id)
                            ]
                        ) ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <p class="muted"><?= __('No shift note yet.') ?></p>
            <?php if ($activity->status === 'done'): ?>
                <div style="margin-top:10px;">
                    <?= $this->Html->link(
                        __('Add Shift Note'),
                        ['controller' => 'ProgressUpdates', 'action' => 'add', '?' => ['activity_id' => $activity->id]],
                        ['class'=>'btn rf-btn primary']
                    ) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="pul-grid">

        <!-- Overview -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Activity Overview') ?></h4>
            <div class="pul-info">
                <p><strong><?= __('Activity Code: ') ?></strong><?= h($activityCode) ?></p>
                <p><strong><?= __('Status: ') ?></strong>
                    <span class="<?= $chipForStatus($activity->status) ?>">
                        <?= h($statusLabel) ?>
                    </span>
                </p>
                <p><strong><?= __('Milestone: ') ?></strong>
                    <?= (int)$activity->is_milestone === 1 ? __('Yes') : __('No') ?>
                </p>
            </div>
            <div class="pul-info">
                <p><strong><?= __('Goal: ') ?></strong>
                    <?php if ($activity->ndis_goal): ?>
                        <?= $this->Html->link(
                            h($activity->ndis_goal->title),
                            ['controller' => 'NdisGoals', 'action' => 'view', $activity->ndis_goal->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('—') ?>
                    <?php endif; ?>
                </p>
                <p><strong><?= __('Participant: ') ?></strong>
                    <?php if ($activity->participant): ?>
                        <?= $this->Html->link(
                            h($pName ?: ('#'.$activity->participant->id)),
                            ['controller' => 'Accounts', 'action' => 'view', $activity->participant->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('—') ?>
                    <?php endif; ?>
                </p>
                <p><strong><?= __('Support Worker: ') ?></strong>
                    <?php if ($activity->support_worker): ?>
                        <?= $this->Html->link(
                            h($sName ?: ('#'.$activity->support_worker->id)),
                            ['controller' => 'Accounts', 'action' => 'view', $activity->support_worker->id]
                        ) ?>
                    <?php else: ?>
                        <?= __('—') ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Schedule -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Schedule') ?></h4>
            <div class="pul-info">
                <p><strong><?= __('Date: ') ?></strong><?= h($fmtDate($activity->activity_date)) ?></p>
                <p><strong><?= __('Start: ') ?></strong><?= h($fmtTime($activity->start_time)) ?></p>
                <p><strong><?= __('Finish: ') ?></strong><?= h($fmtTime($activity->finish_time)) ?></p>
                <p><strong><?= __('Location: ') ?></strong><?= h($activity->location ?: '—') ?></p>
            </div>
        </div>

        <!-- Description -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Description') ?></h4>
            <blockquote class="pul-notes">
                <?= $activity->description
                    ? $this->Text->autoParagraph(h($activity->description))
                    : '<span class="muted">'.__('No description.').'</span>' ?>
            </blockquote>
        </div>

        <!-- Meta -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Details & History') ?></h4>
            <div class="pul-info">
                <p><strong><?= __('Created: ') ?></strong><?= h($fmtDateTime($activity->created)) ?></p>
                <p><strong><?= __('Modified: ') ?></strong><?= h($fmtDateTime($activity->modified)) ?></p>
            </div>
        </div>
    </div>

    <div class="rf-actions" style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <?= $this->Html->link(
            __('Back'),
            $backSafe,
            ['class'=>'btn rf-btn','onclick'=>'if (window.history.length > 1) { history.back(); return false; }']
        ) ?>
    </div>
</section>

<style>
    .chip {
        display:inline-block;
        padding:2px 8px;
        border-radius:12px;
        font-size:0.75rem;
        line-height:1.2;
    }
    .chip-blue { background:#e0f2ff; color:#0366d6; }
    .chip-green { background:#dcfce7; color:#166534; }
    .chip-grey { background:#f3f4f6; color:#374151; }
</style>

<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(el);
            else if (typeof MS.open==='function') MS.open(el);
            else if (el) el.style.display='flex';
        }

        // --- define BEFORE use ---
        /** Wire “characters remaining” for any [id][maxlength] field inside `scope`. */
        function wireCharHints(scope){
            if (!scope) return;
            scope.querySelectorAll('[id][maxlength]').forEach((el) => {
                const hint = scope.querySelector(`.char-hint[data-for="${el.id}"]`);
                if (!hint) return;

                const max = parseInt(el.getAttribute('maxlength') || '0', 10) || 0;
                const paint = () => {
                    const used = (el.value || '').length;
                    const left = Math.max(0, max - used);
                    hint.textContent = left + ' <?= h(__('characters remaining')) ?>';
                    hint.style.display = 'block';
                };

                let composing = false;
                el.addEventListener('compositionstart', () => composing = true);
                el.addEventListener('compositionend',   () => { composing = false; paint(); });
                el.addEventListener('input',            () => { if (!composing) paint(); });

                paint(); // initial
            });
        }
        // --------------------------

        // Runs inline and external <script> tags inside a container, in order
        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) {
                    s.src = old.src;
                    s.async = false;
                } else {
                    s.text = old.textContent || '';
                }
                document.body.appendChild(s); // ensure execution
            });
        }

        async function openActivityEditModal(activityId){
            document.getElementById('activityEditModal')?.remove(); // de-dup previous

            const url = '<?= $this->Url->build(['controller'=>'Activities','action'=>'edit','__ID__']) ?>'
                .replace('__ID__', String(activityId)) + '?modal=1';

            try{
                const r = await fetch(url, {
                    headers: { 'X-Requested-With':'XMLHttpRequest', 'Accept':'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                // parse the HTML off-DOM
                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#activityEditModal');
                if (!modal) throw new Error('Modal HTML not found (#activityEditModal)');

                modal.setAttribute('data-remove-on-close', 'true');

                // append to DOM first so queries work
                document.body.appendChild(modal);

                // wire counters immediately (helper already defined above)
                wireCharHints(modal);

                // run any scripts from the fragment (outside & inside modal)
                runScripts(tmp);
                runScripts(modal);

                // call initializer if provided by fragment
                if (typeof window.initActivityEditModal === 'function') {
                    try { window.initActivityEditModal(modal); } catch (e) { console.warn(e); }
                }

                msOpen(modal);
            }catch(err){
                console.error('[EditActivityModal] load failed:', err);
                // fallback: open full edit page
                window.location.assign('<?= $this->Url->build(['controller'=>'Activities','action'=>'edit','__ID__']) ?>'
                    .replace('__ID__', String(activityId)));
            }
        }

        document.addEventListener('click', function(e){
            const btn = e.target.closest('.js-open-activity-edit');
            if (!btn) return;
            e.preventDefault();
            const id = btn.getAttribute('data-activity-id');
            if (id) openActivityEditModal(id);
        });
    })();
</script>
