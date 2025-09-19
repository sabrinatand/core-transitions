<?php
if (!isset($params['escape']) || $params['escape'] !== false) { $message = h($message); }
$timeout = (int)($params['timeout'] ?? 4000);
$title   = (string)($params['title']   ?? __('Success'));
$extra   = (string)($params['class']   ?? '');
?>
<div class="toast toast--success <?= h($extra) ?>" role="status" data-timeout="<?= $timeout ?>">
    <div class="toast__icon">
        <?= $this->Html->image('icons/success.png', ['alt' => '', 'class' => 'toast__iconImg']) ?>
    </div>
    <div class="toast__body"><span class="toast__title"><?= h($title) ?></span><span><?= $message ?></span></div>
    <button class="toast__close" aria-label="<?= __('Dismiss') ?>">×</button>
</div>

