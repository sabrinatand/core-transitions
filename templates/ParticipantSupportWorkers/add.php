<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantSupportWorker $participantSupportWorker
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \Cake\Collection\CollectionInterface|string[] $supportWorkers
 */
?>
<div class="row">
    <aside class="column">
        <div class="side-nav">
            <h4 class="heading"><?= __('Actions') ?></h4>
            <?= $this->Html->link(__('List Participant Support Workers'), ['action' => 'index'], ['class' => 'side-nav-item']) ?>
        </div>
    </aside>
    <div class="column column-80">
        <div class="participantSupportWorkers form content">
            <?= $this->Form->create($participantSupportWorker) ?>
            <fieldset>
                <legend><?= __('Add Participant Support Worker') ?></legend>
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
$swUrl = $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'supportWorkerOptions']);
$ptUrl = $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'participantOptions']);
?>
<?php
$swUrl = $this->Url->build(
    ['controller' => 'ParticipantSupportWorkers', 'action' => 'supportWorkerOptions'],
    ['fullBase' => true]
);
$ptUrl = $this->Url->build(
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
            // don't mark selected here; we'll choose explicitly
            select.appendChild(opt0);

            for (const k of keys) {
                const o = document.createElement('option');
                o.value = k;
                o.textContent = data[k];
                select.appendChild(o);
            }
        }

        function selectBest(select, data, preferredId, previousValue) {
            const hasPreferred = preferredId && Object.prototype.hasOwnProperty.call(data, String(preferredId));
            const hasPrev = previousValue && Object.prototype.hasOwnProperty.call(data, String(previousValue));
            if (hasPreferred) { select.value = String(preferredId); return; }
            if (hasPrev)      { select.value = String(previousValue); return; }
            // else leave placeholder
        }

        async function fetchJSON(url) {
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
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

        // When participant changes, filter SWs but keep currently chosen SW (if any)
        pidSel.addEventListener('change', () => {
            const pid = Number(pidSel.value || 0);
            const keepSW = Number(swSel.value || 0);              // <-- preserve current SW
            if (pid) loadSWForParticipant(pid, keepSW);
        });

        // When SW changes, filter participants but keep currently chosen participant (if any)
        swSel.addEventListener('change', () => {
            const sw = Number(swSel.value || 0);
            const keepPID = Number(pidSel.value || 0);            // <-- preserve current PID
            if (sw) loadParticipantsForSW(sw, keepPID);
        });
    });
</script>



