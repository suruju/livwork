<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\AppointmentPayment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Intentionally NOT queued and database-only for new sends: the employer/
// admin header-bell entry must exist immediately when a jobseeker pays and
// schedules, without depending on a queue worker. The email is sent by the
// queued AppointmentScheduledMailNotification companion. toMail() below is
// retained only so already-queued legacy jobs (captured database+mail
// channels) can still flush correctly.
class AppointmentScheduledNotification extends Notification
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
        return ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $payment = $this->appointmentPayment;
        $payment->loadMissing(['vacancy', 'company', 'user', 'studentProfile.user', 'studentProfile']);

        $url = $notifiable instanceof User && $notifiable->role === UserRole::Admin && $payment->meeting_request_id
            ? route('admin.meeting-requests.show', $payment->meeting_request_id)
            : ($payment->vacancy_id
                ? route('employer.vacancies.candidates.index', [$payment->vacancy_id, 'tab' => 'scheduled'])
                : route('employer.dashboard'));

        $mail = (new MailMessage)
            ->subject(__('Interview scheduled'))
            ->line($this->messageFor())
            ->line(__('Candidate email: :email', ['email' => $this->candidateEmail() ?? __('not provided')]));

        $mail->line(filled($this->candidatePhone())
            ? __('Candidate WhatsApp (mobile): :phone', ['phone' => $this->candidatePhone()])
            : __('Candidate WhatsApp (mobile): not provided on the profile.'));

        return $mail
            ->line(__('You can use the email or WhatsApp number above to agree the contact medium for the interview.'))
            ->action(__('View scheduled candidates'), $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $payment = $this->appointmentPayment;

        return [
            'message' => $this->messageFor(),
            'appointment_payment_id' => $payment->id,
            'meeting_request_id' => $payment->meeting_request_id,
            'vacancy_id' => $payment->vacancy_id,
            'company_id' => $payment->company_id,
            'student_profile_id' => $payment->student_profile_id,
            'candidate_id' => $payment->user_id,
            'candidate_email' => $this->candidateEmail(),
            'candidate_phone' => $this->candidatePhone(),
            'scheduled_for' => $payment->scheduled_for?->toIso8601String(),
        ];
    }

    private function messageFor(): string
    {
        $payment = $this->appointmentPayment;
        $payment->loadMissing([
            'vacancy',
            'company',
            'user',
            'studentProfile.user',
            'studentProfile',
        ]);

        $candidate = $payment->studentProfile?->user?->name ?? $payment->user?->name ?? __('The candidate');
        $role = $payment->vacancy?->title ?? __('a role');
        $when = $payment->scheduled_for?->format('j M Y, H:i') ?? __('a scheduled time');
        $email = $this->candidateEmail() ?? __('not provided');
        $phone = $this->candidatePhone() ?? __('not provided');

        return __(':candidate scheduled an interview for :role on :when. Email: :email. WhatsApp (mobile): :phone.', [
            'candidate' => $candidate,
            'role' => $role,
            'when' => $when,
            'email' => $email,
            'phone' => $phone,
        ]);
    }

    private function candidateEmail(): ?string
    {
        $payment = $this->appointmentPayment;
        $payment->loadMissing(['user', 'studentProfile.user']);

        return $payment->studentProfile?->user?->email ?? $payment->user?->email;
    }

    private function candidatePhone(): ?string
    {
        $payment = $this->appointmentPayment;
        $payment->loadMissing(['studentProfile']);

        return filled($payment->studentProfile?->phone) ? $payment->studentProfile->phone : null;
    }
}
