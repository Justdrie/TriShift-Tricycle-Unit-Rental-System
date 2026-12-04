
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\TricycleController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\PaymentController;

// Public pages
Route::view('/', 'user.Homepage')->name('user.home');

Route::view('/sign-in', 'user.SignIn')
    ->middleware('guest')
    ->name('user.sign-in');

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
        Route::view('/dashboard', 'user.Dashoard')->name('dashboard');
        Route::view('/assignments', 'user.Assignment')->name('assignments');
        Route::view('/payments', 'user.Payment')->name('payments');
        Route::view('/notifications', 'user.Notification')->name('notifications');
        Route::view('/profile', 'user.Profile')->name('profile');
    });

// Admin pages
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DriverController::class, 'index'])
            ->name('dashboard');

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

    Route::post('/collections', [PaymentController::class, 'store'])
    ->name('collections.store');
    });
