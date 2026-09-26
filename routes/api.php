<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\crm\CrmWhatsAppController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider or bootstrap/app.php.
|
*/

// Gupshup & WhatsApp Webhook Endpoints (GET and POST supported)
Route::match(['get', 'post'], '/gupshup/webhook', [CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/api/gupshup/webhook', [CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/v1/whatsapp/webhook', [CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/api/v1/whatsapp/webhook', [CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/whatsapp/webhook', [CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/api/whatsapp/webhook', [CrmWhatsAppController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/webhook/whatsapp', [CrmWhatsAppController::class, 'handleWebhook']);

// Gupshup Template Send API Endpoint
Route::post('/v1/whatsapp/send/template', [CrmWhatsAppController::class, 'sendTemplateMessage']);
Route::post('/v1/whatsapp/send', [CrmWhatsAppController::class, 'sendMessage']);
