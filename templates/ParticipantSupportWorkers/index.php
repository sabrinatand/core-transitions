<?php
/**
 * @var \App\View\AppView $this
 * @var array<int,\App\Model\Entity\Account> $participants
 * @var array<int,array{id:int,label:string,email?:string}> $allSupportWorkers
 * @var string $csrf
 */
$this->assign('title', __('Assign Support Workers'));
$today = new \DateTimeImmutable('today');
$csrf = (string)($csrf ?? $this->request->getAttribute('csrfToken') ?? '');
?>

<section class="gp container">
    <header class="gp-head">
        <h1 class="gp-title"><?= __('Assign Support Workers') ?></h1>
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
                        >
                            <?= __('Assign support worker') ?>
                        </button>
                    </header>

                    <div class="gp-card-body">
                        <ul class="psw-list" id="swlist-<?= $pid ?>">
                            <?php if (empty($links)): ?>
                                <li class="muted psv-note"><?= __('No support workers yet.') ?></li>
                            <?php else: ?>
                                <?php foreach ($links as $L):
                                    $start = $L['start_date'] ? (new \DateTimeImmutable($L['start_date']))->format('M j, y') : '—';
                                    $end   = $L['end_date']   ? (new \DateTimeImmutable($L['end_date']))->format('M j, y')   : '—';
                                    $isActive = !$L['end_date'] || (new \DateTimeImmutable($L['end_date'])) >= $today;
                                    $statusClass = $isActive ? 'chip chip-green' : 'chip chip-grey';
                                    $display = trim(($L['first_name'] ?? '') . ' ' . ($L['last_name'] ?? '')) ?: ($L['email'] ?? ('#'.$L['account_id']));
                                    ?>
                                    <li class="sw-item" data-link-id="<?= (int)$L['link_id'] ?>" data-swid="<?= (int)$L['account_id'] ?>">
                                        <div class="sw-left">
                                            <a class="pvm-person" href="<?= $this->Url->build(['controller'=>'Accounts','action'=>'view',(int)$L['account_id']]) ?>">
                                                <span class="pvm-person-name"><?= h($display) ?></span>
                                                <?php if (!empty($L['email'])): ?>
                                                    <span class="pvm-person-email"><?= h($L['email']) ?></span>
                                                <?php endif; ?>
                                            </a>
                                        </div>
                                        <div class="sw-right">
                                            <span class="chip"><?= __('Start:') ?> <?= h($start) ?></span>
                                            <span class="chip"><?= __('End:') ?> <?= h($end) ?></span>
                                            <span class="<?= $statusClass ?>"><?= $isActive ? __('Active') : __('Ended') ?></span>
                                            <button
                                                class="link danger js-psw-remove"
                                                type="button"
                                                data-link-id="<?= (int)$L['link_id'] ?>"
                                            ><?= __('Remove') ?></button>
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
</style>

<script>
    (function(){
        // JSON-safe injection (fixes the SyntaxError you saw)
        const CSRF = <?= json_encode($csrf ?? '') ?> || (document.querySelector('meta[name="csrfToken"]')?.content || '');

        const T_NONE_YET       = <?= json_encode(__('No support workers yet.')) ?>;
        const T_ASSIGN         = <?= json_encode(__('Assign support worker')) ?>;
        const T_ASSIGN_ANOTHER = <?= json_encode(__('Assign another support worker')) ?>;
        const T_FAILED_REMOVE  = <?= json_encode(__('Failed to remove link.')) ?>;
        const T_REMOVE_Q       = <?= json_encode(__('Remove this link?')) ?>;

        const DEBUG_SW = true;
        const $ = (s,r=document)=>r.querySelector(s);

        // Open modal with participant context (robust + logs)
        document.addEventListener('click', e=>{
            const btn = e.target.closest('.js-open-psw-add');
            if(!btn) return;

            const pid   = btn.dataset.participantId;
            const pname = btn.dataset.participantName;

            if (DEBUG_SW) console.group('[SW] OPEN clicked');
            if (DEBUG_SW) console.log('button dataset', {pid, pname});

            // set context labels/fields
            const pidEl   = document.getElementById('psw_participant_id');
            const labelEl = document.getElementById('psw_participant_label');
            if (pidEl)   pidEl.value = pid || '';
            if (labelEl) labelEl.textContent = '<?= __('Participant:') ?> ' + (pname || '') + ' (#' + (pid || '') + ')';
            if (DEBUG_SW) console.log('hidden pid set?', pidEl?.value);

            // reset dates
            const sEl = document.getElementById('psw_start');
            const eEl = document.getElementById('psw_end');
            if (sEl) sEl.value = '';
            if (eEl) eEl.value = '';

            // open modal immediately
            const modal = document.getElementById('assignSWModal');
            if (modal) { modal.style.display = 'flex'; if (DEBUG_SW) console.log('modal displayed'); }

            // try to reset & open the combobox if available; retry briefly if not yet wired
            const tryWire = (attempt=1)=>{
                if (window.SWCombo
                    && typeof window.SWCombo.resetForParticipant === 'function'
                    && typeof window.SWCombo.openInitialListForParticipant === 'function') {

                    if (DEBUG_SW) console.log('SWCombo ready, calling reset + openInitialList', {attempt});
                    window.SWCombo.resetForParticipant(pid);
                    requestAnimationFrame(()=>{
                        window.SWCombo.openInitialListForParticipant(pid);
                    });
                    if (DEBUG_SW) console.groupEnd();
                    return;
                }
                if (attempt < 10) {
                    if (DEBUG_SW) console.log('SWCombo NOT ready, retrying...', {attempt});
                    setTimeout(()=>tryWire(attempt+1), 50);
                    return;
                }
                if (DEBUG_SW) { console.warn('SWCombo never became ready'); console.groupEnd(); }
            };
            tryWire();
        });

        // Remove link by link id
        document.addEventListener('click', async e=>{
            const btn = e.target.closest('.js-psw-remove');
            if(!btn) return;

            if(!confirm(T_REMOVE_Q)) return;

            const linkId = btn.dataset.linkId;
            if(!linkId) return;

            const li = btn.closest('.sw-item');
            const ul = li?.closest('.psw-list');

            try{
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

                const raw = await res.text(); let data={}; try{ data = JSON.parse(raw); }catch{}
                if(!res.ok || !data.ok){
                    alert((data && data.message) || T_FAILED_REMOVE);
                    return;
                }

                // remove from UI
                li?.remove();

                if (ul && !ul.querySelector('.sw-item')) {
                    const placeholder = document.createElement('li');
                    placeholder.className = 'muted psv-note';
                    placeholder.textContent = T_NONE_YET;
                    ul.appendChild(placeholder);

                    const card = ul.closest('.gp-card');
                    const hdrBtn = card?.querySelector('.psv-connect-btn');
                    if (hdrBtn) hdrBtn.textContent = T_ASSIGN;
                }
            }catch{
                alert(T_FAILED_REMOVE);
            }
        });

        // Close modal buttons (delegated)
        document.addEventListener('click', e => {
            const btn = e.target.closest('[data-close-modal]');
            if (!btn) return;
            const id = btn.getAttribute('data-close-modal');
            const modal = document.getElementById(id);
            if (modal) modal.style.display = 'none';
        });
    })();
</script>
