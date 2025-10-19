<?php $this->assign('title', __('Manage News & Events')); ?>
<section class="container">
    <header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <h1><?= h(__('Manage News & Events')) ?></h1>
        <?= $this->Html->link(__('Add Post'), ['controller'=>'NewsEvents','action'=>'add'], ['class'=>'btn rf-btn primary']) ?>
    </header>

    <table class="table">
        <thead>
        <tr>
            <th><?= __('Title') ?></th>
            <th><?= __('Kind') ?></th>
            <th><?= __('Created') ?></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php if ($items->isEmpty()): ?>
            <tr><td colspan="4" class="muted"><?= __('No posts yet.') ?></td></tr>
        <?php endif; ?>

        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= h($it->title) ?></td>
                <td><?= h(ucfirst($it->kind)) ?></td>
                <td><?= $it->created?->i18nFormat('d M Y, h:mm a') ?></td>
                <td style="text-align:right; white-space:nowrap;">
                    <?= $this->Html->link(__('View'), ['controller' => 'NewsEvents', 'action' => 'view', $it->slug]) ?> |
                    <?= $this->Html->link(__('Edit'), ['controller' => 'NewsEvents', 'action' => 'edit', $it->id]) ?> |
                    <?= $this->Form->postLink(
                        __('Delete'),
                        ['controller' => 'NewsEvents', 'action' => 'delete', $it->id],
                        ['confirm' => __('Delete this post?')]
                    ) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
