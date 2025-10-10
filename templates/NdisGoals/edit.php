<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 * @var array $backUrl
 */
?>
<?php
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();
$tomorrow = FrozenDate::tomorrow()->format('Y-m-d');

$this->assign('title', __('Edit NDIS Goal'));

$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'label'               => '<label class="rf-label"{{attrs}}>{{text}}</label>',
    'input'               => '<input class="rf-input{{class}}" type="{{type}}" name="{{name}}" id="{{id}}"{{attrs}}/>',
    'textarea'            => '<textarea class="rf-textarea{{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{value}}</textarea>',
    'select'              => '<select class="rf-input{{class}}" name="{{name}}" id="{{id}}"{{attrs}}>{{content}}</select>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);
?>

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backUrl ?? ['action' => 'index'],
            ['escape' => false, 'class' => 'rf-back-link']
        ) ?>
        <h1 class="rf-title"><?= __('Edit goal') ?></h1>
        <button type="submit" form="goalForm" class="btn rf-btn primary"><?= __('Save changes') ?></button>
    </header>

    <div class="rf-card">
        <?= $this->Form->create($ndisGoal, ['id' => 'goalForm', 'novalidate' => true]) ?>

        <!-- Title -->
        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('title', [
                    'type'        => 'text',
                    'label'       => false,
                    'placeholder' => __('E.g. Improve swimming skills'),
                    'class'       => 'rf-input',
                    'maxlength'   => 50,
                    'required'    => true,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                ]) ?>
                <!-- NOTE: data-for now matches the INPUT's id, which is 'title' -->
                <small class="char-hint" data-for="title"></small>
            </div>
        </div>

        <!-- Description -->
        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('description', __('Description'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('description', [
                    'type'        => 'textarea',
                    'label'       => false,
                    'rows'        => 4,
                    'placeholder' => __('Add more details…'),
                    'class'       => 'rf-textarea',
                    'maxlength'   => 200,
                ]) ?>
                <small class="char-hint" data-for="description"></small>
            </div>
        </div>

        <!-- Status / Target date / Difficulty -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-4">
                <?= $this->Form->label('status', __('Status*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('status', [
                    'type'    => 'select',
                    'label'   => false,
                    'options' => [
                        'planned'     => __('Not Started'),
                        'in_progress' => __('In Progress'),
                        'on_hold'     => __('On Hold'),
                        'completed'   => __('Completed'),
                    ],
                    'class'   => 'rf-input',
                    'required'=> true,
                ]) ?>
            </div>

            <div class="rf-col rf-col-4">
                <?= $this->Form->label('target_date', __('Target date'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('target_date', [
                    'type'  => 'date',
                    'label' => false,
                    'empty' => true,
                    'min'   => $tomorrow,
                    'class' => 'rf-input'
                ]) ?>
            </div>

            <div class="rf-col rf-col-4">
                <?= $this->Form->label('difficulty', __('Difficulty*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->select('difficulty', [
                    'easy'   => __('Easy'),
                    'medium' => __('Medium'),
                    'hard'   => __('Hard'),
                ], ['class' => 'rf-input', 'required' => true]) ?>
            </div>
        </div>

        <!-- Participant: locked on edit -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-12">
                <?= $this->Form->hidden('participant_id', ['value' => (int)$ndisGoal->participant_id]) ?>
                <div class="rf-locked">
                    <?php
                        $p = $ndisGoal->get('participant');
                        $name = $p ? trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) : '';
                        $label = $name !== '' ? $name : ('#' . (int)$ndisGoal->participant_id);
                    ?>
                    <strong><?= h($label) ?></strong>
                    <span class="muted">#<?= (int)$ndisGoal->participant_id ?></span>
                </div>
            </div>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(__('Cancel'), $backUrl ?? ['action' => 'index'], ['class' => 'btn rf-btn']) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Save changes') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>

<script>
    (function(){
        const form = document.getElementById('goalForm');
        if (!form) return;

        function cssEscapeSafe(s){
            try { return CSS && CSS.escape ? CSS.escape(s) : s.replace(/["\\]]/g,"\\$&"); }
            catch(e){ return s; }
        }

        function updateCharHint(el){
            const key = el.getAttribute('id') || el.getAttribute('name') || '';
            const max = parseInt(el.getAttribute('maxlength') || el.maxLength || '0', 10);
            if (!key || !max) return;

            const hint = form.querySelector(`.char-hint[data-for="${cssEscapeSafe(key)}"]`);
            if (!hint) return;

            if (el.value.length > max) el.value = el.value.slice(0, max);
            const remaining = max - el.value.length;
            hint.textContent = `${remaining} characters remaining`;
            hint.classList.toggle('too-long', remaining < 0);
        }

        form.querySelectorAll('input[maxlength], textarea[maxlength]').forEach(el=>{
            ['input','paste','change'].forEach(evt=>el.addEventListener(evt, ()=>updateCharHint(el)));
            updateCharHint(el);
        });

        const td = form.querySelector('input[name="target_date"]');
        if (td) {
            td.setAttribute('max', '9999-12-31');
            function clampYearTo4(el){
                let v = el.value; if (!v) return;
                if (/[\/.]/.test(v)) {
                    const m = v.match(/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4,})$/);
                    if (m) {
                        const d=m[1].padStart(2,'0');
                        const mo=m[2].padStart(2,'0');
                        const y=m[3].slice(0,4);
                        el.value = `${y}-${mo}-${d}`;
                        return;
                    }
                    el.value = v.replace(/([\/.])(\d{4})\d+$/, '$1$2');
                    return;
                }
                if (v.includes('-')) {
                    el.value = v.replace(
                        /^(\d{4,})-(\d{1,2})-(\d{1,2})$/,
                        (m,y,mo,d)=>`${y.slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`
                    );
                    return;
                }
                el.value = v.replace(/(\d{4})\d+/, '$1');
            }
            ['input','blur','change'].forEach(evt=>td.addEventListener(evt, ()=>clampYearTo4(td)));
            form.addEventListener('submit', ()=>clampYearTo4(td));
        }

        form.addEventListener('submit', async (e)=>{
            e.preventDefault();

            const token = form.querySelector('input[name="_csrfToken"]')?.value;
            try {
                const res = await fetch(form.action, {
                    method: form.method || 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(token ? {'X-CSRF-Token': token} : {})
                    },
                    body: new FormData(form)
                });

                const ct = res.headers.get('content-type') || '';
                if (ct.includes('application/json')) {
                    const data = await res.json();
                    if (data.success) {
                        window.dispatchEvent(new CustomEvent('ndisgoal:updated', { detail: data }));
                        if (typeof closeGoalEditModal === 'function') closeGoalEditModal();
                        return;
                    } else {
                        alert(data.message || 'Validation failed');
                        return;
                    }
                }

                location.reload();

            } catch(err) {
                console.error(err);
                alert('Unexpected error while saving goal');
            }
        });
    })();
</script>
