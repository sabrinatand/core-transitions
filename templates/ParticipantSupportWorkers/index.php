<?php
/**
 * View: ParticipantSupportWorkers/index
 *
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Account[] $participants
 * @var array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * @var string $csrf
 */
$this->assign('title', __('Assign Support Workers'));

$today = new \DateTimeImmutable('today');
$csrf  = (string)($csrf ?? $this->request->getAttribute('csrfToken') ?? '');

/** helpers */
$getVal = static function ($src, array $keys) {
    foreach ($keys as $k) {
        if ($src === null) continue;
        if (is_array($src) && array_key_exists($k, $src)) return $src[$k];
        if (is_object($src)) {
            if (method_exists($src, 'get') && $src->get($k) !== null) return $src->get($k);
            if (isset($src->$k)) return $src->$k;
        }
    }
    return null;
};
$toDate = static function ($v): ?\DateTimeImmutable {
    if ($v instanceof \DateTimeInterface) return \DateTimeImmutable::createFromInterface($v);
    if ($v === null) return null;
    $s = trim((string)$v);
    if ($s === '' || $s === '0000-00-00' || $s === '0000-00-00 00:00:00') return null;
    try { return new \DateTimeImmutable($s); } catch (\Throwable $e) { return null; }
};
$fmtDate = static fn(?\DateTimeImmutable $d): string => $d ? $d->format('d/m/Y') : '—';
$fmtDT   = static fn(?\DateTimeImmutable $d): string => $d ? $d->format('d/m/Y, h:i a') : '—';


$status = (string)($this->request->getQuery('status') ?? 'all'); // all | has-sw | no-sw
$sort   = (string)($this->request->getQuery('sort')   ?? '');    // '' | name_asc | name_desc | newest | oldest
?>

<section class="gp container psw-page">
    <header class="gp-head" style="align-items: center;">
        <?php $this->start('page_heading'); ?>
        <h1 class="topbar__title">
            <?= __('Assign Support Worker') ?>
            <span class="muted" style="font-size:1.1rem;" data-accounts-counter>
                <?= $this->Paginator->counter(__('({{count}} total)')) ?>
            </span>
        </h1>
        <?php $this->end(); ?>

        <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;margin-left:auto;">
            <div class="filters-wrap" style="position:relative;">
                <button id="pswFiltersBtn" class="btn rf-btn" type="button"><?= __('Filters') ?></button>
                <div id="pswFilterPopover" class="filter-popover" aria-hidden="true"
                     style="display:none;position:absolute;right:0;top:calc(100% + 6px);background:#fff;border:1px solid #eee6d9;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.08);padding:12px;min-width:280px;z-index:20;">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'url'  => ['action' => 'index'],
                        'class'=> 'filter-form',
                        'id'   => 'psw-filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr;gap:10px;">
                        <div class="form-group">
                            <label class="rf-label" for="psw_status"><?= __('Status') ?></label>
                            <select id="psw_status" name="status" class="form-select">
                                <option value="all"   <?= $status==='all'   ? 'selected' : '' ?>><?= __('All') ?></option>
                                <option value="has-sw"<?= $status==='has-sw'? 'selected' : '' ?>><?= __('With support workers') ?></option>
                                <option value="no-sw" <?= $status==='no-sw' ? 'selected' : '' ?>><?= __('Without support workers') ?></option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="rf-label" for="psw_sort"><?= __('Sort By') ?></label>
                            <select id="psw_sort" name="sort" class="form-select">
                                <option value=""          <?= $sort===''          ? 'selected' : '' ?>><?= __('Default') ?></option>
                                <option value="name_asc"  <?= $sort==='name_asc'  ? 'selected' : '' ?>><?= __('Name A-Z') ?></option>
                                <option value="name_desc" <?= $sort==='name_desc' ? 'selected' : '' ?>><?= __('Name Z-A') ?></option>
                                <option value="newest"    <?= $sort==='newest'    ? 'selected' : '' ?>><?= __('Newest') ?></option>
                                <option value="oldest"    <?= $sort==='oldest'    ? 'selected' : '' ?>><?= __('Oldest') ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="filter-pop-actions" style="margin-top:10px;display:flex;gap:8px;justify-content:flex-end;">
                        <button class="btn rf-btn primary" type="submit" id="pswFilterApply"><?= __('Apply') ?></button>
                        <button class="btn rf-btn" type="button" id="pswFilterClear"><?= __('Clear') ?></button>
                    </div>
                    <?= $this->Form->end() ?>
                </div>
            </div>
        </div>
    </header>

    <div id="pswContainer" data-psw-container>
        <?php if (empty($participants) || (is_countable($participants) && count($participants) === 0)): ?>
            <p class="muted" style="margin:10px 0;">
                <?= __('No participants found.') ?>
            </p>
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
                                <?php else: foreach ($links as $L): ?>
                                    <?php
                                    $J = $getVal($L, ['_joinData']);
                                    $accountId = (int)($getVal($L, ['account_id','id']) ?? 0);
                                    $firstName = (string)($getVal($L, ['first_name']) ?? '');
                                    $lastName  = (string)($getVal($L, ['last_name'])  ?? '');
                                    $email     = (string)($getVal($L, ['email'])      ?? '');
                                    $display   = trim($firstName . ' ' . $lastName) ?: ($email ?: ('#' . $accountId));
                                    $linkId    = (int)($getVal($L, ['link_id']) ?? $getVal($J, ['id']) ?? 0);

                                    $startDt   = $toDate($getVal($J, ['start_date','startDate']) ?? $getVal($L, ['start_date','startDate']));
                                    $endDt     = $toDate($getVal($J, ['end_date','endDate'])     ?? $getVal($L, ['end_date','endDate']));
                                    $createdDt = $toDate($getVal($J, ['created','created_at'])  ?? $getVal($L, ['created','created_at']));
                                    $modifiedDt= $toDate(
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
                                <?php endforeach; endif; ?>
                            </ul>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php
            $this->Paginator->options(['url' => ['action' => 'index', '?' => $this->request->getQueryParams()]]);
            ?>
            <div class="paginator" style="margin-top:12px;">
                <ul class="pagination">
                    <?= $this->Paginator->first('<< ' . __('first')) ?>
                    <?= $this->Paginator->prev('< ' . __('previous')) ?>
                    <?= $this->Paginator->numbers() ?>
                    <?= $this->Paginator->next(__('next') . ' >') ?>
                    <?= $this->Paginator->last(__('last') . ' >>') ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>

<?= $this->element('assign_support_worker_modal', [
    'allSupportWorkers' => $allSupportWorkers ?? [],
    'csrf' => $csrf ?? ''
]) ?>

<style>
    .gp.container { padding: 8px 0 16px; }
    .gp-head { display:flex; gap:12px; margin: 4px 0 14px; }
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

    .psw-page .gp-grid{ grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 1100px){ .psw-page .gp-grid{ grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 680px){ .psw-page .gp-grid{ grid-template-columns: 1fr; } }
</style>

<script>
    (() => {
        const filtersBtn  = document.getElementById('pswFiltersBtn');
        const popover     = document.getElementById('pswFilterPopover');
        const filterForm  = document.getElementById('psw-filter-form');
        const clearBtn    = document.getElementById('pswFilterClear');

        function openPopover(){ if (!popover) return; popover.style.display='block'; filtersBtn?.setAttribute('aria-expanded','true'); (popover.querySelector('select, input, button')||popover).focus(); }
        function closePopover(){ if (!popover) return; popover.style.display='none';  filtersBtn?.setAttribute('aria-expanded','false'); }

        function fetchAndReplace(params){
            const actionAttr = filterForm.getAttribute('action') || window.location.pathname;
            const baseUrl    = new URL(actionAttr, window.location.href);

            const fetchUrl = new URL(baseUrl);
            const qs = new URLSearchParams(params);
            qs.set('page', '1');
            fetchUrl.search = qs.toString();

            const cleanUrl = new URL(fetchUrl);

            return fetch(fetchUrl.toString(), { headers:{'X-Requested-With':'XMLHttpRequest'} })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const newWrap = doc.querySelector('[data-psw-container]');
                    const curWrap = document.querySelector('[data-psw-container]');
                    if (newWrap && curWrap) curWrap.replaceWith(newWrap);

                    const newCounter = doc.querySelector('[data-accounts-counter]');
                    const curCounter = document.querySelector('[data-accounts-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    // 同步分页
                    const newPager = doc.querySelector('.paginator');
                    const curPager = document.querySelector('.paginator');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    history.replaceState(null, '', cleanUrl.toString());
                });
        }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            const open = popover && popover.style.display !== 'none';
            open ? closePopover() : openPopover();
        });

        document.addEventListener('click', (e) => {
            if (!popover || popover.style.display === 'none') return;
            if (e.target.closest('#pswFilterPopover') || e.target.closest('#pswFiltersBtn')) return;
            closePopover();
        });

        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            const params = {
                status: filterForm.querySelector('[name="status"]')?.value || 'all',
                sort:   filterForm.querySelector('[name="sort"]')?.value   || ''
            };
            closePopover();
            fetchAndReplace(params).catch(() => filterForm.submit());
        });

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            const selStatus = filterForm.querySelector('[name="status"]');
            const selSort   = filterForm.querySelector('[name="sort"]');
            if (selStatus) selStatus.value = 'all';
            if (selSort)   selSort.value   = '';
            const params = { status: 'all', sort: '' };
            closePopover();
            fetchAndReplace(params).catch(() => {
                const url = new URL((filterForm.getAttribute('action') || window.location.pathname), window.location.href);
                url.search = new URLSearchParams(params).toString();
                window.location.assign(url.toString());
            });
        });
    })();
</script>

<script>
    (function(){
        const CSRF = <?= json_encode($csrf ?? '') ?> || (document.querySelector('meta[name="csrfToken"]')?.content || '');
        const T_FAILED_REM  = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_REMOVE_Q    = <?= json_encode(__('Remove this link?')) ?>;
        const $ = (s,r=document)=>r.querySelector(s);

        if (!window.msOpen)  window.msOpen  = el => { if (!el) return; (window.ModalStack?.show?.(el) ?? (el.style.display='flex')); };
        if (!window.msClose) window.msClose = el => { if (!el) return; (window.ModalStack?.close?.(el) ?? (el.style.display='none')); };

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
            msOpen(modal);
            window.SWCombo?.openInitialListForParticipant?.(String(pid || ''));
        });

        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.js-psw-remove');
            if (!btn) return;

            const ok = window.confirmViaAppModal
                ? await window.confirmViaAppModal(T_REMOVE_Q, {
                    title: <?= json_encode(__('Confirm removal')) ?>,
                    okText: <?= json_encode(__('Remove')) ?>,
                    cancelText: <?= json_encode(__('Cancel')) ?>
                })
                : window.confirm(T_REMOVE_Q);

            if (!ok) return;

            const linkId = btn.dataset.linkId;
            if (!linkId) return;

            try {
                const res = await fetch(<?= json_encode($this->Url->build(['controller'=>'ParticipantSupportWorkers','action'=>'unlink'])) ?>, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-Token': CSRF,
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({ id: linkId }).toString()
                });
                const raw = await res.text(); let data = {}; try { data = JSON.parse(raw); } catch {}
                if (!res.ok || !data.ok) { alert((data && data.message) || T_FAILED_REM); return; }

                const next = new URL(window.location.href);
                next.searchParams.set('flash', 'psw-removed');
                window.location.assign(next.toString());
            } catch {
                alert(T_FAILED_REM);
            }
        });

        // ESC 关闭逻辑
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            const modal = document.getElementById('assignSWModal');
            if (!modal || getComputedStyle(modal).display === 'none') return;

            const list  = document.getElementById('swcombo_list');
            const input = document.getElementById('swcombo_input');
            const listOpen = !!(list && !list.hidden);
            if (listOpen) {
                list.hidden = true;
                input?.setAttribute('aria-expanded','false');
                e.stopPropagation();
                return;
            }
            setTimeout(() => { if (getComputedStyle(modal).display !== 'none') msClose(modal); }, 0);
        });
    })();
</script>








