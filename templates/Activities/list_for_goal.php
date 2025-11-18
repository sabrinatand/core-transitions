<?php
/**
 * templates/Activities/list_for_goal.php
 *
 * Renders the activities list inside a Goal card's expanded area (AJAX fragment).
 *
 * @var \Cake\View\View $this
 * @var iterable<\App\Model\Entity\Activity>|\Cake\Datasource\ResultSetInterface $activities
 * @var int|null $goalId
 */

use Cake\Collection\CollectionInterface;
use Cake\I18n\FrozenDate;
use Cake\I18n\FrozenTime;
use Cake\ORM\TableRegistry;

$chipForStatus = static function (?string $s): string {
    return match (strtolower((string)$s)) {
        'scheduled'   => 'chip chip-grey',
        'in_progress' => 'chip chip-blue',
        'done'        => 'chip chip-green',
        default       => 'chip chip-grey',
    };
};
$assigneeName = static function ($a): string {
    $fn   = trim((string)($a->first_name ?? ''));
    $ln   = trim((string)($a->last_name  ?? ''));
    $name = trim($fn . ' ' . $ln);
    return $name !== '' ? $name : (string)($a->email ?? __('(No name)'));
};

$hasAny = false;
if (is_array($activities) || $activities instanceof \Countable) {
    $hasAny = count($activities) > 0;
} elseif ($activities instanceof CollectionInterface) {
    $hasAny = $activities->count() > 0;
}

if (!isset($goalId)) {
    $first = null;
    if ($hasAny) {
        if (is_array($activities)) { $first = reset($activities); }
        elseif ($activities instanceof CollectionInterface) { $first = $activities->first(); }
    }
    $goalId = (int)($first->ndis_goal_id ?? $first->goal_id ?? 0) ?: null;
}

$ProgressUpdates = TableRegistry::getTableLocator()->get('ProgressUpdates');
$back = (string)($this->getRequest()->getQuery('back') ?? '');
?>

<div class="goal-acts-head">
    <h4 class="sub-title"><?= __('Recent activities') ?></h4>
</div>

<?php if (!$hasAny): ?>
    <div class="muted"><?= __('No activities yet for this goal.') ?></div>
<?php else: ?>
    <ul class="goal-acts-ul" data-goal-id="<?= (int)$goalId ?>">
        <?php foreach ($activities as $a): ?>
            <?php
            $aid   = (int)$a->id;
            $title = trim((string)($a->title ?? ''));
            if ($title === '') $title = 'ACT-' . $aid;

            $date   = $a->activity_date instanceof FrozenDate ? $a->activity_date->i18nFormat('dd MMM yyyy') : (string)($a->activity_date ?? '');
            $start  = $a->start_time   instanceof FrozenTime ? $a->start_time->i18nFormat('h:mm a')         : (string)($a->start_time ?? '');
            $finish = $a->finish_time  instanceof FrozenTime ? $a->finish_time->i18nFormat('h:mm a')        : (string)($a->finish_time ?? '');
            $status = strtolower((string)($a->status ?? 'scheduled'));

            $chips = [];
            if (!empty($a->status)) {
                $statusKey   = strtolower((string)$a->status);
                $statusLabel = match ($statusKey) {
                    'scheduled' => __('Scheduled'),
                    'done'      => __('Completed'),
                    default     => ucfirst((string)$a->status),
                };

                $chips[] = sprintf(
                    '<span class="status-pill %s">%s</span>',
                    h($chipForStatus($a->status)),
                    h($statusLabel)
                );
            }

            if (!empty($a->is_milestone)) {
                $chips[] = '<span class="status-pill chip chip-milestone">'
                    . h(__('Milestone'))
                    . '</span>';
            }

            if (!empty($a->due_date) && $a->due_date instanceof FrozenDate) {
                $chips[] = '<span class="chip chip-grey">'
                    . h(__('Due: {0}', $a->due_date->i18nFormat('dd MMM yyyy')))
                    . '</span>';
            }


            // Assignees
            $assignees = [];
            if (!empty($a->assignees) && is_iterable($a->assignees)) {
                foreach ($a->assignees as $acc) $assignees[] = $assigneeName($acc);
            }

            // Robust "has shift note" detection + first note id (for View link)
            $hasNote = false;
            $firstNoteId = null;

            if (isset($a->progress_updates_count)) {
                $hasNote = ((int)$a->progress_updates_count) > 0;
            }
            if (!$hasNote && !empty($a->progress_updates)) {
                $list = is_array($a->progress_updates)
                    ? $a->progress_updates
                    : (is_iterable($a->progress_updates) ? iterator_to_array($a->progress_updates) : []);
                if (!empty($list)) {
                    $hasNote = true;
                    $first   = reset($list);
                    if (!empty($first->id)) $firstNoteId = (int)$first->id;
                }
            }
            if (!$hasNote) {
                $hasNote = $ProgressUpdates->exists(['activity_id' => $aid]);
                if ($hasNote) {
                    $row = $ProgressUpdates->find()
                        ->select(['id'])
                        ->where(['activity_id' => $aid])
                        ->orderDesc('created')
                        ->first();
                    $firstNoteId = $row?->id ? (int)$row->id : null;
                }
            }

            // View link for title
            $viewUrl = [
                'controller' => 'Activities',
                'action'     => 'view',
                $aid,
                '?' => array_filter(['back' => $back ?: null]),
            ];
            ?>
            <li class="goal-acts-li"
                data-activity-id="<?= $aid ?>"
                data-status="<?= h($status) ?>"
                <?= $hasNote && $firstNoteId ? 'data-progress-id="'.(int)$firstNoteId.'"' : '' ?>
            >
                <span class="marker" aria-hidden="true">•</span>

                <div class="mid">
                    <h5 class="act-title">
                        <?php if (!empty($a->is_milestone)): ?>
                            <span
                                class="milestone-icon"
                                aria-label="<?= h(__('Milestone')) ?>"
                                title="<?= h(__('Milestone')) ?>"
                            >
                                ★
                            </span>
                        <?php endif; ?>

                        <?= $this->Html->link($title, $viewUrl, [
                            'data-activity-link' => '1',
                            'data-goal-id'       => (int)$goalId,
                        ]) ?>
                    </h5>


                    <div class="act-sub muted">
                        <?php if ($date): ?>
                            <?= h($date) ?>
                            <?php if ($start || $finish): ?>
                                • <?= h(($start ?: '—') . ' – ' . ($finish ?: '—')) ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <?php if ($chips): ?>
                        <div class="chips">
                            <?= implode('', $chips) // output the <span class="chip …"> elements directly ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($hasNote && $firstNoteId): ?>
                        <!-- Hidden anchor helps front-end detector render "View Shift Note" -->
                        <a class="hidden-note-link"
                           href="<?= $this->Url->build(['controller'=>'ProgressUpdates','action'=>'view',$firstNoteId]) ?>"
                           style="display:none">View Shift Note</a>
                    <?php endif; ?>
                </div>

                <div class="right wrap-ellipsis-lg" title="<?= h(implode(', ', $assignees)) ?>">
                    <?php if ($assignees): ?>
                        <span class="avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($assignees[0], 0, 1))) ?></span>
                        <span class="assignees"><?= h(implode(', ', $assignees)) ?></span>
                    <?php else: ?>
                    <?php endif; ?>
                </div>

                <!-- Controls will be injected by enhanceRecentActivities() -->
                <div class="ra-controls" style="margin-top:8px;"></div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<style>
    .goal-acts-head{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:8px;
        margin-bottom:8px;
    }
    .goal-acts-head .sub-title{
        margin:0;
        font-weight:600;
        font-size:2rem;
        line-height:1.3;
        color:#111827;
    }

    .goal-acts-ul{
        list-style:none;
        padding:0;
        margin:0;
    }

    .goal-acts-li{
        display:flex;
        gap:10px;
        align-items:flex-start;
        padding:8px 0;
        border-top:1px solid #dddddd;
    }
    .goal-acts-ul > .goal-acts-li:first-child{
        border-top:none;
    }
    .goal-acts-li .marker{
        width:16px;
        text-align:center;
        color:#9CA3AF;
        line-height:1.6;
    }
    .goal-acts-li .mid{
        flex:1 1 auto;
        min-width:0;
    }
    .goal-acts-li .right{
        flex:0 0 auto;
        max-width:46%;
        text-align:right;
    }
    .goal-acts-li .status-pill{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        padding:6px 16px;
        border-radius:9999px;
        font-size:1.1rem;
        font-weight:600;
        line-height:1.2;
    }
    .act-title{
        margin:0 0 2px;
        font-size:1.7rem;
        line-height:1.3;
        font-weight:600;
        color: #4b6398;
        display:flex;
        align-items:center;
        gap:6px;
    }
    .milestone-icon{
        font-size:1.3rem;
        color:#f59e0b;
        display:inline-block;
        line-height:1;
    }
    .chip-milestone{
        background: #FEF3C7;
        color: #92400E;
        border: 1px solid #FCD34D;
    }


    .act-title a{
        color:inherit;
        text-decoration:none;
    }
    .act-title a:hover{
        text-decoration:underline;
    }

    .act-sub{
        font-size:1.1rem;
    }
    .chips{
        margin-top:6px;
        display:flex;
        gap:6px;
        flex-wrap:wrap;
    }
    .avatar{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        width:22px;
        height:22px;
        border-radius:999px;
        background:#E5E7EB;
        margin-right:6px;
        font-size:.8rem;
    }
    .wrap-ellipsis-lg{
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }
</style>


<script>
    /* Keep goal expanded after clicking into activity and navigating back */
    (function(){
        var list = document.querySelector('.goal-acts-ul[data-goal-id]');
        if (!list) return;
        var goalId = list.getAttribute('data-goal-id');

        list.addEventListener('click', function(e){
            var a = e.target.closest('a[data-activity-link="1"]');
            if (!a) return;
            try { sessionStorage.setItem('keep-open-goal', String(goalId)); } catch(_) {}
        });

        function reopenIfNeeded(){
            var keepId = null;
            try { keepId = sessionStorage.getItem('keep-open-goal'); } catch(_) {}
            if (!keepId || keepId !== String(goalId)) return;

            var card = document.querySelector('article.goal-card[data-goal-id="'+ goalId +'"]');
            if (!card) return;

            var expander = card.querySelector('.card-foot .expander');
            var details  = card.querySelector('.details');
            if (!expander || !details) return;

            var isOpen = expander.getAttribute('aria-expanded') === 'true';
            if (!isOpen) {
                expander.setAttribute('aria-expanded', 'true');
                details.classList.add('open');
                details.setAttribute('aria-hidden', 'false');
            }

            try { sessionStorage.removeItem('keep-open-goal'); } catch(_) {}
        }

        reopenIfNeeded();
        window.addEventListener('pageshow', reopenIfNeeded);
    })();
</script>

<script>
    /* Click-outside / Esc to collapse details (but not when a modal is open) */
    (function(){
        var bodyList = document.querySelector('.goal-acts-ul[data-goal-id]');
        if (!bodyList) return;

        var details = bodyList.closest('.details');
        if (!details) return;

        var card     = details.closest('article.goal-card');
        var expander = card ? card.querySelector('.card-foot .expander') : null;

        function isDetailsOpen(){
            return !!(details && details.classList.contains('open') && details.getAttribute('aria-hidden') !== 'true');
        }
        function hasOpenModal(){
            try {
                if (window.ModalStack && typeof window.ModalStack.isOpen === 'function' && window.ModalStack.isOpen()) return true;
            } catch(_) {}
            var any = document.querySelector('.modal-overlay');
            return !!(any && getComputedStyle(any).display !== 'none');
        }
        function closeDetails(){
            if (!isDetailsOpen() || !card || !expander || !details) return;
            expander.setAttribute('aria-expanded', 'false');
            details.classList.remove('open');
            details.setAttribute('aria-hidden', 'true');
        }

        if (details.dataset.dismissWired === '1') return;
        details.dataset.dismissWired = '1';

        document.addEventListener('keydown', function(e){
            if ((e.key === 'Escape' || e.key === 'Esc') && !hasOpenModal() && isDetailsOpen()) {
                e.stopPropagation();
                closeDetails();
            }
        });

        document.addEventListener('click', function(e){
            if (!isDetailsOpen() || hasOpenModal()) return;
            if (e.target.closest('.details') === details) return;
            if (e.target.closest('.card-foot .expander')) return;
            if (e.target.closest('.menu-pop')) return;
            closeDetails();
        }, true);
    })();
</script>
