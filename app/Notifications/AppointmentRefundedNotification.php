<?php

namespace App\Notifications;

use App\Models\AppointmentPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentRefundedNotification extends Notification implements ShouldQueue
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
        $mail = (new MailMessage)
            ->subject(__('Appointment deposit refunded'))
            ->line($this->messageFor());

        if (filled($this->appointmentPayment->refund_reference)) {
            $mail->line(__('Refund reference: :reference', ['reference' => $this->appointmentPayment->refund_reference]));
        }

        return $mail->action(__('View appointments'), route('student.appointments.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $payment = $this->appointmentPayment;

        return [
            'message' => $this->messageFor(),
            'refund_amount' => $payment->refundableLabel(),
            'refund_reference' => $payment->refund_reference,
            'appointment_payment_id' => $payment->id,
            'meeting_request_id' => $payment->meeting_request_id,
            'vacancy_id' => $payment->vacancy_id,
            'company_id' => $payment->company_id,
            'student_profile_id' => $payment->student_profile_id,
            'refunded_at' => $payment->refunded_at?->toIso8601String(),
        ];
    }

    private function messageFor(): string
    {
        $payment = $this->appointmentPayment;
        $payment->loadMissing(['vacancy', 'company']);

        return __('Your refundable appointment deposit of :amount for :role at :company has been refunded.', [
            'amount' => $payment->refundableLabel(),
            'role' => $payment->vacancy?->title ?? __('your appointment'),
            'company' => $payment->company?->name ?? __('the employer'),
        ]);
    }
}
