<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\AppointmentPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentRescheduledNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AppointmentPayment $appointmentPayment,
        public CarbonInterface $previousScheduledFor,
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
        $payment = $this->appointmentPayment;
        $payment->loadMissing(['meetingRequest']);

        $url = $notifiable instanceof User && $notifiable->role === UserRole::Student
            ? route('student.appointments.index')
            : ($payment->meeting_request_id
                ? route('admin.meeting-requests.show', $payment->meeting_request_id)
                : url('/'));

        return (new MailMessage)
            ->subject(__('Appointment rescheduled'))
            ->line($this->messageFor($notifiable))
            ->action(__('View appointments'), $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $payment = $this->appointmentPayment;

        return [
            'message' => $this->messageFor($notifiable),
            'appointment_payment_id' => $payment->id,
            'meeting_request_id' => $payment->meeting_request_id,
            'vacancy_id' => $payment->vacancy_id,
            'company_id' => $payment->company_id,
            'student_profile_id' => $payment->student_profile_id,
            'previous_scheduled_for' => $this->previousScheduledFor->toIso8601String(),
            'scheduled_for' => $payment->scheduled_for?->toIso8601String(),
        ];
    }

    private function messageFor(object $notifiable): string
    {
        $payment = $this->appointmentPayment;
        $payment->loadMissing([
            'vacancy',
            'company',
            'user',
            'studentProfile.user',
        ]);

        $role = $payment->vacancy?->title ?? __('a role');
        $company = $payment->company?->name ?? __('an employer');
        $candidate = $payment->studentProfile?->user?->name ?? $payment->user?->name ?? __('the candidate');
        $previous = $this->previousScheduledFor->format('j M Y, H:i');
        $current = $payment->scheduled_for?->format('j M Y, H:i') ?? __('a new time');

        if ($notifiable instanceof User && $notifiable->role === UserRole::Student) {
            return __('The employer rescheduled your appointment for :role at :company from :previous to :current.', [
                'role' => $role,
                'company' => $company,
                'previous' => $previous,
                'current' => $current,
            ]);
        }

        return __('The employer rescheduled the appointment between :candidate and :company for :role from :previous to :current.', [
            'candidate' => $candidate,
            'company' => $company,
            'role' => $role,
            'previous' => $previous,
            'current' => $current,
        ]);
    }
}
