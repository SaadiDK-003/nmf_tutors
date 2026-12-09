<?php

use App\Http\Controllers\Api\SecurityController;
use App\Http\Controllers\Api\V1\Admin\ApplicationController as MobileAdminApplicationController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as MobileAdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\SessionController as MobileAdminSessionController;
use App\Http\Controllers\Api\V1\Admin\UserController as MobileAdminUserController;
use App\Http\Controllers\Api\V1\AssignmentController as MobileAssignmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController as MobileDashboardController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MakeupRequestController as MobileMakeupRequestController;
use App\Http\Controllers\Api\V1\NotificationController as MobileNotificationController;
use App\Http\Controllers\Api\V1\ProgressController;
use App\Http\Controllers\Api\V1\ResourceController;
use App\Http\Controllers\Api\V1\ScheduleController as MobileScheduleController;
use App\Http\Controllers\Api\V1\SessionJoinController as MobileSessionJoinController;
use App\Http\Controllers\Api\V1\Teacher\AssignmentController as MobileTeacherAssignmentController;
use App\Http\Controllers\Api\V1\Teacher\DashboardController as MobileTeacherDashboardController;
use App\Http\Controllers\Api\V1\Teacher\ScheduleController as MobileTeacherScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/security/status', [SecurityController::class, 'status'])->name('api.security.status');
});

Route::middleware(['auth', 'active', 'password.current', 'throttle:60,1'])->group(function () {
    Route::get('/me', [SecurityController::class, 'me'])->name('api.me');
});

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/health', HealthController::class)->name('health');

    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
        Route::post('/auth/password/forgot', [AuthController::class, 'forgotPassword'])->name('auth.password.forgot');
        Route::post('/auth/password/reset', [AuthController::class, 'resetPassword'])->name('auth.password.reset');
    });

    Route::middleware('signed')->group(function () {
        Route::get('/assignments/{assignment}/attachment', [MobileAssignmentController::class, 'downloadAttachment'])
            ->name('assignments.attachment.download');
        Route::get('/assignments/{assignment}/submissions/{submission}/file', [MobileAssignmentController::class, 'downloadSubmission'])
            ->name('assignments.submissions.download');
        Route::get('/resources/{resource}/download', [ResourceController::class, 'download'])
            ->name('resources.download');
    });

    Route::middleware(['auth:sanctum', 'active', 'password.current', 'role:student,teacher,admin', 'throttle:60,1'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/password', [AuthController::class, 'updatePassword'])->name('auth.password.update');

        Route::get('/notifications', [MobileNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [MobileNotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [MobileNotificationController::class, 'markRead'])->name('notifications.read');

        Route::post('/device-tokens', [DeviceTokenController::class, 'store'])->name('device-tokens.store');
        Route::delete('/device-tokens', [DeviceTokenController::class, 'destroy'])->name('device-tokens.destroy');
    });

    Route::middleware(['auth:sanctum', 'active', 'password.current', 'role:student', 'throttle:60,1'])->group(function () {
        Route::get('/dashboard', MobileDashboardController::class)->name('dashboard');
        Route::get('/schedule', MobileScheduleController::class)->name('schedule');
        Route::post('/sessions/{session}/makeup-request', [MobileMakeupRequestController::class, 'store'])
            ->name('sessions.makeup-request');
        Route::post('/sessions/{session}/join', MobileSessionJoinController::class)->name('sessions.join');

        Route::middleware('feature.phase:3')->group(function () {
            Route::get('/assignments', [MobileAssignmentController::class, 'index'])->name('assignments.index');
            Route::get('/assignments/{assignment}', [MobileAssignmentController::class, 'show'])->name('assignments.show');
            Route::post('/assignments/{assignment}/submit', [MobileAssignmentController::class, 'submit'])->name('assignments.submit');

            Route::get('/progress', [ProgressController::class, 'index'])->name('progress.index');
            Route::get('/progress/{session}', [ProgressController::class, 'show'])->name('progress.show');

            Route::get('/resources', [ResourceController::class, 'index'])->name('resources.index');
        });
    });

    Route::middleware(['auth:sanctum', 'active', 'password.current', 'role:teacher', 'throttle:60,1'])
        ->prefix('teacher')
        ->name('teacher.')
        ->group(function () {
            Route::get('/dashboard', MobileTeacherDashboardController::class)->name('dashboard');
            Route::get('/schedule', MobileTeacherScheduleController::class)->name('schedule');
            Route::post('/sessions/{session}/join', MobileSessionJoinController::class)->name('sessions.join');

            Route::get('/assignments', [MobileTeacherAssignmentController::class, 'index'])->name('assignments.index');
            Route::post('/assignments', [MobileTeacherAssignmentController::class, 'store'])->name('assignments.store');
            Route::get('/assignments/{assignment}', [MobileTeacherAssignmentController::class, 'show'])->name('assignments.show');
            Route::put('/assignments/{assignment}', [MobileTeacherAssignmentController::class, 'update'])->name('assignments.update');
            Route::post('/assignments/{assignment}/close', [MobileTeacherAssignmentController::class, 'close'])->name('assignments.close');
            Route::post('/assignments/{assignment}/reopen', [MobileTeacherAssignmentController::class, 'reopen'])->name('assignments.reopen');
            Route::post('/assignments/{assignment}/submissions/{submission}/feedback', [MobileTeacherAssignmentController::class, 'feedback'])
                ->name('assignments.feedback');
        });

    Route::middleware(['auth:sanctum', 'active', 'password.current', 'role:admin', 'throttle:60,1'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', MobileAdminDashboardController::class)->name('dashboard');
            Route::get('/users', [MobileAdminUserController::class, 'index'])->name('users.index');
            Route::post('/users/{user}/activate', [MobileAdminUserController::class, 'activate'])->name('users.activate');
            Route::post('/users/{user}/deactivate', [MobileAdminUserController::class, 'deactivate'])->name('users.deactivate');

            Route::get('/sessions', [MobileAdminSessionController::class, 'index'])->name('sessions.index');
            Route::post('/sessions', [MobileAdminSessionController::class, 'store'])->name('sessions.store');
            Route::put('/sessions/{session}', [MobileAdminSessionController::class, 'update'])->name('sessions.update');
            Route::post('/sessions/{session}/join', MobileSessionJoinController::class)->name('sessions.join');

            Route::get('/applications', [MobileAdminApplicationController::class, 'index'])->name('applications.index');
            Route::post('/applications/{user}/approve', [MobileAdminApplicationController::class, 'approve'])->name('applications.approve');
            Route::post('/applications/{user}/reject', [MobileAdminApplicationController::class, 'reject'])->name('applications.reject');
        });
});
