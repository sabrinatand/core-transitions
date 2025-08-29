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
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'search-bar-wrapper']) ?>
            <?= $this->Form->hidden('goal_filter', ['value' => $this->request->getQuery('goal_filter')]) ?>
            <?= $this->Form->hidden('sort',        ['value' => $this->request->getQuery('sort')]) ?>

            <div class="search-group w-100">
                <label for="plSearchInput" class="visually-hidden"><?= __('Search') ?></label>
                <div class="input-group">
                    <?= $this->Form->text('q', [
                        'label' => false,
                        'value' => $this->request->getQuery('q'),
                        'placeholder' => __('Search participants'),
                        'class' => 'form-control border-end-0',
                        'id' => 'plSearchInput',
                        'autocomplete' => 'off'
                    ]) ?>
                    <button type="submit" class="btn btn-outline-secondary search-btn" aria-label="Search">
                        <img src="<?= $this->Url->image('search.png') ?>" class="search-icon" alt="">
                    </button>
                </div>
            </div>
            <?= $this->Form->end() ?>
        </div>


        <div class="filter-bar">
            <?= $this->Form->create(null, ['type' => 'get', 'class' => 'filter-form']) ?>
            <?= $this->Form->hidden('q', ['value' => $this->request->getQuery('q')]) ?>

            <div class="filter-grid">
                <div class="form-group">
                    <?= $this->Form->control('goal_filter', [
                        'label'   => __('Status'),
                        'options' => [
                            'all'       => __('All'),
                            'has-goals' => __('With goals'),
                            'no-goals'  => __('Without goals'),
                        ],
                        'default' => $this->request->getQuery('goal_filter', 'all'),
                        'class'   => 'form-select'
                    ]) ?>
                </div>

                <div class="form-group">
                    <?= $this->Form->control('sort', [
                        'label'   => __('Sort By'),
                        'options' => [
                            ''          => __('Default'),
                            'name_asc'  => __('Name A-Z'),
                            'name_desc' => __('Name Z-A'),
                            'newest'    => __('Newest'),
                            'oldest'    => __('Oldest'),
                        ],
                        'default' => $this->request->getQuery('sort', ''),
                        'class'   => 'form-select'
                    ]) ?>
                </div>
            </div>

            <div class="filter-actions">
                <?= $this->Form->button(__('Apply Filter'), [
                    'class' => 'btn rf-btn primary',
                    'type'  => 'submit'
                ]) ?>

                <a href="<?= $this->Url->build(['action' => 'index']) ?>"
                   class="btn rf-btn" role="button">
                    <?= __('Clear Filter') ?>
                </a>
            </div>

            <?= $this->Form->end() ?>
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
                                    <span class="chip chip-grey">
                                        <?= $this->Time->i18nFormat($p->date_of_birth, 'dd/MM/yyyy') ?>
                                      </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="pl-cta" aria-hidden="true">›</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>


            <?php
            $this->Paginator->options([
                'url' => [
                    'action' => 'index',
                    '?'      => $this->request->getQueryParams(),
                ],
            ]);
            ?>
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
        const input = document.getElementById('plSearchInput');
        const list  = document.getElementById('plList');
        if(!input || !list) return;
        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            list.querySelectorAll('.pl-item').forEach(li => {
                const name = (li.dataset.name || '').toLowerCase();
                li.style.opacity = (!term || name.includes(term)) ? '1' : '0.35';
            });
        });
    })()

</script>
