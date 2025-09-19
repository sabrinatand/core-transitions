<?php
if (!isset($params['escape']) || $params['escape'] !== false) { $message = h($message); }
$timeout = (int)($params['timeout'] ?? 6000);
$title   = (string)($params['title']   ?? __('Error'));
$extra   = (string)($params['class']   ?? '');
?>
<div class="toast toast--error <?= h($extra) ?>" role="alert" data-timeout="<?= $timeout ?>">
    <?= $this->Html->image('icons/error.png', ['alt'=>'', 'class'=>'toast__iconImg']) ?>
    <div class="toast__body"><span class="toast__title"><?= h($title) ?></span><span><?= $message ?></span></div>
    <button class="toast__close" aria-label="<?= __('Dismiss') ?>">×</button>
</div>
