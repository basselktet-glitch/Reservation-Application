<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OwnerBookingController;
use App\Http\Controllers\RatingController;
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

    Route::post('/bookings', [BookingController::class, 'store']);
    // تعديل الحجز
    Route::put('/bookings/{id}', [BookingController::class, 'update']);

    // إلغاء الحجز
    Route::delete('/bookings/{id}', [BookingController::class, 'cancel']);
    // الحجوزات التي قام بها المستخدم
    Route::get('/my-bookings',[BookingController::class, 'myBookings']);
    // تقييم شقة
    Route::post('/apartments/{id}/rate',[RatingController::class, 'store']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    Route::post('/favorites/{apartmentId}', [FavoriteController::class, 'add']);

    Route::get('/favorites', [FavoriteController::class, 'index']);
    
    Route::post('/messages', [MessageController::class, 'send']);

    // جلب المحادثة
    Route::get('/messages/{apartmentId}/{userId}', [MessageController::class, 'conversation']);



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

    // استعراض حجوزات الشقة الخاصة بالمالك
    Route::get('/{apartment_id}/bookings', [OwnerBookingController::class, 'apartmentBookings']);
    //استعراض جميع الحجوزات على جميع شقق المالك
     Route::get('/bookings', [OwnerBookingController::class, 'allBookings']);
    // قبول حجز
    Route::post('/bookings/{id}/approve', [OwnerBookingController::class, 'approve']);
    // رفض حجز
    Route::post('/bookings/{id}/reject', [OwnerBookingController::class, 'reject']);
});