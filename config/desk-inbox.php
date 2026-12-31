<?php
declare(strict_types=1);

use App\Controllers\Api\DeskInboxController;
use Core\Router;

$router->group(['prefix'=>'/api/v1/admin/inbox','middleware'=>['auth','csrf','demo']],static function (Router $r) {
    $r->get('/{channel}/work',[DeskInboxController::class,'work']);
    $r->post('/{channel}/work',[DeskInboxController::class,'work']);
    $r->get('/{channel}',[DeskInboxController::class,'threads']);
    $r->get('/{channel}/messages',[DeskInboxController::class,'messages']);
    $r->post('/chat/action',[DeskInboxController::class,'action']);
    $r->post('/{channel}/send',[DeskInboxController::class,'send']);
});

$router->post('/api/webhooks/inbox',[\App\Controllers\Api\InboxRelayController::class,'receive']);
