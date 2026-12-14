<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\HousingInquiry;
use App\Models\HousingInquiryMessage;
use App\Models\User;
use Illuminate\Notifications\Notification;

class HousingInquiryMessageReceivedNotification extends Notification
{
    public function __construct(
        public HousingInquiry $housingInquiry,
        public HousingInquiryMessage $inquiryMessage,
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
        $inquiry = $this->housingInquiry;
        $inquiry->loadMissing(['property.hostProfile', 'studentProfile.user']);

        $sender = $this->inquiryMessage->relationLoaded('sender')
            ? $this->inquiryMessage->sender
            : $this->inquiryMessage->sender()->first();
        $senderName = $sender?->name ?? __('Someone');

        $isHostRecipient = $notifiable instanceof User
            && $inquiry->property?->hostProfile?->user_id === $notifiable->id;

        return [
            'message' => $isHostRecipient
                ? __(':sender sent you a message about :property.', [
                    'sender' => $senderName,
                    'property' => $inquiry->property?->title ?? __('a home'),
                ])
                : __(':sender replied to your inquiry about :property.', [
                    'sender' => $senderName,
                    'property' => $inquiry->property?->title ?? __('a home'),
                ]),
            'housing_inquiry_id' => $inquiry->id,
            'housing_inquiry_message_id' => $this->inquiryMessage->id,
            'property_id' => $inquiry->property_id,
        ];
    }
}
