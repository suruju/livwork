<?php

namespace App\Notifications;

use App\Enums\HousingInquiryStatus;
use App\Enums\UserRole;
use App\Models\HousingInquiry;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HousingInquiryStatusUpdatedNotification extends Notification implements ShouldQueue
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

        $url = $notifiable instanceof User && $notifiable->role === UserRole::Student
            ? route('student.housing-inquiries.show', $inquiry)
            : route('host.inquiries.show', $inquiry);

        $mail = (new MailMessage)
            ->subject(__('Housing inquiry update'))
            ->line($this->messageFor($notifiable));

        if ($notifiable instanceof User && $notifiable->role === UserRole::Student && filled($inquiry->host_response)) {
            $mail->line(__('Host response: :response', ['response' => $inquiry->host_response]));
        }

        return $mail->action(__('View inquiry'), $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $inquiry = $this->housingInquiry;

        return [
            'message' => $this->messageFor($notifiable),
            'status' => $inquiry->status->value,
            'housing_inquiry_id' => $inquiry->id,
            'property_id' => $inquiry->property_id,
            'student_profile_id' => $inquiry->student_profile_id,
        ];
    }

    private function messageFor(object $notifiable): string
    {
        $inquiry = $this->housingInquiry;
        $inquiry->loadMissing(['property', 'studentProfile.user']);

        $property = $inquiry->property?->title ?? __('your home');
        $student = $inquiry->studentProfile?->user?->name ?? __('The student');
        $isStudent = $notifiable instanceof User && $notifiable->role === UserRole::Student;

        return match ($inquiry->status) {
            HousingInquiryStatus::Withdrawn => __(':student withdrew their housing inquiry for :property.', [
                'student' => $student, 'property' => $property,
            ]),
            HousingInquiryStatus::Accepted => $isStudent
                ? __('The host accepted your housing inquiry for :property.', ['property' => $property])
                : __(':student was accepted for :property.', ['student' => $student, 'property' => $property]),
            HousingInquiryStatus::Declined => $isStudent
                ? __('The host declined your housing inquiry for :property.', ['property' => $property])
                : __(':student was declined for :property.', ['student' => $student, 'property' => $property]),
            HousingInquiryStatus::Reviewing => $isStudent
                ? __('The host is reviewing your housing inquiry for :property.', ['property' => $property])
                : __(':student\'s inquiry for :property is in review.', ['student' => $student, 'property' => $property]),
            HousingInquiryStatus::Pending => $isStudent
                ? __('Your housing inquiry for :property is pending again.', ['property' => $property])
                : __(':student\'s inquiry for :property is pending.', ['student' => $student, 'property' => $property]),
        };
    }
}
