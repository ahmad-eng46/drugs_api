<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DrugSearchController;
use App\Http\Controllers\Api\UserMedicationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
|
*/

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::get('/drugs/search', [DrugSearchController::class, 'search'])
        ->middleware('throttle:10,1');
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        
        Route::prefix('medications')->group(function () {
            Route::get('/', [UserMedicationController::class, 'index'])
                ->middleware('throttle:60,1');
            Route::post('/', [UserMedicationController::class, 'store'])
                ->middleware('throttle:60,1');
            Route::delete('/{id}', [UserMedicationController::class, 'destroy'])
                ->middleware('throttle:60,1');
        });
        
    });
    
});
