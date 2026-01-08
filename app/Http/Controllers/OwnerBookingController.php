<?php

namespace App\Http\Controllers;

use App\Models\Apartment;
use App\Models\Booking;
use App\Events\BookingStatusChanged;
use Illuminate\Http\Request;

class OwnerBookingController extends Controller
{
    // عرض حجوزات شقة معينة
    public function apartmentBookings($apartmentId)
    {
        $owner = auth()->user();

        if ($owner->role !== 'owner') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // التحقق أن الشقة تعود لهذا المالك
        $apartment = Apartment::where('id', $apartmentId)
            ->where('owner_id', $owner->id)
            ->firstOrFail();

        $bookings = Booking::where('apartment_id', $apartment->id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'apartment_id' => $apartment->id,
            'bookings' => $bookings
        ]);
    }

    // عرض كل الحجوزات لكل الشقق التي يملكها المالك
    public function allBookings()
    {
        $owner = auth()->user();

        if ($owner->role !== 'owner') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $bookings = Booking::whereHas('apartment', function ($query) use ($owner) {
            $query->where('owner_id', $owner->id);
        })
            ->with(['user', 'apartment'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($bookings);
    }

    // قبول الحجز
    public function approve($id)
    {
        $owner = auth()->user();

        $booking = Booking::where('id', $id)
            ->where('status', 'pending')
            ->whereHas('apartment', function ($query) use ($owner) {
                $query->where('owner_id', $owner->id);
            })
            ->firstOrFail();

        // البحث عن الحجوزات المتضاربة ورفضها
        $conflictingBookings = Booking::where('apartment_id', $booking->apartment_id)
            ->where('id', '!=', $booking->id)
            ->where('status', 'pending')
            ->where(function ($query) use ($booking) {
                $query->whereBetween('start_date', [$booking->start_date, $booking->end_date])
                    ->orWhereBetween('end_date', [$booking->start_date, $booking->end_date])
                    ->orWhere(function ($q) use ($booking) {
                        $q->where('start_date', '<=', $booking->start_date)
                            ->where('end_date', '>=', $booking->end_date);
                    });
            })
            ->get();

        foreach ($conflictingBookings as $conflict) {
            $conflict->update(['status' => 'rejected']);

            // إطلاق حدث الرفض التلقائي
            event(new BookingStatusChanged($conflict, 'rejected', 'Your booking was rejected because the apartment was booked for the same period.'));
        }

        $booking->update([
            'status' => 'approved'
        ]);

        // إطلاق حدث القبول
        event(new BookingStatusChanged($booking, 'approved'));

        return response()->json([
            'message' => 'Booking approved and conflicting bookings rejected'
        ]);
    }

    // رفض الحجز
    public function reject($id)
    {
        $owner = auth()->user();

        $booking = Booking::where('id', $id)
            ->where('status', 'pending')
            ->whereHas('apartment', function ($query) use ($owner) {
                $query->where('owner_id', $owner->id);
            })
            ->firstOrFail();

        $booking->update(['status' => 'rejected']);

        // إطلاق حدث الرفض اليدوي
        event(new BookingStatusChanged($booking, 'rejected'));

        return response()->json([
            'message' => 'Booking rejected successfully'
        ]);
    }
}