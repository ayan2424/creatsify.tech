<?php
use App\Controllers\Api\OperationsController;
use Core\Router;
use App\Controllers\Api\DocumentReviewController;

$router->post('/api/v1/contract-review/{action}',[DocumentReviewController::class,'reviewContract'],['csrf','demo']);
$router->post('/api/v1/proposal-review/{action}',[DocumentReviewController::class,'review'],['csrf','demo']);

$router->group(['prefix'=>'/api/v1/admin/records','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/clients/activity',[OperationsController::class,'workspace']);
    $r->post('/clients/activity/{action}',[OperationsController::class,'workspace']);
    $r->get('/workload',[OperationsController::class,'workload']);
    $r->get('/{section}',[OperationsController::class,'read']);
    $r->post('/{section}/{action}',[OperationsController::class,'write']);
});

$router->group(['prefix'=>'/api/v1/admin','middleware'=>['auth','csrf','demo']],static function(Router $r){
    $r->get('/contracts',[DocumentReviewController::class,'contracts']);
    $r->post('/contracts',[DocumentReviewController::class,'contracts']);
    $r->post('/contracts/review',[DocumentReviewController::class,'manageContract']);
    $r->post('/proposals/project',[\App\Controllers\Api\ProposalController::class,'project']);
    $r->post('/proposals/review',[DocumentReviewController::class,'manage']);
    $r->get('/proposals/catalogue',[\App\Controllers\Api\ProposalController::class,'catalogue']);
    $r->get('/proposals/templates',[\App\Controllers\Api\ProposalController::class,'templates']);
    $r->post('/proposals/templates',[\App\Controllers\Api\ProposalController::class,'templates']);
    $r->get('/proposals',[\App\Controllers\Api\ProposalController::class,'handle']);
    $r->post('/proposals',[\App\Controllers\Api\ProposalController::class,'handle']);
    $r->get('/pipeline',[\App\Controllers\Api\PipelineController::class,'handle']);
    $r->post('/pipeline/{action}',[\App\Controllers\Api\PipelineController::class,'handle']);
});
