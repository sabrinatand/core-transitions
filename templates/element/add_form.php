<?php
/**
 * Add Goal form (modal-friendly)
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
$isModal = (bool)$this->getRequest()->getQuery('modal');

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input {{class}}" type="{{type}}" name="{{name}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea {{class}}" name="{{name}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input {{class}}" name="{{name}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);
?>

<?php if ($isModal): ?>
<div id="goalCreateModal" class="modal-overlay" style="display:none;">
    <div class="modal-content modal-lg" style="width:min(860px,96vw);max-height:92vh;display:flex;flex-direction:column;">
        <header class="modal-header center-title">
            <h2 class="modal-title"><?= __('Create goal') ?></h2>
            <button
                type="button"
                class="modal-close-x"
                data-close-modal="goalCreateModal"
                aria-label="<?= h(__('Close')) ?>"
                title="<?= h(__('Close')) ?>">
                <?= $this->Html->image('icons/close.png', ['alt'=>'','width'=>18,'height'=>18,'class'=>'icon']) ?>
            </button>
        </header>
        <div class="modal-body" style="padding:0;">
            <div class="form-intro">
                <p class="form-lead"><?= __('All fields marked (*) are required.') ?></p>
            </div>
            <hr class="form-divider">
            <div class="form-wrap">
                <?php endif; ?>

                <?= $this->Form->create($entity, [
                    'id'    => 'goalCreateForm',
                    'class' => 'goal-form rf-form',
                    'url'   => ['controller'=>'NdisGoals','action'=>'add','?' => ['redirect' => $this->request->getRequestTarget()]],
                ]) ?>

                <!-- Error summary (shown when submit fails validation) -->
                <div id="goalCreateAlert" class="rf-alert" style="display:none"></div>

                <!-- SECTION 1: About the goal -->
                <section class="form-section">
                    <div class="fields-grid">
                        <div class="grid-12">
                            <?= $this->Form->label('title', __('Title*'), ['class'=>'rf-label']) ?>
                            <?= $this->Form->control('title', [
                                'type'        => 'text',
                                'label'       => false,
                                'id'          => 'goal-create-title',
                                'maxlength'   => 100,
                                'required'    => true,
                                'placeholder' => __('E.g. Improve swimming skills'),
                            ]) ?>
                            <small class="char-hint" data-for="goal-create-title"></small>
                        </div>

                        <div class="grid-12">
                            <?= $this->Form->label('description', __('Description'), ['class'=>'rf-label']) ?>
                            <?= $this->Form->control('description', [
                                'type'        => 'textarea',
                                'label'       => false,
                                'id'          => 'goal-create-description',
                                'rows'        => 4,
                                'maxlength'   => 200,
                                'placeholder' => __('Add more details…'),
                            ]) ?>
                            <small class="char-hint" data-for="goal-create-description"></small>
                        </div>
                    </div>
                </section>

                <!-- SECTION 2: Planning -->
                <section class="form-section">
                    <div class="fields-grid">
                        <div class="grid-4">
                            <?= $this->Form->label('status', __('Status*'), ['class'=>'rf-label']) ?>
                            <div class="rf-select-wrapper">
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
                                    'class' => 'js-select'
                                ]) ?>
                                <span class="rf-select-icon"><?= $this->Html->image('icons/dropdown.png', ['alt'=>'']) ?></span>
                            </div>
                        </div>

                        <div class="grid-4">
                            <?= $this->Form->label('target_date', __('Target date'), ['class'=>'rf-label']) ?>
                            <?= $this->Form->control('target_date', [
                                'type'  => 'date',
                                'label' => false,
                                'empty' => true,
                                'min'   => $today->format('Y-m-d'),
                                'max'   => '9999-12-31',
                            ]) ?>
                        </div>

                        <div class="grid-4">
                            <?= $this->Form->label('difficulty', __('Difficulty*'), ['class'=>'rf-label']) ?>
                            <div class="rf-select-wrapper">
                                <?= $this->Form->select('difficulty', [
                                    'easy'   => __('Easy'),
                                    'medium' => __('Medium'),
                                    'hard'   => __('Hard'),
                                ], ['required'=>true,'class'=>'js-select']) ?>
                                <span class="rf-select-icon"><?= $this->Html->image('icons/dropdown.png', ['alt'=>'']) ?></span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SECTION 3: Participant -->
                <section class="form-section">
                    <div class="fields-grid">
                        <div class="grid-12">
                            <?php if (!empty($lockedParticipant)): ?>
                                <?= $this->Form->hidden('participant_id', ['value'=>$lockedParticipant->id]) ?>
                                <div class="rf-locked">
                                    <strong><?= h(($lockedParticipant->first_name ?? '') . ' ' . ($lockedParticipant->last_name ?? '')) ?></strong>
                                    <span class="muted">#<?= (int)$lockedParticipant->id ?></span>
                                </div>
                            <?php else: ?>
                                <?= $this->Form->label('participant_id', __('Participant*'), ['class'=>'rf-label']) ?>
                                <div class="rf-select-wrapper">
                                    <?= $this->Form->control('participant_id', [
                                        'type'     => 'select',
                                        'label'    => false,
                                        'required' => true,
                                        'empty'    => __('Select participant'),
                                        'options'  => $participants,
                                        'class'    => 'js-select'
                                    ]) ?>
                                    <span class="rf-select-icon"><?= $this->Html->image('icons/dropdown.png', ['alt'=>'']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <!-- Actions -->
                <div class="form-actions">
                    <?php if ($isModal): ?>
                        <button type="button" class="btn rf-btn" data-close-modal="goalCreateModal" id="goalCancelBtn"><?= __('Cancel') ?></button>
                    <?php else: ?>
                        <a href="<?= $this->Url->build(['controller'=>'NdisGoals','action'=>'index']) ?>" class="btn rf-btn" id="goalCancelLink"><?= __('Cancel') ?></a>
                    <?php endif; ?>
                    <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
                </div>

                <?= $this->Form->end() ?>

                <?php if ($isModal): ?>
            </div><!-- /.form-wrap -->
        </div><!-- /.modal-body -->
    </div><!-- /.modal-content -->
</div><!-- /.modal-overlay -->
<?php endif; ?>

<script>
    (() => {
        function once(el, type, fn){
            const cb = e => { el.removeEventListener(type, cb); fn(e); };
            el.addEventListener(type, cb);
        }

        /* --- lightweight character counters --- */
        function bindCharHints(){
            document.querySelectorAll('.char-hint[data-for]').forEach(hint => {
                const id = hint.getAttribute('data-for');
                const field = document.getElementById(id);
                if (!field) return;
                const max = parseInt(field.getAttribute('maxlength') || '0', 10);
                if (!max) return;

                const update = () => {
                    const left = Math.max(0, max - (field.value || '').length);
                    hint.textContent = left + ' ' + (left === 1 ? 'character' : 'characters') + ' ' + 'remaining';
                };
                field.addEventListener('input', update);
                update();
            });
        }

        /* --- custom select --- */
        function upgradeSelect(native){
            if (native.closest('.rf-select')?.querySelector('select') === native) return;
            native.classList.add('rf-select-hidden');

            const wrap = document.createElement('div');
            wrap.className = 'rf-select';
            wrap.tabIndex = 0;
            native.parentNode.insertBefore(wrap, native);
            wrap.appendChild(native);

            const valueEl = document.createElement('span');
            valueEl.className = 'rf-select-value';
            wrap.appendChild(valueEl);

            const menu = document.createElement('div');
            menu.className = 'rf-select-menu';
            wrap.appendChild(menu);

            const icon = document.createElement('span');
            icon.className = 'rf-select-caret';
            wrap.appendChild(icon);

            function rebuild(){
                menu.innerHTML = '';
                [...native.options].forEach(opt => {
                    const item = document.createElement('div');
                    item.className = 'rf-option';
                    item.textContent = opt.textContent;
                    item.dataset.value = opt.value;
                    if (opt.selected) item.setAttribute('aria-selected','true');
                    item.addEventListener('click', () => {
                        native.value = opt.value;
                        native.dispatchEvent(new Event('change', {bubbles:true}));
                        close(); render();
                    });
                    menu.appendChild(item);
                });
            }

            function render(){
                const sel = native.options[native.selectedIndex];
                valueEl.textContent = sel ? sel.textContent : '';
                [...menu.children].forEach(el => el.toggleAttribute('aria-selected', el.dataset.value === native.value));
            }

            function positionMenu(){
                menu.style.bottom = 'auto';
                menu.style.top = 'calc(100% + 6px)';
                const rect = wrap.getBoundingClientRect();
                const below = window.innerHeight - rect.bottom;
                const above = rect.top;
                if (below < Math.min(menu.scrollHeight, 200) && above > below){
                    menu.style.top = 'auto';
                    menu.style.bottom = 'calc(100% + 6px)';
                }
            }

            function open(){ wrap.classList.add('open'); positionMenu(); }
            function close(){ wrap.classList.remove('open'); }
            function toggle(){ wrap.classList.contains('open') ? close() : open(); }

            wrap.addEventListener('click', e => { if (!e.target.classList.contains('rf-option')) toggle(); });
            wrap.addEventListener('keydown', e => {
                if (e.key === 'Escape') close();
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
            });
            document.addEventListener('click', e => { if (!wrap.contains(e.target)) close(); });
            window.addEventListener('resize', positionMenu);
            window.addEventListener('scroll', positionMenu, true);
            native.addEventListener('change', render);

            rebuild(); render();
        }

        function initCustomSelects(scope=document){
            scope.querySelectorAll('select.js-select').forEach(upgradeSelect);
        }

        /* --- sidebar offset for modal (uses --sbw) --- */
        function visibleSidebarWidth(){
            const sb = document.querySelector('nav.sidebar');
            if (!sb) return 0;
            const cs = getComputedStyle(sb);
            if (cs.display === 'none' || cs.visibility === 'hidden') return 0;
            return sb.getBoundingClientRect().width;
        }
        function setSBW(){ document.documentElement.style.setProperty('--sbw', visibleSidebarWidth() + 'px'); }

        // initial
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                setSBW();
                initCustomSelects(document);
                bindCharHints();
                const modal = document.getElementById('goalCreateModal');
                if (modal) once(modal, 'transitionend', () => initCustomSelects(modal));
            });
        } else {
            setSBW();
            initCustomSelects(document);
            bindCharHints();
        }

        window.addEventListener('resize', setSBW);
        document.querySelectorAll('.js-sidebar-toggle').forEach(btn=>{
            btn.addEventListener('click', () => setTimeout(setSBW, 260));
        });

        // open/close helpers if ever needed programmatically
        window.__openGoalCreateModal = function(){
            setSBW();
            const m = document.getElementById('goalCreateModal');
            if (m) { m.style.display = 'flex'; initCustomSelects(m); bindCharHints(); }
        };
        window.__closeGoalCreateModal = function(){
            const m = document.getElementById('goalCreateModal');
            if (m) { m.style.display = 'none'; }
        };
    })();
</script>

<style>
    :root { --sbw: 0px; }

    .modal-overlay{
        position: fixed;
        top: 0; bottom: 0; left: 0; right: 0;
        display: none;
        align-items: center;
        justify-content: center;
        background: rgba(0,0,0,.5);
        z-index: 999;
    }
    @media (min-width: 771px){
        .modal-overlay{ left: var(--sbw); right: 0; }
        .modal-content{ width: min(860px, calc(100vw - var(--sbw) - 32px)); }
    }
    .modal-body { overflow: visible; }

    .rf-select { position: relative; display: inline-flex; align-items: center; width: 100%;
        padding: 10px 38px 10px 12px; border: 1px solid #e5e7eb; border-radius: 10px; background:#fff; }
    .rf-select:focus-visible { outline: 0; border-color:#cdb898; box-shadow:0 0 0 3px rgba(205,184,152,.2); }
    .rf-select .rf-select-value { flex:1 1 auto; min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

    .rf-select-hidden { position:absolute !important; opacity:0 !important; pointer-events:none !important; width:0 !important; height:0 !important; }

    .rf-select-caret {
        position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
        width: 18px; height: 18px; pointer-events: none;
        background: url("../img/icons/dropdown.png") no-repeat center / 18px 18px;
        opacity: .9;
    }

    .rf-select-menu{
        position: absolute; left: 0; right: 0; top: calc(100% + 6px); bottom: auto;
        z-index: 1000;
        background:#fff; border:1px solid #e5e7eb; border-radius:10px;
        box-shadow:0 10px 28px rgba(0,0,0,.12);
        max-height: 260px; overflow: auto; display: none;
    }
    .rf-select.open .rf-select-menu{ display:block; }

    .rf-option{ padding:10px 12px; font-size:16px; border-radius:8px; cursor:pointer; color:#2b2b2b; }
    .rf-option:hover{ background:#fbf7f1; }
    .rf-option[aria-selected="true"]{ font-weight:700; }
</style>
