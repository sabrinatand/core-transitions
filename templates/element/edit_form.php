<?php
// ============================================================================
// File: templates/NdisGoals/edit_form.php   (popup partial; AJAX-submit)
// ============================================================================
use Cake\I18n\FrozenDate;
/** Popup Edit form (with live character counters + 4-digit year clamp) */
$today = FrozenDate::today();
?>

<div id="goalEditModalContent"><!-- wrapper so we can replace this block on 422 -->
    <?= $this->Form->create($ndisGoal, [
        'url'       => ['action' => 'edit', $ndisGoal->id],
        'class'     => 'rf-form',
        'id'        => 'goalEditForm',
        'novalidate'=> true,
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
        <?= $this->Form->control('status', [
            'type'    => 'select',
            'id'      => 'goal-edit-status',
            'label'   => false,
            'class'   => 'rf-input',
            'required'=> true,
            'options' => [
                'planned'     => __('Not Started'),
                'in_progress' => __('In Progress'),
                'on_hold'     => __('On Hold'),
                'completed'   => __('Completed'),
            ],
        ]) ?>
    </div>

    <div class="rf-field">
        <?= $this->Form->label('target_date', __('Target Date'), ['class' => 'rf-label', 'for' => 'goal-edit-target-date']) ?>
        <?= $this->Form->control('target_date', [
            'type'  => 'date',
            'id'    => 'goal-edit-target-date',
            'label' => false,
            'empty' => true,
            // no min on edit to permit historical fixes
            'class' => 'rf-input',
        ]) ?>
    </div>

    <div class="rf-field">
        <?= $this->Form->label('difficulty', __('Difficulty*'), ['class' => 'rf-label', 'for' => 'goal-edit-difficulty']) ?>
        <?= $this->Form->control('difficulty', [
            'type'    => 'select',
            'id'      => 'goal-edit-difficulty',
            'label'   => false,
            'class'   => 'rf-input',
            'required'=> true,
            'options' => ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'],
        ]) ?>
    </div>

    <div class="rf-actions">
        <button type="submit" class="btn rf-btn primary"><?= __('Save Changes') ?></button>
        <button type="button" class="btn rf-btn" onclick="closeGoalEditModal()"><?= __('Cancel') ?></button>
    </div>

    <?= $this->Form->end() ?>
</div>

<script>
    (function(){
        const container = document.getElementById('goalEditModalContent');
        const form = document.getElementById('goalEditForm');
        if (!form || !container) return;

        // --- helpers ---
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
            if (!wrap) return;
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

        // --- character counters (unchanged) ---
        function cssEscapeSafe(s){ try { return CSS && CSS.escape ? CSS.escape(s) : s.replace(/["\\]]/g, "\\$&"); } catch(e){ return s; } }
        function updateCharHint(el){
            const key = el.id || '';
            const max = parseInt(el.getAttribute('maxlength') || el.maxLength || '0', 10);
            if (!key || !max) return;
            const hint = form.querySelector(`.char-hint[data-for="${cssEscapeSafe(key)}"]`);
            if (!hint) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            hint.textContent = `${max - el.value.length} characters remaining`;
        }
        form.querySelectorAll('input[maxlength], textarea[maxlength]').forEach(el=>{
            ['input','paste','change'].forEach(evt=>el.addEventListener(evt, ()=>updateCharHint(el)));
            updateCharHint(el);
        });

        // --- 4-digit year clamp (unchanged) ---
        const td = form.querySelector('#goal-edit-target-date');
        if (td) {
            td.setAttribute('max', '9999-12-31');
            function clampYearTo4(el){
                let v = el.value; if (!v) return;
                if (/[\\/.]/.test(v)) {
                    const m = v.match(/^(\\d{1,2})[\\/.](\\d{1,2})[\\/.](\\d{4,})$/);
                    if (m) { const d=m[1].padStart(2,'0'); const mo=m[2].padStart(2,'0'); const y=m[3].slice(0,4); el.value = `${y}-${mo}-${d}`; return; }
                    el.value = v.replace(/([\\/.])(\\d{4})\\d+$/, '$1$2'); return;
                }
                if (v.includes('-')) {
                    el.value = v.replace(/^(\\d{4,})-(\\d{1,2})-(\\d{1,2})$/, (m,y,mo,d)=>`${y.slice(0,4)}-${String(mo).padStart(2,'0')}-${String(d).padStart(2,'0')}`);
                    return;
                }
                el.value = v.replace(/(\\d{4})\\d+/, '$1');
            }
            td.addEventListener('input', ()=>clampYearTo4(td));
            td.addEventListener('blur',  ()=>clampYearTo4(td));
            td.addEventListener('change',()=>clampYearTo4(td));
            form.addEventListener('submit',()=>clampYearTo4(td));
        }

        // --- AJAX submit (JSON on error) ---
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearFieldErrors(form);

            const token = form.querySelector('input[name="_csrfToken"]')?.value;
            const res   = await fetch(form.action, {
                method: form.method || 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(token ? {'X-CSRF-Token': token} : {}),
                },
                body: new FormData(form),
            });

            // 422 => validation errors as JSON
            if (res.status === 422) {
                let payload = null;
                try { payload = await res.json(); } catch { /* fallback below */ }
                if (payload && payload.errors) {
                    Object.entries(payload.errors).forEach(([field, issues]) => {
                        const inputId = mapFieldId(field);
                        // issues can be {rule: "msg", ...} or [{...}]
                        const messages = Array.isArray(issues) ? issues : Object.values(issues || {});
                        const firstMsg = String(messages[0] || 'Invalid value.');
                        if (inputId) showFieldError(inputId, firstMsg);
                    });
                } else {
                    // fallback: show raw text
                    const text = await res.text();
                    showFieldError(mapFieldId('title') || 'goal-edit-title', text); // park under title
                }
                return;
            }

            // Success => close modal & refresh
            if (res.ok && res.headers.get('content-type')?.includes('application/json')) {
                const data = await res.json();
                if (data.success) {
                    try { window.dispatchEvent(new CustomEvent('ndisgoal:updated', { detail: { id: data.id } })); } catch(_){}
                    if (typeof closeGoalEditModal === 'function') closeGoalEditModal();
                    if (typeof refreshGoalsList === 'function') refreshGoalsList(); else location.reload();
                    return;
                }
            }

            // Unexpected: dump server text into the modal for visibility
            const txt = await res.text();
            showFieldError(mapFieldId('title') || 'goal-edit-title', txt);
        });
    })();
</script>

