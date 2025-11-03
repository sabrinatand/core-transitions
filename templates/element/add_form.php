<?php
/**
 * Element: add_form (works both as standalone form and as a full modal when ?modal=1)
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal|null $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 */
use Cake\I18n\FrozenDate;
use Cake\Datasource\EntityInterface;

$today  = FrozenDate::today();
$entity = (isset($ndisGoal) && $ndisGoal instanceof EntityInterface) ? $ndisGoal : null;

// When requested with ?modal=1, we wrap the form in a modal overlay with id="goalCreateModal"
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
    <!-- Modal shell when loaded via ?modal=1 -->
<div id="goalCreateModal" class="modal-overlay" style="display:none;" data-remove-on-close="true">
    <div class="modal-content modal-lg" style="max-width: 800px; width: 96%;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Add Goal') ?></h2>
            <button
                type="button"
                class="modal-close ico-btn"
                data-close-modal="goalCreateModal"
                aria-label="<?= h(__('Close')) ?>"
                title="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt' => '']) ?>
            </button>
        </header>
        <div class="modal-body">
            <?php endif; ?>

            <?= $this->Form->create($entity, [
                'id'  => 'goalCreateForm',
                'url' => [
                    'controller' => 'NdisGoals',
                    'action'     => 'add',
                    '?'          => [
                        'modal'    => 1,
                        // prefer incoming redirect (from opener), else referer, else goals index
                        'redirect' => (string)($this->request->getQuery('redirect') ?: $this->referer(true) ?: $this->Url->build(['controller'=>'NdisGoals','action'=>'index'])),
                    ],
                ],
            ]) ?>

            <?= $this->Form->hidden('redirect', [
                'value' => (string)($this->request->getQuery('redirect') ?: $this->referer(true) ?: $this->Url->build(['controller'=>'NdisGoals','action'=>'index']))
            ]) ?>
            <div id="goalCreateAlert" class="rf-alert" style="display:none"></div>

            <!-- Title -->
            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('title', [
                        'type'        => 'text',
                        'label'       => false,
                        'id'          => 'goal-create-title',
                        'maxlength'   => 50, // 50-char limit
                        'required'    => true,
                        'pattern'     => '^[^<>]*$',          // disallow angle brackets
                        'title'       => __('Angle brackets are not allowed.'),
                        'spellcheck'  => 'true',
                        'placeholder' => __('E.g. Improve swimming skills'),
                    ]) ?>
                    <small class="char-hint" data-for="goal-create-title"></small>
                </div>
            </div>

            <!-- Description -->
            <div class="rf-row">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('description', __('Description'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('description', [
                        'type'        => 'textarea',
                        'label'       => false,
                        'id'          => 'goal-create-description',
                        'rows'        => 4,
                        'maxlength'   => 200,                 // 200-char limit
                        'placeholder' => __('Add more details…'),
                        'required'    => true,
                    ]) ?>
                    <small class="char-hint" data-for="goal-create-description"></small>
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
                        'default'  => 'planned' // << ensure a concrete value is selected on render
                    ]) ?>
                </div>
                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('target_date', __('Target date'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('target_date', [
                        'type'  => 'date',
                        'label' => false,
                        'empty' => true,
                        'min'   => $today->format('Y-m-d'),
                        'max'   => '9999-12-31', // hint 4-digit year to the browser
                    ]) ?>
                </div>
                <div class="rf-col rf-col-4">
                    <?= $this->Form->label('difficulty', __('Difficulty*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->select('difficulty', [
                        'easy'   => __('Easy'),
                        'medium' => __('Medium'),
                        'hard'   => __('Hard'),
                    ], [
                        'required' => true,
                        'default'  => 'easy' // << ensure a concrete value is selected on render
                    ]) ?>
                </div>
            </div>

            <div class="rf-row rf-gap">
                <div class="rf-col rf-col-12">
                    <?= $this->Form->label('participant_id', __('Participant*'), ['class' => 'rf-label']) ?>
                    <?php
                    $qpPid = (string)($this->request->getQuery('participant_id') ?? '');
                    $qpPid = preg_replace('/\D+/', '', $qpPid); // keep digits only
                    ?>
                    <?php if (!empty($lockedParticipant)): ?>
                        <?= $this->Form->hidden('participant_id', ['value' => $lockedParticipant->id]) ?>
                        <div class="rf-locked">
                            <strong><?= h($lockedParticipant->first_name . ' ' . $lockedParticipant->last_name) ?></strong>
                        </div>
                    <?php elseif ($qpPid !== ''): ?>
                        <?= $this->Form->hidden('participant_id', ['value' => $qpPid]) ?>
                        <div class="rf-locked">
                            <strong><?= h(sprintf(__('Selected participant (#%s)'), $qpPid)) ?></strong>
                        </div>
                    <?php else: ?>
                        <?= $this->Form->control('participant_id', [
                            'type'     => 'select',
                            'label'    => false,
                            'required' => true,
                            'empty'    => __('Select participant'),
                            'options'  => $participants,
                            'class'    => ' placeholder',
                        ]) ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="rf-actions">
                <?php if ($isModal): ?>
                    <button type="button" class="btn rf-btn" data-close-modal="goalCreateModal"><?= __('Cancel') ?></button>
                <?php else: ?>
                    <a href="<?= $this->Url->build(['controller'=>'NdisGoals','action'=>'index']) ?>" class="btn rf-btn"><?= __('Cancel') ?></a>
                <?php endif; ?>

                <button type="submit" id="goalCreateSave" class="btn rf-btn primary" disabled aria-disabled="true">
                    <?= __('Create Goal') ?>
                </button>
            </div>

            <?= $this->Form->end() ?>

            <!-- Hint styling -->
            <style>
                .char-hint{display:block;margin-top:4px;font-size:12px;color:#6b7280;}

                /* Base: inputs look dark when they have a real value */
                #goalCreateForm .rf-input,
                #goalCreateForm .rf-textarea {
                    color:#111827; /* dark text */
                }
                #goalCreateForm .rf-input::placeholder,
                #goalCreateForm .rf-textarea::placeholder {
                    color:#9ca3af; /* light placeholder */
                    opacity:1;
                }

                /* Dropdown list: make every option dark... */
                #goalCreateForm select.rf-input option { color:#111827; }
                /* ...except the empty placeholder row, which is light grey */
                #goalCreateForm select.rf-input option[value=""] { color:#9ca3af; }

                /* Closed <select>: show light grey when the empty option is selected */
                #goalCreateForm select.rf-input.placeholder,
                #goalCreateForm select.rf-input:has(> option[value=""]:checked) {
                    color:#9ca3af; /* light for "Select participant" shown in control */
                }
                /* (when a real option is selected, base dark color applies) */
            </style>




            <!-- Robust, modal-safe character counters -->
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
                        const form = root.querySelector('#goalCreateForm') || root;
                        if (!form || form.dataset.charCountersInit === '1') return;
                        const title = form.querySelector('#goal-create-title');
                        const desc  = form.querySelector('#goal-create-description');
                        attachOne(form, title);
                        attachOne(form, desc);
                        form.dataset.charCountersInit = '1';
                    }

                    function tryInit(){
                        initIn(document.getElementById('goalCreateModal') || document);
                    }

                    // Expose a helper in case HTML is injected via AJAX without script execution
                    window.attachGoalCreateCharCounters = initIn;

                    // Attempt now and on key lifecycle events
                    tryInit();
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', tryInit, { once:true });
                    } else {
                        // run again very soon to catch late DOM tweaks
                        setTimeout(tryInit, 0);
                    }
                    window.addEventListener('load', tryInit, { once:true });

                    // As a fallback, observe for the form being added dynamically
                    const mo = new MutationObserver(() => {
                        const form = document.querySelector('#goalCreateForm');
                        if (form && form.dataset.charCountersInit === '1') { mo.disconnect(); return; }
                        tryInit();
                    });
                    mo.observe(document.body, { childList:true, subtree:true });
                })();
            </script>

            <!-- Date input guard -->
            <script>
                (function () {
                    const form = document.getElementById('goalCreateForm');
                    if (!form) return;

                    const dateInput = form.querySelector('input[name="target_date"]');
                    if (!dateInput) return;

                    // Hint to the browser that years > 4 digits are not expected
                    if (!dateInput.hasAttribute('max')) {
                        dateInput.setAttribute('max', '9999-12-31');
                    }

                    // Trims year to 4 digits if the control exposes a value (ISO: YYYY-MM-DD)
                    function clampYear() {
                        const v = String(dateInput.value || '');
                        // Only act if the browser has produced an ISO-like value
                        // Examples we handle: "202555-09-01", "20255-01", "202555"
                        const m = v.match(/^(\d{4,})(?:-(\d{1,2}))?(?:-(\d{1,2}))?$/);
                        if (!m) return;
                        const y  = m[1].slice(0, 4);
                        const mm = (m[2] || '').padStart(2, '0').slice(0, 2);
                        const dd = (m[3] || '').padStart(2, '0').slice(0, 2);

                        if (mm && dd)       dateInput.value = `${y}-${mm}-${dd}`;
                        else if (mm)        dateInput.value = `${y}-${mm}`;
                        else                dateInput.value = y;
                    }

                    // Final check: require exactly YYYY-MM-DD if a value exists, with a 4-digit year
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

                    // Some browsers only populate .value on "change", not "input"
                    dateInput.addEventListener('input',  () => { clampYear(); dateInput.setCustomValidity(''); });
                    dateInput.addEventListener('change', () => { clampYear(); validateYear(); });
                    dateInput.addEventListener('blur',   () => { clampYear(); validateYear(); });

                    form.addEventListener('submit', (e) => {
                        clampYear();
                        if (!validateYear() || !form.checkValidity()) e.preventDefault();
                    });
                })();
            </script>
            <script>
                (function () {
                    // Bind logic to a form instance
                    function bindCreateGuard(form){
                        if (!form || form.__createGuardBound) return;
                        form.__createGuardBound = true;

                        const saveBt = form.querySelector('#goalCreateSave');
                        if (!saveBt) return;

                        // Fields we care about
                        const titleInput = form.querySelector('#goal-create-title');
                        const descInput  = form.querySelector('#goal-create-description');
                        const statusSel     = form.querySelector('select[name="status"]');
                        const difficultySel = form.querySelector('select[name="difficulty"]');


                        // Helpers
                        function trimmedVal(el){
                            return String(el?.value ?? '').replace(/\s+/g, ' ').trim();
                        }
                        function hasValue(el){
                            return !!trimmedVal(el);
                        }

                        // Participant can be either a visible <select> or a hidden prefilled input
                        const participantSelect = form.querySelector('select[name="participant_id"]');
                        const participantHidden = form.querySelector('input[type="hidden"][name="participant_id"]');

                        function hasParticipant(){
                            if (participantHidden && hasValue(participantHidden)) return true;        // prefilled (participant modal)
                            if (participantSelect  && hasValue(participantSelect))  return true;      // chosen from dropdown (goals index)
                            return false;
                        }

                        /**
                         * Completion rules:
                         * - If participant is prefilled (hidden has value): require Title + Description.
                         * - Otherwise (no hidden participant): require Participant + Title + Description.
                         * Status/Difficulty are still native-required and handled by form.checkValidity().
                         */
                        function isComplete(){
                            const titleOk = !!titleInput && hasValue(titleInput);
                            const descOk  = !!descInput  && hasValue(descInput);

                            // Participant can be hidden (prefilled) OR selected
                            const hiddenHasVal = participantHidden && hasValue(participantHidden);
                            const selectHasVal = participantSelect && hasValue(participantSelect);

                            // Participant rule:
                            // - If hidden participant exists -> only need Title + Description.
                            // - Else -> need Participant + Title + Description.
                            if (hiddenHasVal) {
                                if (!titleOk || !descOk) return false;
                            } else {
                                if (!(titleOk && descOk)) return false;
                                if (!(selectHasVal || (participantSelect && !participantSelect.required))) return false;
                            }

                            // Explicitly require status & difficulty to have values (don’t rely on checkValidity in nested modals)
                            const statusOk     = !statusSel     || hasValue(statusSel);
                            const difficultyOk = !difficultySel || hasValue(difficultySel);

                            return statusOk && difficultyOk;
                        }

                        // expose for late-injected modal HTML
                        window.__bindGoalCreateGuard = bindCreateGuard;

                        function updateButton(){
                            const ok = isComplete();
                            saveBt.disabled = !ok;
                            saveBt.setAttribute('aria-disabled', String(!ok));
                        }

                        // Events to keep state fresh
                        const EVENTS = ['input','change','blur','keyup','paste','compositionend'];
                        EVENTS.forEach(evt => form.addEventListener(evt, updateButton, true));

                        // Initial runs
                        setTimeout(updateButton, 0);
                        requestAnimationFrame(updateButton);
                        setTimeout(updateButton, 150);

                        // Prevent submit if incomplete, show alert
                        form.addEventListener('submit', (e) => {
                            if (saveBt.disabled) {
                                e.preventDefault();
                                const top = document.getElementById('goalCreateAlert');
                                if (top){
                                    top.style.display = 'block';
                                    top.textContent = '<?= h(__('Please fill out all required fields.')) ?>';
                                }
                            }
                        });
                    }

                    // Try immediate bind (works on full page like NDIS Goals index)
                    const immediateForm = document.getElementById('goalCreateForm');
                    if (immediateForm) {
                        bindCreateGuard(immediateForm);
                    }

                    // Also observe DOM for dynamically-injected modals (Participant index modal)
                    const mo = new MutationObserver(() => {
                        const modalForm = document.getElementById('goalCreateForm');
                        if (modalForm) bindCreateGuard(modalForm);
                    });
                    mo.observe(document.body, { childList: true, subtree: true });
                })();
            </script>

            <style>
                /* Optional: ensure the disabled look matches your edit modal */
                .btn.rf-btn[disabled],
                .btn.rf-btn[aria-disabled="true"] {
                    opacity: .55;
                    cursor: not-allowed;
                }
            </style>


            <?php if ($isModal): ?>
        </div> <!-- /.modal-body -->
    </div>   <!-- /.modal-content -->
</div>     <!-- /#goalCreateModal -->
<?php endif; ?>
