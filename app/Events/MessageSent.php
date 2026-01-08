<?php
namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use SerializesModels;

    public $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    // قناة خاصة بكل مستخدم
    public function broadcastOn()
    {
        return new Channel('chat.' . $this->message->receiver_id);
    }

    // اسم الحدث
    public function broadcastAs()
    {
        return 'message.sent';
    }
}
