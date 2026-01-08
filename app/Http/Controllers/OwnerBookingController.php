<?php

namespace App\Http\Controllers;

use App\Models\apartment;
use App\Models\booking;
use App\Models\Notification;
use Illuminate\Http\Request;

class OwnerBookingController extends Controller
{
    public function apartmentBookings($apartmentId)
    {
        $owner = auth()->user();

        if ($owner->role !== 'owner') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // التحقق أن الشقة تعود لهذا المالك
        $apartment = Apartment::where('id', $apartmentId)
            ->where('owner_id', $owner->id) // ✅ هنا التصحيح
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



    //  قبول الحجز
    public function approve($id)
    {
        $owner = auth()->user();

        $booking = Booking::where('id', $id)
            ->where('status', 'pending')
            ->whereHas('apartment', function ($query) use ($owner) {
                $query->where('owner_id', $owner->id);
            })
            ->firstOrFail();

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

            Notification::create([
                'user_id' => $conflict->user_id,
                'title' => 'Booking rejected',
                'message' => 'Your booking was rejected because the apartment was booked for the same period.'
            ]);
        }



        $booking->update([
            'status' => 'approved'
        ]);

        Notification::create([
            'user_id' => $booking->user_id,
            'title' => 'Booking approved',
            'message' => 'Your booking has been approved by the apartment owner.'
        ]);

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

        Notification::create([
            'user_id' => $booking->user_id,
            'title' => 'Booking rejected',
            'message' => 'Unfortunately, your booking has been rejected by the apartment owner.'
        ]);

        return response()->json([
            'message' => 'Booking rejected successfully'
        ]);
    }
}

