<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\ResultSetInterface|\App\Model\Entity\Activity[] $activities
 * @var \App\Model\Entity\Participant|null $participant
 * @var \Cake\Collection\CollectionInterface $goalOptions
 * @var \Cake\Collection\CollectionInterface|null $participantOptions
 * @var string|null $from
 * @var string|null $to
 * @var int|string|null $goalId
 */

$this->assign('title', __('Activities'));

$identity = $this->request->getAttribute('identity');
$authz    = $this->request->getAttribute('authorization');

// Inline, helper-free permission check (kept in case you re-enable actions later)
$can = function (string $ability, $resource) use ($authz, $identity): bool {
    if (!$authz || !$identity || !is_object($resource)) {
        return false;
    }
    return (bool)$authz->can($identity, $ability, $resource);
};

$role            = strtolower((string)($identity?->get('role') ?? ''));
$isParticipant   = $role === 'participant';
$isSupportWorker = $role === 'supportworker';
$isAdmin         = $role === 'admin';
?>

<section class="rf-shell container act-shell">
    <header class="rf-header act-head">
        <h1 class="rf-title"><?= __('Activities') ?></h1>

        <div class="act-actions">
            <?php if ($isAdmin || $isSupportWorker): ?>
                <?= $this->Html->link(__('New Activity'), ['action' => 'add'], ['class' => 'btn rf-btn primary']) ?>
            <?php endif; ?>
        </div>
    </header>

    <!-- Filters -->
    <div class="rf-card act-filters">
        <?= $this->Form->create(null, ['type' => 'get', 'id' => 'filters', 'class' => 'rf-form']) ?>

        <div class="rf-row rf-gap">
            <?php if (!$isParticipant && !empty($participantOptions)): ?>
                <div class="rf-col rf-col-4">
                    <label class="rf-label" for="participant_id"><?= __('Participant') ?></label>
                    <div class="rf-select-wrapper">
                        <select id="participant_id" name="participant_id" class="rf-input">
                            <?php
                            $currentPid = (int)($this->request->getQuery('participant_id') ?? ($participant->id ?? 0));
                            ?>
                            <option value="" <?= $currentPid === 0 ? 'selected' : '' ?>>
                                <?= __('All participants') ?>
                            </option>
                            <?php foreach ($participantOptions as $p):
                                $pid  = (int)$p->id;
                                $name = trim(($p->first_name ?? '').' '.($p->last_name ?? ''));
                                $sel  = $pid === $currentPid ? 'selected' : '';
                                ?>
                                <option value="<?= $pid ?>" <?= $sel ?>>
                                    <?= h($name ?: ('#'.$pid)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                    </div>
                </div>
            <?php endif; ?>

            <div class="rf-col rf-col-4 rf-col-6-md">
                <label class="rf-label" for="from"><?= __('From') ?></label>
                <input id="from" type="datetime-local" name="from"
                       value="<?= h($from ?? '') ?>"
                       class="rf-input"
                       min="1000-01-01T00:00"
                       max="9999-12-31T23:59">
            </div>

            <div class="rf-col rf-col-4 rf-col-6-md">
                <label class="rf-label" for="to"><?= __('To') ?></label>
                <input id="to" type="datetime-local" name="to"
                       value="<?= h($to ?? '') ?>"
                       class="rf-input"
                       min="1000-01-01T00:00"
                       max="9999-12-31T23:59">
            </div>

            <div class="rf-col rf-col-6 rf-col-4-md">
                <label class="rf-label" for="goal_id"><?= __('Goal') ?></label>
                <div class="rf-select-wrapper">
                    <select id="goal_id" name="goal_id" class="rf-input">
                        <option value=""><?= __('All goals') ?></option>
                        <?php foreach ($goalOptions ?? [] as $g): ?>
                            <option
                                value="<?= (int)$g->id ?>"
                                data-pid="<?= (int)($g->participant_id ?? 0) ?>"
                                <?= ((string)$goalId === (string)$g->id) ? 'selected' : '' ?>>
                                <?= h($g->title) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <img src="<?= $this->Url->image('chev-down.png') ?>" alt="" class="rf-select-icon" />
                </div>
            </div>

            <div class="rf-col rf-col-6 rf-col-4-md act-filter-cta">
                <label class="rf-label" style="visibility:hidden">.</label>
                <div style="display:flex; gap:8px;">
                    <button class="btn rf-btn primary" type="submit"><?= __('Apply') ?></button>
                    <?= $this->Html->link(
                        __('Clear'),
                        ['action' => 'index'],
                        ['class' => 'btn rf-btn']
                    ) ?>
                </div>
            </div>
        </div>
        <?= $this->Form->end() ?>
    </div>

    <!-- Enforce 4-digit year on filter inputs + link Participant/Goal selects -->
    <script>
        (function(){
            function enforceFourDigitYear(input){
                const v = input.value || "";
                const m = v.match(/^(-?\d+)(.*)$/);
                if (m) {
                    let y = m[1];
                    if (y.length > 4) {
                        input.value = y.slice(0,4) + (m[2] || "");
                    }
                }
                const year = (input.value || "").slice(0,4);
                const yNum = parseInt(year, 10);
                if (input.value && (!/^\d{4}/.test(input.value) || isNaN(yNum) || yNum < 1000 || yNum > 9999)) {
                    input.setCustomValidity('<?= __('Year must be exactly 4 digits (1000–9999).') ?>');
                } else {
                    input.setCustomValidity('');
                }
            }
            ['from','to'].forEach(id=>{
                const el = document.getElementById(id);
                if (!el) return;
                el.addEventListener('input', () => enforceFourDigitYear(el));
                el.addEventListener('blur',  () => enforceFourDigitYear(el));
                enforceFourDigitYear(el);
            });

            // ----- Link participant <-> goal filters -----
            const pSel = document.getElementById('participant_id'); // may not exist for participants
            const gSel = document.getElementById('goal_id');

            if (gSel) {
                // Snapshot all goal options once
                const allGoalOpts = Array.from(gSel.options).map(o => ({
                    value: o.value,
                    text:  o.textContent,
                    pid:   o.getAttribute('data-pid') || '',
                }));

                function rebuildGoals(pid){
                    const prev = gSel.value;
                    const match = (opt) => opt.value === '' || pid === '' || String(opt.pid) === String(pid);

                    // Determine if previously selected goal still valid under new pid
                    const prevStillValid = allGoalOpts.some(o => o.value === prev && match(o));

                    // Build new list (always keep "All goals")
                    const newOpts = [];
                    const placeholder = allGoalOpts.find(o => o.value === '');
                    if (placeholder) newOpts.push(placeholder);
                    allGoalOpts.forEach(o => {
                        if (o.value === '') return;
                        if (match(o)) newOpts.push(o);
                    });

                    // Rebuild <select>
                    gSel.innerHTML = '';
                    newOpts.forEach(o => {
                        const opt = document.createElement('option');
                        opt.value = o.value;
                        opt.textContent = o.text;
                        if (o.pid) opt.setAttribute('data-pid', o.pid);
                        gSel.appendChild(opt);
                    });

                    // Restore selection if valid, else clear to placeholder
                    gSel.value = prevStillValid ? prev : '';
                }

                function onParticipantChange(){
                    const pid = pSel ? (pSel.value || '') : '';
                    rebuildGoals(pid);
                }

                function onGoalChange(){
                    const sel = gSel.options[gSel.selectedIndex];
                    if (!sel) return;
                    const pid = sel.getAttribute('data-pid') || '';
                    // If participant select exists and a concrete goal is chosen, sync the participant
                    if (pSel && pid) {
                        pSel.value = pid;
                        rebuildGoals(pid);
                    }
                }

                // Init: filter goals based on current participant (or show all if none)
                onParticipantChange();

                pSel && pSel.addEventListener('change', onParticipantChange);
                gSel.addEventListener('change', onGoalChange);
            }
        })();
    </script>

    <!-- CARD VIEW (only Title, Description, Date, Participant) -->
    <div id="activity-list" class="act-cards">
        <?php if (empty($activities) || $activities->count() === 0): ?>
            <div class="card empty"><?= __('No recent activities found.') ?></div>
        <?php else: ?>
            <?php foreach ($activities as $a): ?>
                <?php
                // Title
                $title = trim((string)($a->title ?? ''));
                if ($title === '') {
                    $title = $a->milestone->title
                        ?? $a->goal->title
                        ?? __('Activity #{0}', $a->id);
                }

                // Date
                $when = $a->activity_date instanceof \Cake\I18n\FrozenTime
                    ? $a->activity_date->i18nFormat('d MMM y, h:mm a')
                    : (string)$a->activity_date;

                // Participant name
                $pName = '';
                if ($a->hasValue('participant') && $a->participant) {
                    $pName = trim(($a->participant->first_name ?? '') . ' ' . ($a->participant->last_name ?? ''));
                    if ($pName === '') $pName = '#' . (int)$a->participant->id;
                }
                ?>
                <article
                    class="card act-card"
                    data-id="<?= (int)$a->id ?>"
                    data-at="<?= h(($a->activity_date instanceof \Cake\I18n\FrozenTime)
                        ? $a->activity_date->i18nFormat("yyyy-MM-dd'T'HH:mm:ss")
                        : (string)$a->activity_date) ?>"
                    data-href="<?= $this->Url->build(['action' => 'view', $a->id]) ?>"
                    tabindex="0"
                    role="link"
                    aria-label="<?= h(sprintf(__('Open activity: %s'), $title)) ?>"
                >


                <div class="act-card__top">
                        <h3 class="act-card__title"><?= h($title) ?></h3>
                    </div>

                    <div class="act-card__meta muted">
                        <?= h($when) ?>
                        <?php if ($pName !== ''): ?> • <?= __('Participant: {0}', h($pName)) ?><?php endif; ?>
                    </div>

                    <?php if (!empty($a->description)): ?>
                        <p class="act-card__desc"><?= nl2br(h($a->description)) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        (() => {
            const listEl = document.getElementById('activity-list');
            function latestISO(){
                const first = listEl?.querySelector('article');
                return first ? first.dataset.at : '';
            }
            function paramsWithAfter(){
                const form = document.getElementById('filters');
                const p = new URLSearchParams(new FormData(form));
                const after = latestISO();
                if(after) p.set('after', after);
                return p.toString();
            }
            async function poll(){
                try{
                    const url = '<?= $this->Url->build(['controller'=>'Activities','action'=>'feed','_ext'=>'json']) ?>?' + paramsWithAfter();
                    const res = await fetch(url, {headers:{'Accept':'application/json'}});
                    if(!res.ok) return;
                    const data = await res.json();
                    if(!data.items || !data.items.length) return;

                    for(const item of data.items){
                        const card = document.createElement('article');
                        card.className = 'card act-card';
                        card.dataset.id = item.id;
                        card.dataset.at = item.occurred_at ?? '';

                        const title = (item.title && item.title.trim())
                            ? item.title
                            : (item.milestone?.title || item.goal?.title || `Activity #${item.id}`);

                        const when = item.occurred_at
                            ? new Date(item.occurred_at).toLocaleString()
                            : '';

                        const pName = item.participant?.name
                            || [item.participant?.first_name, item.participant?.last_name].filter(Boolean).join(' ')
                            || (item.participant?.id ? `#${item.participant.id}` : '');

                        card.innerHTML = `
                            <div class="act-card__top">
                                <h3 class="act-card__title"></h3>
                            </div>
                            <div class="act-card__meta muted"></div>
                            ${item.description ? `<p class="act-card__desc"></p>` : ``}
                        `;
                        card.querySelector('.act-card__title').textContent = title;

                        const meta = [];
                        if (when) meta.push(when);
                        if (pName) meta.push('<?= __('Participant') ?>: ' + pName);
                        card.querySelector('.act-card__meta').textContent = meta.join(' • ');

                        if(item.description){
                            card.querySelector('.act-card__desc').textContent = item.description;
                        }

                        listEl.prepend(card);
                    }
                }catch(e){ /* silent */ }
            }
            setInterval(poll, 30000);
        })();
        document.addEventListener('click', function (e) {
            const card = e.target.closest('.act-card[data-href]');
            if (!card) return;

            // Don't hijack clicks on real controls inside the card
            if (e.target.closest('a, button, input, textarea, select, [role="button"]')) return;

            const href = card.getAttribute('data-href');
            if (!href) return;

            if (e.metaKey || e.ctrlKey) {
                window.open(href, '_blank');
            } else {
                window.location.assign(href);
            }
        });

        // Middle-click support
        document.addEventListener('auxclick', function (e) {
            if (e.button !== 1) return; // middle mouse only
            const card = e.target.closest('.act-card[data-href]');
            if (!card) return;
            if (e.target.closest('a, button, input, textarea, select, [role="button"]')) return;
            const href = card.getAttribute('data-href');
            if (href) window.open(href, '_blank');
        });

        // Keyboard accessibility (Enter/Space)
        document.addEventListener('keydown', function (e) {
            if (!(e.key === 'Enter' || e.key === ' ')) return;
            const card = e.target.closest('.act-card[tabindex]');
            if (!card) return;
            const href = card.getAttribute('data-href');
            if (!href) return;
            e.preventDefault();
            window.location.assign(href);
        });
    </script>

    <?= $this->element('pagination') ?>
</section>
