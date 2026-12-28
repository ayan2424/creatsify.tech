<?php
declare(strict_types=1);
use App\Controllers\Api\DeskAuthController;
use App\Controllers\Api\DeskStaffController;
use Core\Router;
use App\Controllers\Api\DeskRecoveryController;

$router->group(['prefix'=>'/api/v1/admin'],static function(Router $r): void {
    $r->post('/forgot',[DeskRecoveryController::class,'forgot'],['csrf','demo']);
    $r->post('/reset',[DeskRecoveryController::class,'reset'],['csrf','demo']);
    $r->get('/session',[DeskAuthController::class,'session']);
    $r->post('/login',[DeskAuthController::class,'login'],['csrf']);
    $r->post('/logout',[DeskAuthController::class,'logout'],['csrf']);
    $r->group(['middleware'=>['auth','csrf','demo']],static function(Router $r): void {
        $r->get('/security',[DeskAuthController::class,'security']);
        $r->post('/security',[DeskAuthController::class,'update']);
        $r->get('/roles',[DeskStaffController::class,'roles']);
        $r->post('/roles',[DeskStaffController::class,'saveRole']);
        $r->get('/users',[DeskStaffController::class,'users']);
        $r->post('/users',[DeskStaffController::class,'saveUser']);
    });
});
