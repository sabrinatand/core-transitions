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

/** @var iterable|\App\Model\Entity\Activity[]|null $upcomingActivities */
$hasUpcoming = !empty($upcomingActivities);

?>
<section class="swd-shell container">
    <div class="page-heading">
        <h1 class="page-heading__title">Support Worker Dashboard</h1>
        <p class="page-heading__sub">
            Welcome back, <?= h($greetName) ?> — here’s what’s happening today.
        </p>
    </div>

    <div class="swd-grid">

        <!-- TOP LEFT: Assigned participants -->
        <section class="swd-assigned">
            <div class="section-heading">
                <h2 class="section-h2"><?= __('Assigned Participants') ?></h2>
            </div>

            <div class="card" style="margin-top:6px;">
                <?php if (empty($assignedParticipants)): ?>
                    <p class="muted"><?= __('No participants assigned.') ?></p>
                <?php else: ?>
                    <ul class="swd-list">
                        <?php foreach ($assignedParticipants as $p): ?>
                            <?php
                            $fullName = trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));

                            $first  = trim((string)($p->first_name ?? ''));
                            $last   = trim((string)($p->last_name ?? ''));
                            $init   = '';

                            if ($first !== '') {
                                $init .= mb_substr($first, 0, 1);
                            }
                            if ($last !== '') {
                                $init .= mb_substr($last, 0, 1);
                            }
                            if ($init === '' && !empty($p->email)) {
                                $init = mb_substr((string)$p->email, 0, 2);
                            }
                            $initials = mb_strtoupper($init);

                            $participantsIndex = $this->Url->build(['controller' => 'Participants', 'action' => 'index']);
                            $openUrl = $participantsIndex . '#pv/' . rawurlencode((string)$p->id) . '/overview';
                            ?>
                            <li class="swd-item">
                                <div class="swd-item-main">
                                    <span class="avatar" aria-hidden="true"><?= h($initials) ?></span>
                                    <div>
                                        <div class="name"><?= h($fullName) ?></div>
                                        <div class="sub muted"><?= h($p->email ?? '—') ?></div>

                                        <?php if (!empty($p->guardian_name)): ?>
                                            <div class="sub muted">
                                                <?= __('Guardian: {0}', h($p->guardian_name)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <a class="btn-sm outline" href="<?= h($openUrl) ?>">
                                    <?= __('Open profile') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <!-- TOP RIGHT: News & Events (Guardian-style heading) -->
        <section class="swd-news">
            <div class="section-heading">
                <h2 class="section-h2"><?= __('News & Events') ?></h2>
            </div>

            <div class="card" style="margin-top:6px;">
                <div class="news-header">
                    <?= $this->Html->link(
                        __('View all'),
                        ['controller' => 'NewsEvents', 'action' => 'index'],
                        ['class' => 'btn btn-sm outline']
                    ) ?>
                </div>

                <div class="news-card">
                    <?php if (empty($newsEvents) || !$newsEvents->count()): ?>
                        <p class="muted" style="margin-top:6px;"><?= __('No news yet.') ?></p>
                    <?php else: ?>
                        <?php
                        $newsItems = is_array($newsEvents) ? $newsEvents : iterator_to_array($newsEvents);
                        $slides    = array_chunk($newsItems, 3);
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

                                        <div class="news-side">
                                            <?php foreach ($slide as $n): ?>
                                                <?php
                                                $href = $this->Url->build([
                                                    'controller' => 'NewsEvents',
                                                    'action'     => 'view',
                                                    $n->slug,
                                                ]);
                                                $src  = $n->image_path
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
            </div>
        </section>

        <!-- BOTTOM FULL-WIDTH: Upcoming activities -->
        <section class="swd-upcoming">
            <div class="section-heading">
                <h2 class="section-h2"><?= __('Upcoming Activities') ?></h2>

                <?= $this->Html->link(
                    __('+ Create activity'),
                    [
                        'controller' => 'Activities',
                        'action'     => 'index',
                        '?'          => ['view' => 'cards', 'open_add' => 1],
                    ],
                    [
                        'class'  => 'btn rf-btn primary swd-create-activity',
                        'escape' => false,
                    ]
                ) ?>
            </div>

            <div class="card" style="margin-top:6px;">
                <?php if (!$hasUpcoming): ?>
                    <p class="muted"><?= __('No upcoming activities.') ?></p>
                <?php else: ?>
                    <ul class="swd-activities">
                        <?php foreach ($upcomingActivities as $a): ?>
                            <li class="swd-activity">
                                <div class="swd-activity-main">
                                    <div class="swd-activity-title"><?= h($a->title) ?></div>
                                    <div class="swd-activity-meta muted">
                                        <?= $a->start_time?->i18nFormat('d MMM y, h:mma') ?>
                                        <?php if (!empty($a->location)): ?>
                                            • <?= h($a->location) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="swd-activity-status"><?= $label($a->status ?? 'planned') ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

    </div>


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
