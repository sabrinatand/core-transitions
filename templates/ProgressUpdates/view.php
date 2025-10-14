<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */

$backParam   = (string)($this->getRequest()->getQuery('back') ?? '');
$backArray   = ['controller'=>'Activities','action'=>'index'];
$backResolved = $backParam !== '' ? $backParam : ($this->request->referer(true) ?: $this->Url->build($backArray));

$selfUrl = $this->Url->build(['action'=>'view', $progressUpdate->id, '?' => array_filter(['back' => $backParam])]);

$fmt = function($v){ return $v === null || $v === '' ? '—' : (string)$v; };
?>
<section class="pul-shell container">
    <header class="pul-head" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
        <h1 class="pul-title" style="margin:0;"><?= h($progressUpdate->title ?: __('Shift Note')) ?></h1>
        <div class="pul-actions" style="display:flex;gap:8px;">
            <a href="<?= h($backResolved) ?>" class="btn rf-btn" data-replace-back="1"><?= __('Back') ?></a>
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
                        h($progressUpdate->participant->first_name . ' ' . $progressUpdate->participant->last_name),
                        ['controller' => 'Participants', 'action' => 'view', $progressUpdate->participant->id]
                    ) : __('Not Available') ?>
                </p>
                <p><strong><?= __('Account: ') ?></strong>
                    <?= $progressUpdate->account ? $this->Html->link(
                        h($progressUpdate->account->first_name . ' ' . $progressUpdate->account->last_name),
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
</section>

<script>
    document.addEventListener('click', function(e){
        const a = e.target.closest('a[data-replace-back="1"]');
        if (!a) return;
        e.preventDefault();
        const href = a.getAttribute('href') || '/';
        location.replace(href);
    });
</script>
