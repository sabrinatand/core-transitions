<?php
/**
 * templates/Activities/list_for_goal.php
 *
 * @var \Cake\View\View $this
 * @var \Cake\Datasource\ResultSetInterface|\App\Model\Entity\Activity[] $activities
 *
 * Rendered via AJAX by NdisGoals index expander into: [data-activities]
 */

$prettyStatus = static function (?string $s): string {
    return match ((string)$s) {
        'scheduled'   => __('Scheduled'),
        'in_progress' => __('In Progress'),
        'done'        => __('Completed'),
        'cancelled'   => __('Cancelled'),
        default       => (string)$s,
    };
};

$assigneeName = static function ($a): string {
    $fn = trim((string)($a->first_name ?? ''));
    $ln = trim((string)($a->last_name  ?? ''));
    $name = trim($fn . ' ' . $ln);
    return $name !== '' ? $name : __('(No name)');
};
?>

<?php if (empty($activities) || $activities->count() === 0): ?>
    <div class="act-row">
        <div></div>
        <div class="muted"><?= __('No activities yet.') ?></div>
        <div></div>
    </div>
<?php else: ?>
    <?php foreach ($activities as $a): ?>
        <?php
        $title  = trim((string)($a->title ?? ''));
        $title  = $title !== '' ? $title : ('ACT-' . (int)$a->id);

        $date   = $a->activity_date ? $a->activity_date->i18nFormat('yyyy-MM-dd') : null;
        $start  = $a->start_time ? (string)$a->start_time : null;
        $finish = $a->finish_time ? (string)$a->finish_time : null;

        $chips = [];
        if (!empty($a->status)) {
            $chips[] = '<span class="chip">'.h($prettyStatus($a->status)).'</span>';
        }
        if (!empty($a->is_milestone)) {
            $chips[] = '<span class="chip">'.h(__('Milestone')).'</span>';
        }
        if (!empty($a->due_date)) {
            $chips[] = '<span class="chip">'.h(__('Due: {0}', $a->due_date->i18nFormat('yyyy-MM-dd'))).'</span>';
        }

        $assignees = [];
        if (!empty($a->assignees)) {
            foreach ($a->assignees as $acc) $assignees[] = $assigneeName($acc);
        }

        $viewUrl = $this->Url->build(['controller' => 'Activities', 'action' => 'view', $a->id]);
        ?>
        <div class="act-row">
            <!-- left marker -->
            <div aria-hidden="true" style="text-align:center;">•</div>

            <!-- middle -->
            <div>
                <h4 class="act-title" style="margin:0;">
                    <?= $this->Html->link(h($title), $viewUrl) ?>
                </h4>

                <div class="act-sub muted" style="margin-top:2px;">
                    <?php if ($date): ?>
                        <?= h($date) ?>
                        <?php if ($start || $finish): ?>
                            • <?= h(($start ?: '—') . ' – ' . ($finish ?: '—')) ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($chips): ?>
                    <div class="chips" style="margin-top:6px; display:flex; gap:6px; flex-wrap:wrap;">
                        <?= implode('', $chips) ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- right -->
            <div class="assignee wrap-ellipsis-lg" title="<?= h(implode(', ', $assignees)) ?>">
                <?php if ($assignees): ?>
                    <span class="avatar" aria-hidden="true">
                        <?= h(mb_strtoupper(mb_substr($assignees[0], 0, 1))) ?>
                    </span>
                    <?= h(implode(', ', $assignees)) ?>
                <?php else: ?>
                    <span class="muted">—</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
