<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
?>
<div class="row">
<!--    <aside class="column">-->
<!--        <div class="side-nav">-->
<!--            <h4 class="heading">--><?php //= __('Actions') ?><!--</h4>-->
<!--        </div>-->
<!--    </aside>-->
    <div class="column column-80">
        <div class="accounts form content">
            <?= $this->Form->create($account, ['novalidate' => true]) ?>
            <fieldset>
                <legend><?= __('Add Account') ?></legend>
                <?php
                echo $this->Form->control('email', [
                    'label' => 'Email*',
                    'placeholder' => 'Please enter your email'
                ]);

                echo $this->Form->control('password', [
                    'label' => 'Password *',
                    'placeholder' => 'At least 8 characters'
                ]);

                echo $this->Form->control('role', [
                        'type' => 'select',
                        'label' => __('Role'),
                        'empty' => __('-- Select role --'),
                        'options' => [
                            'admin' => __('Admin'),
                            'guardian' => __('Guardian'),
                            'participant' => __('Participant'),
                            'supportworker' => __('Support Worker'),
                        ],
                    ]);
                    echo $this->Form->control('is_active');
                ?>
            </fieldset>
            <div style="display: flex; gap: 10px;">
                <?= $this->Form->button(__('Submit')) ?>
                <?= $this->Html->link(
                    __('Back'),
                    ['action' => 'index'],
                    ['class' => 'button']
                ) ?>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
