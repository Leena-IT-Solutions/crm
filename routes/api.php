<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\MasterController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Masters (Categories, Pipeline Statuses, Lead Sources, Staff)
    Route::get('/categories', [MasterController::class, 'categories']);
    Route::post('/categories', [MasterController::class, 'storeCategory']);
    Route::put('/categories/{category}', [MasterController::class, 'updateCategory']);
    Route::delete('/categories/{category}', [MasterController::class, 'destroyCategory']);

    Route::get('/statuses', [MasterController::class, 'statuses']);
    Route::post('/statuses', [MasterController::class, 'storeStatus']);
    Route::put('/statuses/{status}', [MasterController::class, 'updateStatus']);

    Route::get('/sources', [MasterController::class, 'sources']);
    Route::post('/sources', [MasterController::class, 'storeSource']);
    Route::put('/sources/{source}', [MasterController::class, 'updateSource']);

    Route::get('/staff', [MasterController::class, 'staff']);

    // Clients CRUD & Multi-Category Sync
    Route::get('/clients', [ClientController::class, 'index']);
    Route::post('/clients/check-duplicate', [ClientController::class, 'checkDuplicate']);
    Route::post('/clients', [ClientController::class, 'store']);
    Route::get('/clients/{client}', [ClientController::class, 'show']);
    Route::put('/clients/{client}', [ClientController::class, 'update']);
    Route::delete('/clients/{client}', [ClientController::class, 'destroy']);
    Route::post('/clients/{client}/categories', [ClientController::class, 'syncCategories']);
});
