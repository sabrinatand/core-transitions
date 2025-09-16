<?php
/**
 * File: templates/NdisGoals/edit_form.php
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 */
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();
?>

<div id="goalEditModalContent">
    <?= $this->Form->create($ndisGoal, [
        'url'        => ['action' => 'edit', $ndisGoal->id],
        'class'      => 'rf-form',
        'id'         => 'goalEditForm',
        'novalidate' => true,
    ]) ?>

    <div class="rf-field">
        <?= $this->Form->label('title', __('Title*'), ['class' => 'rf-label', 'for' => 'goal-edit-title']) ?>
        <?= $this->Form->control('title', [
            'type'        => 'text',
            'label'       => false,
            'id'          => 'goal-edit-title',
            'class'       => 'rf-input',
            'maxlength'   => 100,
            'required'    => true,
            // Client guard against < and >
            'pattern'     => '^[^<>]*$',
            'title'       => __('Angle brackets are not allowed.'),
            'spellcheck'  => 'true',
            'placeholder' => __('E.g. Improve swimming skills'),
        ]) ?>
        <small class="char-hint" data-for="goal-edit-title"></small>
    </div>

    <div class="rf-field">
        <?= $this->Form->label('description', __('Description'), ['class' => 'rf-label', 'for' => 'goal-edit-description']) ?>
        <?= $this->Form->control('description', [
            'type'        => 'textarea',
            'label'       => false,
            'id'          => 'goal-edit-description',
            'class'       => 'rf-textarea',
            'rows'        => 4,
            'maxlength'   => 200,
            'placeholder' => __('Add more details…'),
        ]) ?>
        <small class="char-hint" data-for="goal-edit-description"></small>
    </div>

    <div class="rf-field">
        <?= $this->Form->label('status', __('Status*'), ['class' => 'rf-label', 'for' => 'goal-edit-status']) ?>
        <div class="rf-select-wrapper">
            <?= $this->Form->control('status', [
                'type'     => 'select',
                'id'       => 'goal-edit-status',
                'label'    => false,
                'class'    => 'rf-input',
                'required' => true,
                'options'  => [
                    'planned'     => __('Not Started'),
                    'in_progress' => __('In Progress'),
                    'on_hold'     => __('On Hold'),
                    'completed'   => __('Completed'),
                ],
            ]) ?>
            <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" aria-hidden="true" />
        </div>
    </div>


    <div class="rf-field">
        <?= $this->Form->label('target_date', __('Target Date'), ['class' => 'rf-label', 'for' => 'goal-edit-target-date']) ?>
        <?= $this->Form->control('target_date', [
            'type'  => 'date',
            'id'    => 'goal-edit-target-date',
            'label' => false,
            'empty' => true, // allow historical edits
            'class' => 'rf-input',
        ]) ?>
    </div>

    <div class="rf-field">
        <?= $this->Form->label('difficulty', __('Difficulty*'), ['class' => 'rf-label', 'for' => 'goal-edit-difficulty']) ?>
        <div class="rf-select-wrapper">
            <?= $this->Form->control('difficulty', [
                'type'     => 'select',
                'id'       => 'goal-edit-difficulty',
                'label'    => false,
                'class'    => 'rf-input',
                'required' => true,
                'options'  => ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'],
            ]) ?>
            <img src="<?= $this->Url->image('down-arrow.png') ?>" alt="" class="rf-select-icon" aria-hidden="true" />
        </div>
    </div>


    <div class="rf-actions">
        <button type="submit" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
        <button type="button"
                class="btn rf-btn"
                data-close-modal="goalEditModal"
                onclick="if (typeof closeGoalEditModal==='function') closeGoalEditModal();">
            <?= __('Cancel') ?>
        </button>
    </div>

    <?= $this->Form->end() ?>
</div>

<style>
    .rf-form input,
    .rf-form textarea,
    .rf-form select { background:#fff; background-image:none; background-repeat:no-repeat; }
    .rf-form .rf-input,
    .rf-form .rf-textarea,
    .rf-form select { border:1px solid #e5e7eb; border-radius:10px; padding:8px 12px; font-size:1.5rem; color:#111827; width:100%; box-sizing:border-box; }
    .rf-form .rf-textarea { min-height:120px; resize:vertical; }
    .rf-field { margin-bottom:14px; }
    .rf-actions { display:flex; gap:10px; margin-top:16px; }
    .rf-form select { appearance:none; padding-right:2rem; }
    .rf-form input:focus, .rf-form textarea:focus, .rf-form select:focus {
        outline:0; border-color:#7c3aed; box-shadow:0 0 0 3px rgba(124,58,237,.15);
    }
    .rf-error { color:#b91c1c; margin-top:6px; font-size:1.3rem; }
    .rf-field.error .rf-input, .rf-field.error .rf-textarea, .rf-field.error select { border-color:#b91c1c; }
    .char-hint { display:block; margin-top:4px; font-size:1.2rem; color:#6b7280; }
</style>

<script>
    (function(){
        const form = document.getElementById('goalEditForm');
        if (!form) return;

        function clearFieldErrors(scope){
            scope.querySelectorAll('.rf-field').forEach(w=>{
                w.classList.remove('error');
                w.querySelectorAll('.rf-error').forEach(e=>e.remove());
            });
        }
        function showFieldError(inputId, msg){
            const input = document.getElementById(inputId);
            if (!input) return;
            const wrap = input.closest('.rf-field') || input.parentElement;
            wrap.classList.add('error');
            const div = document.createElement('div');
            div.className = 'rf-error';
            div.textContent = msg;
            wrap.appendChild(div);
        }
        function mapFieldId(field){
            switch(field){
                case 'title': return 'goal-edit-title';
                case 'description': return 'goal-edit-description';
                case 'status': return 'goal-edit-status';
                case 'target_date': return 'goal-edit-target-date';
                case 'difficulty': return 'goal-edit-difficulty';
                default: return null;
            }
        }

        // Simple client-side guard so users see feedback even before the server blocks.
        function hasDisallowedHTML(s){
            if (typeof s !== 'string') return false;
            // flags on angle brackets or any <tag> including <script>
            return /<[^>]*>/.test(s);
        }

        // Character counters (unchanged)
        (function initCounters(){
            function cssEscapeSafe(s){ try { return CSS && CSS.escape ? CSS.escape(s) : s.replace(/["\\]]/g,"\\$&"); } catch(e){ return s; } }
            function updateCharHint(el){
                const max = parseInt(el.getAttribute('maxlength') || el.maxLength || '0', 10);
                if (!max) return;
                const hint = form.querySelector(`.char-hint[data-for="${cssEscapeSafe(el.id)}"]`);
                if (!hint) return;
                if (el.value.length > max) el.value = el.value.slice(0, max);
                hint.textContent = `${max - el.value.length} characters remaining`;
            }
            form.querySelectorAll('input[maxlength], textarea[maxlength]').forEach(el=>{
                ['input','paste','change'].forEach(evt=>el.addEventListener(evt, ()=>updateCharHint(el)));
                updateCharHint(el);
            });
        })();

        // 4-digit year clamp (unchanged)
        (function initDateClamp(){
            const td = form.querySelector('#goal-edit-target-date');
            if (!td) return;
            td.setAttribute('max', '9999-12-31');
            function clampYearTo4(el){
                let v = el.value; if (!v) return;
                if (/[\/.]/.test(v)) {
                    const m = v.match(/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4,})$/);
                    if (m) { const d=m[1].padStart(2,'0'); const mo=m[2].padStart(2,'0'); const y=m[3].slice(0,4); el.value = `${y}-${mo}-${d}`; return; }
                    el.value = v.replace(/([\/.])(\d{4})\d+$/, '$1$2'); return;
                }
                if (v.includes('-')) {
                    el.value = v.replace(/^(\d{4,})-(\d{1,2})-(\d{1,2})$/, (m,y,mo,d)=>`${y.slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`);
                    return;
                }
                el.value = v.replace(/(\d{4})\d+/, '$1');
            }
            ['input','blur','change'].forEach(evt=>td.addEventListener(evt, ()=>clampYearTo4(td)));
            form.addEventListener('submit', ()=>clampYearTo4(td));
        })();

        // AJAX submit with robust error handling
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearFieldErrors(form);

            // 0) Local guard so users see a message instantly
            const titleVal = (document.getElementById('goal-edit-title')?.value || '').trim();
            const descVal  = (document.getElementById('goal-edit-description')?.value || '').trim();
            if (hasDisallowedHTML(titleVal)) {
                showFieldError('goal-edit-title', 'HTML is not allowed in title.');
                return;
            }
            if (descVal && hasDisallowedHTML(descVal)) {
                showFieldError('goal-edit-description', 'HTML is not allowed in description.');
                return;
            }

            const token = form.querySelector('input[name="_csrfToken"]')?.value;

            try {
                const res = await fetch(form.action, {
                    method: form.method || 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json', // avoid HTML exception pages
                        ...(token ? {'X-CSRF-Token': token} : {}),
                    },
                    body: new FormData(form),
                });

                // 1) Server-side blocks (middleware or policy)
                if (res.status === 403 || res.status === 400) {
                    showFieldError('goal-edit-title', 'Blocked: input contains disallowed HTML or scripts.');
                    return;
                }

                // 2) Validation errors
                if (res.status === 422) {
                    let payload = null;
                    try { payload = await res.json(); } catch {}
                    if (payload && payload.errors) {
                        Object.entries(payload.errors).forEach(([field, issues]) => {
                            const inputId = mapFieldId(field);
                            const messages = Array.isArray(issues) ? issues : Object.values(issues || {});
                            const firstMsg = String(messages[0] || 'Invalid value.');
                            if (inputId) showFieldError(inputId, firstMsg);
                        });
                    } else {
                        showFieldError('goal-edit-title', await res.text());
                    }
                    return;
                }

                // 3) Success → close modal, show page flash, refresh list
                if (res.ok && (res.headers.get('content-type') || '').includes('application/json')) {
                    const data = await res.json();
                    if (data.success) {
                        if (typeof closeGoalEditModal === 'function') closeGoalEditModal();
                        setTimeout(() => {
                            try {
                                window.dispatchEvent(new CustomEvent('ndisgoal:flash', {
                                    detail: { type: 'success', message: 'The goal has been updated.' }
                                }));
                                window.dispatchEvent(new CustomEvent('ndisgoal:updated', { detail: { id: data.id } }));
                            } catch(_) {}
                            if (typeof refreshGoalsList === 'function') refreshGoalsList(); else location.reload();
                        }, 60);
                        return;
                    }
                }

                // 4) Any other non-2xx
                if (!res.ok) {
                    showFieldError('goal-edit-title', 'Unexpected error. Please try again.');
                    return;
                }
            } catch (err) {
                // 5) Network/fetch error
                console.error(err);
                showFieldError('goal-edit-title', 'Network error. Please try again.');
            }
        });
    })();
</script>
