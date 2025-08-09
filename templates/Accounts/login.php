<?php
$this->assign('title','Login');
echo $this->Form->create(null);
echo $this->Form->control('email', ['required' => true]);
echo $this->Form->control('password', ['required' => true]);
echo $this->Form->button('Login', ['class' => 'btn btn-primary']);
echo $this->Form->end();
?>

