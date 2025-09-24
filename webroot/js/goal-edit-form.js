(function () {
    function clearFieldErrors(scope){
        scope.querySelectorAll('.rf-field').forEach(w=>{
            w.classList.remove('error');
            w.querySelectorAll('.rf-error').forEach(e=>e.remove());
        });
    }
    function showFieldError(container, inputId, msg){
        const input = container.querySelector('#' + CSS.escape(inputId));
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
    function hasDisallowedHTML(s){
        if (typeof s !== 'string') return false;
        return /<[^>]*>/.test(s);
    }

    function initCounters(container, form){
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
    }

    function initDateClamp(form){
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
    }

    // Expose a single init you can call after injecting the element HTML
    window.initGoalEditForm = function initGoalEditForm(container){
        const root = (container && container.querySelector('#goalEditModalContent')) || document;
        const form = root.querySelector('#goalEditForm');
        if (!form) return;

        initCounters(root, form);
        initDateClamp(form);

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearFieldErrors(form);

            const t = (root.querySelector('#goal-edit-title')?.value || '').trim();
            const d = (root.querySelector('#goal-edit-description')?.value || '').trim();
            if (hasDisallowedHTML(t)) { showFieldError(root, 'goal-edit-title', 'HTML is not allowed in title.'); return; }
            if (d && hasDisallowedHTML(d)) { showFieldError(root, 'goal-edit-description', 'HTML is not allowed in description.'); return; }

            const token = form.querySelector('input[name="_csrfToken"]')?.value;
            try {
                const res = await fetch(form.action, {
                    method: form.method || 'POST',
                    headers: {
                        'X-Requested-With':'XMLHttpRequest',
                        'Accept':'application/json',
                        ...(token ? {'X-CSRF-Token': token} : {})
                    },
                    body: new FormData(form)
                });

                if (res.status === 403 || res.status === 400) {
                    showFieldError(root,'goal-edit-title','Blocked: input contains disallowed HTML or scripts.');
                    return;
                }
                if (res.status === 422) {
                    let payload = null; try { payload = await res.json(); } catch {}
                    if (payload && payload.errors) {
                        Object.entries(payload.errors).forEach(([field, issues])=>{
                            const inputId = mapFieldId(field);
                            const msgs = Array.isArray(issues) ? issues : Object.values(issues || {});
                            const first = String(msgs[0] || 'Invalid value.');
                            if (inputId) showFieldError(root, inputId, first);
                        });
                    } else {
                        showFieldError(root,'goal-edit-title', await res.text());
                    }
                    return;
                }

                if (res.ok && (res.headers.get('content-type')||'').includes('application/json')) {
                    const data = await res.json();
                    if (data.success) {
                        if (typeof window.closeGoalEditModal === 'function') window.closeGoalEditModal();
                        setTimeout(()=>{
                            try {
                                window.dispatchEvent(new CustomEvent('ndisgoal:flash',{detail:{type:'success',message:'The goal has been updated.'}}));
                                window.dispatchEvent(new CustomEvent('ndisgoal:updated',{detail:{id:data.id}}));
                            } catch(_) {}
                            if (typeof window.refreshGoalsList === 'function') window.refreshGoalsList(); else location.reload();
                        }, 60);
                        return;
                    }
                }

                if (!res.ok) {
                    showFieldError(root,'goal-edit-title','Unexpected error. Please try again.');
                }
            } catch(err){
                console.error(err);
                showFieldError(root,'goal-edit-title','Network error. Please try again.');
            }
        });
    };
})();
