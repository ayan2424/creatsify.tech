<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/core/App.php';
new Core\App(dirname(__DIR__));
echo json_encode(App\Models\WebVitals::report(), JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
