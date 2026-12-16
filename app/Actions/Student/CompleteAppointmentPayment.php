<?php

namespace App\Actions\Student;

use App\Enums\AppointmentPaymentStatus;
use App\Models\AppointmentPayment;
use App\Models\User;
use App\Notifications\AppointmentScheduledMailNotification;
use App\Notifications\AppointmentScheduledNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CompleteAppointmentPayment
{
    /**
     * Mark a pending appointment payment as paid and notify the employer
     * and admins. Idempotent: a payment that is already paid is left
     * untouched (returns false) so browser returns and webhooks racing
     * each other never double-notify. The row is locked for the update.
     */
    public function handle(AppointmentPayment $payment, ?string $reference, ?string $captureReference = null): bool
    {
        return DB::transaction(function () use ($payment, $reference, $captureReference): bool {
            $locked = AppointmentPayment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPending()) {
                return false;
            }

            $locked->update([
                'status' => AppointmentPaymentStatus::Paid,
                'gateway_reference' => $reference ?? $locked->gateway_reference,
                'capture_reference' => $captureReference ?? $locked->capture_reference,
                'paid_at' => now(),
            ]);

            $locked->user
                ->notifications()
                ->where('id', $locked->notification_id)
                ->first()
                ?->markAsRead();

            $locked->loadMissing(['company.user']);

            $recipients = collect([$locked->company?->user])
                ->merge(User::query()->adminsWithSegment('meeting_requests')->get())
                ->filter()
                ->unique('id')
                ->values();

            if ($recipients->isNotEmpty()) {
                // Bell first: the synchronous database notification must exist
                // at once for the employer/admin header bells. The queued mail
                // notification is sent after and can never delay it.
                Notification::send($recipients, new AppointmentScheduledNotification($locked));
                Notification::send($recipients, new AppointmentScheduledMailNotification($locked));
            }

            $payment->forceFill([
                'status' => $locked->status,
                'gateway_reference' => $locked->gateway_reference,
                'capture_reference' => $locked->capture_reference,
                'paid_at' => $locked->paid_at,
            ]);

            return true;
        });
    }
}
