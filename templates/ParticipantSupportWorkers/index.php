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

    <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
        <?= $this->Form->create(null, [
            'type' => 'get',
            'url'  => ['action' => 'index'],
            'class'=> 'search-form',
            'role' => 'search',
            'id'   => 'asw-search-form',
            'autocomplete' => 'off'
        ]) ?>
        <?= $this->Form->hidden('status', ['value' => $status]) ?>
        <?= $this->Form->hidden('sort',   ['value' => $sort]) ?>

        <div class="search">
            <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
            <input
                class="search-input"
                type="search"
                name="q"
                id="aswSearchInput"
                value="<?= h($this->request->getQuery('q') ?? '') ?>"
                placeholder="<?= __('Search participants by name') ?>"
                aria-label="<?= __('Search participants by name') ?>"
                autocomplete="off"
                maxlength="60"
                style="min-width:260px;"
            />
        </div>
        <?= $this->Form->end() ?>

        <div class="filters-wrap" style="position:relative;">
            <button
                id="aswFiltersBtn"
                class="btn-icon-filter"
                type="button"
                aria-label="<?= h(__('Filters')) ?>"
                title="<?= h(__('Filters')) ?>"
            >
                <img
                    src="<?= $this->Url->image('icons/sort.png') ?>"
                    alt=""
                    width="18"
                    height="18"
                />
            </button>

            <div id="aswFilterPopover" class="filter-popover" aria-hidden="true" style="display:none;">
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'url'  => ['action' => 'index'],
                    'class'=> 'filter-form',
                    'id'   => 'asw-filter-form',
                    'autocomplete' => 'off'
                ]) ?>
                <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

                <div class="filter-pop-grid">
                    <div class="form-group">
                        <?= $this->Form->control('status', [
                            'label'   => __('Status'),
                            'options' => [
                                'all'   => __('All'),
                                'has-sw'=> __('With support workers'),
                                'no-sw' => __('Without support workers'),
                            ],
                            'default' => $status,
                            'class'   => 'form-select',
                            'id'      => 'asw_status'
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <?= $this->Form->control('sort', [
                            'label'   => __('Sort By'),
                            'options' => [
                                ''          => __('Default'),
                                'name_asc'  => __('Name A-Z'),
                                'name_desc' => __('Name Z-A'),
                                'newest'    => __('Newest'),
                                'oldest'    => __('Oldest'),
                            ],
                            'default' => $sort,
                            'class'   => 'form-select',
                            'id'      => 'asw_sort'
                        ]) ?>
                    </div>
                </div>

                <div class="filter-pop-actions">
                    <button class="btn rf-btn" type="button" id="aswFilterClear"><?= __('Clear') ?></button>
                    <button class="btn rf-btn primary" type="submit" id="aswFilterApply"><?= __('Apply') ?></button>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>


    <div id="aswContainer" data-asw-container>
        <?php if (empty($participants) || (is_countable($participants) && count($participants) === 0)): ?>
            <div class="asw-card asw-card--empty">
                <p class="asw-empty-text"><?= __('No participants found.') ?></p>
            </div>
        <?php else: ?>
            <div class="asw-grid gp-grid">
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
                                class="btn rf-btn small js-open-add js-open-psw-add psv-connect-btn"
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
    /* ===== Keep your existing hooks for modal + removal (unchanged) ===== */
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

    /* ===== Search + Filter behaviour EXACTLY like Guardian page ===== */
    (() => {
        const searchForm  = document.getElementById('asw-search-form');  // like gp-search-form
        const searchInput = document.getElementById('aswSearchInput');   // like gpSearchInput

        const filtersBtn  = document.getElementById('aswFiltersBtn');    // like gpFiltersBtn
        const popover     = document.getElementById('aswFilterPopover'); // like gpFilterPopover
        const filterForm  = document.getElementById('asw-filter-form');  // like gp-filter-form
        const clearBtn    = document.getElementById('aswFilterClear');   // like gpFilterClear

        if (!searchForm) return;

        // ensure hidden fields exist in search form (status/sort carried during typing)
        function ensureHidden(name){
            let el = searchForm.querySelector(`[name="${name}"]`);
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                searchForm.appendChild(el);
            }
            return el;
        }
        const hStatus = ensureHidden('status');
        const hSort   = ensureHidden('sort');

        let debounceTimer = null;
        let composing = false;
        let inFlight = null;

        function queueSearch(delay){
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, delay);
        }

        function runSearch(){
            const fd = new FormData(searchForm);
            const base = searchForm.getAttribute('action') || window.location.pathname;

            const params = new URLSearchParams();
            for (const [k,v] of fd.entries()) params.set(k, String(v));
            params.set('page','1');

            const fetchUrl = base + '?' + params.toString();

            // Clean URL like guardian page (only non-empty)
            const clean = new URLSearchParams();
            if (fd.get('q'))      clean.set('q', String(fd.get('q')));
            if (fd.get('status')) clean.set('status', String(fd.get('status')));
            if (fd.get('sort'))   clean.set('sort', String(fd.get('sort')));
            clean.set('page','1');
            const cleanUrl = base + '?' + clean.toString();

            if (inFlight) inFlight.abort();
            inFlight = new AbortController();

            fetch(fetchUrl, { headers:{'X-Requested-With':'XMLHttpRequest'}, signal:inFlight.signal })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const newWrap = doc.querySelector('[data-asw-container]');
                    const curWrap = document.querySelector('[data-asw-container]');
                    if (newWrap && curWrap) curWrap.replaceWith(newWrap);

                    const newCounter = doc.querySelector('[data-accounts-counter]');
                    const curCounter = document.querySelector('[data-accounts-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    const newPager = doc.querySelector('.asw-pager');
                    const curPager = document.querySelector('.asw-pager');
                    if (newPager && curPager) curPager.replaceWith(newPager);

                    history.replaceState(null, '', cleanUrl);
                })
                .catch(err => {
                    if (err.name !== 'AbortError') searchForm.submit();
                });
        }

        // input handlers identical to guardian
        if (searchInput) {
            searchInput.addEventListener('compositionstart', () => { composing = true; });
            searchInput.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });
            searchInput.addEventListener('input', () => { if (!composing) queueSearch(200); });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { searchInput.value = ''; queueSearch(100); }
            });
        }

        // popover open/close same as guardian (display: block/none)
        function openPopover(){
            if (!popover) return;
            popover.style.display = 'block';
            popover.setAttribute('aria-hidden','false');
            filtersBtn?.setAttribute('aria-expanded', 'true');
            (popover.querySelector('select, input, button') || popover).focus();
        }
        function closePopover(){
            if (!popover) return;
            popover.style.display = 'none';
            popover.setAttribute('aria-hidden','true');
            filtersBtn?.setAttribute('aria-expanded', 'false');
        }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            const open = popover && getComputedStyle(popover).display !== 'none';
            if (open) closePopover(); else openPopover();
        });
        document.addEventListener('click', (e) => {
            if (!popover || getComputedStyle(popover).display === 'none') return;
            if (e.target.closest('#aswFilterPopover') || e.target.closest('#aswFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        // apply & clear mirror guardian behaviour (sync hidden fields on search form, then run ajax)
        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            hStatus.value = filterForm.querySelector('[name="status"]')?.value || 'all';
            hSort.value   = filterForm.querySelector('[name="sort"]')?.value   || '';
            closePopover();
            queueSearch(0);
        });

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            const selStatus = filterForm?.querySelector('[name="status"]');
            const selSort   = filterForm?.querySelector('[name="sort"]');
            if (selStatus) selStatus.value = 'all';
            if (selSort)   selSort.value   = '';
            hStatus.value = 'all';
            hSort.value   = '';
            closePopover();
            queueSearch(0);
        });
    })();
</script>
