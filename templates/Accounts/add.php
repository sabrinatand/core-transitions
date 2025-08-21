<!-- templates/Accounts/add.php -->
<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Account $account
 */
?>
<style>
    .accounts.form textarea{
        resize:vertical; width:100%; max-width:100%; box-sizing:border-box;
        overflow-x:hidden; word-break:break-word; overflow-wrap:anywhere; white-space:pre-wrap;
    }
    .char-hint{display:block;margin-top:4px;font-size:.85rem;opacity:.8}
    .char-hint.too-long{color:#b00020;opacity:1}
</style>

<div class="row">
    <div class="column column-80">
        <div class="accounts form content">
            <?= $this->Form->create($account, ['novalidate' => true]) ?>

            <fieldset>
                <legend><?= __('Add Account') ?></legend>

                <?php
                echo $this->Form->control('email', [
                    'label'=>'Email *','type'=>'text','inputmode'=>'email','placeholder'=>'Please enter your email',
                    'autocomplete'=>'username','maxlength'=>100,
                ]);

                echo $this->Form->control('password', [
                    'label'=>'Password *','type'=>'password','placeholder'=>'At least 8 characters',
                    'autocomplete'=>'new-password','maxlength'=>20,
                ]);

                echo $this->Form->control('confirm_password', [
                    'label'=>'Confirm Password *','type'=>'password','placeholder'=>'Re-enter your password',
                    'autocomplete'=>'new-password','maxlength'=>20,
                ]);

                echo $this->Form->control('role', [
                    'type'=>'select','label'=>__('Role *'),'empty'=>__('-- Select role --'),
                    'options'=>[
                        'admin'=>__('Admin'),'guardian'=>__('Guardian'),
                        'participant'=>__('Participant'),'supportworker'=>__('Support Worker'),
                    ],
                ]);

                echo $this->Form->control('is_active', ['label'=>__('Active')]);
                ?>
            </fieldset>

            <div id="block-admin" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Admin Profile</h4>
                <?= $this->Form->control('admin.first_name', ['label'=>'First name *','maxlength'=>30,'autocomplete'=>'given-name']) ?>
                <?= $this->Form->control('admin.last_name',  ['label'=>'Last name *','maxlength'=>30,'autocomplete'=>'family-name']) ?>
            </div>

            <div id="block-guardian" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Guardian Profile</h4>
                <?= $this->Form->control('guardian.name', ['label'=>'Name *','maxlength'=>120]) ?>
                <?= $this->Form->control('guardian.relationship_with_participant', ['label'=>'Relationship','maxlength'=>80]) ?>
            </div>

            <div id="block-participant" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Participant Profile</h4>
                <?= $this->Form->control('participant.first_name', ['label'=>'First name *','maxlength'=>30,'autocomplete'=>'given-name']) ?>
                <?= $this->Form->control('participant.last_name',  ['label'=>'Last name *','maxlength'=>30,'autocomplete'=>'family-name']) ?>
                <?= $this->Form->control('participant.date_of_birth', [
                    'type'        => 'date',
                    'label'       => 'Date of birth',
                    'min'         => '1900-01-01',
                    'max'         => date('Y-m-d'),
                    'placeholder' => 'YYYY-MM-DD'
                ]) ?>


                <?= $this->Form->control('participant.diagnosis', [
                    'type'=>'textarea','label'=>'Diagnosis','rows'=>3,'maxlength'=>300,
                ]) ?>
                <!-- counter will be injected here automatically -->

                <?= $this->Form->control('participant.notes', [
                    'type'=>'textarea','label'=>'Notes','rows'=>5,'maxlength'=>800,
                ]) ?>
                <!-- counter will be injected here automatically -->
            </div>

            <div id="block-supportworker" class="role-block" style="display:none;margin-top:12px;">
                <h4 style="margin-bottom:8px;">Support Worker Profile</h4>
                <?= $this->Form->control('support_worker.first_name', ['label'=>'First name *','maxlength'=>30,'autocomplete'=>'given-name']) ?>
                <?= $this->Form->control('support_worker.last_name',  ['label'=>'Last name *','maxlength'=>30,'autocomplete'=>'family-name']) ?>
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
    (function(){
        // role toggling
        const sel=document.querySelector('select[name="role"]');
        const blocks={
            admin:document.getElementById('block-admin'),
            guardian:document.getElementById('block-guardian'),
            participant:document.getElementById('block-participant'),
            supportworker:document.getElementById('block-supportworker'),
        };
        const toggle=(role)=>{
            Object.values(blocks).forEach(b=>b.style.display='none');
            if(role && blocks[role]) blocks[role].style.display='block';
        };
        if(sel){
            toggle((sel.value||'').toLowerCase());
            sel.addEventListener('change',e=>toggle(e.target.value.toLowerCase()));
        }

        // generic character counters for any textarea with maxlength
        function attachCounters(root){
            root.querySelectorAll('textarea[maxlength]').forEach(ta=>{
                if(ta._hasCharCounter) return;
                ta._hasCharCounter = true;

                const max=parseInt(ta.getAttribute('maxlength'),10)||0;
                if(!max) return;

                let hint = ta.nextElementSibling;
                if(!(hint && hint.classList && hint.classList.contains('char-hint'))){
                    hint=document.createElement('small');
                    hint.className='char-hint';
                    hint.setAttribute('aria-live','polite');
                    ta.insertAdjacentElement('afterend',hint);
                }

                const update=()=>{
                    // clamp after paste/type
                    if(ta.value.length>max) ta.value=ta.value.slice(0,max);
                    const remaining=max - ta.value.length;
                    hint.textContent = `${remaining} characters remaining`;
                    hint.classList.toggle('too-long', remaining<0);
                };

                ta.addEventListener('input',update);
                ta.addEventListener('paste',()=>setTimeout(update,0));
                update();
            });
        }

        // run once now
        attachCounters(document);

        // re-run after role change to refresh counters inside newly shown block
        if(sel){
            sel.addEventListener('change', ()=> {
                setTimeout(()=>attachCounters(document), 0);
            });
        }
    })();

    // clamp year to 4 digits for date_of_birth field
    document.addEventListener('DOMContentLoaded', () => {
        const dob = document.querySelector('input[name="participant[date_of_birth]"]');
        if (dob) {
            dob.addEventListener('input', (e) => {
                const parts = e.target.value.split('-'); // [YYYY, MM, DD]
                if (parts[0] && parts[0].length > 4) {
                    parts[0] = parts[0].slice(0, 4);
                    e.target.value = parts.join('-');
                }
            });
        }
    });

</script>
