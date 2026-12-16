<?php

namespace App\Actions\Employer;

use App\Enums\VacancyUnlockStatus;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UnlockVacancyCandidates
{
    public function __construct(private CandidateUnlockPricing $pricing) {}

    /**
     * Demo completion: records an immediately-paid unlock. Only used when
     * no real gateway is configured and demo payments are allowed.
     */
    public function handle(Vacancy $vacancy): VacancyUnlock
    {
        return DB::transaction(function () use ($vacancy): VacancyUnlock {
            $lockedVacancy = $this->lockVacancy($vacancy);

            $existingUnlock = $lockedVacancy->candidateUnlock()->first();

            if ($existingUnlock?->isPaid()) {
                return $existingUnlock;
            }

            return $lockedVacancy->candidateUnlock()->updateOrCreate([], [
                'company_id' => $lockedVacancy->company_id,
                'status' => VacancyUnlockStatus::Paid,
                'amount' => $this->pricing->priceMinor(),
                'currency' => $this->pricing->currency(),
                'gateway' => 'demo',
                'gateway_mode' => 'demo',
                'payment_reference' => 'mock_'.Str::uuid(),
                'paid_at' => now(),
            ]);
        });
    }

    /**
     * Create/reuse the pending unlock row that a real gateway checkout
     * will complete. Amount and currency are snapshotted from pricing so
     * later admin price changes never alter an in-flight checkout.
     */
    public function startPending(Vacancy $vacancy, string $gateway, string $gatewayMode): VacancyUnlock
    {
        return DB::transaction(function () use ($vacancy, $gateway, $gatewayMode): VacancyUnlock {
            $lockedVacancy = $this->lockVacancy($vacancy);

            $existingUnlock = $lockedVacancy->candidateUnlock()->first();

            if ($existingUnlock?->isPaid()) {
                return $existingUnlock;
            }

            return $lockedVacancy->candidateUnlock()->updateOrCreate([], [
                'company_id' => $lockedVacancy->company_id,
                'status' => VacancyUnlockStatus::Pending,
                'amount' => $this->pricing->priceMinor(),
                'currency' => $this->pricing->currency(),
                'gateway' => $gateway,
                'gateway_mode' => $gatewayMode,
                'payment_reference' => null,
                'gateway_reference' => null,
                'capture_reference' => null,
                'prn' => null,
                'paid_at' => null,
            ]);
        });
    }

    /**
     * Mark a pending unlock as paid after server-side gateway
     * confirmation (capture verification or Fonepay inquiry). Idempotent:
     * an already-paid unlock is returned untouched, so the browser return
     * and the webhook may race safely.
     */
    public function completePaid(VacancyUnlock $unlock, string $paymentReference, ?string $captureReference = null): VacancyUnlock
    {
        return DB::transaction(function () use ($unlock, $paymentReference, $captureReference): VacancyUnlock {
            $locked = VacancyUnlock::query()
                ->whereKey($unlock->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isPaid()) {
                return $locked;
            }

            $locked->update([
                'status' => VacancyUnlockStatus::Paid,
                'payment_reference' => $paymentReference,
                'capture_reference' => $captureReference ?? $locked->capture_reference,
                'paid_at' => now(),
            ]);

            return $locked->refresh();
        });
    }

    private function lockVacancy(Vacancy $vacancy): Vacancy
    {
        $lockedVacancy = Vacancy::query()
            ->whereKey($vacancy->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if (! $lockedVacancy->isOpen()) {
            throw ValidationException::withMessages([
                'candidates' => __('Candidate access is only available while this vacancy is open.'),
            ]);
        }

        if (! $lockedVacancy->qualifiedJobMatches()->exists() && ! $lockedVacancy->applications()->exists()) {
            throw ValidationException::withMessages([
                'candidates' => __('There are no qualified candidates or applicants to unlock yet.'),
            ]);
        }

        return $lockedVacancy;
    }
}
