<?php

namespace App\Enums;

enum AdminSegment: string
{
    case Overview = 'overview';
    case Users = 'users';
    case Chat = 'chat';
    case Billing = 'billing';
    case Refunds = 'refunds';
    case MeetingRequests = 'meeting_requests';
    case Housing = 'housing';
    case Pages = 'pages';
    case GoogleLogin = 'google_login';
    case PaymentModePayPal = 'payment_mode_paypal';
    case PaymentModeFonepay = 'payment_mode_fonepay';
    case Settings = 'settings';
    case RoleManagement = 'role_management';

    public function label(): string
    {
        return match ($this) {
            self::Overview => __('Overview'),
            self::Users => __('Users'),
            self::Chat => __('Chat'),
            self::Billing => __('Billing'),
            self::Refunds => __('Refunds'),
            self::MeetingRequests => __('Meeting requests'),
            self::Housing => __('Housing listings'),
            self::Pages => __('Pages'),
            self::GoogleLogin => __('Google Login'),
            self::PaymentModePayPal => __('Payment mode — PayPal'),
            self::PaymentModeFonepay => __('Payment mode — Fonepay'),
            self::Settings => __('Settings'),
            self::RoleManagement => __('Role Management'),
        };
    }

    /**
     * Route staff land on when this is their first permitted segment.
     */
    public function defaultRoute(): string
    {
        return match ($this) {
            self::Overview => route('admin.dashboard'),
            self::Users => route('admin.users.index'),
            self::Chat => route('admin.chats.index'),
            self::Billing => route('admin.billing.index', ['segment' => 'vacancy']),
            self::Refunds => route('admin.refunds.index', ['segment' => 'pending']),
            self::MeetingRequests => route('admin.meeting-requests.index'),
            self::Housing => route('admin.properties.index'),
            self::Pages => route('admin.pages.index'),
            self::GoogleLogin => route('admin.services.google-login.edit'),
            self::PaymentModePayPal => route('admin.payment-mode.paypal.edit'),
            self::PaymentModeFonepay => route('admin.payment-mode.fonepay.edit'),
            self::Settings => route('admin.settings.edit'),
            self::RoleManagement => route('admin.role-management.roles.index'),
        };
    }

    /**
     * @return array<int, string>
     */
    public static function levelValues(): array
    {
        return ['none', 'view', 'manage'];
    }

    public static function levelRank(string $level): int
    {
        return match ($level) {
            'manage' => 2,
            'view' => 1,
            default => 0,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $segment): array => [$segment->value => $segment->label()])
            ->all();
    }
}
