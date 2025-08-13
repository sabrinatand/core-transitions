<?php
/**
 * @var \App\Model\Entity\Account $account
 * @var string $resetLink
 */
?>
<!doctype html>
<html>
<body style="font-family:Arial,Helvetica,sans-serif;line-height:1.5;">
<h2 style="margin:0 0 12px;">Reset your password</h2>
<p>Hello<?= !empty($account->name) ? ' ' . h($account->name) : '' ?>,</p>
<p>We received a request to reset your password for <strong>CORE Transitions</strong>.
    Click the button below to choose a new one. This link is valid for <strong>15 minutes</strong>.</p>
<p style="margin:20px 0;">
    <a href="<?= h($resetLink) ?>"
       style="display:inline-block;padding:10px 16px;background:#0d6efd;color:#fff;text-decoration:none;border-radius:4px;">
        Reset your password
    </a>
</p>
<p>If you didn’t request this, you can safely ignore this email.</p>
<p style="color:#6c757d;">This message was sent to <?= h($account->email) ?>.</p>
</body>
</html>
