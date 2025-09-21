<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */
?>
<section class="pul-shell container">
    <header class="pul-head">
        <h1 class="pul-title"><?= h($progressUpdate->title ?: __('Shift Note')) ?></h1>
        <div class="pul-actions">
            <?= $this->Html->link(__('Back to Activities'), ['controller' => 'Activities', 'action' => 'view', $progressUpdate->activity_id], ['class' => 'btn rf-btn']) ?>
            <?= $this->Html->link(__('Edit'), ['action' => 'edit', $progressUpdate->id], ['class' => 'btn rf-btn primary']) ?>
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
                <p><strong><?= __('Activity ID: ') ?></strong> <?= h($progressUpdate->activity_id) ?></p>
                <p><strong><?= __('Start Time: ') ?></strong> <?= h($progressUpdate->start_time) ?: '—' ?></p>
                <p><strong><?= __('Finish Time: ') ?></strong> <?= h($progressUpdate->finish_time) ?: '—' ?></p>
                <p><strong><?= __('Created: ') ?></strong> <?= h($progressUpdate->created) ?></p>
                <p><strong><?= __('Modified: ') ?></strong> <?= h($progressUpdate->modified) ?></p>
            </div>
        </div>

        <!-- Content fields -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Support Provided') ?></h4>
            <blockquote class="pul-notes"><?= $progressUpdate->support_provided ? $this->Text->autoParagraph(h($progressUpdate->support_provided)) : __('—') ?></blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Overall Wellbeing') ?></h4>
            <blockquote class="pul-notes"><?= $progressUpdate->overall_wellbeing ? $this->Text->autoParagraph(h($progressUpdate->overall_wellbeing)) : __('—') ?></blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Progress Toward Goals') ?></h4>
            <blockquote class="pul-notes"><?= $progressUpdate->progress_toward_goals ? $this->Text->autoParagraph(h($progressUpdate->progress_toward_goals)) : __('—') ?></blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Concerns') ?></h4>
            <blockquote class="pul-notes"><?= $progressUpdate->concerns ? $this->Text->autoParagraph(h($progressUpdate->concerns)) : __('—') ?></blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Action Taken') ?></h4>
            <blockquote class="pul-notes"><?= $progressUpdate->action_taken ? $this->Text->autoParagraph(h($progressUpdate->action_taken)) : __('—') ?></blockquote>
        </div>

        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Next Steps') ?></h4>
            <blockquote class="pul-notes"><?= $progressUpdate->next_steps ? $this->Text->autoParagraph(h($progressUpdate->next_steps)) : __('—') ?></blockquote>
        </div>
    </div>
</section>
