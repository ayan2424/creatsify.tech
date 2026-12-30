<?php
use App\Controllers\Api\OperationsController;
use Core\Router;

$router->group(['prefix'=>'/api/v1/admin/records','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/workload',[OperationsController::class,'workload']);
    $r->get('/{section}',[OperationsController::class,'read']);
    $r->post('/{section}/{action}',[OperationsController::class,'write']);
});

$router->group(['prefix'=>'/api/v1/admin','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/pipeline',[\App\Controllers\Api\PipelineController::class,'handle']);
    $r->post('/pipeline/{action}',[\App\Controllers\Api\PipelineController::class,'handle']);
});
