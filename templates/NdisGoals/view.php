<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var mixed $backUrl
 */

$this->assign('title', h($ndisGoal->title));
$this->set('breadcrumbs', [
    ['title' => __('NDIS Goals'), 'url' => ['controller' => 'NdisGoals', 'action' => 'index']],
]);

$chipForStatus = fn (?string $s) => match ($s) {
    'planned'     => 'chip chip-red',
    'in_progress' => 'chip chip-blue',
    'on_hold'     => 'chip chip-grey',
    'completed'   => 'chip chip-green',
    default       => 'chip',
};

$totalActivities      = count($ndisGoal->activities ?? []);
$completedActivities  = count(array_filter($ndisGoal->activities ?? [], fn($a) => $a->status === 'done'));
$progressPercent      = $totalActivities > 0 ? (int)round($completedActivities * 100 / $totalActivities) : 0;

$identity        = $this->request->getAttribute('identity');
$role            = strtolower((string)($identity?->get('role') ?? ''));
$isAdmin         = $role === 'admin';
$isGuardian      = $role === 'guardian';
$isSupportworker = $role === 'supportworker';

$isArchived  = ((int)($ndisGoal->is_archived ?? 0) === 1)
    || strtolower((string)($ndisGoal->status ?? '')) === 'archived'
    || !empty($ndisGoal->archived_at ?? null);

$request   = $this->getRequest();
$selfPath  = $request->getPath();
$referer   = (string)$request->referer(true);
$indexAbs  = $this->Url->build(['controller' => 'NdisGoals','action' => 'index'], ['fullBase' => true]);


// --- Base-aware, double-safe back/entry (store as PATHS w/out base; render with base once)
$base = (string)($request->getAttribute('base') ?? ''); // e.g. '/team009-app_fit3048'

// Index (for fallback). We’ll strip base off it next.
$indexPathWithBase = $this->Url->build(['controller' => 'NdisGoals','action' => 'index'], ['fullBase' => false]);

// Helper: strip host + query into path, ensure leading '/', then REMOVE one leading app base.
// Returns a PATH WITHOUT the app base (e.g. '/ndis-goals')
$toPathNoBase = function (?string $u) use ($base): string {
    $u = (string)($u ?? '');
    if ($u === '') return '';

    if (preg_match('~^https?://~i', $u)) {
        $parts = parse_url($u);
        $p = (string)($parts['path'] ?? '/');
        $q = isset($parts['query'])    ? ('?' . $parts['query'])       : '';
        $f = isset($parts['fragment']) ? ('#' . $parts['fragment'])    : '';
        $u = $p . $q . $f; // keep fragment
    }
    if ($u === '') $u = '/';
    if ($u[0] !== '/') $u = '/' . ltrim($u, '/');

    if ($base !== '' && str_starts_with($u, rtrim($base, '/') . '/')) {
        $u = substr($u, strlen(rtrim($base, '/')));
        if ($u === '' || $u[0] !== '/') $u = '/' . ltrim($u, '/');
    }
    return $u;
};

// 1) Decide raw paths (NO base). 'entry' is the journey origin.
// If 'entry' exists, do NOT fall back to referer for backPath; avoids bouncing to child.
$entryPath = rawurldecode((string)$request->getQuery('entry'));
if ($entryPath === '' || $entryPath === null) {
    $entryPath = ($referer && parse_url($referer, PHP_URL_PATH) !== $selfPath) ? $referer : $indexPathWithBase;
}
$backPath  = rawurldecode((string)$request->getQuery('back'));
if ($backPath === '' && ($entryPath === '' || $entryPath === null) && $referer && parse_url($referer, PHP_URL_PATH) !== $selfPath) {
    $backPath = $referer;
}

$entryPath    = $toPathNoBase($entryPath) ?: $toPathNoBase($indexPathWithBase);
$backPath     = $toPathNoBase($backPath);
$currentPath  = $toPathNoBase($this->request->getRequestTarget());
$selfNoBase   = $toPathNoBase($selfPath);

// 2) Final hrefs – PATHS only; Cake adds the base once
$entry    = $entryPath;
$backSafe = $backPath !== '' ? $backPath : $entryPath;

// Pick parent vs origin based on where the journey started
if ($entry !== '' && $backPath !== '') {
    $stripQ = static fn(string $u): string => preg_replace('~\?.*$~','', $u);
    $entryNoQ = $stripQ($entryPath);
    $backNoQ  = $stripQ($backPath);

    $entryIsGoalsFamily = str_starts_with($entryNoQ, '/ndis-goals');
    if ($entryIsGoalsFamily) {
        // Journey started from Goals (e.g., /ndis-goals or /ndis-goals/archived): prefer origin
        $backSafe = $entryPath;
    } else {
        // Journey started outside Goals (e.g., Activities): prefer the immediate parent
        $backSafe = $backPath;
    }
}

// Hard guard: if backSafe points to this same Goal view, use origin instead.
if ($backSafe !== '' && preg_replace('~\?.*$~','', $backSafe) === $selfNoBase) {
    $backSafe = $entry;
}

// Carry the journey origin forward when navigating back to parent (e.g., Goal index)
// Insert the query *before* any #fragment so the #pv/... hash remains parseable.
$__appendQueryBeforeFragment = static function (string $url, string $paramKV): string {
    if ($url === '') return $url;
    $hashPos = strpos($url, '#');
    if ($hashPos !== false) {
        $head = substr($url, 0, $hashPos);
        $frag = substr($url, $hashPos); // includes '#...'
        $sep  = (str_contains($head, '?') ? '&' : '?');
        return $head . $sep . $paramKV . $frag;
    }
    $sep = (str_contains($url, '?') ? '&' : '?');
    return $url . $sep . $paramKV;
};

// Prefer a clean /participants#pv/... URL instead of ?entry=... for the final hop
$participantsWithBase = $this->Url->build(['controller' => 'Participants', 'action' => 'index'], ['fullBase' => false]);
$participantsNoBase   = $toPathNoBase($participantsWithBase);
$pointsToParticipants = static function (string $u) use ($participantsNoBase): bool {
    $pathNoQ = preg_replace('~[#?].*$~', '', (string)$u);
    return rtrim($pathNoQ, '/') === rtrim($participantsNoBase, '/');
};
$extractPvHash = static function (?string $u) : string {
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


// --- NDIS Goals index detectors (keep URLs clean when returning to index/archived)
$goalsIndexWithBase = $this->Url->build(['controller' => 'NdisGoals', 'action' => 'index'], ['fullBase' => false]);
$goalsArchivedWithBase = $this->Url->build(['controller' => 'NdisGoals', 'action' => 'archived'], ['fullBase' => false]);

$goalsIndexNoBase = $toPathNoBase($goalsIndexWithBase);
$goalsArchivedNoBase = $toPathNoBase($goalsArchivedWithBase);

$pointsToGoalsIndex = static function (string $u) use ($goalsIndexNoBase, $goalsArchivedNoBase): bool {
    $pathNoQ = preg_replace('~[#?].*$~', '', (string)$u);
    $pathNoQ = rtrim($pathNoQ, '/');
    return $pathNoQ === rtrim($goalsIndexNoBase, '/') || $pathNoQ === rtrim($goalsArchivedNoBase, '/');
};

// Remove a single query parameter from a URL while preserving any #fragment.
$__stripParam = static function (string $url, string $param): string {
    $hashPos = strpos($url, '#');
    $frag = ($hashPos !== false) ? substr($url, $hashPos) : '';
    $head = ($hashPos !== false) ? substr($url, 0, $hashPos) : $url;

    $parts = parse_url($head) ?: [];
    $path = (string)($parts['path'] ?? '');
    $qs = [];

    if (!empty($parts['query'])) {
        parse_str($parts['query'], $qs);
        unset($qs[$param]);
    }

    $query = http_build_query($qs);
    return $path . ($query ? ('?' . $query) : '') . $frag;
};


$pvHash = $extractPvHash($entry);

$entryPathSafe = $encodeHash($entryPath);

$stripQueryInFragment = static function (string $u): string {
    $p = strpos($u, '#');
    if ($p === false) return $u;
    $head = substr($u, 0, $p);
    $frag = substr($u, $p + 1);
    $frag = preg_replace('~[?&].*$~', '', $frag);
    return $head . '#' . $frag;
};

$backSafe = $stripQueryInFragment($backSafe);

if ($entry !== '') {
    if ($pointsToParticipants($backSafe)) {
        // Prefer PV hash from entry; else derive from THIS goal’s participant
        if (strpos($backSafe, '#') === false) {
            $pid  = (int)($ndisGoal->participant_id ?? ($ndisGoal->participant?->id ?? 0));
            $hash = $pvHash !== '' ? $pvHash : ($pid ? ('#pv/' . $pid . '/goals') : '');
            if ($hash !== '') $backSafe .= $hash;
        }
        // never append ?entry for /participants
    } elseif ($pointsToGoalsIndex($backSafe)) {
        // keep the Goals index/archived URL clean — strip any pre-existing entry
        $backSafe = $__stripParam($backSafe, 'entry');
    } elseif (strpos($backSafe, 'entry=') === false) {
        // propagate origin everywhere else
        $backSafe = $__appendQueryBeforeFragment($backSafe, 'entry=' . rawurlencode($entry));
    }
}

?>

<?php $rfFormHref = $this->Url->assetUrl('css/rf-form.css'); ?>
<link rel="stylesheet" href="<?= h($rfFormHref) ?>">

<?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            [
                'escape'    => false,
                'class'     => 'rf-back-link',
                'aria-label'=> __('Back'),
            ]
        ) ?>

        <h1 class="rf-title" id="goalPageTitle"><?= h($ndisGoal->title) ?></h1>

        <div class="rf-actions" style="display:flex;gap:10px;">
            <?php if (($isAdmin || $isSupportworker) && !$isArchived): ?>
                <?php
                $gid = (int)$ndisGoal->id;
                $pid = (int)($ndisGoal->participant_id ?? $ndisGoal->participant?->id ?? 0);
                ?>
                <a
                    href="<?= $this->Url->build([
                        'controller' => 'Activities',
                        'action'     => 'add',
                        '?' => [
                            'modal'          => 1,
                            'goal_id'        => $gid,
                            'participant_id' => $pid,
                            'back'           => $currentPath,
                            'entry'          => $entryPathSafe,
                        ]
                    ]) ?>"
                    class="btn rf-btn primary js-open-activity-add"
                    data-view="cards"
                    data-goal="<?= $gid ?>"
                    data-participant="<?= $pid ?>"
                    aria-haspopup="dialog"
                ><?= __('Add Activity') ?></a>
            <?php endif; ?>

            <?php if ($isAdmin && !$isArchived): ?>
                <?php
                $editUrl = $this->Url->build([
                    'controller' => 'NdisGoals',
                    'action'     => 'edit',
                    $ndisGoal->id,
                    '?' => [
                        'modal'    => 1,
                        'redirect' => $currentPath,
                        'entry'    => $entryPathSafe,
                    ]
                ]);
                ?>
                <a href="<?= h($editUrl) ?>"
                   class="btn rf-btn primary js-goal-edit"
                   data-edit-url="<?= h($editUrl) ?>"><?= __('Edit Goal') ?></a>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <?php if ($isArchived): ?>

                    <?= $this->Html->link(
                        __('Unarchive'),
                        ['controller' => 'NdisGoals', 'action' => 'unarchive', $ndisGoal->id],
                        [
                            'class'              => 'btn rf-btn',
                            'data-confirm'       => true,
                            'data-title'         => __('Unarchive goal?'),
                            'data-message'       => __('Restore this goal to the Active list?'),
                            'data-ok-label'      => __('Unarchive'),
                            'data-ok-class'      => 'btn-brown',
                            'data-cancel-label'  => __('Cancel'),
                            'data-cancel-class'  => 'btn-outline-brown',
                            'data-icon'          => $this->Url->image('icons/unarchive.png'),
                            'data-method'        => 'post',
                        ]
                    ) ?>

                    <?php
                    // Prefer the immediate parent if available, else the journey origin.
                    // If that target is an Activities "view/:id" page, redirect to Activities index instead
                    $activitiesIndexAbs = $this->Url->build(['controller' => 'Activities', 'action' => 'index'], ['fullBase' => true]);
                    $maybeTarget        = $backSafe !== '' ? $backSafe : $entry;

                    // Use the already-defined $toPathNoBase helper above to normalise, then strip query/fragment
                    $maybePathNoBase = $toPathNoBase($maybeTarget);
                    $maybePathNoBase = preg_replace('~[#?].*$~', '', $maybePathNoBase);
                    $pointsToActivitiesView = (bool)preg_match('~^/activities/view/\d+$~i', rtrim($maybePathNoBase, '/'));

                    $redirAbs   = $pointsToActivitiesView
                        ? $activitiesIndexAbs
                        : $this->Url->build($maybeTarget, ['fullBase' => true]);

                    $redirParam = str_replace('#', '%23', $redirAbs); // keep fragment inside ?redirect=

                    ?>
                    <?= $this->Html->link(
                        __('Delete'),
                        ['controller' => 'NdisGoals', 'action' => 'delete', $ndisGoal->id, '?' => ['redirect' => $redirParam]],
                        [
                            'class'              => 'btn rf-btn danger',
                            'data-confirm'       => true,
                            'data-title'         => __('Delete goal?'),
                            'data-message'       => __('This will permanently delete the goal and cannot be undone.'),
                            'data-ok-label'      => __('Delete'),
                            'data-ok-class'      => 'btn-brown',
                            'data-cancel-label'  => __('Cancel'),
                            'data-cancel-class'  => 'btn-outline-brown',
                            'data-icon'          => $this->Url->image('icons/delete-bin.png'),
                            'data-method'        => 'post',
                        ]
                    ) ?>

                <?php else: ?>

                    <?= $this->Html->link(
                        __('Archive'),
                        ['controller' => 'NdisGoals', 'action' => 'archive', $ndisGoal->id],
                        [
                            'class'              => 'btn rf-btn',
                            'data-confirm'       => true,
                            'data-title'         => __('Archive this goal?'),
                            'data-message'       => __('You can restore it any time from the “Archived” tab.'),
                            'data-ok-label'      => __('Archive'),
                            'data-ok-class'      => 'btn-brown',
                            'data-cancel-label'  => __('Cancel'),
                            'data-cancel-class'  => 'btn-outline-brown',
                            'data-icon'          => $this->Url->image('icons/archive.png'),
                            'data-method'        => 'post',
                        ]
                    ) ?>

                <?php endif; ?>
            <?php endif; ?>

        </div>
    </header>

    <div class="pul-grid">
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Goal Overview') ?></h4>

            <div class="pul-info">
                <?php
                $pName = $ndisGoal->hasValue('participant')
                    ? trim(($ndisGoal->participant->first_name ?? '') . ' ' . ($ndisGoal->participant->last_name ?? ''))
                    : null;
                ?>
                <p><strong><?= __('Participant: ') ?></strong>
                    <?= $pName !== '' ? h($pName) : __('Not Available') ?>
                </p>


                <p><strong><?= __('Status: ') ?></strong>
                    <span class="<?= $chipForStatus($ndisGoal->status) ?>">
                        <?= h($ndisGoal->status_label ?? ucfirst((string)$ndisGoal->status)) ?>
                    </span>
                </p>
            </div>

            <div class="pul-info">
                <p><strong><?= __('Target Date: ') ?></strong> <?= h($ndisGoal->target_date) ?: '—' ?></p>

                <?php if ($isAdmin): ?>
                    <p><strong><?= __('Goal ID: ') ?></strong> <?= $this->Number->format($ndisGoal->id) ?></p>
                <?php endif; ?>

                <p><strong><?= __('Created: ') ?></strong> <?= h($ndisGoal->created) ?></p>

                <?php if ($isAdmin): ?>
                    <p><strong><?= __('Modified: ') ?></strong> <?= h($ndisGoal->modified) ?></p>
                <?php endif; ?>
            </div>

            <div class="pul-info">
                <h4 class="pul-subtitle" style="margin-top:8px;"><?= __('Activity Progress') ?></h4>
                <?php if ($totalActivities > 0): ?>
                    <p><?= __('{0}/{1} activities completed', $completedActivities, $totalActivities) ?></p>
                    <div style="background:#eee;border-radius:6px;overflow:hidden;width:100%;max-width:400px;height:20px;">
                        <div style="background:#4caf50;width:<?= $progressPercent ?>%;height:100%;transition:width .3s;"></div>
                    </div>
                    <small><?= $progressPercent ?>%</small>
                <?php else: ?>
                    <p class="muted"><?= __('No activities yet') ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Description') ?></h4>
            <blockquote class="pul-notes">
                <?= $this->Text->autoParagraph(h($ndisGoal->description)); ?>
            </blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Activities') ?></h4>
            <?php if (!empty($ndisGoal->activities)): ?>
                <ul class="pvm-people">
                    <?php foreach ($ndisGoal->activities as $a): ?>
                        <li>
                            <a class="pvm-person"
                               href="<?= $this->Url->build([
                                   'controller' => 'Activities',
                                   'action'     => 'view',
                                   $a->id,
                                   '?' => [
                                       'back'  => $currentPath,
                                       'entry' => $entryPathSafe,
                                   ],
                               ]) ?>">
                            <span class="pvm-person-name"><?= h($a->title ?: __('(Untitled Activity)')) ?></span>
                                <?php if (!empty($a->status)): ?>
                                    <span class="chip <?= $chipForStatus($a->status) ?>"><?= h(ucfirst((string)$a->status)) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted"><?= __('No activities linked to this goal yet.') ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="rf-actions" style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <?= $this->Html->link(__('Back'), $backSafe, ['class'=>'btn rf-btn']) ?>
    </div>
</section>

<!-- Edit Goal modal loader (unchanged except for using current page URL as redirect) -->
<script>
    (function () {
        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) s.setAttribute(name, value);
                if (old.src) { s.src = old.src; s.async = false; } else { s.text = old.textContent || ''; }
                document.body.appendChild(s);
            });
        }

        async function openGoalEdit(url) {
            const existing = document.getElementById('goalEditModal');
            if (existing) existing.remove();

            try {
                const res  = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    },
                    credentials: 'same-origin'
                });
                const html = await res.text();

                const tmp  = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#goalEditModal') || tmp.firstElementChild;
                if (!modal) return;

                document.body.appendChild(modal);
                if (window.RFGoalModal) window.RFGoalModal.show(modal);
                else modal.style.display = 'flex';

                runScripts(tmp);
                runScripts(modal);

                if (window.initGoalEditForm) window.initGoalEditForm(modal);
            } catch (e) {
                console.error('Failed to load Edit Goal modal.', e);
            }
        }

        document.addEventListener('click', (e) => {
            const a = e.target.closest('.js-goal-edit');
            if (!a) return;
            e.preventDefault();

            const base = a.getAttribute('data-edit-url') || a.getAttribute('href') || '';
            if (!base) return;

            const u = new URL(base, window.location.origin);
            if (!u.searchParams.has('redirect')) {
                u.searchParams.set('redirect', window.location.href);
            }
            openGoalEdit(u.toString());
        });

        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-close-modal="goalEditModal"]')) {
                const el = document.getElementById('goalEditModal');
                if (el) el.remove();
            }
            const overlay = e.target.closest('#goalEditModal.modal-overlay');
            if (overlay && e.target === overlay) overlay.remove();
        });

        window.addEventListener('ndisgoal:updated', () => { location.reload(); });
    })();
</script>

<script>
    (function () {
        function cap(el){
            const max = parseInt(el.getAttribute('maxlength')||'0',10);
            if (!max || el.value.length <= max) return;
            const pos = Math.min(max, el.selectionStart ?? max);
            el.value = el.value.slice(0, max);
            try{ el.setSelectionRange(pos,pos);}catch(_){}
        }
        function upd(scope, el){
            const max = parseInt(el.getAttribute('maxlength')||'0',10);
            if(!max) return;
            const id = el.id || '';
            const hint = id ? scope.querySelector(`.char-hint[data-for="${(window.CSS&&CSS.escape)?CSS.escape(id):id}"]`) : null;
            if(!hint) return;
            const left = Math.max(0, max - el.value.length);
            hint.textContent = `${left} ${left===1?'character':'characters'} remaining`;
        }
        function wire(scope, el){
            if(!el || el.__charCounterAttached) return;
            el.__charCounterAttached = true;
            let composing=false;
            el.addEventListener('compositionstart', ()=> composing=true);
            el.addEventListener('compositionend', ()=>{ composing=false; cap(el); upd(scope,el); });
            el.addEventListener('input', ()=>{ if(!composing){ cap(el); upd(scope,el); }});
            el.addEventListener('change', ()=>{ cap(el); upd(scope,el); });
            upd(scope, el);
        }
        function apply(root){
            const host = root?.querySelector ? root : document;
            const form = host.querySelector('#goalEditForm');
            if (!form) return;
            wire(form, form.querySelector('#goal-edit-title'));
            wire(form, form.querySelector('#goal-edit-description'));
        }
        const prev = window.initGoalEditForm;
        window.initGoalEditForm = function(root){
            try { if (typeof prev === 'function') prev(root); } catch(_) {}
            apply(root);
        };
    })();
</script>

<style>
    .modal-overlay[style*="display: flex"] { display:flex; }
    .modal-content{
        max-height: 92vh; display:flex; flex-direction:column;
        position:relative; margin:0; background:#fff; border-radius:12px;
        box-shadow:0 10px 30px rgba(0,0,0,.2); overflow:hidden;
    }
    .modal-header{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid #eee6d9;}
    .modal-title{font-size:1.6rem; line-height:1.25; margin:0;}
    .modal-close{
        appearance:none; border:0; background:transparent; color:#374151;
        font-size:22px; line-height:1; width:32px; height:32px; display:inline-flex;
        align-items:center; justify-content:center; border-radius:8px; cursor:pointer;
    }
    .modal-close:hover{ color:#111827; }
    .modal-body{ overflow:auto; padding-right:12px; }
</style>

<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack || {};
            if (typeof MS.show === 'function') MS.show(el);
            else if (typeof MS.open === 'function') MS.open(el);
            else if (el) el.style.display = 'flex';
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

        async function openActivityAddModal(params){
            document.getElementById('activityAddModal')?.remove();

            const addBase = <?= json_encode($this->Url->build(['controller'=>'Activities','action'=>'add']), JSON_UNESCAPED_SLASHES) ?>;
            const view = encodeURIComponent(params?.view || 'cards');
            const pid  = Number(params?.participant || 0) || 0;
            const gid  = Number(params?.goal || 0) || 0;
            const backUrl = encodeURIComponent(window.location.href);

            const qs = [
                'modal=1',
                'view=' + view,
                pid ? ('participant_id=' + pid) : '',
                gid ? ('goal_id=' + gid) : '',
                'back=' + backUrl
            ].filter(Boolean).join('&');

            const url = addBase + (addBase.includes('?') ? '&' : '?') + qs;

            try {
                const r = await fetch(url, {
                    headers: { 'X-Requested-With':'XMLHttpRequest', 'Accept':'text/html' },
                    credentials: 'same-origin'
                });
                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#activityAddModal');
                if (!modal) throw new Error('Modal HTML not found (#activityAddModal)');

                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);

                if (typeof window.initActivityAddModal === 'function') {
                    try { window.initActivityAddModal(modal); } catch (e) { console.warn(e); }
                }
                msOpen(modal);
            } catch (err) {
                console.error('[AddActivityModal] load failed:', err);
                const fallback = addBase + (addBase.includes('?') ? '&' : '?')
                    + (pid ? ('participant_id=' + pid + '&') : '')
                    + (gid ? ('goal_id=' + gid + '&') : '')
                    + 'back=' + encodeURIComponent(window.location.href);
                window.location.assign(fallback);
            }
        }

        document.addEventListener('click', function(e){
            const btn = e.target.closest('.js-open-activity-add');
            if (!btn) return;
            if (e.metaKey || e.ctrlKey) return;
            e.preventDefault();
            openActivityAddModal({
                view:        btn.getAttribute('data-view') || 'cards',
                participant: btn.getAttribute('data-participant') || '0',
                goal:        btn.getAttribute('data-goal') || '0'
            });
        });
    })();
</script>

