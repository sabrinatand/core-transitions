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
            const current = select.value;
            const keys = Object.keys(data || {});
            select.innerHTML = '';
            const opt0 = document.createElement('option');
            opt0.value = '';
            opt0.textContent = keys.length ? placeholder : '(none available)';
            opt0.disabled = !keys.length;
            opt0.selected = true;
            select.appendChild(opt0);

            for (const k of keys) {
                const o = document.createElement('option');
                o.value = k;
                o.textContent = data[k];
                select.appendChild(o);
            }
            if (current && data[current]) select.value = current;
        }

        async function fetchJSON(url) {
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }});
            if (!res.ok) { console.error('Fetch failed', url, res.status, await res.text()); return {}; }
            return res.json();
        }

        async function loadSWForParticipant(pid) {
            disableWhileLoading(swSel);
            const url = `${'<?= h($swUrl) ?>'}/${encodeURIComponent(pid)}`;
            const data = await fetchJSON(url);
            rebuild(swSel, data, 'Select support worker…');
            enable(swSel);
        }

        async function loadParticipantsForSW(swid) {
            disableWhileLoading(pidSel);
            const url = `${'<?= h($ptUrl) ?>'}/${encodeURIComponent(swid)}`;
            const data = await fetchJSON(url);
            rebuild(pidSel, data, 'Select participant…');
            enable(pidSel);
        }

        pidSel.addEventListener('change', () => {
            const pid = pidSel.value || 0;
            if (pid) loadSWForParticipant(pid);
        });

        swSel.addEventListener('change', () => {
            const sw = swSel.value || 0;
            if (sw) loadParticipantsForSW(sw);
        });
    });
</script>


