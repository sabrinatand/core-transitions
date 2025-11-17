<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */

use Cake\Routing\Router;

$this->assign('title', h($progressUpdate->title ?: __('Shift Note')));

$backParam = (string)($this->getRequest()->getQuery('back') ?? '');
$fallbackIndexAbs = Router::url(['controller' => 'Activities', 'action' => 'index'], true);

if ($backParam !== '') {
    if (!preg_match('#^https?://#i', $backParam)) {
        $backParam = Router::url($backParam, true);
    }
}

$ref = (string)$this->request->referer(true);
$backResolvedAbs = $backParam !== ''
    ? $backParam
    : ($ref !== '' ? (preg_match('#^https?://#i', $ref) ? $ref : Router::url($ref, true)) : $fallbackIndexAbs);


$editUrl = Router::url([
    'action' => 'edit',
    $progressUpdate->id,
    '?' => array_filter([
        'modal' => 1,
        'back'  => $backParam,
    ]),
], true);

$identity = $this->request->getAttribute('identity');
$role = strtolower((string)($identity?->get('role') ?? ''));
$showEdit = in_array($role, ['admin', 'supportworker'], true); // hide for participants (and others)


$fmt = function($v){ return $v === null || $v === '' ? '—' : (string)$v; };
?>
<section class="pul-shell container">
    <!-- Header with smart back -->
    <header class="pul-head" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <a
                href="<?= h($backResolvedAbs) ?>"
                class="rf-back-link"
                aria-label="<?= h(__('Back')) ?>"
                id="puSmartBackTop"
                data-smart-back="1"
                data-fallback="<?= h($fallbackIndexAbs) ?>"
                data-explicit-back="<?= h($backParam) ?>"
                title="<?= h(__('Back')) ?>"
            >
                <?= $this->Html->image('back.png', ['alt' => __('Back'), 'class' => 'rf-back-icon']) ?>
            </a>

            <h1 class="pul-title" style="margin:0;">
                <?= h($progressUpdate->title ?: __('Shift Note')) ?>
            </h1>
        </div>

        <div class="pul-actions" style="display:flex;gap:8px;">
            <?php if ($showEdit): ?>
                <a
                    href="<?= h($editUrl) ?>"
                    class="btn rf-btn primary js-open-shiftnote-edit"
                    aria-haspopup="dialog"
                ><?= __('Edit') ?></a>
            <?php endif; ?>
        </div>
    </header>

    <div class="pul-grid">
        <!-- Participant & Account -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Details') ?></h4>
            <div class="pul-info">
                <p><strong><?= __('Participant: ') ?></strong>
                    <?= $progressUpdate->participant ? $this->Html->link(
                        h(trim(($progressUpdate->participant->first_name ?? '') . ' ' . ($progressUpdate->participant->last_name ?? ''))),
                        ['controller' => 'Participants', 'action' => 'view', $progressUpdate->participant->id]
                    ) : __('Not Available') ?>
                </p>
                <p><strong><?= __('Account: ') ?></strong>
                    <?= $progressUpdate->account ? $this->Html->link(
                        h(trim(($progressUpdate->account->first_name ?? '') . ' ' . ($progressUpdate->account->last_name ?? ''))),
                        ['controller' => 'Accounts', 'action' => 'view', $progressUpdate->account->id]
                    ) : __('Not Available') ?>
                </p>
                <p><strong><?= __('Activity ID: ') ?></strong> <?= h($fmt($progressUpdate->activity_id)) ?></p>
                <p><strong><?= __('Start Time: ') ?></strong> <?= h($fmt($progressUpdate->start_time)) ?></p>
                <p><strong><?= __('Finish Time: ') ?></strong> <?= h($fmt($progressUpdate->finish_time)) ?></p>
                <p><strong><?= __('Created: ') ?></strong> <?= h($fmt($progressUpdate->created)) ?></p>
                <p><strong><?= __('Modified: ') ?></strong> <?= h($fmt($progressUpdate->modified)) ?></p>
            </div>
        </div>

        <!-- Content fields -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Support Provided') ?></h4>
            <blockquote class="pul-notes">
                <?= $progressUpdate->support_provided ? $this->Text->autoParagraph(h($progressUpdate->support_provided)) : __('—') ?>
            </blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Overall Wellbeing') ?></h4>
            <blockquote class="pul-notes">
                <?= $progressUpdate->overall_wellbeing ? $this->Text->autoParagraph(h($progressUpdate->overall_wellbeing)) : __('—') ?>
            </blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Progress Toward Goals') ?></h4>
            <blockquote class="pul-notes">
                <?= $progressUpdate->progress_toward_goals ? $this->Text->autoParagraph(h($progressUpdate->progress_toward_goals)) : __('—') ?>
            </blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Concerns') ?></h4>
            <blockquote class="pul-notes">
                <?= $progressUpdate->concerns ? $this->Text->autoParagraph(h($progressUpdate->concerns)) : __('—') ?>
            </blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Action Taken') ?></h4>
            <blockquote class="pul-notes">
                <?= $progressUpdate->action_taken ? $this->Text->autoParagraph(h($progressUpdate->action_taken)) : __('—') ?>
            </blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Next Steps') ?></h4>
            <blockquote class="pul-notes">
                <?= $progressUpdate->next_steps ? $this->Text->autoParagraph(h($progressUpdate->next_steps)) : __('—') ?>
            </blockquote>
        </div>
    </div>

    <!-- Bottom actions with smart back -->
    <div class="rf-actions" style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <a
            href="<?= h($backResolvedAbs) ?>"
            class="btn rf-btn"
            id="puSmartBackBottom"
            data-smart-back="1"
            data-fallback="<?= h($fallbackIndexAbs) ?>"
            data-explicit-back="<?= h($backParam) ?>"
        ><?= h(__('Back')) ?></a>
    </div>
</section>

<script>

    (function(){
        function isSameOriginUrl(u){
            try{ return new URL(u, location.origin).origin === location.origin; }
            catch(e){ return false; }
        }
        function isChildPage(u){
            try{
                const p = new URL(u, location.origin).pathname.toLowerCase();
                return /(progress[-_]updates|shift[-_]notes|activities\/(add|edit))/.test(p);
            }catch(e){ return false; }
        }

        (function rememberListLikeReferrer(){
            const key = 'ACT:lastList';
            if (document.referrer && isSameOriginUrl(document.referrer) && !isChildPage(document.referrer)) {
                try { sessionStorage.setItem(key, document.referrer); } catch(_) {}
            }
        })();

        document.addEventListener('click', function(e){
            const a = e.target.closest('a[data-smart-back="1"]');
            if (!a) return;

            e.preventDefault();

            const fallback   = a.getAttribute('data-fallback') || '/';
            const explicit   = a.getAttribute('data-explicit-back') || '';
            let   stored     = '';
            try { stored = sessionStorage.getItem('ACT:lastList') || ''; } catch(_) {}

            const ref = document.referrer || '';

            const candidates = [
                explicit,
                stored,
                (ref && isSameOriginUrl(ref) && !isChildPage(ref)) ? ref : '',
                fallback
            ].filter(Boolean);

            const dest = candidates.find(isSameOriginUrl) || fallback;
            location.assign(dest);
        });
    })();
</script>
<script>
    (function(){
        function msOpen(el){
            const MS = window.ModalStack || {};
            if (typeof MS.show === 'function') MS.show(el);
            else if (typeof MS.open === 'function') MS.open(el);
            else if (el) el.style.display = 'flex';
        }

        function runScripts(container){
            const scripts = container.querySelectorAll('script');
            scripts.forEach((old) => {
                const s = document.createElement('script');
                for (const {name, value} of Array.from(old.attributes)) {
                    s.setAttribute(name, value);
                }
                if (old.src) {
                    s.src = old.src;
                    s.async = false;
                    document.body.appendChild(s);
                } else {
                    s.text = old.textContent || '';
                    document.body.appendChild(s);
                }
            });
        }

        async function openShiftNoteEditModal(url){
            // Remove any existing edit modal instance
            document.getElementById('shiftNoteEditModal')?.remove();

            try {
                const r = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    },
                    credentials: 'same-origin'
                });

                const html = await r.text();
                if (!r.ok || !html) throw new Error('HTTP ' + r.status);

                const tmp = document.createElement('div');
                tmp.innerHTML = html.trim();

                const modal = tmp.querySelector('#shiftNoteEditModal');
                if (!modal) throw new Error('Modal HTML not found (#shiftNoteEditModal)');

                modal.setAttribute('data-remove-on-close', 'true');
                document.body.appendChild(modal);

                runScripts(tmp);
                runScripts(modal);

                msOpen(modal);
            } catch (err){
                console.error('[EditShiftNoteModal] load failed:', err);
                // Fallback: go to the edit page normally
                window.location.assign(url);
            }
        }

        document.addEventListener('click', function(e){
            const btn = e.target.closest('.js-open-shiftnote-edit');
            if (!btn) return;

            // Allow Ctrl+Click / Cmd+Click to open in new tab as normal
            if (e.metaKey || e.ctrlKey) return;

            e.preventDefault();
            const url = btn.getAttribute('href') || btn.getAttribute('data-edit-url');
            if (!url) return;
            openShiftNoteEditModal(url);
        });
    })();
</script>

