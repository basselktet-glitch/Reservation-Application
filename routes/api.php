<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('register', [AuthController::class, 'register']);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/logout', [AuthController::class, 'logout']);
    Route::get('/apartments', [ApartmentController::class, 'index']);
    Route::get('/apartments/{id}', [ApartmentController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('/admin/pending-users', [AdminController::class, 'pendingUsers']);
    Route::get('/admin/users/{id}/approve', [AdminController::class, 'approveUser']);
    Route::get('/admin/users/{id}/reject', [AdminController::class, 'rejectUser']);
    Route::get('/admin/users', [AdminController::class, 'index']);
    Route::get('/admin/users/{id}', [AdminController::class, 'show']);
    Route::delete('/admin/users/{id}', [AdminController::class, 'destroy']);
});

Route::middleware(['auth:sanctum', 'owner'])->group(function () {
    Route::post('/apartments', [ApartmentController::class, 'store']); // إضافة
    Route::put('/apartments/{id}', [ApartmentController::class, 'update']); // تعديل
    Route::delete('/apartments/{id}', [ApartmentController::class, 'destroy']); // حذف
});