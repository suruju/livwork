<?php

namespace App\Services\Payments;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\DB;

class PaymentSettings
{
    private const MODE_KEY = 'payments.mode';

    private const ALLOW_DEMO_KEY = 'payments.allow_demo';

    /**
     * The configured gateway mode: 'sandbox' or 'live'. Payments created
     * while a gateway is configured are stamped with this mode; payments
     * created with no gateway configured are stamped 'demo' instead.
     */
    public function mode(): string
    {
        $mode = strtolower((string) PlatformSetting::valueFor(
            self::MODE_KEY,
            (string) config('livwork.appointment.payment_mode', 'sandbox'),
        ));

        return in_array($mode, ['sandbox', 'live'], true) ? $mode : 'sandbox';
    }

    /**
     * Demo approval is only acceptable in non-production flows. Operators
     * must disable this setting in production so the demo routes/behaviour
     * can never self-approve a real pending payment.
     */
    public function allowDemo(): bool
    {
        $default = config('livwork.appointment.allow_demo_payments', true) ? '1' : '0';

        return PlatformSetting::valueFor(self::ALLOW_DEMO_KEY, $default) === '1';
    }

    public function update(string $mode, bool $allowDemo): void
    {
        DB::transaction(function () use ($mode, $allowDemo): void {
            PlatformSetting::putValue(
                self::MODE_KEY,
                in_array($mode, ['sandbox', 'live'], true) ? $mode : 'sandbox',
            );
            PlatformSetting::putValue(self::ALLOW_DEMO_KEY, $allowDemo ? '1' : '0');
        });
    }
}
