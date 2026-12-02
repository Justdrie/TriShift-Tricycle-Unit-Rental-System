<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'user.Homepage')->name('user.home');
Route::view('/sign-in', 'user.SignIn')->name('user.sign-in');

// Sample-data User screens for local frontend review.
Route::prefix('user')->name('user.')->group(function () {
    Route::view('/dashboard', 'user.Dashoard')->name('dashboard');
    Route::view('/assignments', 'user.Assignment')->name('assignments');
    Route::view('/payments', 'user.Payment')->name('payments');
    Route::view('/notifications', 'user.Notification')->name('notifications');
    Route::view('/profile', 'user.Profile')->name('profile');
    });
    
    
    // Local Admin frontend; production access requires backend authentication.

    if (app()->environment('local')) {
        Route::redirect('/admin', '/admin/dashboard');
        Route::view('/admin/dashboard', 'admin.index')->name('admin.dashboard');
        Route::redirect('/admin-preview', '/admin/dashboard');
    }