<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */

$this->assign('title', h($progressUpdate->title ?: __('Shift Note')));

$backParam     = (string)($this->getRequest()->getQuery('back') ?? '');
$fallbackIndex = $this->Url->build(['controller' => 'Activities', 'action' => 'index']);
$backResolved  = $backParam !== '' ? $backParam : ($this->request->referer(true) ?: $fallbackIndex);

// Self URL for piping into "Edit" links, so returning here preserves the user journey.
$selfUrl = $this->Url->build([
    'action' => 'view',
    $progressUpdate->id,
    '?' => array_filter(['back' => $backParam]),
]);

$fmt = function($v){ return $v === null || $v === '' ? '—' : (string)$v; };
?>
<section class="pul-shell container">
    <!-- Header with smart back (matches Activity view style) -->
    <header class="pul-head" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <a
                href="<?= h($backResolved) ?>"
                class="rf-back-link"
                aria-label="<?= h(__('Back')) ?>"
                id="puSmartBackTop"
                data-smart-back="1"
                data-fallback="<?= h($fallbackIndex) ?>"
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
            <a href="<?= $this->Url->build(['action'=>'edit', $progressUpdate->id, '?' => ['back' => $selfUrl]]) ?>"
               class="btn rf-btn primary"><?= __('Edit') ?></a>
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
            href="<?= h($backResolved) ?>"
            class="btn rf-btn"
            id="puSmartBackBottom"
            data-smart-back="1"
            data-fallback="<?= h($fallbackIndex) ?>"
            data-explicit-back="<?= h($backParam) ?>"
        ><?= h(__('Back')) ?></a>
    </div>
</section>

<script>
    /**
     * Smart Back — mirrors Activities view:
     * Priority: explicit ?back → remembered list page → safe referrer → fallback (/activities)
     */
    (function(){
        function isSameOriginUrl(u){
            try{
                const url = new URL(u, location.origin);
                return url.origin === location.origin;
            }catch(e){ return false; }
        }
        function isChildPage(u){
            try{
                const url = new URL(u, location.origin);
                const p = url.pathname.toLowerCase();
                // treat these as “child” pages we don’t want to bounce back to
                return /(progress[-_]updates|shift[-_]notes|activities\/(add|edit))/.test(p);
            }catch(e){ return false; }
        }

        // On entry: if the referrer looks like a list/parent page, remember it.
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
