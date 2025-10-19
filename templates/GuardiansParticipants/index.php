<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Account[] $participants   // 已分页
 * @var array<int,array{id:int,label:string}> $allGuardians
 */
$this->assign('title', __('Participant ⇆ Guardian Links'));
$csrf = (string)($this->request->getAttribute('csrfToken') ?? '');
$qVal   = trim((string)($this->request->getQuery('q') ?? ''));
$status = (string)($this->request->getQuery('status') ?? 'all'); // all|has-guardians|no-guardians
$sort   = (string)($this->request->getQuery('sort')   ?? '');
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="container">
    <header class="list-head" style="display:flex;align-items:center;gap:12px;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;">
            <?php $this->start('page_heading'); ?>
            <h1 class="topbar__title">
                <?= __('Connect Guardian') ?>
                <span class="muted" style="font-size:1.1rem;" data-accounts-counter>
          <?= $this->Paginator->counter(__('({{count}} total)')) ?>
        </span>
            </h1>
            <?php $this->end(); ?>
        </div>

        <div class="tools-right" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
            <?= $this->Form->create(null, [
                'type' => 'get',
                'url'  => ['action' => 'index'],
                'class'=> 'search-form',
                'role' => 'search',
                'id'   => 'gp-search-form',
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
                    id="gpSearchInput"
                    value="<?= h($qVal) ?>"
                    placeholder="<?= __('Search participants by name or email') ?>"
                    aria-label="<?= __('Search participants by name or email') ?>"
                    autocomplete="off"
                    maxlength="60"
                    style="min-width:260px;"
                />
            </div>
            <?= $this->Form->end() ?>

            <div class="filters-wrap" style="position:relative;">
                <button id="gpFiltersBtn" class="btn rf-btn" type="button"><?= __('Filters') ?></button>
                <div id="gpFilterPopover" class="filter-popover" aria-hidden="true"
                     style="display:none;position:absolute;right:0;top:calc(100% + 6px);background:#fff;border:1px solid #eee6d9;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.08);padding:12px;min-width:280px;z-index:20;">
                    <?= $this->Form->create(null, [
                        'type' => 'get',
                        'url'  => ['action' => 'index'],
                        'class'=> 'filter-form',
                        'id'   => 'gp-filter-form',
                        'autocomplete' => 'off'
                    ]) ?>
                    <?= $this->Form->hidden('q', ['value' => $qVal]) ?>

                    <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr;gap:10px;">
                        <div class="form-group">
                            <?= $this->Form->control('status', [
                                'label'   => __('Status'),
                                'options' => [
                                    'all'           => __('All'),
                                    'has-guardians' => __('With guardians'),
                                    'no-guardians'  => __('Without guardians'),
                                ],
                                'default' => $status,
                                'class'   => 'form-select',
                                'id'      => 'gp_status'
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
                                'id'      => 'gp_sort'
                            ]) ?>
                        </div>
                    </div>

                    <div class="filter-pop-actions" style="margin-top:10px;display:flex;gap:8px;justify-content:flex-end;">
                        <button class="btn rf-btn primary" type="submit" id="gpFilterApply"><?= __('Apply') ?></button>
                        <button class="btn rf-btn" type="button" id="gpFilterClear"><?= __('Clear') ?></button>
                    </div>
                    <?= $this->Form->end() ?>
                </div>
            </div>
        </div>
    </header>

    <div id="gpContainer" data-gp-container>
        <div class="gp-grid">
            <?php foreach ($participants as $p): ?>
                <?php
                $participantLabel = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
                if ($participantLabel === '') $participantLabel = (string)$p->email;
                /** @var array<int,array{guardian_id:int,first_name:?string,last_name:?string,email:string,relationship:?string}>|null $pg */
                $pg = $p->participant_guardians ?? null;
                ?>
                <article class="card gp-card" data-participant-id="<?= (int)$p->id ?>">
                    <div class="gp-card-head">
                        <div><h3 class="gp-title"><?= h($participantLabel) ?></h3></div>
                        <button
                            class="btn rf-btn small js-open-add"
                            data-participant-id="<?= (int)$p->id ?>"
                            data-participant-name="<?= h($participantLabel) ?>"
                            type="button">+ <?= __('Add Guardian') ?></button>
                    </div>

                    <ul class="gp-list" id="list-<?= (int)$p->id ?>">
                        <?php if (empty($pg) && empty($p->guardians)): ?>
                            <li class="muted"><?= __('No guardians yet.') ?></li>
                        <?php else: ?>
                            <?php if (!empty($pg)): ?>
                                <?php foreach ($pg as $row):
                                    $gid  = (int)($row['guardian_id'] ?? 0);
                                    $name = trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? ''));
                                    $rel  = $row['relationship'] ?? null;
                                    ?>
                                    <li class="gp-item" data-gid="<?= $gid ?>">
                                        <div class="gp-left">
                                            <strong><?= h($name !== '' ? $name : ($row['email'] ?? '')) ?></strong>
                                            <?php if ($rel): ?><span class="chip"><?= h($rel) ?></span><?php endif; ?>
                                        </div>
                                        <div class="gp-right">
                                            <a class="menu-item" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',$gid]) ?>"><?= __('View') ?></a>
                                            <button class="link danger js-remove" data-account-id="<?= $gid ?>" data-participant-id="<?= (int)$p->id ?>" type="button"><?= __('Remove') ?></button>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: // legacy fallback ?>
                                <?php foreach ($p->guardians as $g):
                                    $gid = (int)$g->id;
                                    $rel = $g->_joinData->relationship ?? null;
                                    $name = trim((string)($g->first_name ?? '') . ' ' . (string)($g->last_name ?? ''));
                                    ?>
                                    <li class="gp-item" data-gid="<?= $gid ?>">
                                        <div class="gp-left">
                                            <strong><?= h($name !== '' ? $name : (string)$g->email) ?></strong>
                                            <?php if ($rel): ?><span class="chip"><?= h($rel) ?></span><?php endif; ?>
                                        </div>
                                        <div class="gp-right">
                                            <a class="menu-item" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',$gid]) ?>"><?= __('View') ?></a>
                                            <button class="link danger js-remove" data-account-id="<?= $gid ?>" data-participant-id="<?= (int)$p->id ?>" type="button"><?= __('Remove') ?></button>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>

        <?php
        $this->Paginator->options(['url' => ['action'=>'index','?' => $this->request->getQueryParams()]]);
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
    </div>
</section>

<style>
    .gp-grid{ display:grid; gap:14px; grid-template-columns: repeat(auto-fill, minmax(320px,1fr)); }
    .gp-card{ padding:14px; }
    .gp-card-head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
    .gp-title{ margin:0 0 2px; font-size:1.15rem; }
    .gp-list{ list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:8px; }
    .gp-item{ display:flex; justify-content:space-between; align-items:center; padding:10px 12px; border:1px solid #e5e7eb; border-radius:10px; background:#fff; }
    .gp-left{ display:flex; align-items:center; gap:8px; }
    .gp-right{ display:flex; align-items:center; gap:10px; }
    .link{ background:none; border:0; padding:0; color:#2563eb; cursor:pointer; }
    .link.danger{ color:#b91c1c; }
    .chip{ display:inline-flex; align-items:center; padding:2px 8px; border-radius:999px; background:#e5e7eb; font-size:.85rem; }
    .muted{ color:#6b7280; }
</style>

<?php
echo $this->element('assign_guardian_modal', [
    'csrf'         => $csrf,
    'allGuardians' => $allGuardians,
]);
?>

<script>
    (() => {
        const searchForm  = document.getElementById('gp-search-form');
        const searchInput = document.getElementById('gpSearchInput');

        const filtersBtn  = document.getElementById('gpFiltersBtn');
        const popover     = document.getElementById('gpFilterPopover');
        const filterForm  = document.getElementById('gp-filter-form');
        const clearBtn    = document.getElementById('gpFilterClear');

        function ensureHidden(name){
            if (!searchForm) return null;
            let el = searchForm.querySelector(`[name="${name}"]`);
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                searchForm.appendChild(el);
            }
            return el;
        }
        ensureHidden('status');
        ensureHidden('sort');

        let debounceTimer = null;
        let composing = false;
        let inFlight = null;

        function queueSearch(delay){
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(runSearch, delay);
        }

        function runSearch(){
            if (!searchForm) return;

            const fd = new FormData(searchForm);
            const base = searchForm.getAttribute('action') || window.location.pathname;
            const params = new URLSearchParams();
            for (const [k,v] of fd.entries()) params.set(k, String(v));
            params.set('page','1');

            const fetchUrl = base + '?' + params.toString();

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

                    const newWrap = doc.querySelector('[data-gp-container]');
                    const curWrap = document.querySelector('[data-gp-container]');
                    if (newWrap && curWrap) curWrap.replaceWith(newWrap);

                    const newCounter = doc.querySelector('[data-accounts-counter]');
                    const curCounter = document.querySelector('[data-accounts-counter]');
                    if (newCounter && curCounter) curCounter.replaceWith(newCounter);

                    history.replaceState(null, '', cleanUrl);
                })
                .catch(err => {
                    if (err.name !== 'AbortError') searchForm.submit();
                });
        }

        if (searchInput) {
            searchInput.addEventListener('compositionstart', () => { composing = true; });
            searchInput.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });
            searchInput.addEventListener('input', () => { if (!composing) queueSearch(200); });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { searchInput.value = ''; queueSearch(100); }
            });
        }

        function openPopover(){
            if (!popover) return;
            popover.style.display = 'block';
            filtersBtn?.setAttribute('aria-expanded', 'true');
            (popover.querySelector('select, input, button') || popover).focus();
        }
        function closePopover(){
            if (!popover) return;
            popover.style.display = 'none';
            filtersBtn?.setAttribute('aria-expanded', 'false');
        }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            const open = popover && popover.style.display !== 'none';
            if (open) closePopover(); else openPopover();
        });
        document.addEventListener('click', (e) => {
            if (!popover || popover.style.display === 'none') return;
            if (e.target.closest('#gpFilterPopover') || e.target.closest('#gpFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            ensureHidden('status').value = filterForm.querySelector('[name="status"]')?.value || 'all';
            ensureHidden('sort').value   = filterForm.querySelector('[name="sort"]')?.value   || '';
            closePopover();
            queueSearch(0);
        });

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            const selStatus = filterForm.querySelector('[name="status"]');
            const selSort   = filterForm.querySelector('[name="sort"]');
            if (selStatus) selStatus.value = 'all';
            if (selSort)   selSort.value   = '';
            ensureHidden('status').value = 'all';
            ensureHidden('sort').value   = '';
            closePopover();
            queueSearch(0);
        });

        if (!window.__GP_REMOVE_WIRED_CAPTURE__) {
            window.__GP_REMOVE_WIRED_CAPTURE__ = true;

            const CSRF       = <?= json_encode($csrf) ?>;
            const UNLINK_URL = <?= json_encode($this->Url->build(['controller'=>'GuardiansParticipants','action'=>'unlink'])) ?>;
            const T_REMOVE_Q      = <?= json_encode(__('Remove this link?')) ?>;
            const T_FAILED_REMOVE = <?= json_encode(__('Failed to remove link.')) ?>;
            const T_NONE_YET      = <?= json_encode(__('No guardians yet.')) ?>;

            function confirmModal(message){
                return new Promise(resolve => {
                    const modal = document.getElementById('appConfirmModal');
                    const txt   = document.getElementById('appConfirmText');
                    const okBtn = document.getElementById('appConfirmOk');
                    if (!modal || !txt || !okBtn) { resolve(window.confirm(message)); return; }

                    if (modal.parentElement !== document.body) document.body.appendChild(modal);
                    txt.textContent = message;
                    modal.style.display = 'flex';

                    const onOk    = () => { cleanup(); resolve(true);  };
                    const onClose = () => { cleanup(); resolve(false); };
                    const onKey   = (e) => { if (e.key === 'Escape') onClose(); };
                    okBtn.addEventListener('click', onOk, { once:true });
                    modal.querySelectorAll('[data-close-modal="appConfirmModal"]').forEach(btn => btn.addEventListener('click', onClose, { once:true }));
                    document.addEventListener('keydown', onKey);
                    const onBackdrop = (ev) => { if (ev.target === modal) onClose(); };
                    modal.addEventListener('click', onBackdrop, { once:true });
                    setTimeout(() => okBtn.focus(), 0);

                    function cleanup(){
                        modal.style.display = 'none';
                        document.removeEventListener('keydown', onKey);
                        modal.removeEventListener('click', onBackdrop);
                    }
                });
            }

            document.addEventListener('click', async (e) => {
                const btn = e.target.closest('.js-remove');
                if (!btn) return;
                e.preventDefault(); e.stopPropagation(); e.stopImmediatePropagation();

                const ok = await confirmModal(T_REMOVE_Q);
                if (!ok) return;

                const gid = btn.getAttribute('data-account-id');
                const pid = btn.getAttribute('data-participant-id');
                const li  = btn.closest('.gp-item');
                const ul  = li?.closest('.gp-list');

                try{
                    const res = await fetch(UNLINK_URL, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-Token': CSRF,
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams({ account_id: gid, participant_id: pid }).toString()
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) { alert(T_FAILED_REMOVE); return; }

                    li?.remove();
                    if (ul && !ul.querySelector('.gp-item')) {
                        const pl = document.createElement('li');
                        pl.className = 'muted';
                        pl.textContent = T_NONE_YET;
                        ul.appendChild(pl);
                    }
                }catch(err){
                    console.error('[gp unlink] error', err);
                    alert(T_FAILED_REMOVE);
                }
            }, true);
        }
    })();
</script>


