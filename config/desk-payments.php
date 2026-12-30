<?php
use App\Controllers\Api\PaymentsController;
use Core\Router;

$router->group(['prefix'=>'/api/v1/admin/payments','middleware'=>['auth','csrf','demo']],static function(Router $r){
    foreach (['settings','invoice'] as $method) {
        $r->get('/'.$method,[PaymentsController::class,$method]);
        $r->post('/'.$method,[PaymentsController::class,$method]);
    }
});
$router->post('/api/v1/payments/{action}',[PaymentsController::class,'pay'],['csrf','demo']);
// Provider signatures authenticate this raw request independently of browser sessions.
$router->post('/api/webhooks/payments/{gateway}/{mode}',[PaymentsController::class,'callback'],['demo']);
