<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 */

use Cake\Routing\Router;

$this->assign('title', h($activity->title ?: ('ACT-' . (string)$activity->id)));

$goalsIndexAbs    = Router::url(['controller' => 'NdisGoals',   'action' => 'index'], true);
$fallbackIndexAbs = Router::url(['controller' => 'Activities', 'action' => 'index'], true);

$this->set('breadcrumbs', [
    ['title' => __('Activities'), 'url' => ['controller' => 'Activities', 'action' => 'index']],
]);

$activityCode  = 'ACT-' . (string)$activity->id;
$activityTitle = (string)($activity->title ?? '');
$activityLabel = $activityTitle !== '' ? ($activityTitle . ' (' . $activityCode . ')') : $activityCode;

$authz    = $this->request->getAttribute('authorization');
$identity = $this->request->getAttribute('identity');

$role            = strtolower((string)($identity?->get('role') ?? ''));
$isAdmin         = $role === 'admin';
$isSupportworker = $role === 'supportworker';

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

/**
 * Back / redirect handling
 * - if ?back= is present and NOT pointing to this same activity and NOT a shift-note view, use it
 * - else, if referer is present and NOT a shift-note view, use referer
 * - else fallback to Activities::index
 */
$request   = $this->getRequest();
$selfPath  = Router::url(['controller' => 'Activities', 'action' => 'view', $activity->id], false);
$referer   = (string)$request->referer(true);

$indexAbs  = Router::url(['controller' => 'Activities', 'action' => 'index'], true);

// sticky origin across the whole journey
$entry = rawurldecode((string)$request->getQuery('entry'));
if ($entry === '' || $entry === null) {
    $entry = ($referer && parse_url($referer, PHP_URL_PATH) !== $selfPath) ? $referer : $indexAbs;
}

// immediate parent: only trust ?back=; do NOT fall back to referer when we already have an entry,
// otherwise after returning from a child page, "Back" would bounce us back into the child again.
$explicitBack = rawurldecode((string)$request->getQuery('back'));
if ($explicitBack === '' && $entry === '' && $referer && parse_url($referer, PHP_URL_PATH) !== $selfPath) {
    $explicitBack = $referer;
}

// Prefer explicit back (when supplied), else the original entry/origin.
$backSafe = $explicitBack !== '' ? $explicitBack : $entry;


// Normalise entry/back/backSafe to include the app base prefix if they are root-relative.
$base = (string)($request->getAttribute('base') ?? ''); // e.g. '/team009-app_fit3048'
$norm = function (?string $u) use ($base): string {
    $u = (string)($u ?? '');
    if ($u === '') return $u;
    // Absolute URL? Leave as-is.
    if (preg_match('~^https?://~i', $u)) return $u;
    // If it starts with '/' but not with the app base, prefix the base.
    if ($base !== '' && str_starts_with($u, '/') && !str_starts_with($u, $base . '/')) {
        return $base . $u;
    }
    return $u;
};

$entry = $norm($entry);
$explicitBack = $norm($explicitBack);
$backSafe = $norm($backSafe);

// Carry the journey origin forward when navigating back to parent (e.g., Goal view)
// Insert query before any #fragment to keep '#pv/...'
$__appendQueryBeforeFragment = static function (string $url, string $paramKV): string {
    if ($url === '') return $url;
    $hashPos = strpos($url, '#');
    if ($hashPos !== false) {
        $head = substr($url, 0, $hashPos);
        $frag = substr($url, $hashPos);
        $sep  = (strpos($head, '?') !== false ? '&' : '?');
        return $head . $sep . $paramKV . $frag;
    }
    $sep = (strpos($url, '?') !== false ? '&' : '?');
    return $url . $sep . $paramKV;
};

// Prefer a clean /participants#pv/... URL instead of ?entry=... for the final hop
$participantsIndex   = \Cake\Routing\Router::url(['controller' => 'Participants', 'action' => 'index'], false);
$pointsToParticipants = function (string $u) use ($participantsIndex): bool {
    $s = (string)$u;
    // If absolute, compare by PATH only
    if (preg_match('~^https?://~i', $s)) {
        $parts = parse_url($s);
        $s = (string)($parts['path'] ?? '');
    }
    $pathNoQ = preg_replace('~[#?].*$~', '', $s);
    return rtrim($pathNoQ, '/') === rtrim($participantsIndex, '/');
};
$activitiesIndex = \Cake\Routing\Router::url(['controller' => 'Activities', 'action' => 'index'], false);
$pointsToActivities = function (string $u) use ($activitiesIndex): bool {
    $s = (string)$u;
    // If absolute, compare by PATH only
    if (preg_match('~^https?://~i', $s)) {
        $parts = parse_url($s);
        $s = (string)($parts['path'] ?? '');
    }
    $pathNoQ = preg_replace('~[#?].*$~', '', $s);
    return rtrim($pathNoQ, '/') === rtrim($activitiesIndex, '/');
};
// Extract "#pv/..." even if entry is double-encoded
$extractPvHash = static function (?string $u): string {
    $s = (string)($u ?? '');
    for ($i = 0; $i < 3; $i++) {
        $d = rawurldecode($s);
        if ($d === $s) break;
        $s = $d;
    }
    $hp = strpos($s, '#');
    return ($hp !== false) ? substr($s, $hp) : '';
};

$encodeHash = static function (?string $u): string {
    $u = (string)($u ?? '');
    return str_contains($u, '#') ? str_replace('#', '%23', $u) : $u;
};


$pvHash = $extractPvHash($entry);

$entrySafe = $encodeHash($entry);

$stripQueryInFragment = static function (string $u): string {
    $p = strpos($u, '#');
    if ($p === false) return $u;
    $head = substr($u, 0, $p);
    $frag = substr($u, $p + 1);
    $frag = preg_replace('~[?&].*$~', '', $frag); // remove everything after first ? or &
    return $head . '#' . $frag;
};

// If the target already has "#pv/..", strip any trailing "&entry=..." that may have leaked into the fragment
$backSafe = $stripQueryInFragment($backSafe);

if ($pointsToActivities($backSafe)) {
    // Keep Activities index clean: remove any existing entry param if present.
    $backSafe = preg_replace('~([?&])entry=[^&#]*~', '$1', $backSafe);
    $backSafe = rtrim(rtrim($backSafe, '&'), '?');
} elseif ($entry !== '' && strpos($backSafe, 'entry=') === false) {
    if ($pointsToParticipants($backSafe)) {
        // Prefer PV hash from entry; else derive from THIS activity’s participant
        if (strpos($backSafe, '#') === false) {
            $pid  = (int)($activity->participant_id ?? ($activity->participant?->id ?? 0));
            $hash = $pvHash !== '' ? $pvHash : ($pid ? ('#pv/' . $pid . '/goals') : '');
            if ($hash !== '') {
                $backSafe .= $hash;
            }
        }
        // Do NOT append ?entry= when targeting /participants
    } else {
        $backSafe = $__appendQueryBeforeFragment($backSafe, 'entry=' . rawurlencode($entry));
    }
}




// self URL to pass down to child pages/modals, preserving entry
$selfUrl = Router::url([
    'controller' => 'Activities',
    'action'     => 'view',
    $activity->id,
    '?'          => ['entry' => $entry]
], true);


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
    } catch (\Throwable) { return (string)$v; }
};
$fmtTime = function ($v) use ($AU_TZ): string {
    if (empty($v)) return '—';
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('h:mm a', $AU_TZ);
        }
        $t = strtotime((string)$v);
        return $t ? (new \Cake\I18n\FrozenTime($t))->i18nFormat('h:mm a', $AU_TZ) : (string)$v;
    } catch (\Throwable) { return (string)$v; }
};
$fmtDateTime = function ($v) use ($AU_TZ): string {
    if (empty($v)) return '—';
    try {
        if (is_object($v) && method_exists($v, 'i18nFormat')) {
            return $v->i18nFormat('dd MMM yyyy, h:mm a', $AU_TZ);
        }
        $t = strtotime((string)$v);
        return $t ? (new \Cake\I18n\FrozenTime($t))->i18nFormat('dd MMM yyyy, h:mm a', $AU_TZ) : (string)$v;
    } catch (\Throwable) { return (string)$v; }
};
?>
<section class="rf-shell container">

    <!-- Header -->
    <header class="rf-header">
        <a
            href="<?= h($backSafe) ?>"
            class="rf-back-link"
            aria-label="<?= h(__('Back')) ?>"
            id="actBackTop"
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
                <a href="<?= $this->Url->build(['action'=>'edit', $activity->id]) ?>?back=<?= urlencode($selfUrl) ?>&entry=<?= urlencode($entry) ?>"
                   class="btn rf-btn primary js-open-activity-edit"
                   data-activity-id="<?= (int)$activity->id ?>">
                    <?= __('Edit Activity') ?>
                </a>
            <?php endif; ?>

            <?php if ($can('delete')): ?>
                <?php
                // Build a clean absolute redirect once (works whether $explicitBack is empty, root-relative, or absolute)
                $___basePath   = rtrim($this->Url->build('/', ['escape' => false]), '/');                                 // e.g. /team009-app_fit3048
                $___raw        = $explicitBack !== '' ? $explicitBack : $goalsIndexAbs;                                   // may be abs or root-rel
                $___noOrigin   = preg_replace('~^https?://[^/]+~i', '', (string)$___raw);                                 // strip scheme+host if any
                $___pathOnly   = preg_replace('#^' . preg_quote($___basePath, '#') . '#', '', $___noOrigin);              // drop base if already there
                $___pathOnly   = '/' . ltrim($___pathOnly, '/');                                                          // ensure single leading /
                $___redirectAbs= preg_match('~^https?://~i', (string)$___raw) ? (string)$___raw                           // keep absolute as-is
                    : $this->Url->build($___pathOnly, ['fullBase' => true, 'escape' => false]);             // make absolute once
                ?>
                <?= $this->Html->link(
                    __('Delete'),
                    ['action' => 'delete', $activity->id, '?' => ['redirect' => $___redirectAbs]],
                    [
                        'class'              => 'btn rf-btn danger',
                        'data-confirm'       => true,
                        'data-title'         => __('Delete activity?'),
                        'data-message'       => __('Are you sure you want to delete “{0}”? This cannot be undone.', $activityLabel),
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
                <?php if ($isAdmin || $isSupportworker): ?>
                    <p><strong><?= __('Milestone: ') ?></strong>
                        <?= (int)$activity->is_milestone === 1 ? __('Yes') : __('No') ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="pul-info">
                <p><strong><?= __('Goal: ') ?></strong>
                    <?php if ($activity->ndis_goal): ?>
                        <?= $this->Html->link(
                            h($activity->ndis_goal->title),
                            ['controller' => 'NdisGoals', 'action' => 'view', $activity->ndis_goal->id, '?' => [
                                'back'  => $selfUrl,
                                'entry' => $entrySafe, // '#' encoded to '%23'
                            ]]
                        ) ?>
                    <?php else: ?>
                        <?= __('—') ?>
                    <?php endif; ?>
                </p>
                <p><strong><?= __('Participant: ') ?></strong>
                    <?= $activity->participant ? h($pName ?: ('#'.$activity->participant->id)) : __('—') ?>
                </p>
                <p><strong><?= __('Support Worker: ') ?></strong>
                    <?= $activity->support_worker ? h($sName ?: ('#'.$activity->support_worker->id)) : __('—') ?>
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

        <?php if ($isAdmin): ?>
            <!-- Meta -->
            <div class="pul-card">
                <h4 class="pul-subtitle"><?= __('Details & History') ?></h4>
                <div class="pul-info">
                    <p><strong><?= __('Created: ') ?></strong><?= h($fmtDateTime($activity->created)) ?></p>
                    <p><strong><?= __('Modified: ') ?></strong><?= h($fmtDateTime($activity->modified)) ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="rf-actions" style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <a
            href="<?= h($backSafe) ?>"
            class="btn rf-btn"
            id="actBackBottom"
        ><?= h(__('Back')) ?></a>
    </div>
</section>

<style>
    .chip { display:inline-block; padding:2px 8px; border-radius:12px; font-size:0.75rem; line-height:1.2; }
    .chip-blue  { background:#e0f2ff; color:#0366d6; }
    .chip-green { background:#dcfce7; color:#166534; }
    .chip-grey  { background:#f3f4f6; color:#374151; }
    .chip-amber { background:#fef3c7; color:#92400e; }
</style>

<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack||{};
            if (typeof MS.show==='function') MS.show(el);
            else if (typeof MS.open==='function') MS.open(el);
            else if (el) el.style.display='flex';
        }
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
                paint();
            });
        }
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
            document.getElementById('activityEditModal')?.remove();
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
            if (e.metaKey || e.ctrlKey) return;
            e.preventDefault();
            const id = btn.getAttribute('data-activity-id') || '';
            openShiftNoteAddModal(id);
        });
    })();
</script>

<style>
    #shiftNoteAddModal input[type="time"].rf-input,
    #shiftNoteAddModal select.rf-input,
    #shiftNoteAddModal textarea.rf-textarea { min-height:42px; }
</style>









