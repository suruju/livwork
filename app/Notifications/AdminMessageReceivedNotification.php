<?php

namespace App\Notifications;

use App\Models\AdminConversation;
use App\Models\AdminMessage;
use App\Models\User;
use Illuminate\Notifications\Notification;

class AdminMessageReceivedNotification extends Notification
{
    public function __construct(
        public AdminConversation $conversation,
        public AdminMessage $message,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->conversation->loadMissing('user');

        $sender = $this->message->relationLoaded('sender')
            ? $this->message->sender
            : $this->message->sender()->first();
        $senderName = $sender?->name ?? __('Someone');

        $isUserRecipient = $notifiable instanceof User
            && $notifiable->id === $this->conversation->user_id;

        return [
            'message' => $isUserRecipient
                ? __(':sender from the admin team replied to your message.', ['sender' => $senderName])
                : __(':sender sent a message to the admin team.', ['sender' => $senderName]),
            'admin_conversation_id' => $this->conversation->id,
            'admin_message_id' => $this->message->id,
        ];
    }
}
