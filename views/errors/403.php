<?php
$this->layout('layouts/error', ['status' => 403, 'title' => 'Access denied']);
?>
<p><?= e($message ?? 'Your account does not have access to this page.') ?></p>
<a href="<?= e(url('/admin/login')) ?>">Sign in</a>
