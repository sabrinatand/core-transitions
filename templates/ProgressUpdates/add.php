<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\ProgressUpdate $progressUpdate
 * @var \Cake\Collection\CollectionInterface|string[]|array $participants
 * @var \Cake\Collection\CollectionInterface|string[]|array $accounts
 * @var \Cake\Collection\CollectionInterface|string[]|array $activities
 * @var \App\Model\Entity\Activity|null $activity
 * @var bool $locked
 */

$identity = $this->Identity->get();
$role = strtolower((string)($identity?->get('role') ?? ''));

$backParam = (string)($this->getRequest()->getQuery('back') ?? '');
$backArray = ['controller'=>'Activities','action'=>'index'];
$backResolved = $backParam !== '' ? $backParam : ($this->request->referer(true) ?: $this->Url->build($backArray));
?>
<div class="row">
    <div class="column column-80">
        <div class="progressUpdates form content">
            <?= $this->Form->create($progressUpdate) ?>
            <fieldset>
                <legend><?= __('Add Shift Note') ?></legend>

                <?php if ($locked && $activity): ?>
                    <p><strong><?= __('Activity:') ?></strong> <?= h($activity->title ?: 'ACT-' . $activity->id) ?></p>
                    <p><strong><?= __('Participant:') ?></strong> <?= h($activity->participant?->first_name . ' ' . $activity->participant?->last_name) ?></p>
                    <p><strong><?= __('Support Worker:') ?></strong> <?= h($activity->support_worker?->first_name . ' ' . $activity->support_worker?->last_name) ?></p>
                    <p><strong><?= __('Start Time:') ?></strong> <?= h($activity->start_time) ?></p>
                    <p><strong><?= __('Finish Time:') ?></strong> <?= h($activity->finish_time) ?></p>

                    <?= $this->Form->hidden('activity_id', ['value' => $activity->id]) ?>
                    <?= $this->Form->hidden('participant_id', ['value' => $activity->participant_id]) ?>
                    <?= $this->Form->hidden('account_id', ['value' => $activity->account_id]) ?>
                    <?= $this->Form->hidden('start_time', ['value' => $activity->start_time]) ?>
                    <?= $this->Form->hidden('finish_time', ['value' => $activity->finish_time]) ?>

                <?php else: ?>
                    <?= $this->Form->control('participant_id', [
                        'options' => $participants ?? [],
                        'empty' => __('Select participant…'),
                        'label' => __('Participant'),
                    ]) ?>

                    <?php if ($role === 'supportworker'): ?>
                        <?= $this->Form->hidden('account_id', ['value' => $identity->get('id')]) ?>
                        <p><strong><?= __('Support Worker: ') ?></strong>
                            <?= h($identity->get('first_name') . ' ' . $identity->get('last_name')) ?>
                            (<?= h($identity->get('email')) ?>)
                        </p>
                    <?php else: ?>
                        <?= $this->Form->control('account_id', [
                            'options' => $accounts ?? [],
                            'empty' => __('Select support worker…'),
                            'label' => __('Support Worker'),
                        ]) ?>
                    <?php endif; ?>

                    <?= $this->Form->control('activity_id', [
                        'options' => $activities ?? [],
                        'empty' => __('(optional) Link an activity…'),
                        'label' => __('Activity (optional)'),
                    ]) ?>
                    <?= $this->Form->control('start_time', [
                        'type' => 'datetime',
                        'label' => __('Start Time'),
                        'empty' => true,
                    ]) ?>
                    <?= $this->Form->control('finish_time', [
                        'type' => 'datetime',
                        'label' => __('Finish Time'),
                        'empty' => true,
                    ]) ?>
                <?php endif; ?>

                <?= $this->Form->control('title') ?>
                <?= $this->Form->control('support_provided', ['type' => 'textarea', 'rows' => 4]) ?>
                <?= $this->Form->control('overall_wellbeing', ['type' => 'textarea', 'rows' => 4]) ?>
                <?= $this->Form->control('progress_toward_goals', ['type' => 'textarea', 'rows' => 4]) ?>
                <?= $this->Form->control('concerns', ['type' => 'textarea', 'rows' => 4]) ?>
                <?= $this->Form->control('action_taken', ['type' => 'textarea', 'rows' => 4]) ?>
                <?= $this->Form->control('next_steps', ['type' => 'textarea', 'rows' => 4]) ?>
            </fieldset>

            <?= $this->Form->button(__('Submit')) ?>

            <!-- 取消返回：用 replace，避免把“Add”留在历史里 -->
            <a href="<?= h($backResolved) ?>" class="button" data-replace-back="1"><?= __('Back') ?></a>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('click', function(e){
        const a = e.target.closest('a[data-replace-back="1"]');
        if (!a) return;
        e.preventDefault();
        const href = a.getAttribute('href') || '/';
        location.replace(href);
    });
</script>
