<?php
use App\Controllers\Api\PortalController;
use Core\Router;
if (!isset($router)) return;

$router->group(['prefix'=>'/api/v1/admin','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/portal-slots',[PortalController::class,'calendar']);
    $r->post('/portal-slots',[PortalController::class,'calendar']);
    $r->get('/portal-project',[PortalController::class,'project']);
    $r->post('/portal-project',[PortalController::class,'project']);
    $r->get('/portal',[PortalController::class,'staff']);
    $r->post('/portal',[PortalController::class,'staff']);
});
$router->get('/api/v1/client/{action}',[PortalController::class,'handle']);
$router->post('/api/v1/client/{action}',[PortalController::class,'handle'],['csrf','demo']);
$router->get('/api/v1/discovery',[\App\Controllers\Api\DiscoveryController::class,'handle']);
$router->post('/api/v1/discovery',[\App\Controllers\Api\DiscoveryController::class,'handle'],['csrf','demo']);
