<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuthorController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\PublisherController;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected Routes (Valid JWT + Non-Revoked Token)
Route::middleware(['auth:api', 'token.not_revoked'])->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::prefix('authors')->group(function (): void {
        Route::get('/', [AuthorController::class, 'index']);
        Route::post('/', [AuthorController::class, 'store']);
        Route::get('/{id}', [AuthorController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [AuthorController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [AuthorController::class, 'destroy'])->whereNumber('id');
    });

    Route::prefix('publishers')->group(function (): void {
        Route::get('/', [PublisherController::class, 'index']);
        Route::post('/', [PublisherController::class, 'store']);
        Route::get('/{id}', [PublisherController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [PublisherController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [PublisherController::class, 'destroy'])->whereNumber('id');
    });

    Route::prefix('books')->group(function (): void {
        Route::get('/', [BookController::class, 'index']);
        Route::post('/', [BookController::class, 'store']);
        Route::get('/{id}', [BookController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [BookController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [BookController::class, 'destroy'])->whereNumber('id');
    });
});
