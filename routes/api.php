<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\CategoryController; // Pastikan file ini ada
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\ReportController;

// --- PUBLIC ROUTES ---
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// --- PROTECTED ROUTES (Rate Limit: 60 request/menit per user) ---
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    
    // Auth & Profile
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/profile', [AuthController::class, 'updateProfile']); 
    Route::get('/user', function (Request $request) { return $request->user(); });

    // Dashboard & Reports
    Route::get('/dashboard', [ReportController::class, 'dashboardStats']);
    Route::get('/charts', [ReportController::class, 'charts']);

    // Master Data (CRUD)
    // apiResource otomatis membuat route: index, store, show, update, destroy
    Route::apiResource('products', ProductController::class);
    Route::apiResource('categories', CategoryController::class); 

    // Transactions
    // 1. PENTING: Taruh route spesifik 'print' DI ATAS route umum
    Route::get('/transactions/print', [TransactionController::class, 'print']); 
    
    // 2. Route umum ditaruh di bawahnya
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::post('/transactions', [TransactionController::class, 'store']);
});