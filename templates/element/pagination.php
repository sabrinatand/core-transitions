<?php
/** @var \Cake\View\View $this */
?>
<nav class="paginator" aria-label="<?= __('Pagination') ?>">
    <ul class="pagination">
        <?= $this->Paginator->first('« ' . __('first')) ?>
        <?= $this->Paginator->prev('‹ ' . __('previous')) ?>
        <?= $this->Paginator->numbers() ?>
        <?= $this->Paginator->next(__('next') . ' ›') ?>
        <?= $this->Paginator->last(__('last') . ' »') ?>
    </ul>
    <p class="pagination-counter">
        <?= $this->Paginator->counter(
            __('Page {{page}} of {{pages}}, showing {{current}} record(s) out of {{count}} total')
        ) ?>
    </p>
</nav>
