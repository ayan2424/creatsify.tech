<?php
declare(strict_types=1);
use App\Controllers\Api\DeskCmsController;
use Core\Router;

$router->group(['prefix'=>'/api/v1/admin/cms','middleware'=>['auth','csrf','demo']],static function(Router $r) {
    $r->get('/{section}',[DeskCmsController::class,'read']);
    $r->post('/{section}',[DeskCmsController::class,'write']);
});
