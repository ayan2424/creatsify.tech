<?php

/**
 * Creatsify Studio - Application Routes Configuration
 * Zero-framework high-speed routing table
 */

use Core\Router;

if (!isset($router)) {
    return;
}

/** @var Router $router */
require __DIR__.'/desk.php';
require __DIR__.'/portal.php';

// --------------------------------------------------------------------------
// Public pages are rendered by Next.js. Keep older form submissions working.
// --------------------------------------------------------------------------
$router->post('/reviews', [\App\Controllers\ReviewsController::class, 'store'], ['csrf']);
$router->post('/contact', [\App\Controllers\ContactController::class, 'submit'], ['csrf']);
$router->post('/support', [\App\Controllers\SupportController::class, 'submit'], ['csrf']);
$router->get('/sitemap.xml', [\App\Controllers\SitemapController::class, 'index']);

// --------------------------------------------------------------------------
// Public API Endpoints (Next.js Headless Bridge, Chat Engine, Contact AJAX, Meta Webhooks)
// --------------------------------------------------------------------------
$router->get('/api/v1/csrf', [\App\Controllers\Api\PublicApiController::class, 'csrf']);
$router->get('/api/v1/team', [\App\Controllers\Api\PublicApiController::class, 'team']);
$router->get('/api/v1/bootstrap', [\App\Controllers\Api\PublicApiController::class, 'bootstrap']);
$router->get('/api/v1/home', [\App\Controllers\Api\PublicApiController::class, 'home']);
$router->get('/api/v1/projects', [\App\Controllers\Api\PublicApiController::class, 'projects']);
$router->get('/api/v1/projects/{slug}', [\App\Controllers\Api\PublicApiController::class, 'projectShow']);
$router->get('/api/v1/services', [\App\Controllers\Api\PublicApiController::class, 'services']);
$router->post('/api/v1/estimate', [\App\Controllers\Api\EstimateController::class, 'preview'], ['csrf']);
$router->get('/api/v1/packages', [\App\Controllers\Api\PublicApiController::class, 'packages']);
$router->get('/api/v1/reviews', [\App\Controllers\Api\PublicApiController::class, 'reviews']);
$router->post('/api/v1/reviews', [\App\Controllers\ReviewsController::class, 'store'], ['csrf']);
$router->get('/api/v1/posts', [\App\Controllers\Api\PublicApiController::class, 'posts']);
$router->get('/api/v1/posts/{slug}', [\App\Controllers\Api\PublicApiController::class, 'postShow']);
$router->post('/api/v1/csp-report', [\App\Controllers\Api\PublicApiController::class, 'policyReport']);
$router->post('/api/v1/analytics/hit', [\App\Controllers\Api\PublicApiController::class, 'analyticsHit']);

$router->post('/api/contact', [\App\Controllers\ContactController::class, 'submit'], ['csrf']);
$router->post('/api/support', [\App\Controllers\SupportController::class, 'submit'], ['csrf']);
$router->post('/api/webhooks/gumroad', [\App\Controllers\GumroadWebhookController::class, 'handle']);
$router->post('/api/webhooks/twilio/sms', [\App\Controllers\SmsWebhookController::class, 'handle']);
$router->post('/api/chat/send', [\App\Controllers\ChatController::class, 'send']);
$router->get('/api/chat/messages', [\App\Controllers\ChatController::class, 'messages']);
$router->get('/api/chat/poll', [\App\Controllers\ChatController::class, 'messages']);
$router->post('/api/chat/rate', [\App\Controllers\ChatController::class, 'rate']);

// WhatsApp Cloud API Webhook Handshake (GET) & Incoming Messages (POST)
$router->get('/api/webhooks/whatsapp', [\App\Controllers\WebhookController::class, 'whatsapp']);
$router->post('/api/webhooks/whatsapp', [\App\Controllers\WebhookController::class, 'whatsapp']);
