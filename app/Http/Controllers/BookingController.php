<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Events\BookingStatusChanged;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    // إنشاء طلب حجز جديد
    public function store(Request $request)
    {
        $user = auth()->user();

        if ($user->role !== 'tenant') {
            return response()->json([
                'message' => 'Only tenant can create bookings'
            ], 403);
        }

        $request->validate([
            'apartment_id' => 'required|exists:apartments,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        // التحقق من تضارب المواعيد للمستخدم نفسه
        $userHasConflict = Booking::where('user_id', $user->id)
            ->where('apartment_id', $request->apartment_id)
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($query) use ($request) {
                $query->whereBetween('start_date', [$request->start_date, $request->end_date])
                    ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                    ->orWhere(function ($q) use ($request) {
                        $q->where('start_date', '<=', $request->start_date)
                            ->where('end_date', '>=', $request->end_date);
                    });
            })
            ->exists();

        if ($userHasConflict) {
            return response()->json([
                'message' => 'You already have a booking during this period'
            ], 409);
        }

        // التحقق من أن الشقة غير محجوزة مسبقاً (حجز مؤكد)
        $hasConflict = Booking::where('apartment_id', $request->apartment_id)
            ->where('status', 'approved')
            ->where(function ($query) use ($request) {
                $query->whereBetween('start_date', [$request->start_date, $request->end_date])
                    ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                    ->orWhere(function ($q) use ($request) {
                        $q->where('start_date', '<=', $request->start_date)
                            ->where('end_date', '>=', $request->end_date);
                    });
            })
            ->exists();

        if ($hasConflict) {
            return response()->json([
                'message' => 'This apartment is already booked for the selected dates'
            ], 409);
        }

        $booking = Booking::create([
            'user_id' => $user->id,
            'apartment_id' => $request->apartment_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => 'pending'
        ]);

        // إطلاق الحدث لإرسال إشعار للمالك بطلب جديد
        event(new BookingStatusChanged($booking, 'new_request'));

        return response()->json([
            'message' => 'Booking request sent successfully',
            'booking' => $booking
        ], 201);
    }

    // تعديل الحجز
    public function update(Request $request, $id)
    {
        $booking = Booking::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($booking->status === 'cancelled') {
            return response()->json(['message' => 'Booking already cancelled'], 400);
        }

        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        // فحص التضارب مع تجاهل الحجز الحالي
        $hasConflict = Booking::where('apartment_id', $booking->apartment_id)
            ->where('status', 'approved')
            ->where('id', '!=', $booking->id)
            ->where(function ($query) use ($request) {
                $query->whereBetween('start_date', [$request->start_date, $request->end_date])
                    ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                    ->orWhere(function ($q) use ($request) {
                        $q->where('start_date', '<=', $request->start_date)
                            ->where('end_date', '>=', $request->end_date);
                    });
            })
            ->exists();

        if ($hasConflict) {
            return response()->json([
                'message' => 'New dates conflict with another booking'
            ], 409);
        }

        $booking->update([
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => 'pending' // يحتاج إعادة موافقة
        ]);

        return response()->json([
            'message' => 'Booking updated successfully',
            'booking' => $booking
        ]);
    }

    // إلغاء الحجز
    public function cancel($id)
    {
        $booking = Booking::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($booking->status === 'cancelled') {
            return response()->json(['message' => 'Booking already cancelled'], 400);
        }

        $booking->update([
            'status' => 'cancelled'
        ]);

        // إطلاق الحدث لإرسال إشعار للمالك بالإلغاء
        event(new BookingStatusChanged($booking, 'cancelled'));

        return response()->json([
            'message' => 'Booking cancelled successfully'
        ]);
    }

    // عرض حجوزاتي (للمستأجر)
    public function myBookings()
    {
        $user = auth()->user();

        if ($user->role !== 'tenant') {
            return response()->json([
                'message' => 'Only renters can view their bookings'
            ], 403);
        }

        $bookings = Booking::where('user_id', $user->id)
            ->with('apartment')
            ->orderBy('start_date', 'desc')
            ->get()
            ->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'apartment' => [
                        'id' => $booking->apartment->id,
                        'title' => $booking->apartment->title,
                        'city' => $booking->apartment->city,
                    ],
                    'start_date' => $booking->start_date,
                    'end_date' => $booking->end_date,
                    'status' => $booking->status,
                    'type' => now()->between($booking->start_date, $booking->end_date)
                        ? 'current'
                        : (now()->lt($booking->start_date) ? 'upcoming' : 'past'),
                ];
            });

        return response()->json($bookings);
    }
}