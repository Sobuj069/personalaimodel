<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevTaskController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\YoutubeController;
use Illuminate\Support\Facades\Route;

// Public Auth, Webhook, Cron & Token-Protected Antigravity Bridge Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])->name('telegram.webhook');
Route::get('/cron/run', [IntegrationController::class, 'cronRun'])->name('cron.run');
Route::get('/api/antigravity/plans', [IntegrationController::class, 'antigravityPlans'])->name('api.antigravity.plans');
Route::post('/api/antigravity/plans/{task}/claim', [IntegrationController::class, 'antigravityClaim'])->name('api.antigravity.claim');
Route::post('/api/antigravity/plans/{task}/complete', [IntegrationController::class, 'antigravityComplete'])->name('api.antigravity.complete');

// Private Personal AI Assistant Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/account/update', [AuthController::class, 'updateCredentials'])->name('account.update');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/state', [DashboardController::class, 'state'])->name('api.state');

    // AI Chat & Neural Voice (TTS / STT)
    Route::post('/api/chat', [ChatController::class, 'send'])->name('api.chat.send');
    Route::post('/api/chat/clear', [ChatController::class, 'clear'])->name('api.chat.clear');
    Route::post('/api/tts', [ChatController::class, 'tts'])->name('api.tts');
    Route::post('/api/stt', [ChatController::class, 'stt'])->name('api.stt');

    // Tasks & Notifications
    Route::post('/api/tasks', [TaskController::class, 'store'])->name('api.tasks.store');
    Route::post('/api/tasks/run-due', [TaskController::class, 'runDue'])->name('api.tasks.runDue');
    Route::post('/api/tasks/{task}/approve', [TaskController::class, 'approve'])->name('api.tasks.approve');
    Route::post('/api/tasks/{task}/reject', [TaskController::class, 'reject'])->name('api.tasks.reject');
    Route::post('/api/tasks/{task}/run', [TaskController::class, 'runNow'])->name('api.tasks.run');
    Route::delete('/api/tasks/{task}', [TaskController::class, 'destroy'])->name('api.tasks.destroy');
    Route::post('/api/notifications/read-all', [TaskController::class, 'markNotificationsRead'])->name('api.notifications.readAll');

    // Email Assistant
    Route::post('/api/emails/sync', [EmailController::class, 'sync'])->name('api.emails.sync');
    Route::post('/api/emails/simulate', [EmailController::class, 'simulate'])->name('api.emails.simulate');
    Route::post('/api/emails/{email}/analyze', [EmailController::class, 'analyze'])->name('api.emails.analyze');
    Route::post('/api/emails/{email}/reply', [EmailController::class, 'sendReply'])->name('api.emails.reply');

    // YouTube Upload Manager
    Route::post('/api/youtube', [YoutubeController::class, 'store'])->name('api.youtube.store');
    Route::post('/api/youtube/generate-seo', [YoutubeController::class, 'generateSeo'])->name('api.youtube.seo');
    Route::post('/api/youtube/{upload}/publish', [YoutubeController::class, 'publishNow'])->name('api.youtube.publish');
    Route::delete('/api/youtube/{upload}', [YoutubeController::class, 'destroy'])->name('api.youtube.destroy');

    // DevTask Portal Integration (devtask.fastit.com.bd)
    Route::post('/api/devtasks/sync', [DevTaskController::class, 'sync'])->name('api.devtasks.sync');
    Route::get('/api/devtasks/{externalId}', [DevTaskController::class, 'detail'])->name('api.devtasks.detail');
    Route::post('/api/devtasks/{externalId}/status', [DevTaskController::class, 'updateStatus'])->name('api.devtasks.status');
    Route::post('/api/devtasks/{externalId}/comment', [DevTaskController::class, 'comment'])->name('api.devtasks.comment');
    Route::post('/api/devtasks/{externalId}/analyze', [DevTaskController::class, 'analyze'])->name('api.devtasks.analyze');

    // Settings & Integrations
    Route::post('/api/settings', [IntegrationController::class, 'saveSettings'])->name('api.settings.save');
    Route::post('/api/integrations/telegram/test', [IntegrationController::class, 'testTelegram'])->name('api.telegram.test');
    Route::post('/api/integrations/telegram/detect-chat', [IntegrationController::class, 'detectTelegramChatId'])->name('api.telegram.detect');
    Route::get('/integrations/google/connect', [IntegrationController::class, 'googleRedirect'])->name('google.connect');
    Route::get('/integrations/google/callback', [IntegrationController::class, 'googleCallback'])->name('google.callback');
    Route::post('/api/integrations/google/disconnect', [IntegrationController::class, 'disconnectGoogle'])->name('api.google.disconnect');
});
