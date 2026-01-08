<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\apartment;
use App\Models\booking;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    // إرسال رسالة
    public function send(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'apartment_id' => 'required|exists:apartments,id',
            'message' => 'required|string'
        ]);

        $apartment = Apartment::findOrFail($request->apartment_id);

        // 1. هل المستخدم الحالي (المرسل) هو صاحب الشقة؟
        $senderIsOwner = (int) $user->id === (int) $apartment->owner_id;

        // 2. هل المستخدم الحالي (المرسل) مستأجر لديه حجز (مؤكد أو غيره) لهذه الشقة؟
        $senderIsTenant = Booking::where('apartment_id', $apartment->id)
            ->where('user_id', $user->id)
            ->exists();

        // 3. هل المستقبل هو صاحب الشقة؟
        $receiverIsOwner = (int) $request->receiver_id === (int) $apartment->owner_id;

        // 4. هل المستقبل مستأجر لديه حجز لهذه الشقة؟
        $receiverIsTenant = Booking::where('apartment_id', $apartment->id)
            ->where('user_id', $request->receiver_id)
            ->exists();

        if (
            !(
                ($senderIsOwner && $receiverIsTenant) ||
                ($senderIsTenant && $receiverIsOwner)
            )
        ) {
            return response()->json([
                'message' => 'Unauthorized: Only the owner and confirmed tenants can communicate.'
            ], 403);
        }

        // إذا اجتاز التحقق، يتم إنشاء الرسالة
        $message = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $request->receiver_id,
            'apartment_id' => $request->apartment_id,
            'message' => $request->message
        ]);

        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'message' => 'Message sent successfully',
            'data' => $message
        ], 201);
    }

    // جلب المحادثة
    public function conversation($apartmentId, $userId)
    {
        return Message::where('apartment_id', $apartmentId)
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', auth()->id())
                    ->where('receiver_id', $userId)
                    ->orWhere(function ($q2) use ($userId) {
                        $q2->where('sender_id', $userId)
                            ->where('receiver_id', auth()->id());
                    });
            })
            ->orderBy('created_at')
            ->get();
    }
}
