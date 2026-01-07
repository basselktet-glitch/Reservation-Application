<?php

namespace App\Http\Controllers;

use App\Models\booking;
use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function store(Request $request, $apartmentId)
    {
        $user = auth()->user();

        if ($user->role !== 'tenant') {
            return response()->json([
                'message' => 'Only renters can rate apartments'
            ], 403);
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string'
        ]);

        // التحقق من وجود حجز سابق مُعتمد
        $hasPastBooking = booking::where('user_id', $user->id)
            ->where('apartment_id', $apartmentId)
            ->where('status', 'approved')
            ->where('end_date', '<', now())
            ->exists();

        if (!$hasPastBooking) {
            return response()->json([
                'message' => 'You can only rate apartments you booked before'
            ], 403);
        }

        // منع التقييم المتكرر
        if (Rating::where('user_id', $user->id)
            ->where('apartment_id', $apartmentId)
            ->exists()) {

            return response()->json([
                'message' => 'You have already rated this apartment'
            ], 409);
        }

        $rating = Rating::create([
            'user_id' => $user->id,
            'apartment_id' => $apartmentId,
            'rating' => $request->rating,
            'comment' => $request->comment
        ]);

        return response()->json([
            'message' => 'Rating submitted successfully',
            'rating' => $rating
        ], 201);
    }
}
