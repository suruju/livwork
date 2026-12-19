<?php

namespace App\Notifications;

use App\Models\AppointmentMessage;
use App\Models\AppointmentPayment;
use App\Models\User;
use Illuminate\Notifications\Notification;

class AppointmentMessageReceivedNotification extends Notification
{
    public function __construct(
        public AppointmentPayment $payment,
        public AppointmentMessage $message,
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
        $payment = $this->payment;
        $payment->loadMissing(['vacancy', 'studentProfile.user', 'company']);

        $sender = $this->message->relationLoaded('sender')
            ? $this->message->sender
            : $this->message->sender()->first();
        $senderName = $sender?->name ?? __('Someone');
        $vacancy = $payment->vacancy?->title ?? __('a role');

        $isStudentRecipient = $notifiable instanceof User
            && $notifiable->id === $payment->user_id;

        return [
            'message' => $isStudentRecipient
                ? __(':sender sent you a message about your interview for :vacancy.', [
                    'sender' => $senderName,
                    'vacancy' => $vacancy,
                ])
                : __(':sender sent you a message about the :vacancy interview.', [
                    'sender' => $senderName,
                    'vacancy' => $vacancy,
                ]),
            'appointment_payment_id' => $payment->id,
            'appointment_message_id' => $this->message->id,
            'vacancy_id' => $payment->vacancy_id,
        ];
    }
}
