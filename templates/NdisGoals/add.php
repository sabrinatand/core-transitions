<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var \Cake\Collection\CollectionInterface|string[] $participants
 * @var \App\Model\Entity\Participant|null $lockedParticipant
 * @var array $backUrl
 */
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();

$this->assign('title', __('Add NDIS Goal'));

/**
 * Form templates (unchanged styling, just explicit):
 */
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

<section class="rf-shell container">
    <header class="rf-header">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backUrl ?? ['action' => 'index'],
            ['escape' => false, 'class' => 'rf-back-link']
        ) ?>
        <h1 class="rf-title"><?= __('New goal') ?></h1>
        <button type="submit" form="goalForm" class="btn rf-btn primary"><?= __('Create') ?></button>
    </header>

    <div class="rf-card">
        <!-- novalidate: keep client validation consistent with server + our JS -->
        <?= $this->Form->create($ndisGoal, ['id' => 'goalForm', 'novalidate' => true]) ?>

        <!-- Title -->
        <div class="rf-row">
            <div class="rf-col rf-col-12">
                <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label']) ?>
                <?= $this->Form->control('title', [
                    'type'        => 'text',
                    'label'       => false,            // we rendered label above
                    'placeholder' => __('E.g. Improve swimming skills'),
                    'class'       => 'rf-input',
                    'maxlength'   => 100,
                    'required'    => true,
                    'pattern'     => '^[^<>]*$',
                    'title'       => __('Angle brackets are not allowed.'),
                    'spellcheck'  => 'true',
                ]) ?>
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
                    'label' => false,        // <-- make sure this is false
                    'empty' => true,
                    'min'   => $today->format('Y-m-d'),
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

        <!-- Participant -->
        <div class="rf-row rf-gap">
            <div class="rf-col rf-col-12">
                <?php if (!empty($lockedParticipant)): ?>
                    <?= $this->Form->hidden('participant_id', ['value' => $lockedParticipant->id]) ?>
                    <div class="rf-locked">
                        <strong><?= h($lockedParticipant->first_name . ' ' . $lockedParticipant->last_name) ?></strong>
                        <span class="muted">#<?= (int)$lockedParticipant->id ?></span>
                    </div>
                <?php else: ?>
                    <?= $this->Form->label('participant_id', __('Participant*'), ['class' => 'rf-label']) ?>
                    <?= $this->Form->control('participant_id', [
                        'type'    => 'select',
                        'label'   => false,
                        'options' => $participants,
                        'empty'   => __('Select participant'),
                        'class'   => 'rf-input',
                        'required'=> true,
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="rf-actions">
            <?= $this->Html->link(__('Cancel'), $backUrl ?? ['action' => 'index'], ['class' => 'btn rf-btn']) ?>
            <button type="submit" class="btn rf-btn primary"><?= __('Create') ?></button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>

<!-- Small helpers for live character counter + 4-digit year clamp -->
<style>
    .char-hint { display:block; margin-top:4px; font-size:.85rem; opacity:.8 }
    .char-hint.too-long { color:#b00020; opacity:1 }
</style>

<script>
    (function(){
        const form = document.getElementById('goalForm');
        const td   = document.querySelector('input[name="target_date"]');
        if (!td) return;

        // Optional: give the browser a hard upper bound (won’t stop typing, but helps validity)
        td.setAttribute('max', '9999-12-31');

        function clampYearTo4(el){
            if (!el) return;
            let v = el.value;
            if (!v) return;

            // Case 1: user/UA shows dd/mm/yyyy or dd.mm.yyyy while typing
            if (/[\/.]/.test(v)) {
                // If full pattern is there, normalize to yyyy-mm-dd and clamp year
                const m = v.match(/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4,})$/);
                if (m) {
                    const d  = m[1].padStart(2,'0');
                    const mo = m[2].padStart(2,'0');
                    const y  = m[3].slice(0, 4);        // <-- clamp to 4
                    el.value = `${y}-${mo}-${d}`;       // assign valid date format
                    return;
                }
                // Partial typing: if there’s a run of >4 digits at the end, trim it
                el.value = v.replace(/([\/.])(\d{4})\d+$/, '$1$2');
                return;
            }

            // Case 2: standard yyyy-mm-dd (what the control actually wants)
            if (v.includes('-')) {
                el.value = v.replace(
                    /^(\d{4,})-(\d{1,2})-(\d{1,2})$/,
                    (m, y, mo, d) => `${y.slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`
                );
                return;
            }

            // Case 3: free text (some browsers while mid-edit) – trim any 5+ digit run to 4
            el.value = v.replace(/(\d{4})\d+/, '$1');
        }

        // Keep clamping during typing and when committing the value
        td.addEventListener('input',  () => clampYearTo4(td));
        td.addEventListener('blur',   () => clampYearTo4(td));
        td.addEventListener('change', () => clampYearTo4(td));

        // Safety net: clamp just before submit too
        if (form) {
            form.addEventListener('submit', () => clampYearTo4(td));
        }
    })();
</script>
