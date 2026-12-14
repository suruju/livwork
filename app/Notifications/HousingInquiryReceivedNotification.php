<?php

namespace App\Notifications;

use App\Models\HousingInquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HousingInquiryReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public HousingInquiry $housingInquiry,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inquiry = $this->housingInquiry;
        $inquiry->loadMissing(['property', 'studentProfile.user']);

        $mail = (new MailMessage)
            ->subject(__('New housing inquiry'))
            ->line($this->messageFor())
            ->line(__('Move-in: :date · :months · :guests', [
                'date' => $inquiry->move_in_date?->format('j M Y') ?? '—',
                'months' => trans_choice(':count month|:count months', $inquiry->stay_months),
                'guests' => trans_choice(':count guest|:count guests', $inquiry->guests),
            ]));

        if (filled($inquiry->message)) {
            $mail->line(__('Their message: :message', ['message' => $inquiry->message]));
        }

        return $mail->action(__('View inquiry'), route('host.inquiries.show', $inquiry));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $inquiry = $this->housingInquiry;

        return [
            'message' => $this->messageFor(),
            'housing_inquiry_id' => $inquiry->id,
            'property_id' => $inquiry->property_id,
            'student_profile_id' => $inquiry->student_profile_id,
            'status' => $inquiry->status->value,
        ];
    }

    private function messageFor(): string
    {
        $inquiry = $this->housingInquiry;
        $inquiry->loadMissing(['property', 'studentProfile.user']);

        return __(':student sent a housing inquiry for :property.', [
            'student' => $inquiry->studentProfile?->user?->name ?? __('A student'),
            'property' => $inquiry->property?->title ?? __('your home'),
        ]);
    }
}
