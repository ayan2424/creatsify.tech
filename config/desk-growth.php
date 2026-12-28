<?php
use App\Controllers\Api\StudioJobsController;
use Core\Router;

if (!isset($router)) return;
$router->get('/api/v1/newsletter',static fn()=>['enabled'=>\App\Models\StudioJobs::ready()]);
$router->post('/api/v1/newsletter',[StudioJobsController::class,'subscribe'],['csrf']);
$router->group(['prefix'=>'/api/v1/admin/studio','middleware'=>['auth','csrf','demo']],function(Router $r) {
    $r->get('/{section}',[StudioJobsController::class,'index']);
    $r->post('/{section}',[StudioJobsController::class,'update']);
    $r->get('/backups/{name}',[StudioJobsController::class,'download']);
});
