<?php
use App\Controllers\Api\DeliveryController;
use Core\Router;

$router->group(['prefix'=>'/api/v1/admin','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/delivery',[DeliveryController::class,'handle']);
    $r->post('/delivery/{action}',[DeliveryController::class,'handle']);
});
