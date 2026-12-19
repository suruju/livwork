<?php

namespace App\Services\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AdminMessageReceivedNotification;
use App\Notifications\AppointmentMessageReceivedNotification;
use App\Notifications\AppointmentRejectedNotification;
use App\Notifications\AppointmentReminderNotification;
use App\Notifications\AppointmentRescheduledNotification;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\HousingInquiryMessageReceivedNotification;
use App\Notifications\HousingInquiryReceivedNotification;
use App\Notifications\HousingInquiryStatusUpdatedNotification;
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

        if ($notification->type === AdminMessageReceivedNotification::class) {
            $conversationId = $data['admin_conversation_id'] ?? null;

            if ($user->isAdmin()) {
                return $conversationId !== null && $user->canAccessAdminSegment('chat')
                    ? route('admin.chats.show', $conversationId)
                    : route('admin.dashboard');
            }

            return route('messages.index');
        }

        $meetingRequestId = $data['meeting_request_id'] ?? null;
        $vacancyId = $data['vacancy_id'] ?? null;

        return match ($user->role) {
            UserRole::Student => $this->studentUrl($notification, $data),
            UserRole::Admin => isset($data['accommodation_reservation_id'])
                ? route('admin.reservation-cancellations.index')
                : ($meetingRequestId
                    ? route('admin.meeting-requests.show', $meetingRequestId)
                    : route('admin.dashboard')),
            UserRole::Employer => $this->employerUrl($notification, $vacancyId),
            UserRole::Host => $this->hostUrl($notification, $data),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function studentUrl(DatabaseNotification $notification, array $data): string
    {
        if ($notification->type === AppointmentMessageReceivedNotification::class && isset($data['appointment_payment_id'])) {
            return route('student.appointments.chat', $data['appointment_payment_id']);
        }

        if ($notification->type === HousingInquiryMessageReceivedNotification::class && isset($data['housing_inquiry_id'])) {
            return route('student.housing-inquiries.show', ['inquiry' => $data['housing_inquiry_id'], 'chat' => 1]);
        }

        if ($notification->type === HousingInquiryStatusUpdatedNotification::class && isset($data['housing_inquiry_id'])) {
            return route('student.housing-inquiries.show', $data['housing_inquiry_id']);
        }

        if (isset($data['accommodation_reservation_id'])) {
            return route('student.accommodation-reservations.show', $data['accommodation_reservation_id']);
        }

        return route('student.appointments.index');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hostUrl(DatabaseNotification $notification, array $data): string
    {
        if (isset($data['accommodation_reservation_id'])) {
            return route('host.reservations.show', $data['accommodation_reservation_id']);
        }

        if ($notification->type === HousingInquiryMessageReceivedNotification::class && isset($data['housing_inquiry_id'])) {
            return route('host.inquiries.show', ['inquiry' => $data['housing_inquiry_id'], 'chat' => 1]);
        }

        if (
            in_array($notification->type, [HousingInquiryReceivedNotification::class, HousingInquiryStatusUpdatedNotification::class], true)
            && isset($data['housing_inquiry_id'])
        ) {
            return route('host.inquiries.show', $data['housing_inquiry_id']);
        }

        return route('host.dashboard');
    }

    private function employerUrl(DatabaseNotification $notification, mixed $vacancyId): string
    {
        if ($notification->type === AppointmentMessageReceivedNotification::class && isset($notification->data['appointment_payment_id'])) {
            return route('employer.appointments.chat', $notification->data['appointment_payment_id']);
        }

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
