<?php

namespace App\Services\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AppointmentRejectedNotification;
use App\Notifications\AppointmentReminderNotification;
use App\Notifications\AppointmentRescheduledNotification;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use App\Notifications\MeetingRequestStatusNotification;
use Illuminate\Notifications\DatabaseNotification;

class NotificationPresenter
{
    public function messageFor(DatabaseNotification $notification): string
    {
        $message = $notification->data['message'] ?? null;

        return filled($message) ? (string) $message : __('You have a new notification.');
    }

    public function urlFor(DatabaseNotification $notification, User $user): string
    {
        $data = $notification->data;
        $meetingRequestId = $data['meeting_request_id'] ?? null;
        $vacancyId = $data['vacancy_id'] ?? null;

        return match ($user->role) {
            UserRole::Student => route('student.appointments.index'),
            UserRole::Admin => $meetingRequestId
                ? route('admin.meeting-requests.show', $meetingRequestId)
                : route('admin.dashboard'),
            UserRole::Employer => $this->employerUrl($notification, $vacancyId),
            UserRole::Host => route('host.dashboard'),
        };
    }

    private function employerUrl(DatabaseNotification $notification, mixed $vacancyId): string
    {
        if ($vacancyId === null) {
            return route('employer.dashboard');
        }

        if ($notification->type === MeetingRequestStatusNotification::class) {
            return ($notification->data['status'] ?? null) === 'scheduled'
                ? route('employer.vacancies.candidates.index', [$vacancyId, 'tab' => 'scheduled'])
                : route('employer.vacancies.candidates.index', $vacancyId);
        }

        return match ($notification->type) {
            AppointmentReminderNotification::class, AppointmentRescheduledNotification::class, AppointmentScheduledNotification::class => route('employer.vacancies.candidates.index', [$vacancyId, 'tab' => 'scheduled']),
            AppointmentRejectedNotification::class, MeetingAppointmentRequestedNotification::class => route('employer.vacancies.candidates.index', $vacancyId),
            default => route('employer.dashboard'),
        };
    }
}
