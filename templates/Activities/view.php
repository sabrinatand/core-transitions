<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 * @var mixed $backUrl
 */

$this->assign('title', h($activity->title ?: ('ACT-' . (string)$activity->id)));



$this->set('breadcrumbs', [
    ['title' => __('Activities'), 'url' => ['controller' => 'Activities', 'action' => 'index']],
]);


$activityCode  = 'ACT-' . (string)$activity->id;
$activityTitle = (string)($activity->title ?? '');
$activityLabel = $activityTitle !== '' ? ($activityTitle . ' (' . $activityCode . ')') : $activityCode;

$authz    = $this->request->getAttribute('authorization');
$identity = $this->request->getAttribute('identity');
$can = function (string $ability) use ($authz, $identity, $activity): bool {
    return $authz && $identity ? (bool)$authz->can($identity, $ability, $activity) : false;
};


$uiCanEdit = function ($activity) use ($can): bool {
    $passesPolicy = $can('edit');
    $goalArchived = (bool)($activity->ndis_goal->is_archived ?? false);
    $onHold       = ((string)$activity->status === 'on_hold');

    if ($goalArchived && $onHold) return false;
    return $passesPolicy;
};

$prettyStatus = fn(?string $s): string => match ((string)$s) {
    'scheduled'   => __('Scheduled'),
    'in_progress' => __('In Progress'),
    'done'        => __('Completed'),
    'cancelled'   => __('Cancelled'),
    'on_hold'     => __('On Hold'),
    default       => (string)$s,
};
$chipForStatus = fn(?string $s): string => match ((string)$s) {
    'scheduled'   => 'chip chip-blue',
    'in_progress' => 'chip chip-blue',
    'done'        => 'chip chip-green',
    'cancelled'   => 'chip chip-grey',
    'on_hold'     => 'chip chip-amber',
    default       => 'chip',
};

$pName = $activity->participant
    ? trim(($activity->participant->first_name ?? '') . ' ' . ($activity->participant->last_name ?? ''))
    : null;
$sName = $activity->support_worker
    ? trim(($activity->support_worker->first_name ?? '') . ' ' . ($activity->support_worker->last_name ?? ''))
    : null;

$fallbackIndex = $this->Url->build(['controller' => 'Activities', 'action' => 'index']);

$explicitBack = (string)($this->getRequest()->getQuery('back') ?? '');
$backSafe     = $fallbackIndex;

$statusLabel = $activity->status_label ?? $prettyStatus($activity->status);

$selfUrl = $this->Url->build(['controller'=>'Activities','action'=>'view',$activity->id, '?' => array_filter(['back'=>$explicitBack])]);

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
        <a
            href="<?= h($backSafe) ?>"
            class="rf-back-link"
            aria-label="<?= h(__('Back')) ?>"
            id="actSmartBackTop"
            data-smart-back="1"
            data-fallback="<?= h($fallbackIndex) ?>"
            data-explicit-back="<?= h($explicitBack) ?>"
        >
            <?= $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']) ?>
        </a>

        <h1 class="rf-title">
            <?= h($activity->title ?: $activityCode) ?>
            <?php if ($activity->is_milestone): ?>
                <span class="chip chip-blue" style="margin-left:8px;"><?= __('Milestone') ?></span>
            <?php endif; ?>
        </h1>

        <div class="rf-actions" style="display:flex;gap:10px;">
            <?php if ($uiCanEdit($activity)) : ?>
                <a href="<?= $this->Url->build(['action'=>'edit', $activity->id]) ?>?back=<?= urlencode($selfUrl) ?>"
                   class="btn rf-btn primary js-open-activity-edit"
                   data-activity-id="<?= (int)$activity->id ?>">
                    <?= __('Edit Activity') ?>
                </a>
            <?php endif; ?>

            <?php if ($can('delete')): ?>
                <?= $this->Html->link(
                    __('Delete'),
                    ['action' => 'delete', $activity->id],
                    [
                        'class'              => 'btn rf-btn danger',
                        'data-confirm'       => true,
                        'data-title'         => __('Delete activity?'),
                        'data-message'       => __('Are you sure you want to delete “{0}”? This cannot be undone.', $activityLabel),
                        'data-ok-label'      => __('Delete'),
                        'data-ok-class'      => 'btn-brown',          // solid pill (same as your Confirm)
                        'data-cancel-label'  => __('Cancel'),
                        'data-cancel-class'  => 'btn-outline-brown',  // outline pill (same as Filters)
                        'data-icon'          => $this->Url->image('icons/delete-bin.png'),
                        'data-method'        => 'post',               // will be posted after user confirms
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
                        '?' => ['back' => $selfUrl]
                    ], ['class'=>'btn rf-btn small']) ?>

                    <?php if ($can('edit')): ?>
                        <?= $this->Html->link(__('Edit'), [
                            'controller' => 'ProgressUpdates',
                            'action' => 'edit',
                            $update->id,
                            '?' => ['back' => $selfUrl]
                        ], ['class'=>'btn rf-btn small']) ?>
                    <?php endif; ?>

                    <?php if ($can('delete')): ?>
                        <?= $this->Html->link(
                            __('Delete'),
                            ['controller' => 'ProgressUpdates', 'action' => 'delete', $update->id],
                            [
                                'class'              => 'btn rf-btn small danger',
                                'data-confirm'       => true,
                                'data-title'         => __('Delete shift note?'),
                                'data-message'       => __('Are you sure you want to delete shift note #{0}? This cannot be undone.', $update->id),
                                'data-ok-label'      => __('Delete'),
                                'data-ok-class'      => 'btn-brown',
                                'data-cancel-label'  => __('Cancel'),
                                'data-cancel-class'  => 'btn-outline-brown',
                                'data-icon'          => $this->Url->image('icons/delete-bin.png'),
                                'data-method'        => 'post',
                            ]
                        ) ?>
                    <?php endif; ?>

                </div>
            </div>
        <?php else: ?>
            <p class="muted"><?= __('No shift note yet.') ?></p>
            <?php if ($activity->status === 'done'): ?>
                <div style="margin-top:10px;">
                    <a href="<?= $this->Url->build([
                        'controller' => 'ProgressUpdates',
                        'action'     => 'add',
                        '?' => ['activity_id' => $activity->id, 'modal' => 1, 'back' => $selfUrl]
                    ]) ?>"
                       class="btn rf-btn primary js-open-shiftnote-add"
                       data-activity-id="<?= (int)$activity->id ?>"
                       aria-haspopup="dialog">
                        <?= __('Add Shift Note') ?>
                    </a>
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
        <a
            href="<?= h($backSafe) ?>"
            class="btn rf-btn"
            id="actSmartBackBottom"
            data-smart-back="1"
            data-fallback="<?= h($fallbackIndex) ?>"
            data-explicit-back="<?= h($explicitBack) ?>"
        ><?= h(__('Back')) ?></a>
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
    .chip-blue  { background:#e0f2ff; color:#0366d6; }
    .chip-green { background:#dcfce7; color:#166534; }
    .chip-grey  { background:#f3f4f6; color:#374151; }
    /* 新增：on_hold 的提示色，可按你们设计系统调整 */
    .chip-amber { background:#fef3c7; color:#92400e; }
</style>

<script>
    (function(){
        const ACT_ID = <?= (int)$activity->id ?>;
        const KEY_PER_ACT = 'ACT:back:' + ACT_ID;        // per-activity back target
        const KEY_LASTLIST = 'ACT:lastList';             // optional global last-list (your existing key)

        function isSameOriginUrl(u){
            try{ const url = new URL(u, location.origin); return url.origin === location.origin; }
            catch(e){ return false; }
        }
        // pages we never consider “list-like”
        function isChildPage(u){
            try{
                const url = new URL(u, location.origin);
                const p = url.pathname.toLowerCase();
                return /(progress[-_]updates|shift[-_]notes|activities\/(add|edit))/.test(p);
            }catch(e){ return false; }
        }
        // /activities/view/:id
        function activityViewId(u){
            try{
                const url = new URL(u, location.origin);
                const m = url.pathname.match(/\/activities\/view\/(\d+)(?:\/|$)/i);
                return m ? m[1] : null;
            }catch(e){ return null; }
        }

        const explicitBack = (new URL(location.href)).searchParams.get('back') || '';

        // ----- Establish the per-activity back target (idempotent) -----
        (function establishPerActivityBack(){
            let stored = '';
            try{ stored = sessionStorage.getItem(KEY_PER_ACT) || ''; } catch(_){}

            // If a ?back= is present, it wins and (re)sets the per-activity target.
            if (explicitBack && isSameOriginUrl(explicitBack)) {
                try { sessionStorage.setItem(KEY_PER_ACT, explicitBack); } catch(_){}
                return;
            }

            // If we already have a per-activity target, do NOT overwrite on reloads (e.g. after modal save).
            if (stored) return;

            const ref = document.referrer || '';
            const canUseRef = ref && isSameOriginUrl(ref) && !isChildPage(ref) &&
                (activityViewId(ref) !== activityViewId(location.href));

            // Fall back to your global last-list if present.
            let lastList = '';
            try { lastList = sessionStorage.getItem(KEY_LASTLIST) || ''; } catch(_){}

            const candidate = canUseRef ? ref : (isSameOriginUrl(lastList) ? lastList : '');

            if (candidate) {
                try { sessionStorage.setItem(KEY_PER_ACT, candidate); } catch(_){}
            }
        })();

        // (Optional) keep your global "last list" memory, but never store the same view page as current.
        (function rememberGlobalList(){
            const ref = document.referrer || '';
            if (!ref || !isSameOriginUrl(ref) || isChildPage(ref)) return;
            const curViewId = activityViewId(location.href);
            const refViewId = activityViewId(ref);
            if (curViewId && refViewId && curViewId === refViewId) return;
            try { sessionStorage.setItem(KEY_LASTLIST, ref); } catch(_){}
        })();

        // ----- Back click -> prefer per-activity target, else fallback to your existing chain -----
        document.addEventListener('click', function(e){
            const a = e.target.closest('a[data-smart-back="1"]');
            if (!a) return;

            e.preventDefault();

            const fallback = a.getAttribute('data-fallback') || '/';
            const explicitAttr = a.getAttribute('data-explicit-back') || '';

            let perAct = '';
            let lastList = '';
            try { perAct   = sessionStorage.getItem(KEY_PER_ACT)   || ''; } catch(_){}
            try { lastList = sessionStorage.getItem(KEY_LASTLIST)  || ''; } catch(_){}

            const ref = document.referrer || '';

            const candidates = [
                explicitAttr,
                perAct,                                  // <— strongest persisted target for this activity
                isSameOriginUrl(lastList) ? lastList : '',
                (ref && isSameOriginUrl(ref) && !isChildPage(ref)) ? ref : '',
                fallback
            ].filter(Boolean);

            const dest = candidates.find(isSameOriginUrl) || fallback;
            location.assign(dest);
        });
    })();
</script>

<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(el);
            else if (typeof MS.open==='function') MS.open(el);
            else if (el) el.style.display='flex';
        }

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

        // Runs inline and external <script> tags inside a container, in order
        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) { s.src = old.src; s.async = false; } else { s.text = old.textContent || ''; }
                document.body.appendChild(s);
            });
        }

        async function openActivityEditModal(activityId){
            document.getElementById('activityEditModal')?.remove(); // de-dup previous

            const url = '<?= $this->Url->build(['controller'=>'Activities','action'=>'edit','__ID__']) ?>'
                .replace('__ID__', String(activityId)) + '?modal=1&back=<?= urlencode($selfUrl) ?>';

            try{
                const r = await fetch(url, {
                    headers: { 'X-Requested-With':'XMLHttpRequest', 'Accept':'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#activityEditModal');
                if (!modal) throw new Error('Modal HTML not found (#activityEditModal)');

                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                wireCharHints(modal);
                runScripts(tmp);
                runScripts(modal);

                if (typeof window.initActivityEditModal === 'function') {
                    try { window.initActivityEditModal(modal); } catch (e) { console.warn(e); }
                }

                msOpen(modal);
            }catch(err){
                console.error('[EditActivityModal] load failed:', err);
                window.location.assign('<?= $this->Url->build(['controller'=>'Activities','action'=>'edit','__ID__']) ?>'
                    .replace('__ID__', String(activityId)) + '?back=<?= urlencode($selfUrl) ?>');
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
<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(el);
            else if (typeof MS.open==='function') MS.open(el);
            else if (el) el.style.display='flex';
        }
        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) { s.src = old.src; s.async = false; document.body.appendChild(s); }
                else { s.text = old.textContent || ''; document.body.appendChild(s); }
            });
        }
        async function openShiftNoteAddModal(activityId){
            document.getElementById('shiftNoteAddModal')?.remove();

            const addBase = <?= json_encode($this->Url->build(['controller'=>'ProgressUpdates','action'=>'add']), JSON_UNESCAPED_SLASHES) ?>;
            const backUrl = encodeURIComponent(window.location.href);
            const qs = ['modal=1', activityId ? ('activity_id=' + encodeURIComponent(activityId)) : '', 'back=' + backUrl]
                .filter(Boolean).join('&');
            const url = addBase + (addBase.includes('?') ? '&' : '?') + qs;

            try{
                const r = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#shiftNoteAddModal');
                if (!modal) throw new Error('Modal HTML not found (#shiftNoteAddModal)');

                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);

                if (typeof window.initShiftNoteAddModal === 'function') {
                    try { window.initShiftNoteAddModal(modal); } catch (e) { console.warn(e); }
                }
                msOpen(modal);
            } catch (err){
                console.error('[AddShiftNoteModal] load failed:', err);
                const fallback = addBase + (addBase.includes('?') ? '&' : '?')
                    + 'modal=1&'
                    + (activityId ? ('activity_id=' + encodeURIComponent(activityId) + '&') : '')
                    + 'back=' + backUrl;
                window.location.assign(fallback);
            }
        }
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.js-open-shiftnote-add');
            if (!btn) return;
            if (e.metaKey || e.ctrlKey) return; // allow new tab
            e.preventDefault();
            const id = btn.getAttribute('data-activity-id') || '';
            openShiftNoteAddModal(id);
        });
    })();
</script>

<style>
    /* keep modal inputs consistent with index */
    #shiftNoteAddModal input[type="time"].rf-input,
    #shiftNoteAddModal select.rf-input,
    #shiftNoteAddModal textarea.rf-textarea {
        min-height:42px;
    }
</style>


