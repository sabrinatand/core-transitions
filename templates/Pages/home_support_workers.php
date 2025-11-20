<?php
/**
 * View: home_support_workers
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\SupportWorker|null $supportWorker
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\Participant[] $assignedParticipants
 * @var int|null $todaysShifts
 * @var int|null $pendingApprovals
 */

$this->assign('title', 'Support Worker Dashboard');

echo $this->Html->script('pvm-tabs', ['block' => true]);
echo $this->fetch('script');


$identity  = $this->request->getAttribute('identity');
$greetName = $identity?->get('first_name') ?? 'Support Worker';

$label = function(string $status): string {
    return match ($status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed'   => __('Completed'),
        default       => h($status),
    };
};
?>
<section class="swd-shell container">
    <div class="page-heading">
        <h1 class="page-heading__title">Support Worker Dashboard</h1>
        <p class="page-heading__sub">
            Welcome back, <?= h($greetName) ?> — here’s what’s happening today.
        </p>
    </div>

    <div class="swd-grid">
        <!-- Assigned Participants -->
        <section class="card">
            <h3><?= __('Assigned Participants') ?></h3>

            <?php if (empty($assignedParticipants)): ?>
                <p class="muted"><?= __('No participants assigned.') ?></p>
            <?php else: ?>
                <ul class="swd-list">
                    <?php foreach ($assignedParticipants as $p): ?>
                        <?php
                        $fullName = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
                        // Build a URL to Participants index that carries a hash so the modal opens on load
                        $participantsIndex = $this->Url->build(['controller' => 'Participants', 'action' => 'index']);
                        $openUrl = $participantsIndex . '#pv/' . rawurlencode((string)$p->id) . '/overview';
                        ?>
                        <li class="swd-item">
                            <div class="swd-item-main">
                                <div class="avatar" aria-hidden="true"></div>
                                <div>
                                    <div class="name"><?= h($fullName) ?></div>
                                    <div class="sub muted"><?= h($p->email ?? '—') ?></div>
                                </div>
                            </div>

                            <!-- plain nav to Participants index + hash -->
                            <a class="btn-sm outline" href="<?= h($openUrl) ?>">
                                <?= __('Open profile') ?>
                            </a>
                        </li>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <aside class="swd-quick card">
            <h3 class="section-title"><?= __('Quick Actions') ?></h3>
            <?= $this->Html->link(
                '🧭 ' . __('Create Activity'),
                [
                    'controller' => 'Activities',
                    'action'     => 'index',
                    '?'          => [
                        'view'     => 'cards',
                        'open_add' => 1,
                    ],
                ],
                ['class' => 'qa-btn success']
            ) ?>
        </aside>
        <!-- News & Events (same style as Guardian dashboard) -->
        <section class="swd-news gdb-news">
            <div class="section-heading">
                <h2 class="section-h2"><?= __('News & Events') ?></h2>
            </div>

            <div class="card news-card">
                <div class="news-header">
                    <h3 class="sr-only"><?= __('News & Events') ?></h3>

                    <?= $this->Html->link(
                        __('View all'),
                        ['controller' => 'NewsEvents', 'action' => 'index'],
                        ['class' => 'btn btn-sm outline']
                    ) ?>
                </div>

                <?php if (empty($newsEvents) || !$newsEvents->count()): ?>
                    <p class="muted" style="margin-top:6px;"><?= __('No news yet.') ?></p>
                <?php else: ?>
                    <?php
                    // same chunking logic as Guardian dashboard
                    $newsItems = is_array($newsEvents) ? $newsEvents : iterator_to_array($newsEvents);
                    $slides    = array_chunk($newsItems, 3); // 1 big + up to 2 small per "slide"
                    ?>

                    <div class="news-strip-wrapper">
                        <div class="news-strip">
                            <?php foreach ($slides as $slide): ?>
                                <?php
                                /** @var \App\Model\Entity\NewsEvent[] $slide */
                                $feature = array_shift($slide);

                                $hrefF = $this->Url->build([
                                    'controller' => 'NewsEvents',
                                    'action'     => 'view',
                                    $feature->slug,
                                ]);
                                $srcF = $feature->image_path
                                    ? ltrim((string)$feature->image_path, '/')
                                    : 'placeholder.png';
                                $altF       = $feature->image_alt ?: $feature->title;
                                $typeLabelF = ($feature->kind === 'event') ? __('Event') : __('News');
                                $dateObjF   = $feature->event_date ?? $feature->created ?? null;
                                $dateStrF   = $dateObjF ? $dateObjF->i18nFormat('d MMM y') : '';

                                $summaryF = '';
                                if (!empty($feature->summary)) {
                                    $summaryF = (string)$feature->summary;
                                } elseif (!empty($feature->excerpt)) {
                                    $summaryF = (string)$feature->excerpt;
                                } elseif (!empty($feature->body)) {
                                    $summaryF = \Cake\Utility\Text::truncate(
                                        strip_tags((string)$feature->body),
                                        110
                                    );
                                }
                                ?>
                                <div class="news-slide">
                                    <!-- BIG FEATURE LEFT -->
                                    <article class="news-feature">
                                        <a href="<?= $hrefF ?>" class="news-feature__image-link">
                                            <div class="news-feature__image-wrap">
                                                <?= $this->Html->image($srcF, [
                                                    'alt'     => $altF,
                                                    'loading' => 'lazy',
                                                ]) ?>
                                                <span class="news-feature__badge"><?= h($typeLabelF) ?></span>
                                            </div>
                                        </a>
                                        <div class="news-feature__body">
                                            <div class="news-feature__meta">
                                                <span>CORE Transitions</span>
                                                <?php if ($dateStrF): ?>
                                                    <span>• <?= h($dateStrF) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <h4 class="news-feature__title">
                                                <a href="<?= $hrefF ?>"><?= h($feature->title) ?></a>
                                            </h4>
                                            <?php if ($summaryF !== ''): ?>
                                                <p class="news-feature__summary"><?= h($summaryF) ?></p>
                                            <?php endif; ?>
                                            <a href="<?= $hrefF ?>" class="news-feature__link">
                                                <?= __('Read news') ?> →
                                            </a>
                                        </div>
                                    </article>

                                    <!-- TWO SMALL CARDS ON THE RIGHT -->
                                    <div class="news-side">
                                        <?php foreach ($slide as $n): ?>
                                            <?php
                                            $href = $this->Url->build([
                                                'controller' => 'NewsEvents',
                                                'action'     => 'view',
                                                $n->slug,
                                            ]);
                                            $src = $n->image_path
                                                ? ltrim((string)$n->image_path, '/')
                                                : 'placeholder-news.png';
                                            $alt       = $n->image_alt ?: $n->title;
                                            $typeLabel = ($n->kind === 'event') ? __('Event') : __('News');
                                            $dateObj   = $n->event_date ?? $n->created ?? null;
                                            $dateStr   = $dateObj ? $dateObj->i18nFormat('d MMM y') : '';
                                            ?>
                                            <article class="news-mini">
                                                <a href="<?= $href ?>" class="news-mini__link">
                                                    <div class="news-mini__img-wrap">
                                                        <?= $this->Html->image($src, [
                                                            'alt'     => $alt,
                                                            'loading' => 'lazy',
                                                        ]) ?>
                                                        <span class="news-mini__tag"><?= h($typeLabel) ?></span>
                                                    </div>
                                                    <div class="news-mini__body">
                                                        <div class="news-mini__meta">
                                                            <span>CORE Transitions</span>
                                                            <?php if ($dateStr): ?>
                                                                <span>• <?= h($dateStr) ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <h5 class="news-mini__title"><?= h($n->title) ?></h5>
                                                        <span class="news-mini__read">
                                                            <?= __('Read news') ?> →
                                                        </span>
                                                    </div>
                                                </a>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

    </div>
</section>

<script>
    (() => {
        // --- small helpers that match what Participants index uses ---
        function msOpen(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.show === 'function') return MS.show(el);
            if (typeof MS.open === 'function') return MS.open(el);
            el.style.display = 'flex';
        }
        function msClose(el){
            if (!el) return;
            const MS = window.ModalStack || {};
            if (typeof MS.close === 'function') return MS.close(el);
            if (typeof MS.hide  === 'function') return MS.hide(el);
            el.style.display = 'none';
        }

        function setPvModalTitle(name){
            const el = document.getElementById('pvModalTitle');
            if (!el) return;
            const s = String(name || '').trim();
            const label = s ? ( /s$/i.test(s) ? (s + '’ details') : (s + '’s details') ) : '<?= addslashes(__('Participant')) ?>’s details';
            el.textContent = label;
        }

        // Core opener used by SW dashboard
        async function openPVById(pid, tab, displayName){
            const shell = document.getElementById('pvModal');
            const body  = document.getElementById('pvModalBody');
            if (!shell || !body) return;

            setPvModalTitle(displayName || '<?= addslashes(__('Participant')) ?>');
            body.innerHTML = '<div style="padding:16px;">Loading…</div>';
            msOpen(shell);

            let url = '<?= $this->Url->build(['controller' => 'Participants', 'action' => 'view', '__ID__']) ?>'
                .replace('__ID__', String(pid)) + '?modal=1';
            if (tab) url += '&tab=' + encodeURIComponent(tab);

            // reflect state in hash so refresh works (#pv/{id}/{tab?})
            const targetHash = '#pv/' + pid + (tab ? '/' + tab : '');
            if (location.hash !== targetHash) {
                history.pushState({ pvId: String(pid), tab: tab || '' }, '', targetHash);
            }

            try {
                const r = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin'
                });
                const txt = await r.text().catch(() => '');
                if (!r.ok) throw new Error('HTTP ' + r.status + ' ' + r.statusText + ' — ' + txt.slice(0,400));
                if (!txt || !/<\w+/i.test(txt)) throw new Error('Empty PV response');
                body.innerHTML = txt;

                // Let pvm-tabs (loaded above) wire up inside injected HTML
                // Optional: click the requested tab if provided
                if (tab) {
                    body.querySelector('[data-pv-tab="'+tab+'"]')?.click?.();
                    body.querySelector('[data-tab="'+tab+'"]')?.click?.();
                }

                // If title wasn’t supplied, use the participant name from the injected content
                if (!displayName) {
                    const found = body.querySelector('.pv-title')?.textContent?.trim();
                    if (found) setPvModalTitle(found);
                }
            } catch (err) {
                console.error('[PV] load failed:', err);
                body.innerHTML = '<div style="padding:16px;"><?= h(__('Couldn’t load.')) ?></div>';
            }
        }
        window.openPVById = openPVById;

        function closePVModalViaHistory(){
            const pv = document.getElementById('pvModal');
            if (!pv) return;
            // clear hash if it is a PV-state hash
            if (/^#pv\/\d+(?:\/[a-z]+)?$/i.test(location.hash)) {
                history.replaceState(null, '', location.pathname + location.search);
            }
            msClose(pv);
        }
        window.closePVModalViaHistory = closePVModalViaHistory;

        // close buttons & backdrop click
        document.addEventListener('click', function(e){
            const closeBtn = e.target.closest?.('[data-close-modal]');
            if (closeBtn && closeBtn.getAttribute('data-close-modal') === 'pvModal') {
                closePVModalViaHistory();
            }
            const overlay = e.target.classList?.contains('modal-overlay') ? e.target : null;
            if (overlay && overlay.id === 'pvModal') closePVModalViaHistory();
        });

        // Esc to close
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            const pv = document.getElementById('pvModal');
            if (!pv || getComputedStyle(pv).display === 'none') return;
            closePVModalViaHistory();
            e.stopPropagation();
        });

        // Intercept “Open profile” clicks on this dashboard
        document.addEventListener('click', function(e){
            const a = e.target.closest?.('.js-open-pv');
            if (!a) return;
            e.preventDefault();
            const id   = a.getAttribute('data-id')   || '';
            const name = a.getAttribute('data-name') || '';
            const tab  = (a.getAttribute('data-tab') || '').toLowerCase() || 'overview';
            if (id) openPVById(id, tab, name);
        });

        // Support deep links: #pv/{id}/{tab?}
        function parsePvHash(){
            const m = location.hash.match(/^#pv\/(\d+)(?:\/([a-z0-9_-]+))?$/i);
            return m ? { id:m[1], tab:(m[2]||'').toLowerCase() } : null;
        }
        function ensureFromHash(){
            const st = parsePvHash();
            if (!st) return;
            openPVById(st.id, st.tab || 'overview');
        }
        if (document.readyState !== 'loading') ensureFromHash();
        else document.addEventListener('DOMContentLoaded', ensureFromHash);
        window.addEventListener('hashchange', ensureFromHash);
    })();
</script>

<style>
    /* keep clicks from leaking when hidden */
    #pvModal[style*="display: none"],
    #pvModal[hidden] { pointer-events: none !important; }
</style>

<style>
    /* Section heading (reused across dashboards) */
    .section-heading{
        display:flex;
        justify-content:space-between;
        align-items:flex-end;
        margin-top:6px;
        margin-bottom:8px;
    }
    .section-h2{
        margin:0;
        font-size:1.7rem;
        line-height:1.25;
        font-weight:700;
        color:#603e0a;
    }

    .sr-only{
        position:absolute;
        width:1px;
        height:1px;
        padding:0;
        margin:-1px;
        overflow:hidden;
        clip:rect(0,0,0,0);
        white-space:nowrap;
        border:0;
    }

    /* News & Events header inside the card */
    .news-header{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
    }
    .news-header h3{
        margin:0;
        font-size:1.15rem;
        font-weight:700;
    }

    /* Horizontal strip of slides */
    .news-strip-wrapper{
        margin-top:12px;
        overflow-x:auto;
        padding-bottom:6px;
    }
    .news-strip-wrapper::-webkit-scrollbar{
        height:8px;
    }
    .news-strip-wrapper::-webkit-scrollbar-thumb{
        background:rgba(148,163,184,.8);
        border-radius:999px;
    }
    .news-strip-wrapper::-webkit-scrollbar-track{
        background:transparent;
    }

    .news-strip{
        display:flex;
        gap:18px;
        min-width:0;
    }

    /* Each “page” (1 big card + side column) */
    .news-slide{
        flex:0 0 540px;
        display:grid;
        grid-template-columns:minmax(0, 1.7fr) minmax(0, 1.1fr);
        gap:14px;
        align-items:stretch;
    }
    @media (max-width:900px){
        .news-slide{
            flex:0 0 100%;
            grid-template-columns:1fr;
        }
    }

    /* Big feature card */
    .news-feature{
        background:#fff;
        border-radius:20px;
        overflow:hidden;
        box-shadow:0 18px 38px rgba(15,23,42,.12);
        display:flex;
        flex-direction:column;
    }
    .news-feature__image-link{ display:block; }
    .news-feature__image-wrap{
        position:relative;
        overflow:hidden;
        background:#020617;
    }
    .news-feature__image-wrap img{
        width:100%;
        height:240px;
        object-fit:cover;
        display:block;
        transform:scale(1);
        transition:transform .4s ease;
    }
    .news-feature__badge{
        position:absolute;
        top:12px;
        left:12px;
        padding:4px 10px;
        border-radius:999px;
        background:rgba(15,23,42,.92);
        color:#f9fafb;
        font-size:.8rem;
        font-weight:600;
    }
    .news-feature__body{
        padding:14px 18px 16px;
    }
    .news-feature__meta{
        display:flex;
        flex-wrap:wrap;
        gap:6px;
        align-items:center;
        font-size:.8rem;
        color:#6b7280;
        margin-bottom:4px;
    }
    .news-feature__title{
        margin:2px 0 4px;
        font-size:1.2rem;
        font-weight:700;
        color:#111827;
    }
    .news-feature__title a{
        color:inherit;
        text-decoration:none;
    }
    .news-feature__title a:hover{
        text-decoration:underline;
    }
    .news-feature__summary{
        margin:0 0 8px;
        font-size:.92rem;
        color:#374151;
    }
    .news-feature__link{
        font-size:.85rem;
        font-weight:600;
        color:#2563eb;
        text-decoration:none;
    }
    .news-feature__link:hover{
        text-decoration:underline;
    }
    .news-feature:hover .news-feature__image-wrap img{
        transform:scale(1.05);
    }

    /* Right column: two smaller cards */
    .news-side{
        display:flex;
        flex-direction:column;
        gap:12px;
    }
    @media (max-width:900px){
        .news-side{
            flex-direction:row;
            overflow-x:auto;
        }
    }

    .news-mini{
        background:#fff;
        border-radius:18px;
        overflow:hidden;
        box-shadow:0 12px 26px rgba(15,23,42,.1);
    }
    .news-mini__link{
        display:flex;
        text-decoration:none;
        color:inherit;
    }
    .news-mini__img-wrap{
        position:relative;
        width:120px;
        flex-shrink:0;
        overflow:hidden;
        background:#020617;
    }
    .news-mini__img-wrap img{
        width:100%;
        height:100%;
        min-height:90px;
        object-fit:cover;
        display:block;
    }
    .news-mini__tag{
        position:absolute;
        top:8px;
        left:8px;
        padding:3px 8px;
        border-radius:999px;
        background:rgba(15,23,42,.92);
        color:#f9fafb;
        font-size:.75rem;
        font-weight:600;
    }
    .news-mini__body{
        padding:8px 10px;
        display:flex;
        flex-direction:column;
        justify-content:center;
        gap:3px;
    }
    .news-mini__meta{
        display:flex;
        flex-wrap:wrap;
        gap:4px;
        font-size:.75rem;
        color:#6b7280;
    }
    .news-mini__title{
        margin:0;
        font-size:.9rem;
        font-weight:700;
        color:#111827;
    }
    .news-mini__read{
        margin-top:4px;
        font-size:.8rem;
        font-weight:500;
        color:#2563eb;
    }
    .news-mini__read:hover{
        text-decoration:underline;
    }
</style>

<style>
    .swd-list{ list-style:none; margin:0; padding:0; }
    .swd-item{ display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #eee; }
    .swd-item:last-child{ border-bottom:0; }
    .swd-item-main{ display:flex; align-items:center; gap:10px; }
    .swd-item .avatar{ width:36px; height:36px; border-radius:50%; background:#e5e7eb; }
    .btn-sm.outline{ padding:6px 10px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; cursor:pointer; text-decoration:none; }
    .qa-btn.success{ display:inline-block; padding:10px 12px; border-radius:10px; background:#10b981; color:#fff; text-decoration:none; }
</style>
