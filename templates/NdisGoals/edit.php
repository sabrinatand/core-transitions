<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 */
?>
<?php
use Cake\I18n\FrozenDate;
$today = FrozenDate::today();
?>
<div class="row">
    <div class="column column-80">
        <div class="ndisGoals form content">
            <?= $this->Form->create($ndisGoal) ?>
            <fieldset>
                <legend><?= __('Edit Ndis Goal') ?></legend>
                <?php
                    $identity = $this->request->getAttribute('identity');
                    $role = strtolower((string)($identity?->get('role') ?? ''));

                    if ($role === 'supportworker') {
                        $opts = is_array($participants) ? $participants : $participants->toArray();
                        $label = $opts[$ndisGoal->participant_id] ?? ('#' . $ndisGoal->participant_id);

                        echo $this->Form->label('participant_id', __('Participant'));
                        echo '<div style="padding:6px 0;font-weight:600;">' . h($label) . '</div>';
                        echo $this->Form->hidden('participant_id', ['value' => $ndisGoal->participant_id]);
                    } else {
                        echo $this->Form->control('participant_id', ['options' => $participants, 'label' => __('Participant')]);
                    }

                    echo $this->Form->control('title');
                    echo $this->Form->control('description');
                    echo $this->Form->control('status', [
                        'type'    => 'select',
                        'label'   => __('Status'),
                        'options' => [
                            'planned'     => __('Not Started'),
                            'in_progress' => __('In Progress'),
                            'on_hold'     => __('On Hold'),
                            'completed'   => __('Completed'),
                        ],
                        'empty' => false,
                    ]);

                echo $this->Form->control('target_date', [
                        'type' => 'date',
                        'label' => 'Target Date',
                        'empty' => true,
                        'min' => $today->format('Y-m-d'),
                    ]);
                    echo $this->Form->control('difficulty', [
                        'type' => 'select',
                        'label' => __('Difficulty'),
                        'options' => [
                            'easy'   => __('Easy'),
                            'medium' => __('Medium'),
                            'hard'   => __('Hard'),
                        ],
                        'empty' => false,
                    ])
                ?>
            </fieldset>
            <div style="margin-top: 20px;">
                <?= $this->Form->button(__('Submit')) ?>
                <?php
                $current = $this->request->getRequestTarget();
                $backUrl = null;
                $redir = $this->request->getQuery('redirect');
                if (is_string($redir) && $redir !== '' && $redir !== $current) {
                    $backUrl = $redir;
                }
                if ($backUrl === null) {
                    $ref = $this->request->referer(true);
                    if (is_string($ref) && $ref !== '' && $ref !== $current) {
                        $backUrl = $ref;
                    }
                }
                if ($backUrl === null) {
                    $backUrl = ['controller' => 'NdisGoals', 'action' => 'index'];
                }
                ?>
                <?= $this->Html->link(__('Back'), $backUrl, ['class' => 'button']) ?>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
