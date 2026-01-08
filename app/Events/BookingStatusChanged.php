<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingStatusChanged
{
    use Dispatchable, SerializesModels;

    public $booking;
    public $type; // 'approved', 'rejected', 'cancelled', 'new_request'
    public $customMessage; // للرسائل الخاصة مثل تضارب المواعيد

    public function __construct(Booking $booking, $type, $customMessage = null)
    {
        $this->booking = $booking;
        $this->type = $type;
        $this->customMessage = $customMessage;
    }
}