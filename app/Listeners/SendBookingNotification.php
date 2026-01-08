<?php

namespace App\Listeners;

use App\Events\BookingStatusChanged;
use App\Models\Notification;

class SendBookingNotification
{
    public function handle(BookingStatusChanged $event)
    {
        $booking = $event->booking;
        $userId = $booking->user_id;
        $title = "";
        $message = "";

        switch ($event->type) {
            case 'approved':
                $title = 'Booking approved';
                $message = 'Your booking has been approved by the apartment owner.';
                break;
            case 'rejected':
                $title = 'Booking rejected';
                $message = $event->customMessage ?? 'Unfortunately, your booking has been rejected.';
                break;
            case 'cancelled':
                $userId = $booking->apartment->owner_id; // الإشعار يذهب للمالك
                $title = 'Booking cancelled';
                $message = 'A booking has been cancelled by the renter.';
                break;
            case 'new_request':
                $userId = $booking->apartment->owner_id; // الإشعار يذهب للمالك
                $title = 'New booking request';
                $message = 'You have received a new booking request for your apartment.';
                break;
        }

        Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message
        ]);
    }
}