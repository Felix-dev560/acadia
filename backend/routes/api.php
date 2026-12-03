<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\InstitutionController;
use App\Http\Controllers\Api\V1\ResourceController;

Route::prefix('v1')->group(function () {
    
    // --- Public Routes ---
    // Academic Hierarchy
    Route::get('/countries', [InstitutionController::class, 'countries']);
    Route::get('/institutions', [InstitutionController::class, 'institutions']);
    Route::get('/institutions/{id}/faculties', [InstitutionController::class, 'faculties']);
    Route::get('/faculties/{id}/departments', [InstitutionController::class, 'departments']);
    Route::get('/academic-levels', [InstitutionController::class, 'academicLevels']);

    // Resource Feed (Publicly viewable)
    Route::get('/resources', [ResourceController::class, 'index']);
    Route::get('/resources/{id}', [ResourceController::class, 'show']);
    Route::get('/resources/{id}/download', [ResourceController::class, 'download']);

    // --- Auth Routes ---
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    // --- Protected Routes (Requires Bearer Token) ---
    Route::middleware('auth:sanctum')->group(function () {
        // Auth Management
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        
        // Profile
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);

        // Crowdsourced Hierarchy Creation
        Route::post('/institutions', [InstitutionController::class, 'storeInstitution']);
        Route::post('/faculties', [InstitutionController::class, 'storeFaculty']);
        Route::post('/departments', [InstitutionController::class, 'storeDepartment']);

        // Resource Upload
        Route::post('/resources', [ResourceController::class, 'store']);
    });
});
