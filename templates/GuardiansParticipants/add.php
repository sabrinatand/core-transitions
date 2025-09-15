<?php
/** @var \App\View\AppView $this */
/** @var \App\Model\Entity\GuardiansParticipant $link */
?>
<div class="container" style="max-width:820px;margin:2rem auto;">
    <h2><?= __('Add Guardian ⇆ Participant Link') ?></h2>
    <?= $this->Flash->render() ?>

    <?= $this->Form->create(
        $link,
        [
            'url' => ['action' => 'add'],
            // (this option is not used by FormProtection)
            // 'unlockedFields' => ['account_id', 'participant_id'],
        ]
    ) ?>

    <?php
    // IMPORTANT: unlock fields that are populated by JS after render
    $this->Form->unlockField('account_id');
    $this->Form->unlockField('participant_id');
    ?>

    <fieldset>
        <label for="guardianSearch"><?= __('Guardian (Account)') ?></label>
        <input id="guardianSearch" type="text" placeholder="<?= __('Type guardian name or email…') ?>" autocomplete="off">
        <?= $this->Form->hidden('account_id', ['id' => 'guardianId']) ?>
        <div id="guardianList" class="typeahead"></div>

        <label for="participantSearch" style="margin-top:1rem;display:block;">
            <?= __('Participant (Account)') ?>
        </label>
        <input id="participantSearch" type="text" placeholder="<?= __('Type participant name…') ?>" autocomplete="off">
        <?= $this->Form->hidden('participant_id', ['id' => 'participantId']) ?>
        <div id="participantList" class="typeahead"></div>

        <div style="margin-top:1rem;">
            <?= $this->Form->control('relationship', [
                'label' => __('Relationship (optional)'),
                'maxlength' => 32
            ]) ?>
        </div>
    </fieldset>

    <div style="margin-top:1rem;display:flex;gap:.5rem;">
        <?= $this->Form->button(__('Save'), ['class' => 'button']) ?>
        <?= $this->Html->link(__('Cancel'), ['action' => 'index'], ['class' => 'button button-outline']) ?>
    </div>

    <?= $this->Form->end() ?>
</div>

<style>
    .typeahead { position: relative; }
    .ta-box { position:absolute; z-index:30; list-style:none; margin:.25rem 0 0; padding:0; width:100%; max-height:260px; overflow:auto; background:#fff; border:1px solid #ccc; }
    .ta-item { padding:.55rem .75rem; cursor:pointer; }
    .ta-item:hover, .ta-item.ta-active { background:#f5f5f5; }
    .ta-empty, .ta-loading { padding:.55rem .75rem; color:#666; }
    mark { background:#ffe08a; }
</style>

<script>
    function escapeHtml(s){return String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
    function escapeRegExp(s){return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');}
    function hi(label, q){
        if(!q) return escapeHtml(label);
        const re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
        return escapeHtml(label).replace(re, '<mark>$1</mark>');
    }

    function attachTypeahead({input,list,hidden,url}) {
        let t=null, idx=-1, items=[];
        const show=html=>{ list.innerHTML=''; const box=document.createElement('ul'); box.className='ta-box'; box.innerHTML=html; list.appendChild(box); };
        const hide=()=>{ list.innerHTML=''; idx=-1; items=[]; };

        input.addEventListener('input', ()=>{
            hidden.value='';
            const q=input.value.trim();
            if(q.length<1){ hide(); return; }
            clearTimeout(t); show('<li class="ta-loading">Loading…</li>');
            t=setTimeout(async ()=>{
                try {
                    const r=await fetch(url+encodeURIComponent(q),{headers:{'Accept':'application/json'}});
                    if(!r.ok){ show('<li class="ta-empty">Error</li>'); return; }
                    const data=await r.json(); items=data.items||[]; // [{id,label}]
                    if(!items.length){ show('<li class="ta-empty">No results</li>'); return; }
                    const html=items.map((it,i)=>`<li class="ta-item${i===0?' ta-active':''}" data-i="${i}">${hi(it.label,q)} <small>(#${it.id})</small></li>`).join('');
                    show(html); idx=0;
                    list.querySelectorAll('.ta-item').forEach(li=>li.addEventListener('click',()=>select(parseInt(li.dataset.i,10))));
                } catch(e){ show('<li class="ta-empty">Error</li>'); }
            }, 180);
        });

        function select(i){ if(!items[i]) return; input.value=`${items[i].label} (#${items[i].id})`; hidden.value=items[i].id; hide(); }

        input.addEventListener('keydown', e=>{
            const box=list.querySelector('.ta-box'); if(!box) return;
            const max=items.length-1;
            if(e.key==='ArrowDown'){ e.preventDefault(); idx=Math.min(max,idx+1); move(); }
            if(e.key==='ArrowUp'){ e.preventDefault(); idx=Math.max(0,idx-1); move(); }
            if(e.key==='Enter'){ e.preventDefault(); select(idx>=0?idx:0); }
            function move(){ box.querySelectorAll('.ta-item').forEach((li,j)=>li.classList.toggle('ta-active', j===idx)); box.querySelector('.ta-active')?.scrollIntoView({block:'nearest'}); }
        });

        document.addEventListener('click', e=>{ if(!list.contains(e.target)&&e.target!==input) hide(); });
    }

    document.addEventListener('DOMContentLoaded', ()=>{
        attachTypeahead({
            input:  document.getElementById('guardianSearch'),
            list:   document.getElementById('guardianList'),
            hidden: document.getElementById('guardianId'),
            url:    '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'typeaheadGuardians']) ?>?q='
        });
        attachTypeahead({
            input:  document.getElementById('participantSearch'),
            list:   document.getElementById('participantList'),
            hidden: document.getElementById('participantId'),
            url:    '<?= $this->Url->build(['controller'=>'GuardiansParticipants','action'=>'typeaheadParticipants']) ?>?q='
        });
        document.querySelector('form').addEventListener('submit', e=>{
            if(!document.getElementById('guardianId').value || !document.getElementById('participantId').value){
                e.preventDefault(); alert('Please pick a Guardian and a Participant from the list.');
            }
        });
    });
</script>
