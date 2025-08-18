<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
?>
<div class="row">
    <div class="column column-80">
        <div class="accounts form content">

            <?= $this->Form->create($account, ['novalidate' => true]) ?>

<!--            --><?php //if (!empty($account->getErrors())): ?>
<!--                <div class="error-summary" style="color:#b00020;background:#fff3f3;padding:10px;border-radius:8px;margin-bottom:12px;">-->
<!--                    <strong>--><?php //= __('Please correct the following errors:') ?><!--</strong>-->
<!--                    <ul style="margin:6px 0 0 18px;">-->
<!--                        --><?php //foreach ($account->getErrors() as $field => $errs): ?>
<!--                            --><?php //foreach ($errs as $msg): ?>
<!--                                <li>--><?php //= h(ucfirst((string)$field)) ?><!--: --><?php //= h((string)$msg) ?><!--</li>-->
<!--                            --><?php //endforeach; ?>
<!--                        --><?php //endforeach; ?>
<!--                    </ul>-->
<!--                </div>-->
<!--            --><?php //endif; ?>

            <fieldset>
                <legend><?= __('Add Account') ?></legend>

                <?php
                echo $this->Form->control('email', [
                    'label' => 'Email *',
                    'type' => 'text',
                    'inputmode' => 'email',
                    'placeholder' => 'Please enter your email',
                    'autocomplete' => 'username',
                ]);

                echo $this->Form->control('password', [
                    'label' => 'Password *',
                    'type' => 'password',
                    'placeholder' => 'At least 8 characters',
                    'autocomplete' => 'new-password',
                ]);

                echo $this->Form->control('role', [
                    'type' => 'select',
                    'label' => __('Role *'),
                    'empty' => __('-- Select role --'),
                    'options' => [
                        'admin'         => __('Admin'),
                        'guardian'      => __('Guardian'),
                        'participant'   => __('Participant'),
                        'supportworker' => __('Support Worker'),
                    ],
                ]);

                echo $this->Form->control('is_active', ['label' => __('Active')]);
                ?>
            </fieldset>


            <div id="block-admin" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Admin Profile</h4>
                <?= $this->Form->control('admin.first_name', ['label' => 'First name *']) ?>
                <?= $this->Form->control('admin.last_name',  ['label' => 'Last name *']) ?>
            </div>

            <!-- Guardian profile -->
            <div id="block-guardian" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Guardian Profile</h4>
                <?= $this->Form->control('guardian.name', ['label' => 'Name *']) ?>
                <?= $this->Form->control('guardian.relationship_with_participant', ['label' => 'Relationship']) ?>
            </div>

            <!-- Participant profile -->
            <div id="block-participant" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Participant Profile</h4>
                <?= $this->Form->control('participant.first_name',     ['label' => 'First name *']) ?>
                <?= $this->Form->control('participant.last_name',      ['label' => 'Last name *']) ?>
                <?= $this->Form->control('participant.date_of_birth',  ['type'=>'date','label'=>'Date of birth']) ?>
                <?= $this->Form->control('participant.diagnosis',      ['type'=>'textarea','label'=>'Diagnosis']) ?>
                <?= $this->Form->control('participant.notes',          ['type'=>'textarea','label'=>'Notes']) ?>
            </div>

            <!-- Support Worker profile -->
            <div id="block-supportworker" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Support Worker Profile</h4>
                <?= $this->Form->control('support_worker.first_name', ['label' => 'First name *']) ?>
                <?= $this->Form->control('support_worker.last_name',  ['label' => 'Last name *']) ?>
            </div>

            <div style="display:flex;gap:10px;margin-top:12px;">
                <?= $this->Form->button(__('Submit')) ?>
                <?= $this->Html->link(__('Back'), ['action' => 'index'], ['class' => 'button']) ?>
            </div>

            <?= $this->Form->end() ?>
        </div>
    </div>
</div>

<script>
    (function() {
        const sel = document.querySelector('select[name="role"]');
        const blocks = {
            admin:         document.getElementById('block-admin'),
            guardian:      document.getElementById('block-guardian'),
            participant:   document.getElementById('block-participant'),
            supportworker: document.getElementById('block-supportworker'),
        };
        function toggle(role) {
            Object.values(blocks).forEach(b => b.style.display = 'none');
            if (role && blocks[role]) blocks[role].style.display = 'block';
        }
        if (sel) {
            toggle((sel.value || '').toLowerCase());
            sel.addEventListener('change', e => toggle(e.target.value.toLowerCase()));
        }
    })();
</script>
