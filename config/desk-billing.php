<?php
use App\Controllers\Api\BillingController;
use Core\Router;

$router->group(['prefix'=>'/api/v1/admin','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/billing',[BillingController::class,'handle']);
    $r->post('/billing',[BillingController::class,'handle']);
});
