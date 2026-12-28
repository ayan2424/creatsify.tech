<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require $root.'/core/App.php';
new Core\App($root);
\App\Models\DeskExports::run();
