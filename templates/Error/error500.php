<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var \Throwable|\Error|null $error
 */
use Cake\Core\Configure;
use Cake\Error\Debugger;

$this->assign('title', 'Something went wrong');

$this->layout = Configure::read('debug') ? 'dev_error' : 'error';

if (Configure::read('debug')) {
    $this->assign('templateName', 'error500.php');
    $this->start('file');
    if (isset($error) && $error instanceof \Throwable) {
        $file = $error->getFile();
        $line = $error->getLine();
        echo '<strong>Error in: </strong>';
        echo $this->Html->link(
            sprintf('%s, line %s', Debugger::trimPath($file), $line),
            Debugger::editorUrl($file, $line)
        );
    }
    echo $this->element('auto_table_warning');
    $this->end();
}
?>
<h1>500 - An Internal Error Has Occurred</h1>
<p class="error">
    <strong>Error:</strong>
    <?= h($message ?: 'Please try again later.') ?>
</p>
<p>
    <a href="<?= $this->Url->build('/') ?>">Back Home</a>
</p>

