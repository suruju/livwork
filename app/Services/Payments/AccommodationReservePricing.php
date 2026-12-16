<?php

namespace App\Services\Payments;

use App\Models\PlatformSetting;

final class AccommodationReservePricing
{
    public function amountMinor(): int
    {
        return max(1, (int) PlatformSetting::valueFor(
            'accommodation_reserve.amount_minor',
            (string) config('livwork.accommodation_reserve.amount_minor', 10000),
        ));
    }

    public function refundableMinor(): int
    {
        return max(0, min(
            (int) PlatformSetting::valueFor(
                'accommodation_reserve.refundable_minor',
                (string) config('livwork.accommodation_reserve.refundable_minor', 6500),
            ),
            $this->amountMinor(),
        ));
    }

    public function nonRefundableMinor(): int
    {
        return $this->amountMinor() - $this->refundableMinor();
    }

    public function currency(): string
    {
        return (string) config('livwork.accommodation_reserve.currency', 'USD');
    }

    /**
     * Amount released to the property owner after the student arrives and
     * confirms the home matches the listing. Capped at the protection
     * amount actually paid when snapshotted onto a payment.
     */
    public function hostReleaseMinor(): int
    {
        return max(0, (int) PlatformSetting::valueFor(
            'accommodation_reserve.host_release_minor',
            (string) config('livwork.accommodation_reserve.host_release_minor', 15000),
        ));
    }

    public function hostConfirmWindowHours(): int
    {
        return max(1, (int) config('livwork.accommodation_reserve.host_confirm_window_hours', 72));
    }

    public function enabled(): bool
    {
        return (bool) config('livwork.accommodation_reserve.enabled', true);
    }

    public function update(int $amountMinor, int $refundableMinor, ?int $hostReleaseMinor = null): void
    {
        $amountMinor = max(1, $amountMinor);
        PlatformSetting::putValue('accommodation_reserve.amount_minor', (string) $amountMinor);
        PlatformSetting::putValue('accommodation_reserve.refundable_minor', (string) max(0, min($refundableMinor, $amountMinor)));

        if ($hostReleaseMinor !== null) {
            PlatformSetting::putValue('accommodation_reserve.host_release_minor', (string) max(0, $hostReleaseMinor));
        }
    }

    public function formatAmount(int $minor, ?string $currency = null): string
    {
        $currency ??= $this->currency();

        return $currency.' '.number_format($minor / 100, 2);
    }

    public function amountLabel(): string
    {
        return $this->formatAmount($this->amountMinor());
    }

    public function refundableLabel(): string
    {
        return $this->formatAmount($this->refundableMinor());
    }
}
