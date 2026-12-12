<?php

namespace App\Notifications;

use App\Enums\AppointmentReminderStage;
use App\Enums\UserRole;
use App\Models\AppointmentPayment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class AppointmentReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AppointmentPayment $appointmentPayment,
        public AppointmentReminderStage $stage,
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
        $when = $payment->scheduled_for?->format('j M Y, H:i') ?? __('soon');
        $timing = $this->stage->timingLabel();

        $message = match ($notifiable instanceof User ? $notifiable->role : null) {
            UserRole::Student => __('Reminder: your appointment for :role at :company is scheduled for :when (:timing).', [
                'role' => $role,
                'company' => $company,
                'when' => $when,
                'timing' => $timing,
            ]),
            UserRole::Employer => __('Reminder: your meeting with :candidate for :role is scheduled for :when (:timing).', [
                'candidate' => $candidate,
                'role' => $role,
                'when' => $when,
                'timing' => $timing,
            ]),
            default => __('Reminder: appointment between :candidate and :company for :role is scheduled for :when (:timing).', [
                'candidate' => $candidate,
                'company' => $company,
                'role' => $role,
                'when' => $when,
                'timing' => $timing,
            ]),
        };

        return [
            'message' => $message,
            'stage' => $this->stage->value,
            'appointment_payment_id' => $payment->id,
            'meeting_request_id' => $payment->meeting_request_id,
            'vacancy_id' => $payment->vacancy_id,
            'company_id' => $payment->company_id,
            'student_profile_id' => $payment->student_profile_id,
            'scheduled_for' => $payment->scheduled_for?->toIso8601String(),
        ];
    }
}
