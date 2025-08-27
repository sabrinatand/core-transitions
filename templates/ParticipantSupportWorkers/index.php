<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\ParticipantSupportWorker> $participantSupportWorkers
 */
$this->assign('title', __('Participant Support Workers'));
$today = new \DateTimeImmutable('today');
?>

<section class="psw container">
    <header class="psw-head">
        <h1 class="psw-title"><?= __('Participant Support Workers') ?></h1>
        <?= $this->Html->link(
            __('New Participant Support Worker'),
            ['action' => 'add'],
            ['class' => 'btn rf-btn primary psw-new']
        ) ?>
    </header>

    <div class="card table-responsive">
        <table class="psw-table">
            <thead>
            <tr>
                <th><?= $this->Paginator->sort('id', __('Id')) ?></th>
                <th><?= $this->Paginator->sort('participant_id', __('Participant')) ?></th>
                <th><?= $this->Paginator->sort('support_worker_id', __('Support Worker')) ?></th>
                <th><?= $this->Paginator->sort('start_date', __('Start Date')) ?></th>
                <th><?= $this->Paginator->sort('end_date', __('End Date')) ?></th>
                <th><?= __('Status') ?></th>
                <th><?= $this->Paginator->sort('created', __('Created')) ?></th>
                <th class="actions" style="text-align:right;"><?= __('Actions') ?></th>
            </tr>
            </thead>

            <tbody>
            <?php foreach ($participantSupportWorkers as $row): ?>
                <?php
                $start = $row->start_date ? $row->start_date->format('M j, y') : '—';
                $end   = $row->end_date   ? $row->end_date->format('M j, y')   : '—';

                // Active if no end date or end date in the future (incl. today)
                $isActive = !$row->end_date || ($row->end_date >= $today);
                $statusLabel = $isActive ? __('Active') : __('Ended');
                $statusClass = $isActive ? 'chip chip-green' : 'chip chip-grey';
                ?>
                <tr>
                    <td><?= $this->Number->format($row->id) ?></td>

                    <td>
                        <?php if ($row->hasValue('participant')): ?>
                            <?= $this->Html->link(
                                h($row->participant->first_name ?? __('View')),
                                ['controller' => 'Participants', 'action' => 'view', $row->participant->id]
                            ) ?>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($row->hasValue('support_worker')): ?>
                            <?= $this->Html->link(
                                h($row->support_worker->first_name ?? __('View')),
                                ['controller' => 'SupportWorkers', 'action' => 'view', $row->support_worker->id]
                            ) ?>
                        <?php endif; ?>
                    </td>

                    <td><?= h($start) ?></td>
                    <td><?= h($end) ?></td>

                    <td><span class="<?= $statusClass ?>"><?= $statusLabel ?></span></td>

                    <td><?= h($row->created?->format('M j, y, g:i A') ?? $row->created) ?></td>

                    <td class="actions" style="text-align:right;">
                        <?= $this->Html->link(__('View'), ['action' => 'view', $row->id], ['class' => 'menu-link']) ?>
                        <?= $this->Html->link(__('Edit'), ['action' => 'edit', $row->id], ['class' => 'menu-link']) ?>
                        <?= $this->Form->postLink(
                            __('Delete'),
                            ['action' => 'delete', $row->id],
                            [
                                'class'   => 'menu-link danger',
                                'confirm' => __('Are you sure you want to delete assignment #{0}?', $row->id),
                            ]
                        ) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="paginator">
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

<style>
    .psw.container { padding: 8px 0 16px; }
    .psw-head{
        display:flex; align-items:center; justify-content:space-between;
        gap:12px; margin: 4px 0 14px;
    }
    .psw-title{ margin:0; font-size:1.2rem; font-weight:700; color:#2b2b2b; }
    .psw-new{ white-space:nowrap; }

    .card{ background:#fff; border:1px solid #eee; border-radius:12px; }
    .psw-table{ width:100%; border-collapse:separate; border-spacing:0; }
    .psw-table thead th{
        font-weight:700; color:#5b5f73; padding:14px 16px; border-bottom:1px solid #e5e7eb;
    }
    .psw-table tbody td{ padding:14px 16px; border-bottom:1px solid #f0f2f5; vertical-align:middle; }
    .psw-table tbody tr:last-child td{ border-bottom:0; }

    .chip{
        display:inline-flex; align-items:center; gap:6px;
        padding:4px 10px; border-radius:999px; font-size:.9rem;
        background:#f3f4f6; color:#111827;
    }
    .chip-green{ background:#dcfce7; }
    .chip-grey{ background:#e5e7eb; }

    /* Action links */
    .menu-link{ margin-left:10px; }
    .menu-link:first-child{ margin-left:0; }
    .menu-link.danger{ color:#b91c1c; }
    .menu-link:hover{ text-decoration:underline; }
</style>
