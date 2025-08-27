<?php
$this->assign('title', __('Progress Updates'));

$excerpt = function (?string $text, int $len = 240): string {
    $t = trim((string)$text);
    if ($t === '') return '—';
    return mb_strlen($t) <= $len ? $t : rtrim(mb_substr($t, 0, $len - 1)) . '…';
};
?>
<section class="pu-shell container">
    <header class="pu-head">
        <h1 class="pu-title"><?= __('Progress Updates') ?></h1>

        <div class="pu-right">
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'pu-sort']) ?>

            <?= $this->Form->select('order',
                ['latest' => __('Latest first'), 'oldest' => __('Oldest first')],
                [
                    'value'      => $order ?? 'latest',
                    'class'      => 'rf-input--ghost',
                    'onchange'   => 'this.form.submit()',
                    'templates'  => [
                        'inputContainer'  => '{{content}}',
                        'selectContainer' => '{{content}}',
                        'label'           => ''
                    ],
                ]
            ) ?>

            <?= $this->Form->end() ?>

            <?= $this->Form->end() ?>

            <?= $this->Html->link('+ ' . __('New Progress Update'), ['action' => 'add'], ['class' => 'btn rf-btn primary pu-new']) ?>
        </div>
    </header>


    <?php if (empty($progressUpdates)): ?>
        <div class="card empty"><?= __('No progress updates yet.') ?></div>
    <?php else: ?>
        <div class="pu-list">
            <?php foreach ($progressUpdates as $u): ?>
                <?php $created = $u->created ?? null; ?>
                <article class="pu-card card">
                    <div class="pu-row">

                        <!-- LEFT: Date box (unchanged style) -->
                        <div class="pu-datebox">
                            <div class="pu-date-mo"><?= h($created ? $created->format('M') : '—') ?></div>
                            <div class="pu-date-day"><?= h($created ? $created->format('j')  : '')  ?></div>
                            <div class="pu-date-yr"><?= h($created ? $created->format('Y') : '')  ?></div>
                        </div>

                        <!-- RIGHT: Participant + Notes + View -->
                        <div class="pu-main">
                            <div class="pu-top">
                                <h3 class="pu-participant">
                                    <?php if ($u->hasValue('participant')): ?>
                                        <?= $this->Html->link(
                                            h(trim(($u->participant->first_name ?? '') . ' ' . ($u->participant->last_name ?? ''))),
                                            ['controller' => 'Participants', 'action' => 'view', $u->participant->id]
                                        ) ?>
                                    <?php else: ?>
                                        <?= __('Participant') ?>
                                    <?php endif; ?>
                                </h3>

                                <div class="pu-actions">
                                    <?= $this->Html->link(__('View'), ['action' => 'view', $u->id], ['class' => 'btn rf-btn']) ?>
                                </div>
                            </div>

                            <?php if (!empty($u->notes)): ?>
                                <p class="pu-notes"><?= h($u->notes) ?></p>
                            <?php endif; ?>
                        </div>

                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="paginator" style="margin-top:16px;">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
        <p><?= $this->Paginator->counter(
                __('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')
            ) ?></p>
    </div>
</section>
