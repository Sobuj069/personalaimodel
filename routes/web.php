<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BiometricAuthController;
use App\Http\Controllers\BrainController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevTaskController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\MemoryController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\VisionController;
use App\Http\Controllers\YoutubeController;
use Illuminate\Support\Facades\Route;

// Public Auth, Legal Policies (Meta / Google Compliance), Webhook, Cron & Token-Protected Antigravity Bridge Routes
Route::view('/privacy', 'legal', ['page' => 'privacy'])->name('legal.privacy');
Route::view('/terms', 'legal', ['page' => 'terms'])->name('legal.terms');
Route::view('/data-deletion', 'legal', ['page' => 'data-deletion'])->name('legal.dataDeletion');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::middleware('throttle:12,1')->group(function () {
    Route::post('/auth/biometric/passkey/options', [BiometricAuthController::class, 'loginPasskeyOptions'])->name('biometric.login.passkey.options');
    Route::post('/auth/biometric/passkey/verify', [BiometricAuthController::class, 'loginPasskeyVerify'])->name('biometric.login.passkey.verify');
    Route::post('/auth/biometric/face/verify', [BiometricAuthController::class, 'loginFaceVerify'])->name('biometric.login.face.verify');
});
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle'])->name('telegram.webhook');
Route::get('/cron/run', [IntegrationController::class, 'cronRun'])->name('cron.run');
Route::get('/api/antigravity/plans', [IntegrationController::class, 'antigravityPlans'])->name('api.antigravity.plans');
Route::post('/api/antigravity/plans/{task}/claim', [IntegrationController::class, 'antigravityClaim'])->name('api.antigravity.claim');
Route::post('/api/antigravity/plans/{task}/complete', [IntegrationController::class, 'antigravityComplete'])->name('api.antigravity.complete');
Route::get('/api/antigravity/social-status', [IntegrationController::class, 'antigravitySocialStatus'])->name('api.antigravity.socialStatus');
Route::post('/api/antigravity/publish', [IntegrationController::class, 'antigravityPublish'])->name('api.antigravity.publish');
Route::post('/api/antigravity/publish-chunk', [IntegrationController::class, 'antigravityPublishChunk'])->name('api.antigravity.publishChunk');
Route::post('/api/antigravity/publish-finalize', [IntegrationController::class, 'antigravityPublishFinalize'])->name('api.antigravity.publishFinalize');
Route::get('/api/antigravity/youtube/videos', [IntegrationController::class, 'antigravityYoutubeVideos'])->name('api.antigravity.youtubeVideos');
Route::delete('/api/antigravity/youtube/videos/{videoId}', [IntegrationController::class, 'antigravityDeleteYoutubeVideo'])->name('api.antigravity.deleteYoutubeVideo');
Route::get('/api/antigravity/social-analytics', [IntegrationController::class, 'antigravitySocialAnalytics'])->name('api.antigravity.socialAnalytics');
Route::get('/api/antigravity/social-research', [IntegrationController::class, 'antigravitySocialResearch'])->name('api.antigravity.socialResearch');
Route::get('/api/antigravity/video-deep/{platform}/{videoId}', [IntegrationController::class, 'antigravityVideoDeep'])->name('api.antigravity.videoDeep');
Route::get('/api/antigravity/creator-dashboard', [IntegrationController::class, 'antigravityCreatorDashboard'])->name('api.antigravity.creatorDashboard');
Route::get('/api/antigravity/facebook/diagnose', [IntegrationController::class, 'antigravityFacebookDiagnose'])->name('api.antigravity.facebookDiagnose');

// Private Personal AI Assistant Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/account/update', [AuthController::class, 'updateCredentials'])->name('account.update');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/state', [DashboardController::class, 'state'])->name('api.state');

    // AI Chat & Neural Voice (TTS / STT) & Multimodal Attachments
    Route::post('/api/chat', [ChatController::class, 'send'])->name('api.chat.send');
    Route::post('/api/chat/clear', [ChatController::class, 'clear'])->name('api.chat.clear');
    Route::get('/api/chat/attachments/{filename}', [ChatController::class, 'attachment'])->name('api.chat.attachment');
    Route::post('/api/tts', [ChatController::class, 'tts'])->name('api.tts');
    Route::post('/api/stt', [ChatController::class, 'stt'])->name('api.stt');

    // Long-Term Memory & Personal Knowledge Base
    Route::get('/api/memories', [MemoryController::class, 'index'])->name('api.memories.index');
    Route::post('/api/memories', [MemoryController::class, 'store'])->name('api.memories.store');
    Route::patch('/api/memories/{memory}', [MemoryController::class, 'update'])->name('api.memories.update');
    Route::post('/api/memories/{memory}/pin', [MemoryController::class, 'togglePin'])->name('api.memories.pin');
    Route::delete('/api/memories/{memory}', [MemoryController::class, 'destroy'])->name('api.memories.destroy');

    // Personal Brain Knowledge Base (Large Data / Files / Web URLs + Auto-RAG Search)
    Route::get('/api/brain', [BrainController::class, 'index'])->name('api.brain.index');
    Route::get('/api/brain/search', [BrainController::class, 'search'])->name('api.brain.search');
    Route::post('/api/brain/text', [BrainController::class, 'storeText'])->name('api.brain.storeText');
    Route::post('/api/brain/upload', [BrainController::class, 'storeFile'])->name('api.brain.storeFile');
    Route::post('/api/brain/url', [BrainController::class, 'storeUrl'])->name('api.brain.storeUrl');
    Route::get('/api/brain/{source}', [BrainController::class, 'show'])->name('api.brain.show');
    Route::delete('/api/brain/{source}', [BrainController::class, 'destroy'])->name('api.brain.destroy');

    // Google Calendar Integration
    Route::get('/api/calendar/events', [CalendarController::class, 'index'])->name('api.calendar.index');
    Route::post('/api/calendar/events', [CalendarController::class, 'store'])->name('api.calendar.store');
    Route::delete('/api/calendar/events/{eventId}', [CalendarController::class, 'destroy'])->name('api.calendar.destroy');

    // Daily Morning Briefing
    Route::get('/api/briefing/preview', [IntegrationController::class, 'previewBriefing'])->name('api.briefing.preview');
    Route::post('/api/briefing/daily-auto', [IntegrationController::class, 'dailyAutoBriefing'])->name('api.briefing.dailyAuto');
    Route::post('/api/briefing/send', [IntegrationController::class, 'sendBriefing'])->name('api.briefing.send');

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

    // JARVIS Vision Scanner & Consented Personal Face ID Vault
    Route::get('/api/vision/faces', [VisionController::class, 'listFaces'])->name('api.vision.faces.index');
    Route::post('/api/vision/faces', [VisionController::class, 'storeFace'])->name('api.vision.faces.store');
    Route::post('/api/vision/faces/{face}/seen', [VisionController::class, 'markSeen'])->name('api.vision.faces.seen');
    Route::delete('/api/vision/faces/{face}', [VisionController::class, 'destroyFace'])->name('api.vision.faces.destroy');
    Route::post('/api/vision/scan', [VisionController::class, 'scan'])->name('api.vision.scan');
    Route::post('/api/vision/save-card', [VisionController::class, 'saveCardToMemory'])->name('api.vision.saveCard');

    // Settings & Integrations
    Route::post('/api/settings', [IntegrationController::class, 'saveSettings'])->name('api.settings.save');
    Route::post('/api/antigravity/toggle', [IntegrationController::class, 'toggleAntigravityRunner'])->name('api.antigravity.toggle');

    // Biometric-Only Lock (Fingerprint / Device Face ID / Camera Face ID Enrollment)
    Route::get('/api/biometric/status', [BiometricAuthController::class, 'status'])->name('api.biometric.status');
    Route::post('/api/biometric/passkey/register/options', [BiometricAuthController::class, 'registerPasskeyOptions'])->name('api.biometric.passkey.options');
    Route::post('/api/biometric/passkey/register/verify', [BiometricAuthController::class, 'registerPasskeyVerify'])->name('api.biometric.passkey.verify');
    Route::delete('/api/biometric/passkey/{credential}', [BiometricAuthController::class, 'deletePasskey'])->name('api.biometric.passkey.delete');
    Route::post('/api/biometric/face/enroll', [BiometricAuthController::class, 'enrollOwnerFace'])->name('api.biometric.face.enroll');
    Route::delete('/api/biometric/face/{face}', [BiometricAuthController::class, 'deleteOwnerFace'])->name('api.biometric.face.delete');
    Route::post('/api/biometric/toggle-only', [BiometricAuthController::class, 'toggleBiometricOnly'])->name('api.biometric.toggleOnly');
    Route::post('/api/integrations/telegram/test', [IntegrationController::class, 'testTelegram'])->name('api.telegram.test');
    Route::post('/api/integrations/telegram/detect-chat', [IntegrationController::class, 'detectTelegramChatId'])->name('api.telegram.detect');
    Route::get('/integrations/google/connect', [IntegrationController::class, 'googleRedirect'])->name('google.connect');
    Route::get('/integrations/google/callback', [IntegrationController::class, 'googleCallback'])->name('google.callback');
    Route::post('/api/integrations/google/disconnect', [IntegrationController::class, 'disconnectGoogle'])->name('api.google.disconnect');
    Route::post('/api/integrations/facebook/test', [IntegrationController::class, 'testFacebook'])->name('api.facebook.test');
    Route::get('/api/social/analytics', [IntegrationController::class, 'socialAnalytics'])->name('api.social.analytics');
    Route::get('/api/social/analytics/history', [IntegrationController::class, 'socialAnalyticsHistory'])->name('api.social.analytics.history');
    Route::get('/api/social/analytics/video-deep/{platform}/{videoId}', [IntegrationController::class, 'socialAnalyticsVideoDeep'])->name('api.social.analytics.videoDeep');
    Route::post('/api/social/analytics/snapshot', [IntegrationController::class, 'socialAnalyticsSnapshot'])->name('api.social.analytics.snapshot');
    Route::get('/api/social/analytics/export', [IntegrationController::class, 'socialAnalyticsExport'])->name('api.social.analytics.export');
    Route::get('/api/social/creator-dashboard', [IntegrationController::class, 'socialCreatorDashboard'])->name('api.social.creatorDashboard');
});
