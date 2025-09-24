<?php
if (!isset($params['escape']) || $params['escape'] !== false) { $message = h($message); }
$timeout = (int)($params['timeout'] ?? 5000);
$title   = (string)($params['title'] ?? __('Warning'));
$extra   = (string)($params['class'] ?? '');
?>
<div class="toast toast--warning <?= h($extra) ?>" role="status" data-timeout="<?= $timeout ?>">
    <?= $this->Html->image('icons/warning.png', ['alt' => '', 'class' => 'toast-icon']) ?>
    <div class="toast__body">
        <strong class="toast__title"><?= $title ?></strong>
        <div class="toast__text"><?= $message ?></div>
    </div>
    <button class="toast__close" aria-label="<?= __('Dismiss') ?>">
        <?= $this->Html->image('cross.png', ['alt' => '']) ?>
    </button>
</div>
