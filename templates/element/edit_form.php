<?php
/**
 * Element: edit_form (works both as standalone form and as a full modal when ?modal=1)
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 */
use Cake\I18n\FrozenDate;

$today   = FrozenDate::today();
$isModal = (bool)$this->getRequest()->getQuery('modal');

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);
?>

<?php if ($isModal): ?>
    <!-- Modal shell when loaded via ?modal=1 (same structure as add_form) -->
<div id="goalEditModal"
     class="modal-overlay"
     style="display:none;"
     data-remove-on-close="true"
     role="dialog"
     aria-modal="true"
     aria-labelledby="goalEditTitle">
    <div class="modal-content modal-lg" style="max-width:800px;width:96%;max-height:92vh;display:flex;flex-direction:column;">
    <header class="modal-header center-title">
            <h2 class="modal-title" id="goalEditTitle"><?= __('Edit Goal') ?></h2>
            <button
                type="button"
                class="modal-close ico-btn"
                data-close-modal="goalEditModal"
                aria-label="<?= h(__('Close')) ?>"
                title="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
            </button>
        </header>
        <div class="modal-body">
            <?php endif; ?>
            <?php
            $incomingRedirect   = (string)($this->getRequest()->getQuery('redirect') ?? '');
            $redirectAfterSave  = $incomingRedirect !== ''
                ? $incomingRedirect
                : $this->referer(['controller' => 'NdisGoals', 'action' => 'index'], true);
            ?>
            <?= $this->Form->create($ndisGoal, [
                'id'  => 'goalEditForm',
                'url' => [
                    'controller' => 'NdisGoals',
                    'action'     => 'edit',
                    $ndisGoal->id,
                    '?'          => ['redirect' => $redirectAfterSave],
                ],
            ]) ?>

            <div id="goalEditAlert" class="rf-alert" style="display:none"></div>

            <!-- Title -->
            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('title', [
                        'type'        => 'text',
                        'label'       => false,
                        'id'          => 'goal-edit-title',
                        'maxlength'   => 50,
                        'required'    => true,
                        'pattern'     => '^[^<>]*$',
                        'title'       => __('Angle brackets are not allowed.'),
                        'spellcheck'  => 'true',
                        'placeholder' => __('E.g. Improve swimming skills'),
                    ]) ?>
                    <small class="char-hint" data-for="goal-edit-title"></small>
                </div>
            </div>

            <!-- Description -->
            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('description', __('Description'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('description', [
                        'type'        => 'textarea',
                        'label'       => false,
                        'id'          => 'goal-edit-description',
                        'rows'        => 4,
                        'maxlength'   => 200,
                        'placeholder' => __('Add more details…'),
                    ]) ?>
                    <small class="char-hint" data-for="goal-edit-description"></small>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('status', __('Status*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('status', [
                        'type'     => 'select',
                        'label'    => false,
                        'required' => true,
                        'options'  => [
                            'planned'     => __('Not Started'),
                            'in_progress' => __('In Progress'),
                            'on_hold'     => __('On Hold'),
                            'completed'   => __('Completed'),
                        ],
                    ]) ?>
                </div>

                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('target_date', __('Target date'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('target_date', [
                        'type'  => 'date',
                        'label' => false,
                        'empty' => true,
                        'max'   => '9999-12-31',
                    ]) ?>
                </div>

                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('difficulty', __('Difficulty*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->select('difficulty', [
                        'easy'   => __('Easy'),
                        'medium' => __('Medium'),
                        'hard'   => __('Hard'),
                    ], ['required' => true]) ?>
                </div>
            </div>

            <!-- Participant is locked on edit; show name + hidden id -->
            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('participant_id', __('Participant'), ['class' => 'rf-label']) ?>

                    <?= $this->Form->hidden('participant_id', ['value' => $ndisGoal->participant_id]) ?>

                    <?php
                    $pFirst = $ndisGoal->participant->first_name ?? '';
                    $pLast  = $ndisGoal->participant->last_name ?? '';
                    $pName  = trim($pFirst . ' ' . $pLast);
                    ?>
                    <div class="rf-locked" aria-readonly="true" role="textbox" tabindex="-1">
                        <strong><?= h($pName !== '' ? $pName : __('Participant')) ?></strong>
                        <?php /* optional id tag, like in add form: */ ?>
                        <!-- <span class="muted">#<?= (int)$ndisGoal->participant_id ?></span> -->
                    </div>
                </div>
            </div>

            <div class="rf-actions">
                <?php if ($isModal): ?>
                    <button type="button" class="btn rf-btn" data-close-modal="goalEditModal"><?= __('Cancel') ?></button>
                <?php else: ?>
                    <a href="<?= $this->Url->build(['controller'=>'NdisGoals','action'=>'index']) ?>" class="btn rf-btn"><?= __('Cancel') ?></a>
                <?php endif; ?>
                <button type="submit" id="goalEditSave" class="btn rf-btn primary" disabled aria-disabled="true">
                    <?= __('Save Changes') ?>
                </button>
            </div>

            <?= $this->Form->end() ?>

            <script>
                (function () {
                    const form   = document.getElementById('goalEditForm');
                    const saveBt = document.getElementById('goalEditSave');
                    if (!form || !saveBt) return;

                    // Fields that count as a change
                    const TRACK = ['title','description','status','target_date','difficulty'];

                    // Read a single field by name, normalized (mirrors activity modal approach)
                    function read(name){
                        const el = form.querySelector(`[name="${name}"]`);
                        if (!el) return '';
                        let v = el.value ?? '';
                        if (el.type === 'time') v = String(v).slice(0,5);
                        return String(v).replace(/\s+/g,' ').trim();
                    }

                    // Build simple {name:value} snapshots
                    function snapshot(){
                        const out = {};
                        for (const n of TRACK) out[n] = read(n);
                        return out;
                    }

                    // Shallow compare
                    function different(a,b){
                        for (const k of TRACK) if ((a[k] ?? '') !== (b[k] ?? '')) return true;
                        return false;
                    }

                    const initial = snapshot();

                    function updateButton(){
                        const dirty = different(initial, snapshot());
                        saveBt.disabled = !dirty;
                        saveBt.setAttribute('aria-disabled', String(!dirty));
                    }

                    // Wire events (covers typing, paste, select/date changes, IME end)
                    TRACK.forEach(name => {
                        const el = form.querySelector(`[name="${name}"]`);
                        if (!el) return;
                        ['input','change','blur','keyup','paste','compositionend'].forEach(evt =>
                            el.addEventListener(evt, updateButton)
                        );
                    });

                    // In case a script sets defaults after render
                    setTimeout(updateButton, 0);
                    requestAnimationFrame(updateButton);

                    // Optional: block submit if nothing changed (like activity modal)
                    form.addEventListener('submit', (e) => {
                        if (saveBt.disabled) {
                            e.preventDefault();
                            const top = document.getElementById('goalEditAlert');
                            if (top){ top.style.display='block'; top.textContent='<?= h(__('No changes to save.')) ?>'; }
                        }
                    });
                })();
            </script>

            <!-- Hint styling -->
            <style>
                .char-hint{display:block;margin-top:4px;font-size:12px;color:#6b7280;}
                /* Local scroll lock used while this modal is open */
                .rf-modal-open { overflow: hidden !important; }

                /* ===== Match Activity/Add Goal text + placeholder colors (scoped to edit form) ===== */

                /* Base: inputs look dark when they have a real value */
                #goalEditForm .rf-input,
                #goalEditForm .rf-textarea {
                    color:#111827; /* dark text */
                }
                #goalEditForm .rf-input::placeholder,
                #goalEditForm .rf-textarea::placeholder {
                    color:#9ca3af; /* light placeholder */
                    opacity:1;
                }

                /* Dropdown list: make every option dark... */
                #goalEditForm select.rf-input option { color:#111827; }
                /* ...except any empty placeholder row, which is light grey (future-safe) */
                #goalEditForm select.rf-input option[value=""] { color:#9ca3af; }

                /* Closed <select>: if an empty option is selected, show light grey in the control */
                #goalEditForm select.rf-input.placeholder,
                #goalEditForm select.rf-input:has(> option[value=""]:checked) {
                    color:#9ca3af;
                }

                /* Read-only participant label stays dark/legible */
                #goalEditForm .rf-locked strong { color:#111827; }
                /* Edit Goal modal: make the inner body scroll if it's taller than the viewport */
                #goalEditModal .modal-content { max-height: 92vh; display:flex; flex-direction:column; }
                #goalEditModal .modal-header  { flex: 0 0 auto; }
                #goalEditModal .modal-body    { flex: 1 1 auto; min-height: 0; overflow: auto; -webkit-overflow-scrolling: touch; }
            </style>


            <!-- Robust, modal-safe character counters (same as add_form) -->
            <script>
                (function () {
                    function hintFor(root, el){ return root.querySelector(`.char-hint[data-for="${el.id}"]`); }
                    function hardCapToMax(el){
                        const max = parseInt(el.getAttribute('maxlength')||'0',10);
                        if(!max || el.value.length <= max) return;
                        const pos = Math.min(max, el.selectionStart ?? max);
                        el.value = el.value.slice(0, max);
                        try{ el.setSelectionRange(pos, pos); }catch(_){}
                    }
                    function updateHint(root, el){
                        const max = parseInt(el.getAttribute('maxlength')||'0',10);
                        const hint = hintFor(root, el);
                        if(!max || !hint) return;
                        const left = Math.max(0, max - el.value.length);
                        hint.textContent = `${left} ${left===1?'character':'characters'} remaining`;
                    }
                    function attachOne(root, el){
                        if(!el || el.__charCounterAttached) return;
                        el.__charCounterAttached = true;
                        let composing = false;
                        el.addEventListener('compositionstart', () => composing = true);
                        el.addEventListener('compositionend',   () => { composing=false; hardCapToMax(el); updateHint(root, el); });
                        el.addEventListener('input',            () => { if(composing) return; hardCapToMax(el); updateHint(root, el); });
                        updateHint(root, el);
                    }
                    function initIn(root){
                        root = root || document;
                        const form = root.querySelector('#goalEditForm') || root;
                        if (!form || form.dataset.charCountersInit === '1') return;
                        attachOne(form, form.querySelector('#goal-edit-title'));
                        attachOne(form, form.querySelector('#goal-edit-description'));
                        form.dataset.charCountersInit = '1';
                    }

                    function tryInit(){
                        initIn(document.getElementById('goalEditModal') || document);
                    }

                    window.attachGoalEditCharCounters = initIn;
                    tryInit();
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', tryInit, { once:true });
                    } else {
                        setTimeout(tryInit, 0);
                    }
                    window.addEventListener('load', tryInit, { once:true });

                    const mo = new MutationObserver(() => {
                        const form = document.querySelector('#goalEditForm');
                        if (form && form.dataset.charCountersInit === '1') { mo.disconnect(); return; }
                        tryInit();
                    });
                    mo.observe(document.body, { childList:true, subtree:true });
                })();
            </script>

            <!-- Date input guard (same as add_form) -->
            <script>
                (function () {
                    const form = document.getElementById('goalEditForm');
                    if (!form) return;

                    const dateInput = form.querySelector('input[name="target_date"]');
                    if (!dateInput) return;

                    if (!dateInput.hasAttribute('max')) {
                        dateInput.setAttribute('max', '9999-12-31');
                    }

                    function clampYear() {
                        const v = String(dateInput.value || '');
                        const m = v.match(/^(\d{4,})(?:-(\d{1,2}))?(?:-(\d{1,2}))?$/);
                        if (!m) return;
                        const y  = m[1].slice(0, 4);
                        const mm = (m[2] || '').padStart(2, '0').slice(0, 2);
                        const dd = (m[3] || '').padStart(2, '0').slice(0, 2);
                        if (mm && dd)       dateInput.value = `${y}-${mm}-${dd}`;
                        else if (mm)        dateInput.value = `${y}-${mm}`;
                        else                dateInput.value = y;
                    }

                    function validateYear() {
                        const v = String(dateInput.value || '');
                        if (!v) { dateInput.setCustomValidity(''); return true; }
                        if (/^(\d{5,})/.test(v)) {
                            dateInput.setCustomValidity('Please enter a 4-digit year (YYYY-MM-DD).');
                            dateInput.reportValidity();
                            return false;
                        }
                        const ok = /^\d{4}-\d{2}-\d{2}$/.test(v);
                        if (!ok) {
                            dateInput.setCustomValidity('Please enter a valid date with a 4-digit year (YYYY-MM-DD).');
                            dateInput.reportValidity();
                            return false;
                        }
                        dateInput.setCustomValidity('');
                        return true;
                    }

                    dateInput.addEventListener('input',  () => { clampYear(); dateInput.setCustomValidity(''); });
                    dateInput.addEventListener('change', () => { clampYear(); validateYear(); });
                    dateInput.addEventListener('blur',   () => { clampYear(); validateYear(); });

                    form.addEventListener('submit', (e) => {
                        clampYear();
                        if (!validateYear() || !form.checkValidity()) e.preventDefault();
                    });
                })();
            </script>

            <!-- Async submit (mirrors add_form; closes modal and reloads on success) -->
            <script>
                (function () {
                    const form = document.getElementById('goalEditForm');
                    if (!form) return;

                    // prevent duplicate wiring if the fragment is injected again
                    if (form.__boundSubmit) return;
                    form.__boundSubmit = true;

                    // util fns (unchanged)
                    const clearErrors = () => {
                        form.querySelectorAll('.rf-field.error').forEach(el => el.classList.remove('error'));
                        form.querySelectorAll('.rf-error').forEach(el => el.remove());
                        const bar = form.querySelector('#goalEditErrorBar');
                        if (bar) bar.remove();
                        form.querySelectorAll('.rf-alert,[data-top-msg]').forEach(el => el.style.display = 'none');
                    };
                    const applyErrors = (errs) => {
                        if (!errs) return;
                        Object.entries(errs).forEach(([field, msgs]) => {
                            const input = form.querySelector(`[name="${field}"]`);
                            if (!input) return;
                            const wrap = input.closest('.rf-field') || input.parentElement;
                            if (!wrap) return;
                            wrap.classList.add('error');
                            const div = document.createElement('div');
                            div.className = 'rf-error';
                            div.textContent = Array.isArray(msgs) ? msgs.join(', ') : String(msgs);
                            wrap.appendChild(div);
                        });
                    };
                    const showSummary = (msg) => {
                        const bar = document.createElement('div');
                        bar.id = 'goalEditErrorBar';
                        bar.className = 'rf-error-summary';
                        bar.setAttribute('role', 'alert');
                        bar.innerHTML = `<span class="icon" aria-hidden="true">!</span> ${msg}`;
                        const actions = form.querySelector('.rf-actions') || form.lastElementChild;
                        (actions?.parentNode || form).insertBefore(bar, actions || null);
                    };

                    // guard against double-click submits
                    let submitting = false;

                    form.addEventListener('submit', async (e) => {
                        console.count('[goalEdit] submit fired');

                        // keep your "no changes" blocker
                        const saveBt = document.getElementById('goalEditSave');
                        if (saveBt && saveBt.disabled) {
                            e.preventDefault();
                            const top = document.getElementById('goalEditAlert');
                            if (top){ top.style.display='block'; top.textContent='<?= h(__('No changes to save.')) ?>'; }
                            return;
                        }

                        e.preventDefault();
                        if (submitting) return;
                        submitting = true;

                        clearErrors();

                        try {
                            const csrf = document.querySelector('meta[name="csrfToken"]')?.content || '';
                            const res  = await fetch(form.action, {
                                method: 'POST',
                                headers: { 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-Token': csrf },
                                body: new FormData(form),
                                credentials: 'same-origin'
                            });

                            const type = res.headers.get('content-type') || '';
                            const data = type.includes('application/json') ? await res.json() : {};

                            if (!res.ok || data.success === false) {
                                if (data?.errors) applyErrors(data.errors);
                                const msg = data?.message || '<?= h(__('The goal could not be updated. Please, try again.')) ?>';
                                showSummary(msg);
                                submitting = false;
                                return;
                            }

                            // close modal then navigate like "add"
                            const modal = document.getElementById('goalEditModal');
                            if (window.RFGoalModal && modal) RFGoalModal.close(modal); else modal?.remove();

                            const target = (data && data.redirect) || window.location.href;
                            window.location.assign(target);

                        } catch {
                            showSummary('<?= h(__('Network error. Please try again.')) ?>');
                            submitting = false;
                        }
                    });
                })();
            </script>
            <script>
                // Local-only helper for this goal edit modal (no global ModalStack).
                (function () {
                    const LOCK_CLASS = 'rf-modal-open';
                    const KEY_OPTS   = { capture: true };

                    function isVisible(el) {
                        return !!el && getComputedStyle(el).display !== 'none';
                    }

                    function focusFirst(el) {
                        const sel = 'a[href],button,textarea,input,select,[tabindex]:not([tabindex="-1"])';
                        const focusables = Array.from(el.querySelectorAll(sel))
                            .filter(n => !n.disabled && n.offsetParent !== null);
                        (focusables[0] || el).focus({ preventScroll: true });
                    }

                    function trapFocus(e, el) {
                        if (e.key !== 'Tab') return;
                        if (!isVisible(el)) return;
                        const sel = 'a[href],button,textarea,input,select,[tabindex]:not([tabindex="-1"])';
                        const items = Array.from(el.querySelectorAll(sel))
                            .filter(n => !n.disabled && n.offsetParent !== null);
                        if (!items.length) { e.preventDefault(); return; }
                        const first = items[0], last = items[items.length - 1];
                        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                    }

                    function lockScroll() {
                        document.documentElement.classList.add(LOCK_CLASS);
                        document.body.classList.add(LOCK_CLASS);
                    }
                    function unlockScroll() {
                        document.documentElement.classList.remove(LOCK_CLASS);
                        document.body.classList.remove(LOCK_CLASS);
                    }

                    // Reusable singleton API, but we can init any newly injected modal.
                    const API = window.RFGoalModal || {
                        show(el) {
                            if (!el) return;
                            this.init(el); // ensure listeners are (re)bound
                            el.style.display = 'flex';
                            el.setAttribute('aria-hidden', 'false');
                            if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1');
                            lockScroll();
                            setTimeout(() => focusFirst(el), 0);
                        },
                        close(el) {
                            if (!el) return;
                            // remove listeners
                            if (el.__rfBackdropH) el.removeEventListener('mousedown', el.__rfBackdropH), delete el.__rfBackdropH;
                            if (el.__rfKeydownH)  document.removeEventListener('keydown', el.__rfKeydownH, KEY_OPTS), delete el.__rfKeydownH;

                            el.style.display = 'none';
                            el.setAttribute('aria-hidden', 'true');
                            unlockScroll();

                            if (el.dataset.removeOnClose === 'true' || el.getAttribute('data-remove-on-close') === 'true') {
                                el.remove();
                            }
                        },
                        // NEW: bind handlers idempotently; safe to call every time the modal HTML is injected.
                        init(el) {
                            if (!el) return;

                            // (Re)bind backdrop handler
                            if (el.__rfBackdropH) {
                                el.removeEventListener('mousedown', el.__rfBackdropH);
                            }
                            el.__rfBackdropH = function onBackdropClick(e) {
                                if (e.target === el) API.close(el);
                            };
                            el.addEventListener('mousedown', el.__rfBackdropH);

                            // (Re)bind keydown handler (Esc + focus trap)
                            if (el.__rfKeydownH) {
                                document.removeEventListener('keydown', el.__rfKeydownH, KEY_OPTS);
                            }
                            el.__rfKeydownH = function onKey(e) {
                                if (!isVisible(el)) return; // do nothing when hidden
                                if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); API.close(el); return; }
                                trapFocus(e, el);
                            };
                            document.addEventListener('keydown', el.__rfKeydownH, KEY_OPTS);

                            // Wire close buttons without duplicating
                            el.querySelectorAll('[data-close-modal="goalEditModal"]').forEach(btn => {
                                if (btn.__rfCloseBound) return;
                                btn.addEventListener('click', () => API.close(el));
                                btn.__rfCloseBound = true;
                            });
                        }
                    };

                    window.RFGoalModal = API;

                    // Auto-initialize the modal that was just injected by this template:
                    const m = document.getElementById('goalEditModal');
                    if (m) {
                        API.init(m);
                        // If some external code already set it visible, mirror the "open" affordances:
                        if (isVisible(m)) {
                            // ensure scroll lock + focus when it’s already shown by outer code
                            lockScroll();
                            setTimeout(() => focusFirst(m), 0);
                        }
                    }
                })();

                window.initGoalEditForm = function(root){
                    const modal = root && root.querySelector ? root : document;
                    const mc = modal.querySelector('#goalEditModal .modal-content');
                    const mb = modal.querySelector('#goalEditModal .modal-body');
                    if (mc) {
                        mc.style.maxHeight = '92vh';
                        mc.style.display = 'flex';
                        mc.style.flexDirection = 'column';
                    }
                    if (mb) {
                        mb.style.flex = '1 1 auto';
                        mb.style.minHeight = '0';
                        mb.style.overflow = 'auto';
                        mb.style.webkitOverflowScrolling = 'touch';
                    }
                };
            </script>

            <?php if ($isModal): ?>
        </div> <!-- /.modal-body -->
    </div>   <!-- /.modal-content -->
</div>     <!-- /#goalEditModal -->
<?php endif; ?>
