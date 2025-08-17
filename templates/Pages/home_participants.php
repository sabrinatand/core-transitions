<?php
/**
 * @var \App\Model\Entity\Participant $participant
 * @var \Cake\Collection\CollectionInterface|\App\Model\Entity\NdisGoal[] $goals
 */
$this->assign('title', __('Dashboard'));

$label = function(string $status): string {
    return match ($status) {
        'planned'     => __('Not Started'),
        'in_progress' => __('In Progress'),
        'on_hold'     => __('On Hold'),
        'completed'   => __('Completed'),
        default       => h($status),
    };
};
?>

<h2 style="margin:0 0 12px;">Your Progress</h2>

<?php if (empty($goals) || count($goals) === 0): ?>
    <div style="padding:24px; background:#fff; border:1px solid #eee; border-radius:12px;">
        <strong><?= __('No goals assigned yet. Please check back soon!') ?></strong>
    </div>
<?php else: ?>

    <div style="display:flex; gap:10px; margin: 6px 0 16px;">
        <?php $i=1; foreach ($goals as $g): ?>
            <a href="#g<?= (int)$g->id ?>" class="button goal-tab" style="padding:6px 12px;"><?= __('Goal {0}', $i++) ?></a>
        <?php endforeach; ?>
        <div style="flex:1"></div>
        <?= $this->Html->link(__('View All Goals'), ['controller'=>'NdisGoals','action'=>'index'], ['class'=>'button']) ?>
    </div>

    <?php $i=1; foreach ($goals as $g):
        $total = (int)($g->total_milestones ?? 0);
        $done  = (int)($g->completed_milestones ?? 0);
        $pct   = ($g->status === 'completed') ? 100 : ($total > 0 ? (int)round($done * 100 / $total) : 0);
        ?>
        <div id="g<?= (int)$g->id ?>" class="goal-card" style="border:1px solid #e7e5e4; border-radius:12px; padding:16px; margin-bottom:16px; background:#fff;">
            <div style="display:flex; align-items:center; justify-content:space-between;">
                <h3 style="margin:0;"><?= __('GOAL {0} – {1}', $i++, h($g->title)) ?></h3>
                <span style="opacity:.8;"><?= $label((string)$g->status) ?></span>
            </div>

            <?php if (!empty($g->description)): ?>
                <p style="margin:6px 0 12px; color:#666;"><?= h($g->description) ?></p>
            <?php endif; ?>

            <div style="height:10px; background:#eee; border-radius:6px; overflow:hidden; margin:10px 0;">
                <div style="height:100%; width:<?= $pct ?>%; background:#b08b57;"></div>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:12px; color:#666;">
                <span><?= __('Progress: {0}%', $pct) ?></span>
                <span><?= __('Milestones: {0}/{1}', $done, $total) ?></span>
                <?php if (!empty($g->target_date)): ?>
                    <span><?= __('Target: {0}', $this->Time->i18nFormat($g->target_date, 'MMM d, y')) ?></span>
                <?php endif; ?>
            </div>

            <div style="margin-top:12px;">
                <button
                    class="button"
                    data-goal='<?= h(json_encode([
                        'title'       => (string)$g->title,
                        'description' => (string)($g->description ?? ''),
                        'status'      => $label((string)$g->status),
                        'target'      => $g->target_date ? $this->Time->i18nFormat($g->target_date, 'MMM d, y') : '',
                    ], JSON_UNESCAPED_UNICODE)) ?>'
                    onclick="openGoalModal(this)"><?= __('View Details') ?></button>
            </div>
        </div>
    <?php endforeach; ?>

    <div id="goalModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.35); z-index:9999;">
        <div style="max-width:560px; margin:8% auto; background:#fff; border-radius:12px; padding:16px 18px;">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3 id="gmTitle" style="margin:0;"></h3>
                <button class="button" onclick="closeGoalModal()" aria-label="Close">&times;</button>
            </div>
            <p id="gmDesc" style="color:#555; white-space:pre-wrap;"></p>
            <p><strong><?= __('Status') ?>:</strong> <span id="gmStatus"></span></p>
            <p><strong><?= __('Target date') ?>:</strong> <span id="gmTarget"></span></p>
            <div style="text-align:right; margin-top:8px;">
                <button class="button" onclick="closeGoalModal()"><?= __('Close') ?></button>
            </div>
        </div>
    </div>

    <style>
        .goal-card { display: none; }
        .goal-card.active { display: block; }
        .goal-tab.active { font-weight: 700; box-shadow: inset 0 -2px 0 #b08b57; }
    </style>
    <script>
        (function(){
            const tabs  = Array.from(document.querySelectorAll('.goal-tab'));
            const cards = Array.from(document.querySelectorAll('.goal-card'));

            function showCardByHash(hash){
                if (!hash) return false;
                const target = document.querySelector(hash);
                if (!target) return false;

                cards.forEach(c => c.classList.remove('active'));
                target.classList.add('active');

                tabs.forEach(t => t.classList.toggle('active', t.getAttribute('href') === hash));
                return true;
            }

            tabs.forEach(t => {
                t.addEventListener('click', function(e){
                    e.preventDefault();
                    const hash = this.getAttribute('href');
                    if (showCardByHash(hash)) {
                        history.replaceState(null, '', hash);
                    }
                });
            });

            if (!showCardByHash(location.hash)) {
                if (cards[0]) cards[0].classList.add('active');
                if (tabs[0])  tabs[0].classList.add('active');
            }

            window.addEventListener('hashchange', () => showCardByHash(location.hash));
        })();

        function openGoalModal(btn){
            try {
                const data = JSON.parse(btn.getAttribute('data-goal'));
                document.getElementById('gmTitle').textContent  = data.title || '';
                document.getElementById('gmDesc').textContent   = data.description || '';
                document.getElementById('gmStatus').textContent = data.status || '';
                document.getElementById('gmTarget').textContent = data.target || '';
                document.getElementById('goalModal').style.display = 'block';
            } catch (e) {}
        }
        function closeGoalModal(){
            document.getElementById('goalModal').style.display = 'none';
        }
    </script>

<?php endif; ?>
