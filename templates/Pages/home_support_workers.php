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
        <!--        News & Events (under Support Team, same column) -->
        <aside class="news-section">
            <div class="section-head section-head--inline">
                <div class="section-title-wrap">
                    <h2 class="section-title"><?= __('News & Events') ?></h2>
                    <p class="section-sub"><?= __('Latest updates') ?></p>
                </div>
                <?= $this->Html->link(
                    __('View All'),
                    ['controller' => 'NewsEvents', 'action' => 'index'],
                    ['class' => 'link-viewall']
                ) ?>
            </div>

            <div class="news-card card">
                <?php if (empty($newsEvents) || !$newsEvents->count()): ?>
                    <span class="muted"><?= __('No news yet.') ?></span>
                <?php else: ?>
                    <ul class="news-list">
                        <?php foreach ($newsEvents as $n):
                            $href  = $this->Url->build(['controller' => 'NewsEvents', 'action' => 'view', $n->slug]);
                            $thumb = $n->image_path ? '/' . ltrim((string)$n->image_path, '/') : $this->Url->image('placeholder-news.png');
                            $alt   = $n->image_alt ?: $n->title;
                            ?>
                            <li class="news-item">
                                <a href="<?= $href ?>" class="news-thumb">
                                    <?= $this->Html->image(
                                        ltrim((string)$n->image_path, '/'),    // e.g. "img/news/123.jpg"
                                        ['alt' => $n->image_alt ?: $n->title, 'loading' => 'lazy']
                                    ) ?>
                                </a>
                                <div class="news-info">
                                    <a href="<?= $href ?>" class="news-title"><?= h($n->title) ?></a>
                                    <div class="news-meta">
                                        <?= $n->created?->i18nFormat('d MMM y') ?>
                                        <?php if ($n->kind === 'event'): ?>
                                            <span class="chip chip--sm">Event</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </aside>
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
    .swd-list{ list-style:none; margin:0; padding:0; }
    .swd-item{ display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #eee; }
    .swd-item:last-child{ border-bottom:0; }
    .swd-item-main{ display:flex; align-items:center; gap:10px; }
    .swd-item .avatar{ width:36px; height:36px; border-radius:50%; background:#e5e7eb; }
    .btn-sm.outline{ padding:6px 10px; border:1px solid #e5e7eb; border-radius:8px; background:#fff; cursor:pointer; text-decoration:none; }
    .qa-btn.success{ display:inline-block; padding:10px 12px; border-radius:10px; background:#10b981; color:#fff; text-decoration:none; }
</style>
