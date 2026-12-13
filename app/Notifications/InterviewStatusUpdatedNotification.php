<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\AppointmentPayment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InterviewStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AppointmentPayment $appointmentPayment,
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

        $url = $notifiable instanceof User && $notifiable->role === UserRole::Student
            ? route('student.appointments.index')
            : ($payment->meeting_request_id
                ? route('admin.meeting-requests.show', $payment->meeting_request_id)
                : url('/'));

        return (new MailMessage)
            ->subject(__('Interview status update'))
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
            'interview_status' => $payment->interview_status,
            'appointment_payment_id' => $payment->id,
            'meeting_request_id' => $payment->meeting_request_id,
            'vacancy_id' => $payment->vacancy_id,
            'company_id' => $payment->company_id,
            'student_profile_id' => $payment->student_profile_id,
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
        $company = $payment->company?->name ?? __('the employer');
        $candidate = $payment->studentProfile?->user?->name ?? $payment->user?->name ?? __('The candidate');

        $isStudent = $notifiable instanceof User && $notifiable->role === UserRole::Student;

        return match ($payment->interview_status) {
            'hired' => $isStudent
                ? __('Good news — :company marked you as Hired for :role.', ['company' => $company, 'role' => $role])
                : __(':candidate was marked as Hired for :role at :company. The appointment deposit is kept.', [
                    'candidate' => $candidate, 'role' => $role, 'company' => $company,
                ]),
            'denied' => $isStudent
                ? __(':company did not select you for :role. Your refundable deposit amount will be returned.', ['company' => $company, 'role' => $role])
                : __(':candidate was marked as Denied for :role at :company.', [
                    'candidate' => $candidate, 'role' => $role, 'company' => $company,
                ]),
            default => $isStudent
                ? __('Your interview status for :role at :company is now Pending.', ['role' => $role, 'company' => $company])
                : __(':candidate was marked as Pending for :role at :company.', [
                    'candidate' => $candidate, 'role' => $role, 'company' => $company,
                ]),
        };
    }
}
