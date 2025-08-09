<?php $this->assign('title','Admin Dashboard'); ?>
<h1>Admin Dashboard</h1>
<p>Welcome, <?= h($this->request->getAttribute('identity')?->get('email')) ?></p>
