<?php
/**
 * View: ParticipantSupportWorkers/index (ASW clean version)
 *
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Account[] $participants
 * @var array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * @var string $csrf
 */
$this->assign('title', __('Assign Support Workers'));

$today = new \DateTimeImmutable('today');
$csrf  = (string)($csrf ?? $this->request->getAttribute('csrfToken') ?? '');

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

<section class="adb-shell container gp-shell" aria-label="<?= h(__('Assign Support Workers')) ?>">
    <div class="page-heading">
        <h1 class="page-heading__title">
            <?= __('Assign Support Workers') ?>
            <span class="muted" style="font-size:1.1rem;" data-accounts-counter>
            <?= $this->Paginator->counter(__('({{count}} total)')) ?>
        </span>
        </h1>
        <p class="page-heading__sub muted" style="margin:.25rem 0 0;">
            <?= __('Select a participant to assign or remove support workers. Use Filters to focus on who needs attention.') ?>
        </p>
    </div>

        <div class="asw-toolbar" role="toolbar" aria-label="<?= h(__('Filters')) ?>">
            <button id="aswFiltersBtn" class="asw-btn asw-btn--ghost" type="button"
                    aria-haspopup="dialog" aria-expanded="false" aria-controls="aswFilterPopover">
                <?= __('Filters') ?>
            </button>

            <div id="aswFilterPopover" class="asw-popover" aria-hidden="true" role="dialog"
                 aria-label="<?= h(__('Filter participants')) ?>">
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'url'  => ['action' => 'index'],
                    'class'=> 'asw-filter-form',
                    'id'   => 'asw-filter-form',
                    'autocomplete' => 'off'
                ]) ?>
                <div class="asw-pop-grid">
                    <div class="asw-field">
                        <label class="asw-label" for="asw_status"><?= __('Status') ?></label>
                        <select id="asw_status" name="status" class="asw-select">
                            <option value="all"   <?= $status==='all'   ? 'selected' : '' ?>><?= __('All') ?></option>
                            <option value="has-sw"<?= $status==='has-sw'? 'selected' : '' ?>><?= __('With support workers') ?></option>
                            <option value="no-sw" <?= $status==='no-sw' ? 'selected' : '' ?>><?= __('Without support workers') ?></option>
                        </select>
                    </div>
                    <div class="asw-field">
                        <label class="asw-label" for="asw_sort"><?= __('Sort By') ?></label>
                        <select id="asw_sort" name="sort" class="asw-select">
                            <option value=""          <?= $sort===''          ? 'selected' : '' ?>><?= __('Default') ?></option>
                            <option value="name_asc"  <?= $sort==='name_asc'  ? 'selected' : '' ?>><?= __('Name A-Z') ?></option>
                            <option value="name_desc" <?= $sort==='name_desc' ? 'selected' : '' ?>><?= __('Name Z-A') ?></option>
                            <option value="newest"    <?= $sort==='newest'    ? 'selected' : '' ?>><?= __('Newest') ?></option>
                            <option value="oldest"    <?= $sort==='oldest'    ? 'selected' : '' ?>><?= __('Oldest') ?></option>
                        </select>
                    </div>
                </div>
                <div class="asw-pop-actions">
                    <button class="asw-btn asw-btn--primary" type="submit" id="aswFilterApply"><?= __('Apply') ?></button>
                    <button class="asw-btn" type="button" id="aswFilterClear"><?= __('Clear') ?></button>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </header>

    <div id="aswContainer" data-asw-container>
        <?php if (empty($participants) || (is_countable($participants) && count($participants) === 0)): ?>
            <div class="asw-card asw-card--empty">
                <p class="asw-empty-text"><?= __('No participants found.') ?></p>
            </div>
        <?php else: ?>
            <div class="asw-grid">
                <?php foreach ($participants as $p): ?>
                    <?php
                    $pid   = (int)$p->id;
                    $pname = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: ($p->email ?? ('#' . $pid));
                    $links = $p->support_workers ?? [];
                    ?>
                    <article class="asw-card" aria-labelledby="asw-title-<?= $pid ?>">
                        <header class="asw-card-head">
                            <div class="asw-card-titles">
                                <h2 id="asw-title-<?= $pid ?>" class="asw-card-title"><?= h($pname) ?></h2>
                                <span class="asw-id">#<?= $pid ?></span>
                            </div>

                            <button
                                class="asw-btn asw-btn--primary asw-btn--sm js-open-psw-add psv-connect-btn"
                                data-participant-id="<?= $pid ?>"
                                data-participant-name="<?= h($pname) ?>"
                                type="button"
                            ><?= __('Assign support worker') ?></button>
                        </header>

                        <div class="asw-card-body">
                            <ul class="asw-list" id="swlist-<?= $pid ?>">
                                <?php if (empty($links)): ?>
                                    <li class="asw-list-empty"><?= __('No support workers yet.') ?></li>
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
                                    $statusClass = $isActive ? 'asw-chip asw-chip--green' : 'asw-chip asw-chip--grey';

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
                                    <li class="asw-item" data-link-id="<?= $linkId ?>" data-swid="<?= $accountId ?>">
                                        <div class="asw-left">
                                            <a class="asw-person" href="<?= $accountUrl ?>">
                                                <span class="asw-person-name"><?= h($display) ?></span>
                                                <?php if ($email !== ''): ?>
                                                    <span class="asw-person-email"><?= h($email) ?></span>
                                                <?php endif; ?>
                                            </a>
                                        </div>

                                        <div class="asw-right">
                                            <span class="asw-chip"><?= __('Start:') ?> <?= h($fmtDate($startDt)) ?></span>
                                            <span class="asw-chip"><?= __('End:') ?> <?= h($fmtDate($endDt)) ?></span>
                                            <span class="<?= $statusClass ?>"><?= $isActive ? __('Active') : __('Ended') ?></span>
                                            <span class="asw-chip" title="<?= h(__('Assigned at')) ?>"><?= __('Assigned:') ?> <?= h($fmtDT($createdDt)) ?></span>
                                            <span class="asw-chip" title="<?= h(__('Last updated')) ?>"><?= __('Updated:') ?> <?= h($fmtDT($modifiedDt)) ?></span>

                                            <button class="asw-link asw-link--danger js-psw-remove" type="button" data-link-id="<?= $linkId ?>">
                                                <?= __('Remove') ?>
                                            </button>
                                        </div>
                                    </li>
                                <?php endforeach; endif; ?>
                            </ul>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php $this->Paginator->options(['url' => ['action' => 'index', '?' => $this->request->getQueryParams()]]); ?>
            <nav class="asw-pager" aria-label="<?= h(__('Pagination')) ?>">
                <ul class="asw-pagination">
                    <?= $this->Paginator->first('<< ' . __('first')) ?>
                    <?= $this->Paginator->prev('< ' . __('previous')) ?>
                    <?= $this->Paginator->numbers() ?>
                    <?= $this->Paginator->next(__('next') . ' >') ?>
                    <?= $this->Paginator->last(__('last') . ' >>') ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>

<?= $this->element('assign_support_worker_modal', [
    'allSupportWorkers' => $allSupportWorkers ?? [],
    'csrf' => $csrf ?? ''
]) ?>

<script>
    // Filters / AJAX refresh (new selectors, same behaviour)
    (() => {
        const filtersBtn  = document.getElementById('aswFiltersBtn');
        const popover     = document.getElementById('aswFilterPopover');
        const filterForm  = document.getElementById('asw-filter-form');
        const clearBtn    = document.getElementById('aswFilterClear');

        function openPopover(){
            if (!popover) return;
            popover.classList.add('asw-popover--open');
            popover.setAttribute('aria-hidden','false');
            filtersBtn?.setAttribute('aria-expanded','true');
            (popover.querySelector('select, input, button')||popover).focus();
        }
        function closePopover(){
            if (!popover) return;
            popover.classList.remove('asw-popover--open');
            popover.setAttribute('aria-hidden','true');
            filtersBtn?.setAttribute('aria-expanded','false');
        }

        async function fetchAndReplace(params){
            const actionAttr = filterForm.getAttribute('action') || window.location.pathname;
            const baseUrl    = new URL(actionAttr, window.location.href);
            const fetchUrl   = new URL(baseUrl);
            const qs         = new URLSearchParams(params);
            qs.set('page','1'); fetchUrl.search = qs.toString();

            const cleanUrl = new URL(fetchUrl);
            const r = await fetch(fetchUrl.toString(), { headers:{'X-Requested-With':'XMLHttpRequest'} });
            const html = await r.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            const swap = (sel) => {
                const next = doc.querySelector(sel);
                const cur  = document.querySelector(sel);
                if (next && cur) cur.replaceWith(next);
            };
            swap('[data-asw-container]');
            swap('[data-accounts-counter]');
            swap('.asw-pager');

            history.replaceState(null, '', cleanUrl.toString());
        }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            const open = popover && popover.classList.contains('asw-popover--open');
            open ? closePopover() : openPopover();
        });

        document.addEventListener('click', (e) => {
            if (!popover || !popover.classList.contains('asw-popover--open')) return;
            if (e.target.closest('#aswFilterPopover') || e.target.closest('#aswFiltersBtn')) return;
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
    // Keep your existing hooks for modal + removal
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
