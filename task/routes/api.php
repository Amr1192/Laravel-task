<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminPostController;



// Public authentication routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
});

// Protected routes (require JWT authentication)
Route::middleware('auth:api')->group(function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
    
    // Posts routes for authenticated users
    Route::prefix('posts')->group(function () {
        Route::get('/', [PostController::class, 'index']); // Get paginated posts from other users
        Route::post('/', [PostController::class, 'store']); // Create new post
        Route::get('/my-posts', [PostController::class, 'myPosts']); // Get user's own posts
        Route::get('/{post}', [PostController::class, 'show']); // Get specific post
        Route::put('/{post}', [PostController::class, 'update']); // Update own post
        Route::delete('/{post}', [PostController::class, 'destroy']); // Delete own post
    });
    
    // Admin routes (protected by admin middleware)
    Route::prefix('admin')->middleware('admin')->group(function () {
        // Users management
        Route::prefix('users')->group(function () {
            Route::get('/', [AdminUserController::class, 'index']);
            Route::post('/', [AdminUserController::class, 'store']);
            Route::get('/{user}', [AdminUserController::class, 'show']);
            Route::put('/{user}', [AdminUserController::class, 'update']);
            Route::delete('/{user}', [AdminUserController::class, 'destroy']);
        });
        
        // Posts management
        Route::prefix('posts')->group(function () {
            Route::get('/', [AdminPostController::class, 'index']);
            Route::post('/', [AdminPostController::class, 'store']);
            Route::get('/{post}', [AdminPostController::class, 'show']);
            Route::put('/{post}', [AdminPostController::class, 'update']);
            Route::delete('/{post}', [AdminPostController::class, 'destroy']);
        });
    });
});