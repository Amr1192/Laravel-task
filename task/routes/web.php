<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\WebUserController;
use App\Http\Controllers\Admin\WebPostController;
use App\Http\Controllers\Admin\PublicAdminController; 


Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->name('admin.')->group(function () {
    // Admin login routes
    Route::get('/login', [DashboardController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [DashboardController::class, 'login'])->name('login.submit');
    
    // Protected admin routes
    Route::middleware(['auth:web', 'admin'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [DashboardController::class, 'logout'])->name('logout');

        // Users management
        Route::resource('users', WebUserController::class);
        Route::post('users/{user}/toggle-status', [WebUserController::class, 'toggleStatus'])->name('users.toggle-status');

        // Posts management  
        Route::resource('posts', WebPostController::class);
        Route::post('posts/{post}/toggle-status', [WebPostController::class, 'toggleStatus'])->name('posts.toggle-status');
    });
});
