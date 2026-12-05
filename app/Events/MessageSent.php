<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Message $message,
        public string $codeSalon,
        public string $auteur
    ) {
    }

    public function broadcastOn(): array
    {
        return [new Channel('salon.' . $this->codeSalon)];
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'auteur' => $this->auteur,
            'contenu' => $this->message->contenu,
            'date_envoi' => $this->message->date_envoi,
        ];
    }
}
