<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantSupportWorker $participantSupportWorker
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 * @var string[]|\Cake\Collection\CollectionInterface $supportWorkers
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Form->postLink(
                __('Delete'),
                ['action' => 'delete', $participantSupportWorker->id],
                ['confirm' => __('Are you sure you want to delete # {0}?', $participantSupportWorker->id), 'class' => 'side-nav-item']
            ) ?>
            <?= $this->Html->link(__('List Participant Support Workers'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="participantSupportWorkers form content">
            <?= $this->Form->create($participantSupportWorker) ?>
            <fieldset>
                <legend><?= __('Edit Participant Support Worker') ?></legend>
                <?php
                echo $this->Form->control('participant_id', [
                    'options' => $participants,
                    'id' => 'participant-id',
                    'empty' => 'Select participant…',
                ]);
                echo $this->Form->control('support_worker_id', [
                    'options' => $supportWorkers,
                    'id' => 'support-worker-id',
                    'empty' => 'Select support worker…',
                ]);
                echo $this->Form->control('start_date');
                echo $this->Form->control('end_date', ['empty' => true]);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<?php
$curSW  = (int)($participantSupportWorker->support_worker_id ?? 0);
$curPID = (int)($participantSupportWorker->participant_id ?? 0);
$swUrl  = $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'supportWorkerOptions']);
$ptUrl  = $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'participantOptions']);
?>
<?php
$curSW  = (int)($participantSupportWorker->support_worker_id ?? 0);
$curPID = (int)($participantSupportWorker->participant_id ?? 0);
$swUrl  = $this->Url->build(
    ['controller' => 'ParticipantSupportWorkers', 'action' => 'supportWorkerOptions'],
    ['fullBase' => true]
);
$ptUrl  = $this->Url->build(
    ['controller' => 'ParticipantSupportWorkers', 'action' => 'participantOptions'],
    ['fullBase' => true]
);
?>
<?php
$curSW  = (int)($participantSupportWorker->support_worker_id ?? 0);
$curPID = (int)($participantSupportWorker->participant_id ?? 0);
$swUrl  = $this->Url->build(
    ['controller' => 'ParticipantSupportWorkers', 'action' => 'supportWorkerOptions'],
    ['fullBase' => true]
);
$ptUrl  = $this->Url->build(
    ['controller' => 'ParticipantSupportWorkers', 'action' => 'participantOptions'],
    ['fullBase' => true]
);
?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const pidSel = document.getElementById('participant-id');
        const swSel  = document.getElementById('support-worker-id');

        function disableWhileLoading(select) {
            select.disabled = true;
            select.innerHTML = '<option value="">Loading…</option>';
        }
        function enable(select) { select.disabled = false; }

        function rebuild(select, data, placeholder) {
            const keys = Object.keys(data || {});
            select.innerHTML = '';
            const opt0 = document.createElement('option');
            opt0.value = '';
            opt0.textContent = keys.length ? placeholder : '(none available)';
            opt0.disabled = !keys.length;
            // don't mark selected here
            select.appendChild(opt0);

            for (const k of keys) {
                const o = document.createElement('option');
                o.value = k; o.textContent = data[k];
                select.appendChild(o);
            }
        }

        function selectBest(select, data, preferredId, previousValue) {
            const hasPreferred = preferredId && Object.prototype.hasOwnProperty.call(data, String(preferredId));
            const hasPrev = previousValue && Object.prototype.hasOwnProperty.call(data, String(previousValue));
            if (hasPreferred) { select.value = String(preferredId); return; }
            if (hasPrev)      { select.value = String(previousValue); return; }
        }

        async function fetchJSON(url) {
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }});
                const ct = res.headers.get('content-type') || '';
                if (!res.ok || !ct.includes('application/json')) return {};
                return await res.json();
            } catch { return {}; }
        }

        async function loadSWForParticipant(pid, includeId=0) {
            const prev = swSel.value;
            disableWhileLoading(swSel);
            const url = `${'<?= h($swUrl) ?>'}/${encodeURIComponent(pid)}${includeId>0?`?include_id=${includeId}`:''}`;
            const data = await fetchJSON(url);
            rebuild(swSel, data, 'Select support worker…');
            selectBest(swSel, data, includeId, prev);
            enable(swSel);
        }

        async function loadParticipantsForSW(swid, includeId=0) {
            const prev = pidSel.value;
            disableWhileLoading(pidSel);
            const url = `${'<?= h($ptUrl) ?>'}/${encodeURIComponent(swid)}${includeId>0?`?include_id=${includeId}`:''}`;
            const data = await fetchJSON(url);
            rebuild(pidSel, data, 'Select participant…');
            selectBest(pidSel, data, includeId, prev);
            enable(pidSel);
        }

        // On change, preserve the *currently chosen* opposite value
        pidSel.addEventListener('change', () => {
            const pid = Number(pidSel.value || 0);
            const keepSW = Number(swSel.value || 0);             // if user already changed SW, keep that
            if (pid) loadSWForParticipant(pid, keepSW);
        });

        swSel.addEventListener('change', () => {
            const sw = Number(swSel.value || 0);
            const keepPID = Number(pidSel.value || 0);           // if user already changed PID, keep that
            if (sw) loadParticipantsForSW(sw, keepPID);
        });

        // Initial pre-filter using the record's current values (so both stay selected on load)
        if (pidSel.value) loadSWForParticipant(Number(pidSel.value), <?= $curSW ?>);
        if (swSel.value)  loadParticipantsForSW(Number(swSel.value), <?= $curPID ?>);
    });
</script>




