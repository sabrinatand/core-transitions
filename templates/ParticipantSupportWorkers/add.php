<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ParticipantSupportWorker $participantSupportWorker
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \Cake\Collection\CollectionInterface|string[] $supportWorkers
 * @var int|null $participantId
 * @var string $redirectUrl
 */
?>
<div class="row">
    <div class="column column-80">
        <div class="participantSupportWorkers form content">
            <?= $this->Form->create($participantSupportWorker) ?>
            <?= $this->Form->hidden('redirect', ['value' => $redirectUrl]) ?>

            <fieldset>
                <legend><?= __('Add Participant Support Worker') ?></legend>
                <?php
                if (!empty($participantId) && isset($participants[$participantId])) {
                    echo $this->Form->control('participant_display', [
                        'label'    => __('Participant'),
                        'value'    => $participants[$participantId],
                        'disabled' => true,
                        'class'    => 'form-control',
                    ]);
                    echo $this->Form->hidden('participant_id', [
                        'value' => $participantId,
                        'id'    => 'participant-id'
                    ]);
                } else {
                    echo $this->Form->control('participant_id', [
                        'options' => $participants,
                        'id'      => 'participant-id',
                        'empty'   => 'Select participant…',
                        'label'   => 'Participant',
                    ]);
                }

                echo $this->Form->control('account_id', [
                    'options' => $supportWorkers,
                    'id'      => 'support-worker-id',
                    'empty'   => 'Select support worker…',
                    'label'   => 'Support Worker',
                ]);
                echo $this->Form->control('start_date');
                echo $this->Form->control('end_date', ['empty' => true]);
                ?>
            </fieldset>

            <div class="form-buttons" style="margin-top:1rem; display:flex; gap:.5rem;">
                <?= $this->Form->button(__('Submit'), ['class' => 'button']) ?>
                <?= $this->Html->link(__('Back'), $redirectUrl, ['class' => 'button button-outline']) ?>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<?php
$swUrl = $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'supportWorkerOptions'], ['fullBase' => true]);
$ptUrl = $this->Url->build(['controller' => 'ParticipantSupportWorkers', 'action' => 'participantOptions'], ['fullBase' => true]);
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
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return {};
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
            if (!pidSel || pidSel.tagName === 'INPUT') return;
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

        swSel.addEventListener('change', () => {
            const sw = Number(swSel.value || 0);
            const keepPID = Number(pidSel?.value || 0);
            if (sw) loadParticipantsForSW(sw, keepPID);
        });
    });
</script>
