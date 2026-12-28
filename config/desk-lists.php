<?php
use App\Controllers\Api\DeskListsController;
use Core\Router;
if (!isset($router)) return;

$router->group(['prefix'=>'/api/v1/admin/lists','middleware'=>['auth','csrf','demo']],function (Router $r) {
    $r->get('/{section}', [DeskListsController::class,'index']);
    $r->post('/{section}/settings', [DeskListsController::class,'settings']);
    $r->post('/{section}/exports', [DeskListsController::class,'createExport']);
    $r->get('/{section}/exports', [DeskListsController::class,'history']);
    $r->get('/{section}/exports/{token}', [DeskListsController::class,'download']);
});
