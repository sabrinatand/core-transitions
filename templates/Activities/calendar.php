<?php
/**
 * Activities Calendar View
 *
 * Expects (set in controller):
 * @var string $mode day|week|month
 * @var string $anchor Y-m-d
 * @var \Cake\I18n\FrozenDate $anchorDate
 * @var string $from Y-m-d
 * @var string $to   Y-m-d
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Activity[] $activities
 * @var int $accountId
 */

use Cake\I18n\FrozenDate;
use Cake\I18n\FrozenTime;

$this->assign('title', __('Calendar'));

$itemsByDate = [];
foreach ($activities as $a) {
    $d = $a->activity_date?->format('Y-m-d');
    if (!$d) continue;
    $itemsByDate[$d] ??= [];
    $itemsByDate[$d][] = $a;
}

$dates = [];
$start = new FrozenDate($from);
$end   = new FrozenDate($to);
for ($d = $start; $d <= $end; $d = $d->addDays(1)) {
    $dates[] = $d;
}

$lineOf = function ($a): string {
    $fn = $a->participant->first_name ?? '';
    $ln = $a->participant->last_name ?? '';
    $name = trim("$fn $ln");
    $title = (string)($a->title ?? '');
    $t = '';
    if ($a->start_time && $a->finish_time) {
        try {
            $st = new FrozenTime($a->start_time);
            $ft = new FrozenTime($a->finish_time);
            $t  = $st->format('H:i') . '–' . $ft->format('H:i');
        } catch (\Throwable $e) {
            $s = is_string($a->start_time)  ? substr((string)$a->start_time, 0, 5)  : '';
            $f = is_string($a->finish_time) ? substr((string)$a->finish_time, 0, 5) : '';
            if ($s && $f) $t = $s . '–' . $f;
        }
    }
    return trim(($name !== '' ? ($name . ' – ') : '') . $title . ($t ? (', ' . $t) : ''));
};

// 依据 mode 计算上一段/下一段
switch ($mode) {
    case 'day':
        $prev = $anchorDate->subDays(1);
        $next = $anchorDate->addDays(1);
        $centerLabel = $anchorDate->i18nFormat('yyyy-MM-dd, EEEE');
        break;
    case 'week':
        $prev = $anchorDate->subWeeks(1);
        $next = $anchorDate->addWeeks(1);
        // 周视图用“年 + 月”做中间标题，更直观
        $centerLabel = $anchorDate->i18nFormat('yyyy MMMM');
        break;
    default: // month
        $prev = $anchorDate->subMonths(1);
        $next = $anchorDate->addMonths(1);
        $centerLabel = $anchorDate->i18nFormat('yyyy MMMM');
        break;
}


$prevYear = $anchorDate->subYears(1);
$nextYear = $anchorDate->addYears(1);


$feedUrl = $this->Url->build([
    'action' => 'swFeed', '_ext' => 'json',
    '?' => ['account_id' => $accountId, 'from' => $from, 'to' => $to]
]);
?>

<section class="cal-shell container">
    <header class="cal-head">
        <h1 class="cal-title"><?= h(__('Calendar')) ?></h1>

        <div class="cal-controls">
            <div class="btn-group">
                <?= $this->Html->link('«', ['?' => ['mode' => $mode, 'date' => $prevYear->format('Y-m-d'), 'account_id' => $accountId]], ['class' => 'btn', 'title' => __('Previous Year')]) ?>
                <?= $this->Html->link('←', ['?' => ['mode' => $mode, 'date' => $prev->format('Y-m-d'),     'account_id' => $accountId]], ['class' => 'btn', 'title' => __('Previous')]) ?>
                <strong class="cal-center-label"><?= h($centerLabel) ?></strong>
                <?= $this->Html->link('→', ['?' => ['mode' => $mode, 'date' => $next->format('Y-m-d'),     'account_id' => $accountId]], ['class' => 'btn', 'title' => __('Next')]) ?>
                <?= $this->Html->link('»', ['?' => ['mode' => $mode, 'date' => $nextYear->format('Y-m-d'), 'account_id' => $accountId]], ['class' => 'btn', 'title' => __('Next Year')]) ?>
            </div>

            <div class="seg">
                <?= $this->Html->link(__('Day'),   ['?' => ['mode' => 'day',   'date' => $anchor, 'account_id' => $accountId]],   ['class' => 'btn' . ($mode==='day'?' active':'')]) ?>
                <?= $this->Html->link(__('Week'),  ['?' => ['mode' => 'week',  'date' => $anchor, 'account_id' => $accountId]],  ['class' => 'btn' . ($mode==='week'?' active':'')]) ?>
                <?= $this->Html->link(__('Month'), ['?' => ['mode' => 'month', 'date' => $anchor, 'account_id' => $accountId]], ['class' => 'btn' . ($mode==='month'?' active':'')]) ?>
            </div>

            <?= $this->Html->link(__('Go to Activities'), ['controller' => 'Activities', 'action' => 'index'], ['class' => 'btn rf-btn']) ?>
        </div>
    </header>

    <div class="cal-scroll">
        <div class="cal-grid <?= h($mode) ?>">
            <?php foreach ($dates as $i => $d):
                $key = $d->format('Y-m-d');
                $items = $itemsByDate[$key] ?? [];
                usort($items, fn($a,$b) => strcmp((string)$a->start_time, (string)$b->start_time));
                $max = 3;
                $over = max(0, count($items) - $max);

                $dayUrl = $this->Url->build([
                    'controller' => 'Activities',
                    'action'     => 'index',
                    '?'          => ['date' => $key, 'view' => 'cards']
                ]);
                ?>
                <div class="cal-cell"
                     data-date="<?= h($key) ?>"
                     data-href="<?= h($dayUrl) ?>"
                     role="link"
                     tabindex="0"
                     aria-label="<?= h(__('Open Activities on {0}', $d->i18nFormat('yyyy-MM-dd, EEEE'))) ?>">
                    <div class="cal-cell-head">
                        <div class="cal-date"><?= h($d->i18nFormat('d')) ?></div>
                        <div class="cal-weekday"><?= h($d->i18nFormat('EEE')) ?></div>
                    </div>
                    <ul class="cal-list">
                        <?php foreach (array_slice($items, 0, $max) as $a): ?>
                            <li class="cal-item"><?= h($lineOf($a)) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($over > 0): ?>
                        <button class="cal-more" data-date="<?= h($key) ?>" type="button">+<?= (int)$over ?> more</button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <dialog id="moreDialog">
        <div class="dlg-body">
            <h3 id="dlgTitle"></h3>
            <ul id="dlgList"></ul>
            <div class="dlg-actions">
                <button id="dlgClose" class="btn"><?= h(__('Close')) ?></button>
            </div>
        </div>
    </dialog>
</section>

<style>
    .cal-head { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; }
    .cal-title { margin:0; }
    .cal-controls { display:flex; gap:.75rem; align-items:center; flex-wrap:wrap; }
    .btn-group { display:flex; align-items:center; gap:.4rem; }
    .btn-group .btn { padding:.5rem .75rem; }
    .cal-center-label { min-width: 10ch; text-align:center; font-weight:700; }
    .seg .btn { padding:.4rem .7rem; border:1px solid #ddd; border-radius:6px; }
    .seg .btn.active { background:#111; color:#fff; }

    .cal-scroll { overflow-x:auto; padding:.5rem 0; scroll-snap-type:x proximity; }
    .cal-grid { display:grid; gap:.75rem; }
    .cal-grid.day   { grid-template-columns: repeat(7, min(260px, 85vw)); }
    .cal-grid.week  { grid-template-columns: repeat(8, min(260px, 85vw)); }
    .cal-grid.month { grid-template-columns: repeat(14, min(240px, 70vw)); }

    .cal-cell { scroll-snap-align:start; border:1px solid #eee; border-radius:12px; padding:.6rem; min-height:140px; background:#fff; }
    .cal-cell[role="link"] { cursor:pointer; }
    .cal-cell[role="link"]:hover { box-shadow: 0 6px 18px rgba(0,0,0,.06); }

    .cal-cell-head { display:flex; justify-content:space-between; margin-bottom:.3rem; font-weight:600; }
    .cal-date { font-size:1.05rem; }
    .cal-weekday { color:#666; }
    .cal-list { list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:.3rem; }
    .cal-item { font-size:.92rem; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .cal-more { margin-top:.35rem; background:transparent; border:none; color:#0b5fff; cursor:pointer; padding:0; }

    dialog { border:none; border-radius:12px; padding:0; }
    .dlg-body { padding:1rem 1rem 0.8rem; min-width: 320px; max-width: 520px; }
    #dlgList { list-style:none; margin:.5rem 0 0; padding:0; display:flex; flex-direction:column; gap:.4rem; }
</style>

<script>
    (function() {
        const FEED_URL = <?= json_encode($feedUrl) ?>;

        document.addEventListener('click', function(e){
            if (e.target.closest('.cal-more')) return;

            const cell = e.target.closest('.cal-cell[data-href]');
            if (!cell) return;
            const url = cell.getAttribute('data-href');
            if (!url) return;

            if (e.metaKey || e.ctrlKey) window.open(url, '_blank');
            else window.location.href = url;
        });

        document.addEventListener('keydown', function(e){
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const cell = e.target.closest('.cal-cell[data-href]');
            if (!cell) return;
            const url = cell.getAttribute('data-href');
            if (!url) return;
            e.preventDefault();
            window.location.href = url;
        });

        function openMore(dateKey, allItems) {
            const dlg = document.getElementById('moreDialog');
            document.getElementById('dlgTitle').textContent = dateKey;
            const ul = document.getElementById('dlgList');
            ul.innerHTML = '';
            allItems.forEach(txt => {
                const li = document.createElement('li');
                li.textContent = txt;
                ul.appendChild(li);
            });
            if (typeof dlg.showModal === 'function') dlg.showModal();
        }

        document.getElementById('dlgClose')?.addEventListener('click', () => {
            const dlg = document.getElementById('moreDialog');
            if (typeof dlg.close === 'function') dlg.close();
        });

        document.querySelectorAll('.cal-more').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                const dateKey = e.currentTarget.dataset.date;
                const res = await fetch(FEED_URL);
                const data = await res.json();
                const items = (data.items || [])
                    .filter(x => x.date === dateKey)
                    .sort((a,b) => String(a.start_time).localeCompare(String(b.start_time)))
                    .map(x => {
                        const st = x.start_time ? x.start_time.substring(0,5) : '';
                        const ft = x.finish_time ? x.finish_time.substring(0,5) : '';
                        const time = (st && ft) ? `, ${st}–${ft}` : '';
                        return `${x.participant} – ${x.title}${time}`;
                    });
                openMore(dateKey, items);
            });
        });

        // 简单轮询刷新
        setInterval(async () => {
            const res = await fetch(FEED_URL);
            const data = await res.json();
            const byDate = {};
            (data.items || []).forEach(x => {
                (byDate[x.date] ||= []).push(x);
            });

            Object.entries(byDate).forEach(([dateKey, arr]) => {
                arr.sort((a,b) => String(a.start_time).localeCompare(String(b.start_time)));
                const cell = document.querySelector(`.cal-cell[data-date="${dateKey}"]`);
                if (!cell) return;

                const ul = cell.querySelector('.cal-list');
                if (!ul) return;

                ul.innerHTML = '';
                const max = 3;
                arr.slice(0, max).forEach(x => {
                    const li = document.createElement('li');
                    const st = x.start_time ? x.start_time.substring(0,5) : '';
                    const ft = x.finish_time ? x.finish_time.substring(0,5) : '';
                    const time = (st && ft) ? `, ${st}–${ft}` : '';
                    li.className = 'cal-item';
                    li.textContent = `${x.participant} – ${x.title}${time}`;
                    ul.appendChild(li);
                });

                let moreBtn = cell.querySelector('.cal-more');
                const over = Math.max(0, arr.length - max);
                if (over > 0) {
                    if (!moreBtn) {
                        moreBtn = document.createElement('button');
                        moreBtn.type = 'button';
                        moreBtn.className = 'cal-more';
                        moreBtn.dataset.date = dateKey;
                        moreBtn.addEventListener('click', () => {
                            const lines = arr.map(x => {
                                const st = x.start_time ? x.start_time.substring(0,5) : '';
                                const ft = x.finish_time ? x.finish_time.substring(0,5) : '';
                                const time = (st && ft) ? `, ${st}–${ft}` : '';
                                return `${x.participant} – ${x.title}${time}`;
                            });
                            openMore(dateKey, lines);
                        });
                        cell.appendChild(moreBtn);
                    }
                    moreBtn.textContent = `+${over} more`;
                } else if (moreBtn) {
                    moreBtn.remove();
                }
            });
        }, 30000);
    })();
</script>
