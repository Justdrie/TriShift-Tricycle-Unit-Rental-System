<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\TricycleController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\User\PaymentController as UserPaymentController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\AssignmentController as UserAssignmentController;
use App\Http\Controllers\User\NotificationController as UserNotificationController;
use App\Http\Controllers\User\ProfileController as UserProfileController;

// Public pages
Route::view('/', 'user.Homepage')->name('user.home');

Route::view('/sign-in', 'user.SignIn')
    ->middleware('guest')
    ->name('user.sign-in');

Route::redirect('/login', '/sign-in')->name('login');

// Authentication
Route::post('/sign-in', [AuthController::class, 'login'])
    ->middleware('guest')
    ->name('login.authenticate');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Driver pages
Route::middleware(['auth', 'role:driver'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {
        Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');
        Route::get('/assignments', [UserAssignmentController::class, 'index'])->name('assignments');
        Route::get('/payments', [UserPaymentController::class, 'index'])->name('payments');
        Route::get('/notifications', [UserNotificationController::class, 'index'])->name('notifications');
        Route::post('/notifications/read', [UserNotificationController::class, 'markRead'])->name('notifications.read');
        Route::get('/profile', [UserProfileController::class, 'index'])->name('profile');
        Route::patch('/profile', [UserProfileController::class, 'update'])->name('profile.update');
    });

// Admin pages
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DriverController::class, 'index'])
            ->name('dashboard');

        // Admin Notifications
        Route::post('/notifications/read', [DriverController::class, 'markNotificationsRead'])
            ->name('notifications.read');

        Route::post('/notifications/clear', [DriverController::class, 'clearNotifications'])
            ->name('notifications.clear');

        // Tricycle Management
        Route::post('/units', [TricycleController::class, 'store'])
            ->name('units.store');

        Route::put('/units/{tricycle}', [TricycleController::class, 'update'])
            ->name('units.update');

        Route::patch('/units/{tricycle}/archive', [TricycleController::class, 'archive'])
            ->name('units.archive');

        // Assignment Management
        Route::post('/assignments', [AssignmentController::class, 'store'])
            ->name('assignments.store');

        Route::get('/assignments/by-date', [AssignmentController::class, 'byDate'])
            ->name('assignments.by-date');

        Route::patch('/assignments/{assignment}/complete', [AssignmentController::class, 'complete'])
            ->name('assignments.complete');

        Route::post('/assignments/swap', [AssignmentController::class, 'swap'])
            ->name('assignments.swap');

        // Driver Management
        Route::post('/drivers', [DriverController::class, 'store'])
            ->name('drivers.store');

        Route::get('/drivers/{driver}', [DriverController::class, 'show'])
            ->name('drivers.show');

        Route::put('/drivers/{driver}', [DriverController::class, 'update'])
            ->name('drivers.update');

        Route::patch('/drivers/{driver}/status', [DriverController::class, 'toggleStatus'])
            ->name('drivers.status');

        Route::patch('/drivers/{driver}/archive', [DriverController::class, 'archive'])
            ->name('drivers.archive');

        Route::patch('/drivers/{driver}/restore', [DriverController::class, 'restore'])
            ->name('drivers.restore');

        // Collections
        Route::post('/collections', [PaymentController::class, 'store'])
            ->name('collections.store');

        // Maintenance
        Route::post('/maintenance', [MaintenanceController::class, 'store'])
            ->name('maintenance.store');

        Route::patch('/maintenance/{maintenance}/start', [MaintenanceController::class, 'start'])
            ->name('maintenance.start');

        Route::patch('/maintenance/{maintenance}/complete', [MaintenanceController::class, 'complete'])
            ->name('maintenance.complete');

        // Reports and Summaries
        Route::get('/reports/data', [ReportController::class, 'data'])
            ->name('reports.data');

        Route::get('/reports/export/{type}', [ReportController::class, 'export'])
            ->name('reports.export');

        Route::get('/reports/archives', [ReportController::class, 'archives'])
            ->name('reports.archives');

        Route::get('/reports/archives/{year}/export/{type}', [ReportController::class, 'exportArchive'])
            ->where('year', '[0-9]{4}')
            ->name('reports.archives.export');

        // CSV Import
        Route::post('/import/preview', [ImportController::class, 'preview'])
            ->name('import.preview');

        Route::post('/import/confirm', [ImportController::class, 'confirm'])
            ->name('import.confirm');

        Route::get('/import/template/{type}', [ImportController::class, 'template'])
            ->name('import.template');

        // Activity
        Route::get('/activity/data', [ActivityController::class, 'index'])
            ->name('activity.data');
    });