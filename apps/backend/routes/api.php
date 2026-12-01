<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BadgeController;
use App\Http\Controllers\Api\V1\ChildController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PackageController;
use App\Http\Controllers\Api\V1\QuizController;
use App\Http\Controllers\Api\V1\ResultController;
use App\Http\Controllers\Api\V1\StoryController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', function () {
        return ApiResponse::success(['status' => 'healthy', 'version' => 'v1'], 'مدارك القراءة API');
    });

    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware('throttle:otp')->group(function (): void {
            Route::post('/register', [AuthController::class, 'register']);
            Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
            Route::post('/reset-password', [AuthController::class, 'resetPassword']);
        });

        Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    });

    Route::get('/packages', [PackageController::class, 'index']);
    Route::post('/webhooks/payments/{gateway}', [WebhookController::class, 'handle']);

    Route::get('/stories', [StoryController::class, 'index']);
    Route::get('/stories/{story}', [StoryController::class, 'show']);
    Route::get('/stories/{story}/pdf-download', [StoryController::class, 'pdfDownload']);
    Route::get('/stories/{story}/pdf', [StoryController::class, 'pdfDownload']);

    Route::middleware(['auth:sanctum', 'role:free_client,parent', 'throttle:payment'])->group(function (): void {
        Route::post('/subscriptions/checkout', [SubscriptionController::class, 'checkout']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/account', [AccountController::class, 'show']);
        Route::patch('/account', [AccountController::class, 'update']);
        Route::patch('/account/password', [AccountController::class, 'updatePassword']);
        Route::post('/account/deactivate', [AccountController::class, 'deactivate'])->middleware('role:parent,free_client');

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);

        Route::get('/subscription', [SubscriptionController::class, 'show']);
        Route::get('/subscription/history', [SubscriptionController::class, 'history'])->middleware('role:parent,free_client');

        Route::middleware('role:parent')->prefix('children')->group(function (): void {
            Route::get('/', [ChildController::class, 'index']);
            Route::post('/', [ChildController::class, 'store']);
            Route::get('/{child}', [ChildController::class, 'show']);
            Route::patch('/{child}', [ChildController::class, 'update']);
            Route::patch('/{child}/status', [ChildController::class, 'toggleStatus']);
            Route::post('/{child}/switch', [ChildController::class, 'switchChild']);
        });

        Route::middleware('role:parent')->group(function (): void {
            Route::get('/results/children', [ResultController::class, 'children']);
            Route::middleware('active.child')->group(function (): void {
                Route::get('/results/child', [ResultController::class, 'child']);
                Route::get('/results/child/export', [ResultController::class, 'export']);
            });
        });

        Route::middleware('active.child')->group(function (): void {
            Route::post('/stories/{story}/start-reading', [StoryController::class, 'startReading']);

            Route::middleware('role:parent,school_student')->group(function (): void {
                Route::get('/stories/{story}/quiz', [QuizController::class, 'show']);
                Route::post('/stories/{story}/quiz/start', [QuizController::class, 'start']);
                Route::post('/stories/{story}/quiz/submit', [QuizController::class, 'submit']);
                Route::get('/attempts', [QuizController::class, 'attempts']);
                Route::get('/badges', [BadgeController::class, 'index']);
            });
        });

        Route::middleware('role:admin')->prefix('admin')->group(function (): void {
            Route::post('/badges/award-retroactive', [BadgeController::class, 'awardRetroactive']);
        });
    });

    if (app()->environment('testing')) {
        Route::post('/health/validate-sample', function (Request $request) {
            $validated = $request->validate([
                'phone' => ['required', 'string'],
            ]);

            return ApiResponse::success($validated);
        });

        Route::middleware(['auth:sanctum', 'role:parent'])->get('/test-rbac/parent-only', fn () => ApiResponse::success(['ok' => true]));
        Route::middleware(['auth:sanctum', 'role:school_student'])->get('/test-rbac/student-only', fn () => ApiResponse::success(['ok' => true]));
        Route::middleware(['auth:sanctum', 'role:admin'])->get('/test-rbac/admin-only', fn () => ApiResponse::success(['ok' => true]));
        Route::middleware(['auth:sanctum', 'role:parent', 'active.child'])->get('/test-rbac/active-child', function (Request $request) {
            $child = $request->attributes->get('active_child');

            return ApiResponse::success(['child_id' => $child->id]);
        });
    }
});
