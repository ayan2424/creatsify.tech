<?php
use App\Controllers\Api\OperationsController;
use Core\Router;

$router->group(['prefix'=>'/api/v1/admin/records','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/workload',[OperationsController::class,'workload']);
    $r->get('/{section}',[OperationsController::class,'read']);
    $r->post('/{section}/{action}',[OperationsController::class,'write']);
});
