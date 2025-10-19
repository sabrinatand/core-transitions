<?php
/**
 * 404 / client error
 * @var \App\View\AppView $this
 * @var string $message
 * @var \Throwable|null $error
 */
$this->setLayout('error');
$this->assign('title', 'Not found');

$path = (string)$this->getRequest()->getUri()->getPath();
?>
<section class="err-wrap" role="region" aria-labelledby="err400-title">
    <h1 id="err400-title" class="err-title">OOPS! NOT FOUND</h1>

    <p class="err-lead">
        The requested address
        <span class="err-path">'<?= h($path ?: '/') ?>'</span>
        was not found on this server.
    </p>

    <div class="err-actions">
        <?= $this->Html->link('Return to Home', '/', ['class' => 'btn rf-btn primary']) ?>
        <a class="err-link" href="javascript:history.back()">Go back</a>
    </div>
</section>

<style>
    /* XL hero, pulled higher on the page */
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
        padding-top: 8vh;   /* raise/lower to taste */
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
    /* primary button matches site styles, just larger here */
    .err-wrap .rf-btn.primary{
        padding: 18px 40px;
        border-radius: 9999px;
        font-weight: 800;
        font-size: 1.2rem;
    }
    /* path text uses the same font as surrounding text */
    .err-path{
        font: inherit;
        font-weight: 700;   /* keep slight emphasis; remove if you prefer */
        background: transparent;
        border: 0;
        padding: 0;
    }
    .err-link{ text-decoration: underline; }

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
