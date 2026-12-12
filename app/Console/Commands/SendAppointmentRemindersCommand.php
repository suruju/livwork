<?php

namespace App\Console\Commands;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\UserRole;
use App\Models\AppointmentPayment;
use App\Models\User;
use App\Notifications\AppointmentReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send appointment reminders (2 days, 1 day, and 2 hours before) to the job seeker, employer, and admins';

    public function handle(): int
    {
        $now = now();
        $admins = User::query()
            ->where('role', UserRole::Admin)
            ->get();

        $sent = 0;
        $payments = 0;

        AppointmentPayment::query()
            ->where('status', AppointmentPaymentStatus::Paid)
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '>', $now)
            ->where('scheduled_for', '<=', $now->copy()->addDays(2))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('interview_status')
                ->orWhereNotIn('interview_status', ['hired', 'denied']))
            ->with(['user', 'company.user', 'vacancy', 'studentProfile.user'])
            ->chunkById(100, function ($appointments) use ($now, $admins, &$sent, &$payments): void {
                foreach ($appointments as $payment) {
                    $dueStages = $payment->dueReminderStages($now);

                    if ($dueStages === []) {
                        continue;
                    }

                    // Send only the most imminent due reminder, but mark every
                    // due stage as handled so late bookings get one reminder
                    // instead of a burst of catch-up messages.
                    $stage = $dueStages[count($dueStages) - 1];

                    $recipients = collect([$payment->user, $payment->company?->user])
                        ->filter()
                        ->merge($admins)
                        ->unique('id')
                        ->values();

                    if ($recipients->isNotEmpty()) {
                        Notification::send($recipients, new AppointmentReminderNotification($payment, $stage));
                        $sent += $recipients->count();
                    }

                    $paidAt = $now;

                    foreach ($dueStages as $dueStage) {
                        $payment->forceFill([$dueStage->column() => $paidAt])->saveQuietly();
                    }

                    $payments++;
                }
            });

        $this->info("Appointment reminders sent: {$sent} notification(s) for {$payments} appointment(s).");

        return self::SUCCESS;
    }
}
