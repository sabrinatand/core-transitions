<?php
/**
 * 500 / server error (shows the requested path, same style as 404)
 * @var \App\View\AppView $this
 * @var string $message
 * @var \Throwable|null $error
 */
use Cake\Core\Configure;

$this->setLayout('error');
$this->assign('title', 'Something went wrong');

$path = (string)$this->getRequest()->getUri()->getPath();
?>
<section class="err-wrap" role="region" aria-labelledby="err500-title">
    <h1 id="err500-title" class="err-title">OOPS! SOMETHING WENT WRONG</h1>

    <p class="err-lead">
        The requested address
        <span class="err-path">'<?= h($path ?: '/') ?>'</span>
        was not found on this server or could not be processed.
    </p>

    <div class="err-actions">
        <?= $this->Html->link('Return to Home', '/', ['class' => 'btn rf-btn primary']) ?>
    </div>

    <?php if (Configure::read('debug')): ?>
        <details style="max-width:820px;margin:16px auto 0;text-align:left">
            <summary>Developer details</summary>
            <pre style="overflow:auto;padding:10px;border:1px solid rgba(0,0,0,.1);border-radius:8px;background:#0b1020;color:#d8e0ff;">
<?= h($message ?? 'Internal server error.') ?><?php if (!empty($error)) echo "\n\n".$error->getMessage(); ?>
      </pre>
        </details>
    <?php endif; ?>
</section>

<style>
    /* XL hero, pulled higher on the page (matches your 404) */
    .err-wrap{
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 32px;
        text-align: center;
        min-height: 46vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        padding-top: 8vh;
        gap: 22px;
    }
    .err-title{
        margin: 0;
        font-weight: 900;
        letter-spacing: .3px;
        line-height: 1.12;
        font-size: 3.0rem;
    }
    .err-lead{
        margin: 0;
        max-width: 940px;
        font-size: 1.35rem;
        line-height: 1.6;
    }
    .err-actions{
        display: flex;
        gap: 20px;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        margin-top: 8px;
    }
    .err-wrap .rf-btn.primary{
        padding: 18px 40px;
        border-radius: 9999px;
        font-weight: 800;
        font-size: 1.2rem;
    }
    .err-path{
        font: inherit;           /* same family/size/weight as surrounding text */
        background: transparent; /* no chip background */
        border: 0;
        padding: 0;
        font-weight: 700;        /* keep it a bit emphasized; remove if you prefer */
    }
    @media (min-width: 768px){
        .err-title{ font-size: 3.6rem; }
        .err-lead { font-size: 1.5rem; }
    }
    @media (min-width: 1200px){
        .err-wrap { padding-top: 6vh; min-height: 40vh; }
        .err-title{ font-size: 4.2rem; }
        .err-lead { font-size: 1.65rem; }
        .err-wrap .rf-btn.primary{ padding: 20px 48px; font-size: 1.28rem; }
    }
</style>
