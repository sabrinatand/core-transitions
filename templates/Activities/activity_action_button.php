<?php
/**
 * Element: activity_action_button (hardened)
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Activity $activity
 */

use Cake\ORM\TableRegistry;

if (empty($activity) || empty($activity->id)) return;

$activityId = (int)$activity->id;

// Endpoints
$chkUrl    = $this->Url->build(['controller' => 'Activities', 'action' => 'completeCheck', $activityId]);
$doneUrl   = $this->Url->build(['controller' => 'Activities', 'action' => 'complete',      $activityId]);
$updateUrl = $this->Url->build(['controller' => 'Activities', 'action' => 'updateStatus',  $activityId]);

$hasShiftNote = false;
if (!empty($activity->progress_updates)) {
    $list = is_array($activity->progress_updates) ? $activity->progress_updates : iterator_to_array($activity->progress_updates);
    $hasShiftNote = !empty($list);
}
if (!$hasShiftNote) {
    $ProgressUpdates = TableRegistry::getTableLocator()->get('ProgressUpdates');
    $hasShiftNote = $ProgressUpdates->exists(['activity_id' => $activityId]);
}

$status   = strtolower((string)($activity->status ?? ''));
$doneLike = ($status === 'done' || $status === 'completed');

$backNow = $this->request->getRequestTarget();

$viewUrl = $this->Url->build([
    'controller' => 'Activities',
    'action'     => 'viewShiftNote',
    $activityId,
    '?'          => ['modal' => 1, 'back' => $backNow]
]);

$addUrl = $this->Url->build([
    'controller' => 'Activities',
    'action'     => 'addShiftNote',
    $activityId,
    '?'          => ['modal' => 1, 'back' => $backNow]
]);
?>
<div class="activity-action js-shiftnote-slot" data-activity-id="<?= $activityId ?>">
    <?php if (!$doneLike): ?>
        <a href="#"
           class="btn rf-btn primary js-complete-activity"
           data-id="<?= $activityId ?>"
           data-chk="<?= h($chkUrl) ?>"
           data-done="<?= h($doneUrl) ?>"
           data-url="<?= h($updateUrl) ?>">
            Complete Activity
        </a>

    <?php elseif ($doneLike && !$hasShiftNote): ?>
        <a class="btn rf-btn primary js-open-shift-add"
           data-activity-id="<?= $activityId ?>"
           data-add-endpoint="<?= h($addUrl) ?>"
           href="<?= h($addUrl) ?>">
            Add Shift Note
        </a>

    <?php else: ?>
        <a class="btn rf-btn js-open-shift-view"
           href="<?= h($viewUrl) ?>"
           aria-haspopup="dialog">
            View Shift Note
        </a>
    <?php endif; ?>
</div>

<?php $this->start('script'); ?>
<script>
    (function(){
        function csrf(){
            const m = document.querySelector('meta[name="csrfToken"]');
            return m ? m.content : '';
        }

        async function postJSON(url, data){
            const r = await fetch(url, {
                method:'POST',
                headers:{
                    'Content-Type':'application/json',
                    'X-Requested-With':'XMLHttpRequest',
                    'Accept':'application/json',
                    'X-CSRF-Token': csrf()
                },
                credentials:'same-origin',
                body: data ? JSON.stringify(data) : '{}'
            });
            const ct = (r.headers.get('content-type')||'').toLowerCase();
            let body = null;
            try {
                body = ct.includes('application/json') ? await r.json() : await r.text();
            } catch(_){}
            return { ok:r.ok, status:r.status, body };
        }

        function ensureConfirmModal() {
            if (document.getElementById('confirmModal')) return;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = '' +
                '<div id="confirmModal" class="rf-dialog-overlay" style="display:none;">' +
                '  <div class="rf-dialog">' +
                '    <div class="rf-dialog-header"><h3 id="confirmTitle">Confirm</h3></div>' +
                '    <div class="rf-dialog-body"><p id="confirmMessage">Are you sure?</p></div>' +
                '    <div class="rf-dialog-footer">' +
                '      <button class="btn rf-btn" id="confirmCancel">Cancel</button>' +
                '      <button class="btn rf-btn primary" id="confirmOk">Yes, Complete</button>' +
                '    </div>' +
                '  </div>' +
                '</div>';
            document.body.appendChild(wrapper.firstElementChild);
        }

        function ensureAlertModal() {
            if (document.getElementById('alertModal')) return;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = '' +
                '<div id="alertModal" class="rf-dialog-overlay" style="display:none;">' +
                '  <div class="rf-dialog">' +
                '    <div class="rf-dialog-header"><h3 id="alertTitle">Notice</h3></div>' +
                '    <div class="rf-dialog-body"><p id="alertMessage"></p></div>' +
                '    <div class="rf-dialog-footer">' +
                '      <button class="btn rf-btn primary" id="alertOk">OK</button>' +
                '    </div>' +
                '  </div>' +
                '</div>';
            document.body.appendChild(wrapper.firstElementChild);
        }

        function showConfirm(message) {
            ensureConfirmModal();
            return new Promise(resolve => {
                const modal = document.getElementById('confirmModal');
                const msg   = document.getElementById('confirmMessage');
                const okBtn = document.getElementById('confirmOk');
                const cancelBtn = document.getElementById('confirmCancel');

                msg.textContent = message;
                modal.style.display = 'block';

                function cleanup(result){
                    modal.style.display = 'none';
                    okBtn.removeEventListener('click', okHandler);
                    cancelBtn.removeEventListener('click', cancelHandler);
                    resolve(result);
                }
                function okHandler(){ cleanup(true); }
                function cancelHandler(){ cleanup(false); }

                okBtn.addEventListener('click', okHandler);
                cancelBtn.addEventListener('click', cancelHandler);
            });
        }

        function showAlert(message, title) {
            ensureAlertModal();
            return new Promise(resolve => {
                const modal = document.getElementById('alertModal');
                const msg   = document.getElementById('alertMessage');
                const h3    = document.getElementById('alertTitle');
                const okBtn = document.getElementById('alertOk');

                msg.textContent = message || '';
                if (title) h3.textContent = title;
                modal.style.display = 'block';

                function cleanup() {
                    modal.style.display = 'none';
                    okBtn.removeEventListener('click', okHandler);
                    resolve();
                }
                function okHandler(){ cleanup(); }

                okBtn.addEventListener('click', okHandler);
            });
        }

        if (!window.__SHIFTNOTE_LOCAL_SWAP_BOUND__) {
            window.__SHIFTNOTE_LOCAL_SWAP_BOUND__ = true;
            document.addEventListener('shift-note:created', function(e){
                const d = e.detail || {};
                const activityId = String(d.activityId || d.activity_id || '');
                if (!activityId) return;

                const slot = document.querySelector('.js-shiftnote-slot[data-activity-id="'+activityId+'"]');
                if (!slot) return;

                let viewUrl = d.viewUrl || d.view_url;
                if (!viewUrl) {
                    viewUrl = <?= json_encode($this->Url->build(['controller'=>'Activities','action'=>'viewShiftNote','__ACTID__'], false)) ?>
                            .replace('__ACTID__', activityId)
                        + '?modal=1&back=' + encodeURIComponent('<?= addslashes($backNow) ?>');
                }
                slot.innerHTML = '';
                const a = document.createElement('a');
                a.className = 'btn rf-btn js-open-shift-view';
                a.href = viewUrl;
                a.setAttribute('aria-haspopup','dialog');
                a.textContent = 'View Shift Note';
                slot.appendChild(a);
            });
        }

        if (!window.__SHIFTNOTE_FALLBACK_ADD_BOUND__) {
            window.__SHIFTNOTE_FALLBACK_ADD_BOUND__ = true;
            document.addEventListener('click', async function(e){
                const addBtn = e.target.closest('.js-open-shift-add');
                if (!addBtn) return;

                const href = addBtn.getAttribute('href') || addBtn.getAttribute('data-add-endpoint');
                if (!href) return;

                if (addBtn.hasAttribute('data-inline-post')) {
                    e.preventDefault();
                    const res = await postJSON(href, {});
                    if (!res.ok || !res.body || !res.body.success) {
                        await showAlert((res.body && (res.body.message||res.body.error)) || 'Save failed.', 'Error');
                        return;
                    }
                    const actId = addBtn.getAttribute('data-activity-id') || '';
                    const evt = new CustomEvent('shift-note:created', { detail: {
                            activityId: actId,
                            shift_note_id: res.body.id || 0
                        }});
                    document.dispatchEvent(evt);
                }
            });
        }

        if (!window.__ACT_ACTIONS_BOUND__) {
            window.__ACT_ACTIONS_BOUND__ = true;

            document.addEventListener('click', async function(e){
                const btn = e.target.closest('.js-complete-activity');
                if (!btn) return;
                e.preventDefault();

                const chk = btn.getAttribute('data-chk');
                const done= btn.getAttribute('data-done');
                const upd = btn.getAttribute('data-url');

                if (chk && done) {
                    let r = await postJSON(chk, {});
                    if (!r.ok) {
                        await showAlert((r.body && (r.body.message || r.body.error)) || 'Server error.', 'Error');
                        return;
                    }
                    if (r.body && r.body.ok === false) {
                        await showAlert(r.body.message || 'Please complete the previous activity first.', 'Notice');
                        return;
                    }

                    const ok = await showConfirm('Mark this activity as Completed?');
                    if (!ok) return;

                    r = await postJSON(done, {});
                    if (!r.ok || (r.body && r.body.success === false)) {
                        await showAlert((r.body && (r.body.message || r.body.error)) || 'Update failed.', 'Error');
                        return;
                    }

                } else if (upd) {
                    const ok = await showConfirm('Mark this activity as Completed?');
                    if (!ok) return;

                    const r = await postJSON(upd, { status: 'done' });
                    if (!r.ok || (r.body && r.body.success === false)) {
                        await showAlert((r.body && (r.body.message || r.body.error)) || 'Update failed.', 'Error');
                        return;
                    }
                } else {
                    return;
                }

                const actId = String(btn.getAttribute('data-id') || '');
                const slot = btn.closest('.js-shiftnote-slot');
                if (slot) {
                    const addHref = <?= json_encode($this->Url->build(['controller'=>'Activities','action'=>'addShiftNote','__ACTID__'], false)) ?>
                            .replace('__ACTID__', actId || slot.getAttribute('data-activity-id') || '')
                        + '?modal=1&back=' + encodeURIComponent('<?= addslashes($backNow) ?>');

                    slot.innerHTML = '';
                    const a = document.createElement('a');
                    a.className = 'btn rf-btn primary js-open-shift-add';
                    a.href = addHref;
                    a.setAttribute('data-activity-id', actId || slot.getAttribute('data-activity-id') || '');
                    a.textContent = 'Add Shift Note';
                    slot.appendChild(a);
                }

                document.dispatchEvent(new CustomEvent('activity:completed', { detail: { activityId: actId }}));
            });
        }
    })();
</script>
<?php $this->end(); ?>










