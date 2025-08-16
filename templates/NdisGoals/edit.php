<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NdisGoal $ndisGoal
 * @var string[]|\Cake\Collection\CollectionInterface $participants
 */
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
                        // 其他角色可编辑
                        echo $this->Form->control('participant_id', ['options' => $participants, 'label' => __('Participant')]);
                    }

                    echo $this->Form->control('title');
                    echo $this->Form->control('description');
                    echo $this->Form->control('status');
                    echo $this->Form->control('target_date', ['empty' => true]);
                ?>
            </fieldset>
            <div style="margin-top: 20px;">
                <?= $this->Form->button(__('Submit')) ?>
                <?php
                $backUrl = $this->request->getQuery('redirect')
                    ?: $this->request->referer(true)
                        ?: ['action' => 'index'];
                ?>
                <?= $this->Html->link(__('Back'), $backUrl, ['class' => 'button']) ?>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
