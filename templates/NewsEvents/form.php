<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsEvent $entity
 */

$isEdit = !$entity->isNew();
$this->assign('title', $isEdit ? __('Edit Post') : __('Add Post'));

$backSafe = $this->request->referer(true) ?: ['action' => 'manage'];

// render inside .rf-field so JS can toggle .error
$this->Form->setTemplates([
    'inputContainer'      => '<div class="rf-field">{{content}}</div>',
    'inputContainerError' => '<div class="rf-field error">{{content}}<div class="rf-error">{{error}}</div></div>',
    'error'               => '<div class="rf-error">{{content}}</div>',
]);
?>
<section class="rf-shell container" style="max-width:760px;margin:0 auto;">
    <header class="rf-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin:14px 0;">
        <?= $this->Html->link(
            $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']),
            $backSafe,
            [
                'escape'     => false,
                'class'      => 'rf-back-link',
                'aria-label' => __('Back'),
                'onclick'    => 'if (window.history.length > 1) { history.back(); return false; }'
            ]
        ) ?>
        <h1 class="rf-title" style="margin:0;font-size:1.6rem;font-weight:700;color:#2b2b2b;">
            <?= h($this->fetch('title')) ?>
        </h1>

        <button type="submit" form="neForm" class="btn rf-btn primary" style="min-width:110px;">
            <?= $isEdit ? __('Update') : __('Create') ?>
        </button>
    </header>

    <div class="rf-card" style="background:#fff;border:1px solid #eee;border-radius:16px;padding:1.25rem 1.4rem 1.4rem;">
        <?php
        $allErrors = $entity->getErrors();
        if (!empty($allErrors)): ?>
            <div class="rf-error-summary" style="margin-bottom:12px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:8px 12px;color:#b91c1c;">
                <strong style="display:block;margin-bottom:4px;"><?= __('Please fix the errors below:') ?></strong>
                <ul style="margin:0;padding-left:18px;font-size:.82rem;">
                    <?php foreach ($allErrors as $field => $errs): ?>
                        <?php foreach ($errs as $msg): ?>
                            <li><?= h($msg) ?></li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?= $this->Form->create($entity, [
            'id'         => 'neForm',
            'type'       => 'file',
            'novalidate' => true,
            'class'      => 'rf-form'
        ]) ?>

        <!-- Title -->
        <?= $this->Form->control('title', [
            'label'       => __('Title *'),
            'maxlength'   => 160,
            'required'    => true,
            'pattern'     => '^[^<>]*$',
            'title'       => __('Angle brackets are not allowed.'),
            'class'       => 'rf-input',
            'placeholder' => __('Short headline')
        ]) ?>
        <small class="char-hint" data-for="title"></small>

        <!-- Slug -->
        <?= $this->Form->control('slug', [
            'label'       => __('Slug *'),
            'required'    => true,
            'maxlength'   => 180,
            'pattern'     => '[a-z0-9\-]+',
            'title'       => __('Only a–z, 0–9, and hyphens'),
            'class'       => 'rf-input',
            'placeholder' => __('e.g. spring-program-launch'),
        ]) ?>
        <small class="char-hint" data-for="slug"></small>

        <!-- Type -->
        <?= $this->Form->control('kind', [
            'label'    => __('Type *'),
            'type'     => 'select',
            'options'  => ['news' => __('News'), 'event' => __('Event')],
            'required' => true,
            'empty'    => false,
            'default'  => $entity->kind ?? 'news',
            'class'    => 'rf-input'
        ]) ?>

        <!-- Content -->
        <?= $this->Form->control('body', [
            'label'       => __('Content *'),
            'type'        => 'textarea',
            'rows'        => 10,
            'required'    => true,
            'class'       => 'rf-textarea',
            'maxlength'   => 2000,
            'pattern'     => '^[^<>]*$',
            'title'       => __('Angle brackets are not allowed.'),
            'placeholder' => __('Write the post content…')
        ]) ?>
        <small class="char-hint" data-for="body"></small>

        <?php if (!empty($entity->image_path)): ?>
            <div style="margin:.5rem 0;">
                <img src="/<?= h($entity->image_path) ?>" alt="" style="max-width:240px;border-radius:8px;">
            </div>
        <?php endif; ?>

        <div class="rf-field">
            <label class="rf-label"><?= __('Image (optional)') ?></label>
            <input class="rf-input" type="file" name="image_file" accept="image/*">
            <?php
            $imgErrs = $entity->getError('image_path');
            if (!empty($imgErrs)): ?>
                <div class="rf-error" style="margin-top:4px;"><?= h(reset($imgErrs)) ?></div>
            <?php endif; ?>
        </div>

        <?= $this->Form->control('image_alt', [
            'label'       => __('Image alt text (optional)'),
            'class'       => 'rf-input',
            'maxlength'   => 160,
            'pattern'     => '^[^<>]*$',
            'title'       => __('Angle brackets are not allowed.'),
            'placeholder' => __('Describe the image for accessibility')
        ]) ?>

        <div class="rf-actions" style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:1.2rem;">
            <?= $this->Html->link(
                __('Cancel'),
                $backSafe,
                ['class' => 'btn rf-btn', 'onclick' => 'if (window.history.length > 1) { history.back(); return false; }']
            ) ?>
            <button type="submit" class="btn rf-btn primary">
                <?= $isEdit ? __('Update') : __('Create') ?>
            </button>
        </div>

        <?= $this->Form->end() ?>
    </div>
</section>

<style>
    .rf-label { display:block; font-weight:600; margin-bottom:4px; color:#111827; }
    .rf-input,
    .rf-textarea,
    .rf-form select.rf-input {
        width: 100%;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        min-height: 44px;
        padding: 8px 12px;
        font-size: 1rem;
        background-color: #fff;
    }
    .rf-textarea { min-height: 150px; resize: vertical; }
    #neForm .rf-input:focus,
    #neForm .rf-textarea:focus,
    #neForm select.rf-input:focus {
        outline: none;
        border-color: #d1d5db;
        box-shadow: none;
    }
    #neForm .rf-field.error .rf-input,
    #neForm .rf-field.error .rf-textarea,
    #neForm .rf-field.error select.rf-input,
    #neForm .is-invalid {
        border-color: #b91c1c !important;
        box-shadow: 0 0 0 3px rgba(185, 28, 28, .15);
    }
    #neForm .rf-error {
        margin-top: 4px;
        color: #b91c1c;
        font-size: .78rem;
    }
    #neForm .char-hint {
        display:block;
        margin-top:4px;
        font-size:.78rem;
        color:#6b7280;
    }
    #neForm .char-hint.too-long {
        color:#b91c1c;
        font-weight:500;
    }
    .btn.rf-btn {
        border: none;
        background: #e5e7eb;
        color: #111827;
        padding: 6px 14px;
        border-radius: 9999px;
        cursor: pointer;
        font-weight: 500;
        font-size: .8rem;
    }
    .btn.rf-btn.primary { background: #6b4a1f; color: #fff; }
</style>

<script>
    (function(){
        const form = document.getElementById('neForm');
        if (!form) return;

        const rules = {
            title: {
                required: true,
                max: 160,
                noAngle: true,
                messages: {
                    required: "<?= h(__('Title is required.')) ?>",
                    max: "<?= h(__('Title must be 160 characters or fewer.')) ?>",
                    noAngle: "<?= h(__('Angle brackets are not allowed.')) ?>",
                }
            },
            slug: {
                required: true,
                max: 180,
                pattern: /^[a-z0-9-]+$/,
                messages: {
                    required: "<?= h(__('Slug is required.')) ?>",
                    max: "<?= h(__('Slug must be 180 characters or fewer.')) ?>",
                    pattern: "<?= h(__('Only a–z, 0–9, and hyphens are allowed.')) ?>",
                }
            },
            kind: {
                required: true,
                messages: {
                    required: "<?= h(__('Type is required.')) ?>",
                }
            },
            body: {
                required: true,
                max: 2000,
                noAngle: true,
                messages: {
                    required: "<?= h(__('Content is required.')) ?>",
                    max: "<?= h(__('Content must be 2000 characters or fewer.')) ?>",
                    noAngle: "<?= h(__('Angle brackets are not allowed.')) ?>",
                }
            },
            image_alt: {
                noAngle: true,
                max: 160,
                messages: {
                    noAngle: "<?= h(__('Angle brackets are not allowed.')) ?>",
                    max: "<?= h(__('Image alt text must be 160 characters or fewer.')) ?>",
                }
            }
        };

        const dirty = Object.create(null);

        function getWrapper(el) {
            return el.closest('.rf-field') || el.parentElement || el;
        }

        function clearError(el) {
            el.classList.remove('is-invalid');
            const wrap = getWrapper(el);
            if (!wrap) return;
            wrap.classList.remove('error');
            wrap.querySelectorAll('.rf-error.__js').forEach(n => n.remove());
        }

        function addError(el, message) {
            el.classList.add('is-invalid');
            const wrap = getWrapper(el);
            if (!wrap) return;
            wrap.classList.add('error');
            wrap.querySelectorAll('.rf-error.__js').forEach(n => n.remove());
            const div = document.createElement('div');
            div.className = 'rf-error __js';
            div.textContent = message || '<?= h(__('Please fix this field.')) ?>';
            wrap.appendChild(div);
        }

        function validate(el) {
            const r = rules[el.name];
            if (!r) return null;
            const val = (el.value || '').trim();

            if (r.required && !val) return r.messages.required;
            if (r.max && val.length > r.max) return r.messages.max;
            if (r.noAngle && /[<>]/.test(val)) return r.messages.noAngle;
            if (r.pattern && val && !r.pattern.test(val)) return r.messages.pattern;
            return null;
        }

        function updateCharHint(el) {
            const max = parseInt(el.getAttribute('maxlength') || '0', 10);
            if (!max) return;
            const hint = form.querySelector('.char-hint[data-for="'+el.name+'"]');
            if (!hint) return;
            if (el.value.length > max) el.value = el.value.slice(0, max);
            const remaining = max - el.value.length;
            hint.textContent = remaining + ' <?= h(__('characters remaining')) ?>';
            hint.classList.toggle('too-long', remaining < 0);
        }

        Object.keys(rules).forEach(function(name){
            const el = form.querySelector('[name="'+name+'"]');
            if (!el) return;

            if (el.hasAttribute('maxlength')) {
                ['input','change','keyup','paste'].forEach(evt => {
                    el.addEventListener(evt, () => updateCharHint(el));
                });
                updateCharHint(el);
            }

            el.addEventListener('focus', function(){
                dirty[name] = true;
                const msg = validate(el);
                if (msg) addError(el, msg); else clearError(el);
            });

            el.addEventListener('input', function(){
                if (!dirty[name]) return;
                const msg = validate(el);
                if (msg) addError(el, msg); else clearError(el);
            });

            el.addEventListener('change', function(){
                dirty[name] = true;
                const msg = validate(el);
                if (msg) addError(el, msg); else clearError(el);
            });

            el.addEventListener('blur', function(){
                if (!dirty[name]) return;
                const msg = validate(el);
                if (msg) addError(el, msg); else clearError(el);
            });
        });

        form.addEventListener('submit', function(e){
            let bad = false;
            Object.keys(rules).forEach(function(name){
                const el = form.querySelector('[name="'+name+'"]');
                if (!el) return;
                dirty[name] = true;
                const msg = validate(el);
                if (msg) {
                    addError(el, msg);
                    if (!bad) el.focus();
                    bad = true;
                } else {
                    clearError(el);
                }
            });
            if (bad) e.preventDefault();
        });
    })();
</script>
