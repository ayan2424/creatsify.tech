<?php
$this->layout('layouts/error', ['status' => 404, 'title' => 'Page not found']);
?>
<p><?= e($message ?? 'This page could not be found.') ?></p>
<a href="<?= e(url('/')) ?>">Return home</a>
