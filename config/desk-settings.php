<?php
declare(strict_types=1);
use App\Controllers\Api\DeskSettingsController;
use Core\Router;

if (!isset($router)) return;
$router->group(['prefix'=>'/api/v1/admin','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/settings',[DeskSettingsController::class,'settings']);
    $r->post('/settings',[DeskSettingsController::class,'save']);
    $r->post('/settings/test-email',[DeskSettingsController::class,'test']);
    $r->get('/integrations',[DeskSettingsController::class,'health']);
    $r->post('/integrations/ai/policy',[DeskSettingsController::class,'ai']);
    $r->post('/integrations/{channel}/control',[DeskSettingsController::class,'control']);
    $r->post('/integrations/{id}/resume',[DeskSettingsController::class,'resume']);
});
