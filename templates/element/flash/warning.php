<?php
if (!isset($params['escape']) || $params['escape'] !== false) { $message = h($message); }
$timeout = (int)($params['timeout'] ?? 5000);
$title   = (string)($params['title']   ?? __('Warning'));
$extra   = (string)($params['class']   ?? '');
?>
<div class="toast toast--warning <?= h($extra) ?>" role="status" data-timeout="<?= $timeout ?>">
    <?= $this->Html->image('icons/warning.png', ['alt'=>'', 'class'=>'toast__iconImg']) ?>
    <div class="toast__body"><span class="toast__title"><?= h($title) ?></span><span><?= $message ?></span></div>
    <button class="toast__close" aria-label="<?= __('Dismiss') ?>">×</button>
</div>
