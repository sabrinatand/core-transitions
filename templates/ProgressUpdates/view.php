<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 */
?>
<section class="pul-shell container">
    <header class="pul-head">
        <h1 class="pul-title"><?= __('Progress Update') ?></h1>
        <div class="pul-actions">
            <?= $this->Html->link(__('Back'), ['controller' => 'ProgressUpdates', 'action' => 'index'], ['class' => 'btn rf-btn']) ?>
        </div>
    </header>

    <div class="pul-grid">
        <div class="pul-card">
            <!-- Milestone & Goal Info -->
            <div class="pul-info">
                <h4 class="pul-subtitle"><?= __('Milestone and Goal Information') ?></h4>
                <p><strong><?= __('Milestone: ') ?></strong>
                    <?= $progressUpdate->hasValue('milestone') ? $this->Html->link($progressUpdate->milestone->title, ['controller' => 'Milestones', 'action' => 'view', $progressUpdate->milestone->id]) : __('Not Available') ?>
                </p>
                <p><strong><?= __('Goal: ') ?></strong>
                    <?= $progressUpdate->hasValue('goal') ? $this->Html->link($progressUpdate->goal->title, ['controller' => 'NdisGoals', 'action' => 'view', $progressUpdate->goal->id]) : __('Not Available') ?>
                </p>
            </div>

            <!-- Participant & Account -->
            <div class="pul-info">
                <p><strong><?= __('Participant: ') ?></strong>
                    <?= $progressUpdate->hasValue('participant') ? $this->Html->link($progressUpdate->participant->first_name, ['controller' => 'Participants', 'action' => 'view', $progressUpdate->participant->id]) : __('Not Available') ?>
                </p>
                <p><strong><?= __('Account: ') ?></strong>
                    <?= $progressUpdate->hasValue('account') ? $this->Html->link($progressUpdate->account->email, ['controller' => 'Accounts', 'action' => 'view', $progressUpdate->account->id]) : __('Not Available') ?>
                </p>
            </div>

            <!-- Dates -->
            <div class="pul-info">
                <p><strong><?= __('Created: ') ?></strong> <?= h($progressUpdate->created) ?></p>
                <p><strong><?= __('Modified: ') ?></strong> <?= h($progressUpdate->modified) ?></p>
            </div>
        </div>

        <!-- Notes Section -->
        <div class="pul-card">
            <h4 class="pul-subtitle"><?= __('Notes') ?></h4>
            <blockquote class="pul-notes">
                <?= $this->Text->autoParagraph(h($progressUpdate->notes)); ?>
            </blockquote>
        </div>
    </div>
</section>
