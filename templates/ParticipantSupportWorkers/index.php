<?php
/**
 * View: ParticipantSupportWorkers/index
 *
 * Lists participants with their support workers and opens the shared
 * assign_support_worker_modal element (included once here).
 *
 * Expects:
 * - array<int,\App\Model\Entity\Account> $participants   (each with ->support_workers)
 * - array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * - string $csrf
 */
$this->assign('title', __('Assign Support Workers'));
$today = new \DateTimeImmutable('today');
$csrf  = (string)($csrf ?? $this->request->getAttribute('csrfToken') ?? '');


$getVal = static function ($src, array $keys) {
    foreach ($keys as $k) {
        if ($src === null) continue;

        if (is_array($src) && array_key_exists($k, $src)) {
            return $src[$k];
        }

        if (is_object($src)) {

            if (method_exists($src, 'get') && $src->get($k) !== null) {
                return $src->get($k);
            }

            if (isset($src->$k)) {
                return $src->$k;
            }
        }
    }
    return null;
};


$toDate = static function ($v): ?\DateTimeImmutable {
    if ($v instanceof \DateTimeInterface) {
        return \DateTimeImmutable::createFromInterface($v);
    }
    if ($v === null) return null;
    $s = trim((string)$v);
    if ($s === '' || $s === '0000-00-00' || $s === '0000-00-00 00:00:00') return null;
    try { return new \DateTimeImmutable($s); } catch (\Throwable $e) { return null; }
};
$fmtDate = static function (? \DateTimeImmutable $d): string {
    return $d ? $d->format('d/m/Y') : '—';
};
$fmtDT = static function (? \DateTimeImmutable $d): string {
    return $d ? $d->format('d/m/Y, h:i a') : '—';
};
?>

<section class="gp container psw-page">
    <header class="gp-head">
        <?php $this->start('page_heading'); ?>
        <h1 class="topbar__title">Assign Support Worker<span class="muted" style="font-size:1.1rem;" data-accounts-counter>
        <?php $this->end(); ?>
    </header>

    <?php if (empty($participants)): ?>
        <p class="muted"><?= __('No participants found.') ?></p>
    <?php else: ?>
        <div class="gp-grid">
            <?php foreach ($participants as $p): ?>
                <?php
                $pid   = (int)$p->id;
                $pname = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: ($p->email ?? ('#' . $pid));
                $links = $p->support_workers ?? [];
                ?>
                <article class="gp-card">
                    <header class="gp-card-head">
                        <h2 class="gp-card-title">
                            <?= h($pname) ?> <span class="muted">#<?= $pid ?></span>
                        </h2>
                        <button
                            class="btn rf-btn small js-open-psw-add psv-connect-btn"
                            data-participant-id="<?= $pid ?>"
                            data-participant-name="<?= h($pname) ?>"
                            type="button"
                        ><?= __('Assign support worker') ?></button>
                    </header>

                    <div class="gp-card-body">
                        <ul class="psw-list" id="swlist-<?= $pid ?>">
                            <?php if (empty($links)): ?>
                                <li class="muted psv-note"><?= __('No support workers yet.') ?></li>
                            <?php else: ?>
                                <?php foreach ($links as $L): ?>
                                    <?php
                                    $J = $getVal($L, ['_joinData']);

                                    $accountId = (int)($getVal($L, ['account_id','id']) ?? 0);
                                    $firstName = (string)($getVal($L, ['first_name']) ?? '');
                                    $lastName  = (string)($getVal($L, ['last_name'])  ?? '');
                                    $email     = (string)($getVal($L, ['email'])      ?? '');
                                    $display   = trim($firstName . ' ' . $lastName) ?: ($email ?: ('#' . $accountId));

                                    $linkId = (int)($getVal($L, ['link_id']) ?? $getVal($J, ['id']) ?? 0);

                                    $startDt = $toDate($getVal($J, ['start_date','startDate']) ?? $getVal($L, ['start_date','startDate']));
                                    $endDt   = $toDate($getVal($J, ['end_date','endDate'])     ?? $getVal($L, ['end_date','endDate']));

                                    $createdDt  = $toDate(
                                        $getVal($J, ['created','created_at']) ?? $getVal($L, ['created','created_at'])
                                    );
                                    $modifiedDt = $toDate(
                                        $getVal($J, ['modified','modified_at','updated','updated_at']) ??
                                        $getVal($L, ['modified','modified_at','updated','updated_at'])
                                    );

                                    $isActive    = !$endDt || $endDt >= $today;
                                    $statusClass = $isActive ? 'chip chip-green' : 'chip chip-grey';

                                    $accountUrl = $this->Url->build([
                                        'controller' => 'Accounts',
                                        'action'     => 'view',
                                        $accountId,
                                        '?' => array_filter([
                                            'assignment_id'  => $linkId ?: null,
                                            'participant_id' => $pid ?: null,
                                        ]),
                                    ]);
                                    ?>
                                    <li class="sw-item" data-link-id="<?= $linkId ?>" data-swid="<?= $accountId ?>">
                                        <div class="sw-left">
                                            <a class="pvm-person" href="<?= $accountUrl ?>">
                                                <span class="pvm-person-name"><?= h($display) ?></span>
                                                <?php if ($email !== ''): ?>
                                                    <span class="pvm-person-email"><?= h($email) ?></span>
                                                <?php endif; ?>
                                            </a>
                                        </div>
                                        <div class="sw-right">
                                            <span class="chip"><?= __('Start:') ?> <?= h($fmtDate($startDt)) ?></span>
                                            <span class="chip"><?= __('End:') ?> <?= h($fmtDate($endDt)) ?></span>
                                            <span class="<?= $statusClass ?>"><?= $isActive ? __('Active') : __('Ended') ?></span>

                                            <span class="chip" title="<?= h(__('Assigned at')) ?>"><?= __('Assigned:') ?> <?= h($fmtDT($createdDt)) ?></span>
                                            <span class="chip" title="<?= h(__('Last updated')) ?>"><?= __('Updated:') ?> <?= h($fmtDT($modifiedDt)) ?></span>

                                            <button class="link danger js-psw-remove" type="button" data-link-id="<?= $linkId ?>"><?= __('Remove') ?></button>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?= $this->element('assign_support_worker_modal', [
    'allSupportWorkers' => $allSupportWorkers ?? [],
    'csrf' => $csrf ?? ''
]) ?>

<style>
    .gp.container { padding: 8px 0 16px; }
    .gp-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin: 4px 0 14px; }
    .gp-title { margin:0; font-size:1.2rem; font-weight:700; color:#2b2b2b; }
    .gp-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap:12px; }
    .gp-card { background:#fff; border:1px solid #eee; border-radius:12px; }
    .gp-card-head { display:flex; align-items:center; justify-content:space-between; padding:12px 14px; border-bottom:1px solid #eee; }
    .gp-card-title { margin:0; font-size:1rem; font-weight:700; }
    .gp-card-title .muted { font-weight:400; margin-left:6px; }
    .gp-card-body { padding:10px 14px 12px; }
    .muted { color:#6b7280; }
    .psw-list { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px; }
    .sw-item { display:flex; align-items:center; justify-content:space-between; gap:8px; }
    .sw-left .pvm-person { text-decoration:none; }
    .pvm-person-name { font-weight:600; }
    .pvm-person-email { display:block; font-size:.9em; color:#6b7280; }
    .sw-right { display:flex; gap:6px; align-items:center; flex-wrap:wrap; justify-content:flex-end; }
    .chip{ display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:.9rem; background:#f3f4f6; color:#111827; }
    .chip-green{ background:#dcfce7; }
    .chip-grey{ background:#e5e7eb; }
    .link.danger { color:#b91c1c; background:transparent; border:0; cursor:pointer; }
    .btn.small { padding:6px 10px; font-size:.95rem; }

    /* PSW index: desktop = 3 cards per row, then 2, then 1 */
    .psw-page .gp-grid{
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    @media (max-width: 1100px){
        .psw-page .gp-grid{ grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 680px){
        .psw-page .gp-grid{ grid-template-columns: 1fr; }
    }

    /* Lift the overall type scale to match Guardians page */
    .psw-page .gp-card-title{ font-size:1.15rem; }
    .psw-page .btn.small{ font-size:1rem; padding:8px 12px; }
    .psw-page .pvm-person-name{ font-size:1rem; }
    .psw-page .pvm-person-email{ font-size:.95rem; }
    .psw-page .chip{ font-size:.95rem; padding:6px 12px; }
</style>
<script>
    // ---- Local ModalStack helpers (no-op if already defined globally) ----
    (() => {
        if (!window.msOpen) {
            window.msOpen = function(el){
                if (!el) return;
                const MS = window.ModalStack || {};
                if (typeof MS.show  === 'function') return MS.show(el);
                if (typeof MS.open  === 'function') return MS.open(el);
                el.style.display = 'flex';
            };
        }
        if (!window.msClose) {
            window.msClose = function(el){
                if (!el) return;
                const MS = window.ModalStack || {};
                if (typeof MS.close === 'function') return MS.close(el);
                if (typeof MS.hide  === 'function') return MS.hide(el);
                el.style.display = 'none';
            };
        }
    })();
</script>

<script>
    (function(){
        const CSRF = <?= json_encode($csrf ?? '') ?> || (document.querySelector('meta[name="csrfToken"]')?.content || '');
        const T_NONE_YET    = <?= json_encode(__('No support workers yet.')) ?>;
        const T_ASSIGN      = <?= json_encode(__('Assign support worker')) ?>;
        const T_FAILED_REM  = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_REMOVE_Q    = <?= json_encode(__('Remove this link?')) ?>;

        const $ = (s,r=document)=>r.querySelector(s);

        document.addEventListener('click', e=>{
            const btn = e.target.closest('.js-open-psw-add.psv-connect-btn');
            if(!btn) return;

            const pid = btn.dataset.participantId;
            const pname = btn.dataset.participantName || '';

            const modal = document.getElementById('assignSWModal');
            if (!modal) { console.warn('[assign_support_worker_modal] missing'); return; }
            if (modal.parentElement !== document.body) document.body.appendChild(modal);

            $('#psw_participant_id')?.setAttribute('value', String(pid || ''));
            const label = document.getElementById('psw_participant_label');
            if (label) label.textContent = '<?= addslashes(__('Participant:')) ?> ' + (pname ? (pname + ' ') : '') + (pid ? '(#' + pid + ')' : '');

            window.SWCombo?.resetForParticipant?.(String(pid || ''), 'index');
            modal.style.display = 'flex';
            msOpen(modal);
            window.SWCombo?.openInitialListForParticipant?.(String(pid || ''));
        });

        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.js-psw-remove');
            if (!btn) return;

            // Use the shared confirm modal if present (same behavior as Assign)
            const ok = await (window.confirmViaAppModal
                    ? window.confirmViaAppModal(T_REMOVE_Q, {
                        title: <?= json_encode(__('Confirm removal')) ?>,
                        okText: <?= json_encode(__('Remove')) ?>,
                        cancelText: <?= json_encode(__('Cancel')) ?>
                    })
                    : Promise.resolve(window.confirm(T_REMOVE_Q))
            );

            if (!ok) return;

            const linkId = btn.dataset.linkId;
            if (!linkId) return;

            try {
                const body = new URLSearchParams({ id: linkId });
                const res = await fetch('<?= $this->Url->build(['controller'=>'ParticipantSupportWorkers','action'=>'unlink']) ?>', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': CSRF,
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body.toString()
                });

                const raw = await res.text(); let data = {}; try { data = JSON.parse(raw); } catch {}
                if (!res.ok || !data.ok) {
                    alert((data && data.message) || T_FAILED_REM);
                    return;
                }

                // Success: mirror Activities pattern -> add flash param and reload
                const next = new URL(window.location.href);
                next.searchParams.set('flash', 'psw-removed');
                window.location.assign(next.toString());
            } catch {
                alert(T_FAILED_REM);
            }
        });

        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-close-modal]');
            if (!btn) return;
            const id = btn.getAttribute('data-close-modal');
            const modal = document.getElementById(id);
            if (modal) modal.style.display = 'none';
        });
    })();
</script>
<script>
    // ESC fallback for this page: close the SW dropdown first; if not open, close the SW modal.
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const modal = document.getElementById('assignSWModal');
        if (!modal || getComputedStyle(modal).display === 'none') return; // <- short-circuit if closed

        const list  = document.getElementById('swcombo_list');
        const input = document.getElementById('swcombo_input');
        const listOpen = !!(list && !list.hidden);

        if (listOpen) {
            list.hidden = true;
            input?.setAttribute('aria-expanded','false');
            e.stopPropagation();
            return;
        }

        // Let ModalStack close it; if none, fall back:
        setTimeout(() => {
            if (getComputedStyle(modal).display !== 'none') msClose(modal);
        }, 0);
    });
</script>



