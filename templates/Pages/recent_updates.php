<?php
/**
 * File: templates/Pages/recent_updates.php
 * @var \App\View\AppView $this
 * @var \Cake\ORM\ResultSet|\Cake\Datasource\ResultSetInterface|array $updates
 */

$this->assign('title', __('Recent Updates'));

$updates = $updates ?? [];

$get = function ($obj, string $path, $fallback = null) {
    $parts = explode('.', $path);
    $cur = $obj;
    foreach ($parts as $p) {
        if (is_array($cur) && array_key_exists($p, $cur)) { $cur = $cur[$p]; continue; }
        if (is_object($cur) && isset($cur->$p))            { $cur = $cur->$p; continue; }
        return $fallback;
    }
    return $cur;
};

$label = function ($status): string {
    return match ((string)$status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed', 'done' => __('Completed'),
        'scheduled'   => __('Scheduled'),
        'cancelled'   => __('Cancelled'),
        default       => ucfirst((string)$status),
    };
};

$fmt = function ($v, string $phpFmt = 'M d, Y H:i'): string {
    if (is_object($v) && method_exists($v, 'i18nFormat')) {
        try { return $v->i18nFormat('MMM d, y HH:mm'); } catch (Throwable $e) {}
    }
    if (is_object($v) && method_exists($v, 'format')) {
        try { return $v->format($phpFmt); } catch (Throwable $e) {}
    }
    if (is_string($v) && $v !== '') {
        $ts = @strtotime($v);
        if ($ts !== false) return date($phpFmt, $ts);
    }
    return '';
};

$qVal         = trim((string)$this->getRequest()->getQuery('q', ''));
$milestoneVal = (string)$this->getRequest()->getQuery('milestone', 'all');
$fromVal      = (string)$this->getRequest()->getQuery('from', '');
$toVal        = (string)$this->getRequest()->getQuery('to', '');

$paging    = (array)($this->getRequest()->getParam('paging') ?? []);
$hasPaging = !empty($paging);

$this->Paginator->options([
    'url' => ['action' => $this->getRequest()->getParam('action'), '?' => $this->getRequest()->getQueryParams()],
]);
?>
<head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=search" />
</head>

<section class="container">
    <header style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <h1 style="margin:0;"><?= __('Recent Updates') ?></h1>
        <a class="btn" href="<?= $this->Url->build(['controller' => 'Pages','action' => 'home']) ?>">
            &larr; <?= __('Back to Dashboard') ?>
        </a>
    </header>

    <div class="ru-toolbar" style="display:flex;align-items:center;gap:10px;margin:12px 0;">
        <?= $this->Form->create(null, [
            'type' => 'get',
            'class' => 'search-form ru-search',
            'role' => 'search',
            'id' => 'ru-search-form',
            'autocomplete' => 'off',
        ]) ?>
        <div class="search">
            <span class="search-icon material-symbols-outlined" aria-hidden="true">search</span>
            <input
                class="search-input"
                type="search"
                name="q"
                id="ruSearchInput"
                value="<?= h($qVal) ?>"
                placeholder="<?= __('Search by title/description/goal/participant') ?>"
                aria-label="<?= __('Search recent updates') ?>"
                autocomplete="off"
            />
        </div>
        <?= $this->Form->end() ?>

        <div class="filters-wrap" style="position:relative;">
            <button
                id="ruFiltersBtn"
                class="btn"
                type="button"
                aria-label="<?= h(__('Filters')) ?>"
                title="<?= h(__('Filters')) ?>"
            >
                <img src="<?= $this->Url->image('icons/sort.png') ?>" alt="" width="18" height="18" />
                <span style="margin-left:6px;"><?= __('Filters') ?></span>
            </button>

            <div id="ruFilterPopover" class="filter-popover" aria-hidden="true"
                 style="position:absolute;right:0;top:40px;z-index:40;display:none;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:12px;min-width:280px;box-shadow:0 8px 24px rgba(0,0,0,.08);
                        max-width:420px;width:92vw;box-sizing:border-box;">
                <?= $this->Form->create(null, [
                    'type' => 'get',
                    'class' => 'filter-form',
                    'id' => 'ru-filter-form',
                    'autocomplete' => 'off',
                ]) ?>
                <?= $this->Form->hidden('q', ['value' => $qVal]) ?>

                <div class="filter-pop-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div class="form-group">
                        <?= $this->Form->control('milestone', [
                            'label'   => __('Milestone'),
                            'options' => [
                                'all' => __('All'),
                                '1'   => __('Yes'),
                                '0'   => __('No'),
                            ],
                            'default' => $milestoneVal,
                            'class'   => 'form-select',
                        ]) ?>
                    </div>
                    <div class="form-group" style="grid-column:1 / -1;">
                        <label class="rf-label"><?= __('Date range') ?></label>
                        <div class="date-row">
                            <input type="date" name="from" value="<?= h($fromVal) ?>" class="rf-input" />
                            <input type="date" name="to"   value="<?= h($toVal)   ?>" class="rf-input" />
                        </div>
                        <small class="muted"><?= __('Filter by activity date') ?></small>
                    </div>
                </div>

                <div class="filter-pop-actions" style="display:flex;justify-content:flex-end;gap:8px;margin-top:10px;">
                    <button class="btn rf-btn" type="button" id="ruFilterClear"><?= __('Clear') ?></button>
                    <?= $this->Form->button(__('Apply'), ['class' => 'btn rf-btn primary', 'type' => 'submit', 'id' => 'ruFilterApply']) ?>
                </div>
                <?= $this->Form->end() ?>
            </div>
        </div>
    </div>

    <div id="ruListWrap">
        <?php if (empty($updates) || !is_iterable($updates)) : ?>
            <div class="muted"><?= __('No recent updates available.') ?></div>
        <?php else : ?>
            <ul id="ruList" style="list-style:none;padding:0;margin:0;display:grid;gap:10px;">
                <?php foreach ($updates as $a) : ?>
                    <?php
                    $title  = (string)$get($a, 'title', __('(Untitled Activity)'));
                    $status = (string)$get($a, 'status', '');
                    $statusLabel = $label($status);

                    $pf = (string)$get($a, 'participant.first_name', '');
                    $pl = (string)$get($a, 'participant.last_name', '');
                    $pname = trim("$pf $pl");

                    $goalTitle = (string)$get($a, 'ndis_goal.title', '');
                    $desc = (string)$get($a, 'description', '');

                    $pu = null;
                    if (isset($a->progress_update) && $a->progress_update) {
                        $pu = $a->progress_update;
                    } elseif (!empty($a->progress_updates) && is_iterable($a->progress_updates)) {
                        foreach ($a->progress_updates as $row) { $pu = $row; break; }
                    }

                    $puTitle = $pu ? (string)($pu->title ?? '') : '';

                    $noteParts = [];
                    if ($pu) {
                        if (!empty($pu->support_provided))      $noteParts[] = 'Support Provided: '       . $pu->support_provided;
                        if (!empty($pu->overall_wellbeing))     $noteParts[] = 'Overall Wellbeing: '      . $pu->overall_wellbeing;
                        if (!empty($pu->progress_toward_goals)) $noteParts[] = 'Progress Toward Goals: '  . $pu->progress_toward_goals;
                        if (!empty($pu->concerns))              $noteParts[] = 'Concerns: '               . $pu->concerns;
                        if (!empty($pu->action_taken))          $noteParts[] = 'Action Taken: '           . $pu->action_taken;
                        if (!empty($pu->next_steps))            $noteParts[] = 'Next Steps: '             . $pu->next_steps;
                    }
                    $notesHtml = $noteParts ? nl2br(h(implode("\n", $noteParts))) : '';

                    $finish = $get($a, 'finish_time', null);
                    $start  = $get($a, 'start_time', null);
                    $adate  = (string)$get($a, 'activity_date', '');
                    $whenStr = $finish ? $fmt($finish)
                        : ($start ? $fmt($start)
                            : ($adate ? $fmt($adate . ' 00:00:00', 'M d, Y') : ''));
                    ?>
                    <li style="border:1px solid #eef2f7;border-radius:12px;padding:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <strong><?= h($title) ?></strong>
                                <?php if ($goalTitle !== '') : ?>
                                    <span class="muted">• <?= h($goalTitle) ?></span>
                                <?php endif; ?>
                                <?php if ((int)$get($a, 'is_milestone', 0) === 1) : ?>
                                    <span class="chip" style="background:#eef6ff;border-radius:999px;padding:2px 8px;font-size:.8rem;"><?= __('Milestone') ?></span>
                                <?php endif; ?>
                            </div>
                            <span style="background:#f1f5f9;border-radius:999px;padding:2px 8px;font-size:.85rem;">
                                <?= h($statusLabel) ?>
                            </span>
                        </div>

                        <div class="muted" style="margin-top:.25rem;font-size:.9rem;">
                            <span><?= h($whenStr ?: '—') ?></span>
                            <?php if ($pname !== '') : ?> • <span><?= h($pname) ?></span><?php endif; ?>
                        </div>

                        <?php if ($desc !== '') : ?>
                            <p style="margin:.5rem 0 0;"><?= h($desc) ?></p>
                        <?php endif; ?>

                        <?php if ($notesHtml !== '') : ?>
                            <div style="margin-top:.5rem;background:#f8fafc;border:1px solid #eef2f7;border-radius:8px;padding:8px;">
                                <div style="font-weight:600;margin-bottom:4px">
                                    <?= __('Shift Notes') ?>
                                    <?php if ($puTitle !== '') : ?> — <?= h($puTitle) ?> <?php endif; ?>
                                </div>
                                <div><?= $notesHtml ?></div>
                            </div>
                        <?php endif; ?>

                        <div style="margin-top:.5rem">
                            <a class="btn btn-sm"
                               href="<?= $this->Url->build(['controller' => 'Activities','action' => 'view',(int)($a->id ?? 0)]) ?>">
                                <?= __('View Activity') ?>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php
        $this->Paginator->options([
            'url' => ['action' => $this->getRequest()->getParam('action'), '?' => $this->getRequest()->getQueryParams()],
        ]);
        ?>
        <div class="paginator" id="ruPager" style="margin-top:12px;">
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
    .muted{color:#6b7280}
    .btn{display:inline-block;border:1px solid #e5e7eb;border-radius:10px;padding:6px 10px;text-decoration:none;background:#fff}
    .btn-sm{padding:4px 8px;font-size:.9rem}
    .search{position:relative;display:flex;align-items:center;border:1px solid #e5e7eb;border-radius:10px;padding:6px 10px;background:#fff;min-width:260px}
    .search .search-input{border:0;outline:0;width:100%;font-size:1rem}
    .search .search-icon{margin-right:6px;color:#6b7280}
    .chip{display:inline-block}

    #ruFilterPopover .date-row{
        display:flex; gap:8px; align-items:center; flex-wrap:nowrap;
    }
    #ruFilterPopover .date-row .rf-input{
        flex:1 1 0; min-width:0; width:100%;
    }
    @media (max-width: 480px){
        #ruFilterPopover .date-row{ flex-wrap:wrap; }
    }
</style>

<script>
    (() => {
        const searchForm  = document.getElementById('ru-search-form');
        const searchInput = document.getElementById('ruSearchInput');

        const filtersBtn  = document.getElementById('ruFiltersBtn');
        const popover     = document.getElementById('ruFilterPopover');
        const filterForm  = document.getElementById('ru-filter-form');
        const clearBtn    = document.getElementById('ruFilterClear');

        function openPopover(){ if (popover) { popover.style.display = 'block'; filtersBtn?.setAttribute('aria-expanded','true'); } }
        function closePopover(){ if (popover) { popover.style.display = 'none'; filtersBtn?.setAttribute('aria-expanded','false'); } }

        filtersBtn?.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            if (popover?.style.display === 'block') closePopover(); else openPopover();
        });
        document.addEventListener('click', (e) => {
            if (!popover || popover.style.display !== 'block') return;
            if (e.target.closest('#ruFilterPopover') || e.target.closest('#ruFiltersBtn')) return;
            closePopover();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePopover(); });

        let debounceTimer = null;
        let composing = false;
        let inFlight = null;

        function runAjax(url){
            if (inFlight) inFlight.abort();
            inFlight = new AbortController();

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: inFlight.signal })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newWrap = doc.querySelector('#ruListWrap');
                    const curWrap = document.querySelector('#ruListWrap');
                    if (newWrap && curWrap) curWrap.replaceWith(newWrap);
                    history.replaceState(null, '', url);
                })
                .catch(err => { if (err.name !== 'AbortError') window.location.assign(url); });
        }

        function urlFromForm(form, extra = {}) {
            const params = new URLSearchParams(window.location.search);
            const fd = new FormData(form);
            for (const [k, v] of fd.entries()) params.set(k, v);
            for (const [k, v] of Object.entries(extra)) params.set(k, v);
            const base = form.getAttribute('action') || window.location.pathname;
            return base + (base.includes('?') ? '&' : '?') + params.toString();
        }

        function queueSearch(delay){
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                const url = urlFromForm(searchForm, { page: 1 });
                runAjax(url);
            }, delay);
        }

        if (searchInput) {
            searchInput.addEventListener('compositionstart', () => composing = true);
            searchInput.addEventListener('compositionend',   () => { composing = false; queueSearch(0); });
            searchInput.addEventListener('input', () => { if (!composing) queueSearch(200); });
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') { searchInput.value = ''; queueSearch(100); }
            });
        }

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            closePopover();
            const url = urlFromForm(filterForm, { page: 1, q: (searchInput?.value || '') });
            runAjax(url);
        });

        clearBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            filterForm.querySelector('[name="milestone"]').value = 'all';
            filterForm.querySelector('[name="from"]').value = '';
            filterForm.querySelector('[name="to"]').value = '';
        });

        document.addEventListener('click', (e) => {
            const a = e.target.closest('.paginator a');
            if (!a) return;
            e.preventDefault();
            runAjax(a.getAttribute('href'));
        });
    })();
</script>
