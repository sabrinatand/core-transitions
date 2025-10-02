<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;

$this->assign('title', 'Page Not Found');

$this->layout = Configure::read('debug') ? 'dev_error' : 'error';

if (Configure::read('debug')) {
    $this->assign('templateName', 'error400.php');
    $this->start('file');
    echo $this->element('auto_table_warning');
    $this->end();
}
?>
<h1>404 - Page Not Found</h1>
<p class="error">
    <strong>Error:</strong>
    <?= h($message ?: 'The page you are looking for could not be found.') ?>
</p>
<p>
    <?= __d('cake', 'The requested address {0} was not found on this server.', "<strong>'" . h($url ?? '') . "'</strong>") ?>
</p>
<p>
    <a href="<?= $this->Url->build('/') ?>">Back Home</a>
</p>
