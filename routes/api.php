<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\MemberController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'Perpustakaan API aktif.',
        'data' => [
            'base_url' => '/api',
            'login' => ['method' => 'POST', 'path' => '/api/login'],
            'books' => ['path' => '/api/books', 'requires_auth' => true],
            'members' => ['path' => '/api/members', 'requires_auth' => true],
            'loans' => ['path' => '/api/loans', 'requires_auth' => true],
        ],
    ]);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('books', BookController::class);
    Route::apiResource('members', MemberController::class);
    Route::apiResource('loans', LoanController::class)->only(['index', 'store', 'show']);
    Route::post('/loans/{loan}/return', [LoanController::class, 'returnBook']);
});
