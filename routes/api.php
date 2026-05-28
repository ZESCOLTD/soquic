<?php

use App\Http\Controllers\Api\Admin\AdminLoanController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContributionController;
use App\Http\Controllers\Api\FundController;
use App\Http\Controllers\Api\LoanController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);

// Authenticated
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/fund', [FundController::class, 'show']);

    Route::get('/contributions', [ContributionController::class, 'index']);
    Route::post('/contributions', [ContributionController::class, 'store']);
    Route::post('/contributions/withdraw', [ContributionController::class, 'withdraw']);

    Route::get('/loans', [LoanController::class, 'index']);
    Route::get('/loans/{loan}', [LoanController::class, 'show']);
    Route::post('/loans', [LoanController::class, 'store']);
    Route::post('/loans/buyout', [LoanController::class, 'buyout']);
    Route::post('/loans/{loan}/repayments', [LoanController::class, 'repay']);

    // Admin
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/fund', [AdminLoanController::class, 'fundStats']);
        Route::get('/loans', [AdminLoanController::class, 'index']);
        Route::get('/applications', [AdminLoanController::class, 'pending']);
        Route::post('/loans/{loan}/approve', [AdminLoanController::class, 'approve']);
        Route::post('/loans/{loan}/reject', [AdminLoanController::class, 'reject']);
        Route::post('/loans/{loan}/disburse', [AdminLoanController::class, 'disburse']);
        Route::post('/queue/process', [AdminLoanController::class, 'processQueue']);
    });
});
