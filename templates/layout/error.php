<?php
/**
 * @var \App\View\AppView $this
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($this->fetch('title') ?: 'Error') ?></title>
    <?= $this->Html->meta('icon') ?>

    <?= $this->Html->css(['normalize.min', 'milligram.min', 'fonts', 'cake']) ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>

    <style>
        :root { color-scheme: light dark; }
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            margin: 0; padding: 0;
            background: #f6f7f9;
            min-height: 100vh; display: grid; place-items: center;
        }
        .error-wrap {
            width: min(760px, 92vw);
            background: #fff; border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,.06);
            padding: 28px 24px 22px;
        }
        header h1 {
            font-size: 1.5rem; margin: 0 0 .25rem 0;
        }
        .sub {
            color: #6b7280; margin: 0 0 1rem 0; font-size: .95rem;
        }
        .flash { margin-bottom: .75rem; }
        .content { margin: .5rem 0 1.25rem; }
        .actions { display: flex; gap: .5rem; flex-wrap: wrap; }
        .btn {
            appearance: none; border: 0; border-radius: 999px;
            padding: .6rem .95rem; cursor: pointer; font-weight: 600;
            background: #111827; color: #fff; text-decoration: none; display: inline-block;
        }
        .btn.secondary { background: #e5e7eb; color: #111827; }
        @media (prefers-color-scheme: dark) {
            body { background: #0b0e14; }
            .error-wrap { background: #0f131a; box-shadow: 0 10px 30px rgba(0,0,0,.35); }
            .sub { color: #9ca3af; }
            .btn.secondary { background: #1f2937; color: #e5e7eb; }
        }
    </style>

    <?= $this->fetch('script') ?>
</head>
<body>
<main class="error-wrap" role="main" aria-labelledby="error-title">
    <header>
        <h1 id="error-title"><?= h($this->fetch('title') ?: 'Something went wrong') ?></h1>
        <p class="sub">An error occurred while processing your request.</p>
    </header>

    <div class="flash">
        <?= $this->Flash->render() ?>
    </div>

    <section class="content">
        <?= $this->fetch('content') ?>
    </section>
</main>
</body>
</html>

