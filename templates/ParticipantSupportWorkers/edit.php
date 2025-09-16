<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantSupportWorker $participantSupportWorker
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 * @var string[]|\Cake\Collection\CollectionInterface $supportWorkers
 */
?>
<div class="row">
    <div class="column column-80">
        <div class="participantSupportWorkers form content">
            <?= $this->Form->create($participantSupportWorker) ?>
            <fieldset>
                <legend><?= __('Edit Participant Support Worker') ?></legend>
                <?php
                if (!empty($participantSupportWorker->participant_id) && isset($participants[$participantSupportWorker->participant_id])) {
                    echo $this->Form->hidden('participant_id', [
                        'value' => $participantSupportWorker->participant_id,
                        'id'    => 'participant-id'
                    ]);
                    echo '<div class="form-group">';
                    echo '<label>' . __('Participant') . '</label>';
                    echo '<input type="text" value="' . h($participants[$participantSupportWorker->participant_id]) . '" disabled class="form-control">';
                    echo '</div>';
                } else {
                    echo $this->Form->control('participant_id', [
                        'options' => $participants,
                        'id' => 'participant-id',
                        'empty' => 'Select participant…',
                    ]);
                }

                echo $this->Form->control('account_id', [
                    'options' => $supportWorkers,
                    'id' => 'support-worker-id',
                    'empty' => 'Select support worker…',
                    'label' => 'Support Worker',
                ]);
                echo $this->Form->control('start_date');
                echo $this->Form->control('end_date', ['empty' => true]);
                ?>
            </fieldset>
            <?= $this->Form->button(__('Submit')) ?>
            <?= $this->Html->link(__('Back'), ['action' => 'index'], ['class' => 'button']) ?>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<?php
$curSW  = (int)($participantSupportWorker->account_id ?? 0);
$curPID = (int)($participantSupportWorker->participant_id ?? 0);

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
            if (!swSel) return;
            const prev = swSel.value;
            disableWhileLoading(swSel);
            const url = `${'<?= h($swUrl) ?>'}/${encodeURIComponent(pid)}${includeId>0?`?include_id=${includeId}`:''}`;
            const data = await fetchJSON(url);
            rebuild(swSel, data, 'Select support worker…');
            selectBest(swSel, data, includeId, prev);
            enable(swSel);
        }

        async function loadParticipantsForSW(swid, includeId=0) {
            if (!pidSel || pidSel.tagName === 'INPUT') return; // 如果 participant 被锁定，就跳过
            const prev = pidSel.value;
            disableWhileLoading(pidSel);
            const url = `${'<?= h($ptUrl) ?>'}/${encodeURIComponent(swid)}${includeId>0?`?include_id=${includeId}`:''}`;
            const data = await fetchJSON(url);
            rebuild(pidSel, data, 'Select participant…');
            selectBest(pidSel, data, includeId, prev);
            enable(pidSel);
        }

        if (pidSel && pidSel.tagName !== 'INPUT') {
            pidSel.addEventListener('change', () => {
                const pid = Number(pidSel.value || 0);
                const keepSW = Number(swSel.value || 0);
                if (pid) loadSWForParticipant(pid, keepSW);
            });
        }

        if (swSel) {
            swSel.addEventListener('change', () => {
                const sw = Number(swSel.value || 0);
                const keepPID = Number(pidSel?.value || 0);
                if (sw) loadParticipantsForSW(sw, keepPID);
            });
        }

        if (pidSel && pidSel.tagName !== 'INPUT' && pidSel.value) {
            loadSWForParticipant(Number(pidSel.value), <?= $curSW ?>);
        }
        if (swSel && swSel.value) {
            loadParticipantsForSW(Number(swSel.value), <?= $curPID ?>);
        }
    });
</script>
