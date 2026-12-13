<?php

namespace App\Services\CandidateAccess;

use App\Models\PlatformSetting;

final class CandidateUnlockPricing
{
    public function priceMinor(): int
    {
        return max(1, (int) PlatformSetting::valueFor(
            'candidate_unlock.price_minor',
            (string) config('livwork.candidate_unlock.default_price_minor', 2900),
        ));
    }

    public function currency(): string
    {
        $configuredCurrency = (string) config('livwork.candidate_unlock.default_currency', 'GBP');
        $currency = mb_strtoupper((string) PlatformSetting::valueFor(
            'candidate_unlock.currency',
            $configuredCurrency,
        ));

        return array_key_exists($currency, config('livwork.currencies', []))
            ? $currency
            : $configuredCurrency;
    }

    public function freePreviewLimit(): int
    {
        $limit = (int) PlatformSetting::valueFor(
            'candidate_unlock.free_preview_limit',
            (string) config('livwork.candidate_unlock.default_free_preview_limit', 1),
        );

        return max(0, min($limit, (int) config('livwork.candidate_unlock.max_free_preview_limit', 50)));
    }

    public function update(int $priceMinor, string $currency, ?int $freePreviewLimit = null): void
    {
        PlatformSetting::putValue('candidate_unlock.price_minor', (string) $priceMinor);
        PlatformSetting::putValue('candidate_unlock.currency', mb_strtoupper($currency));

        if ($freePreviewLimit !== null) {
            $this->updateFreePreviewLimit($freePreviewLimit);
        }
    }

    public function updateFreePreviewLimit(int $freePreviewLimit): void
    {
        PlatformSetting::putValue(
            'candidate_unlock.free_preview_limit',
            (string) max(0, min($freePreviewLimit, (int) config('livwork.candidate_unlock.max_free_preview_limit', 50))),
        );
    }

    public function applicantFreePreviewLimit(): int
    {
        $limit = (int) PlatformSetting::valueFor(
            'applicant_unlock.free_preview_limit',
            (string) config('livwork.candidate_unlock.default_applicant_free_preview_limit', 1),
        );

        return max(0, min($limit, (int) config('livwork.candidate_unlock.max_free_preview_limit', 50)));
    }

    public function updateApplicantFreePreviewLimit(int $freePreviewLimit): void
    {
        PlatformSetting::putValue(
            'applicant_unlock.free_preview_limit',
            (string) max(0, min($freePreviewLimit, (int) config('livwork.candidate_unlock.max_free_preview_limit', 50))),
        );
    }

    public function formatAmount(int $minor, ?string $currency = null): string
    {
        $currency ??= $this->currency();
        $symbol = config('livwork.currencies.'.$currency, $currency.' ');

        return $symbol.number_format($minor / 100, 2);
    }

    public function priceLabel(): string
    {
        return $this->formatAmount($this->priceMinor()).' '.$this->currency();
    }
}
