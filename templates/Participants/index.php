<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Participant> $participants
 */
$this->assign('title', __('Participants'));


$fullName = fn($p) => trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? ''));
?>
<section class="pl-shell container">
    <header class="pl-head">
        <h1 class="pl-title"><?= __('Participants') ?></h1>

        <div class="pl-tools">
            <label class="pl-search">
                <input id="plSearch" type="search" placeholder="<?= h(__('Search by name…')) ?>" autocomplete="off">
                <span class="icon" aria-hidden="true">🔎</span>
            </label>

            <label class="pl-filter">
                <select id="plFilter">
                    <option value="all"><?= __('All') ?></option>
                    <option value="has-goals"><?= __('With goals') ?></option>
                    <option value="no-goals"><?= __('Without goals') ?></option>
                </select>
            </label>

        </div>
    </header>

    <?php if (empty($participants)): ?>
        <div class="card empty"><?= __('No participants yet.') ?></div>
    <?php else: ?>
        <ul class="pl-list" id="plList">
            <?php foreach ($participants as $p): ?>
                <?php
                $name   = $fullName($p);
                $goalsN = isset($p->ndis_goals) ? count($p->ndis_goals) : (int)($p->goals_count ?? 0);
                $tag    = $goalsN > 0 ? 'has-goals' : 'no-goals';
                ?>
                <li class="pl-item card" data-name="<?= h(mb_strtolower($name)) ?>" data-tag="<?= h($tag) ?>">
                    <a class="pl-link" href="<?= $this->Url->build(['action' => 'view', $p->id]) ?>">
                        <div class="pl-avatar" aria-hidden="true"><?= strtoupper(mb_substr($p->first_name ?? $name, 0, 1)) ?></div>
                        <div class="pl-main">
                            <div class="pl-name"><?= h($name ?: __('(No name)')) ?></div>
                            <div class="pl-sub muted">
                                <?= $p->hasValue('account') ? h($p->account->email) : '—' ?>
                            </div>
                            <div class="pl-chips">
                                <span class="chip"><?= __('Goals: {0}', $goalsN) ?></span>
                                <?php if (!empty($p->date_of_birth)): ?>
                                    <span class="chip chip-grey"><?= h($p->date_of_birth) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="pl-cta" aria-hidden="true">›</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- keep your paginator if you need it -->
    <div class="paginator" style="margin-top:12px;">
        <ul class="pagination">
            <?= $this->Paginator->first('<< ' . __('first')) ?>
            <?= $this->Paginator->prev('< ' . __('previous')) ?>
            <?= $this->Paginator->numbers() ?>
            <?= $this->Paginator->next(__('next') . ' >') ?>
            <?= $this->Paginator->last(__('last') . ' >>') ?>
        </ul>
    </div>
</section>

<script>
    (function(){
        const q = document.getElementById('plSearch');
        const f = document.getElementById('plFilter');
        const list = document.getElementById('plList');
        if(!list) return;
        function apply(){
            const term = (q?.value || '').trim().toLowerCase();
            const tag  = f?.value || 'all';
            list.querySelectorAll('.pl-item').forEach(li=>{
                const matchName = !term || (li.dataset.name || '').includes(term);
                const matchTag  = (tag === 'all') || (li.dataset.tag === tag);
                li.style.display = (matchName && matchTag) ? '' : 'none';
            });
        }
        q?.addEventListener('input', apply);
        f?.addEventListener('change', apply);
        apply();
    })();
</script>
