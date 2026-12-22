<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CommunicationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\FacebookLeadWebhookController;
use App\Http\Controllers\Api\FollowUpController;
use App\Http\Controllers\Api\MasterController;
use App\Http\Controllers\Api\MessagingController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\MobileAppController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::get('/app-version', [MobileAppController::class, 'apiVersion']);

// Public Meta WhatsApp Cloud API Webhook
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle']);

// Public Meta Facebook Lead Ads Webhook + External Website Lead Intake
Route::get('/webhooks/facebook-leads', [FacebookLeadWebhookController::class, 'verify']);
Route::post('/webhooks/facebook-leads', [FacebookLeadWebhookController::class, 'handle']);
Route::post('/webhooks/lead-intake', [FacebookLeadWebhookController::class, 'handleExternalIntake']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [DashboardController::class, 'summary']);

    // Masters (Categories, Pipeline Statuses, Lead Sources, Staff)
    Route::get('/categories', [MasterController::class, 'categories']);
    Route::post('/categories', [MasterController::class, 'storeCategory']);
    Route::put('/categories/{category}', [MasterController::class, 'updateCategory']);
    Route::delete('/categories/{category}', [MasterController::class, 'destroyCategory']);

    Route::get('/statuses', [MasterController::class, 'statuses']);
    Route::post('/statuses', [MasterController::class, 'storeStatus']);
    Route::put('/statuses/{status}', [MasterController::class, 'updateStatus']);

    Route::get('/sources', [MasterController::class, 'sources']);
    Route::post('/sources', [MasterController::class, 'storeSource']);
    Route::put('/sources/{source}', [MasterController::class, 'updateSource']);

    Route::get('/staff', [MasterController::class, 'staff']);

    // Clients CRUD & Multi-Category Sync
    Route::get('/clients', [ClientController::class, 'index']);
    Route::post('/clients/check-duplicate', [ClientController::class, 'checkDuplicate']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::get('/clients/{client}', [ClientController::class, 'show']);
    Route::put('/clients/{client}', [ClientController::class, 'update']);
    Route::delete('/clients/{client}', [ClientController::class, 'destroy']);
    Route::post('/clients/{client}/categories', [ClientController::class, 'syncCategories']);
    Route::post('/clients/{client}/accept-suggestion', [DashboardController::class, 'acceptSuggestion']);

    // Communications & 0-9 Ratings
    Route::get('/communications', [CommunicationController::class, 'index']);
    Route::get('/clients/{client}/communications', [CommunicationController::class, 'clientHistory']);
    Route::post('/clients/{client}/communications', [CommunicationController::class, 'store']);

    // Follow-ups
    Route::get('/follow-ups', [FollowUpController::class, 'index']);
    Route::get('/follow-ups/today', [FollowUpController::class, 'today']);
    Route::get('/clients/{client}/follow-ups', [FollowUpController::class, 'clientFollowUps']);
    Route::post('/clients/{client}/follow-ups', [FollowUpController::class, 'store']);
    Route::post('/follow-ups/{followUp}/complete', [FollowUpController::class, 'complete']);
    Route::post('/follow-ups/{followUp}/reschedule', [FollowUpController::class, 'reschedule']);

    // Messaging Templates & Dispatch
    Route::get('/templates', [MessagingController::class, 'templates']);
    Route::post('/templates', [MessagingController::class, 'storeTemplate']);
    Route::put('/templates/{template}', [MessagingController::class, 'updateTemplate']);
    Route::delete('/templates/{template}', [MessagingController::class, 'destroyTemplate']);
    Route::post('/clients/{client}/send-message', [MessagingController::class, 'sendToClient']);
    Route::get('/message-logs', [MessagingController::class, 'logs']);

    // Automated Campaigns (Cloud API + User's Phone SIM / Personal WhatsApp)
    Route::get('/campaigns', [CampaignController::class, 'index']);
    Route::post('/campaigns', [CampaignController::class, 'store']);
    Route::put('/campaigns/{campaign}', [CampaignController::class, 'update']);
    Route::post('/campaigns/{campaign}/run-now', [CampaignController::class, 'runNow']);
    Route::get('/campaigns/{campaign}/phone-queue', [CampaignController::class, 'phoneQueue']);
    Route::post('/campaigns/{campaign}/log-phone-dispatch', [CampaignController::class, 'logPhoneDispatch']);
    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy']);

    // Reports, Notifications & Firebase Cloud Messaging (FCM) Device Tokens
    Route::get('/reports', [ReportController::class, 'overview']);
    Route::get('/notifications', [ReportController::class, 'notifications']);
    Route::post('/notifications/mark-read', [ReportController::class, 'markNotificationsRead']);
    Route::post('/notifications/{notificationId}/read', [ReportController::class, 'markNotificationRead']);
    Route::delete('/notifications/clear-read', [ReportController::class, 'clearReadNotifications']);
    Route::post('/device-token', [DeviceTokenController::class, 'store']);
    Route::delete('/device-token', [DeviceTokenController::class, 'destroy']);
    Route::post('/notifications/test-push', [DeviceTokenController::class, 'sendTestPush']);
});
