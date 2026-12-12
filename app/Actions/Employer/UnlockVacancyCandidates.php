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

    public function handle(Vacancy $vacancy): VacancyUnlock
    {
        return DB::transaction(function () use ($vacancy): VacancyUnlock {
            $lockedVacancy = Vacancy::query()
                ->whereKey($vacancy->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedVacancy->isOpen()) {
                throw ValidationException::withMessages([
                    'candidates' => __('Candidate access is only available while this vacancy is open.'),
                ]);
            }

            $existingUnlock = $lockedVacancy->candidateUnlock()->first();

            if ($existingUnlock?->isPaid()) {
                return $existingUnlock;
            }

            if (! $lockedVacancy->qualifiedJobMatches()->exists() && ! $lockedVacancy->applications()->exists()) {
                throw ValidationException::withMessages([
                    'candidates' => __('There are no qualified candidates or applicants to unlock yet.'),
                ]);
            }

            return $lockedVacancy->candidateUnlock()->updateOrCreate([], [
                'company_id' => $lockedVacancy->company_id,
                'status' => VacancyUnlockStatus::Paid,
                'amount' => $this->pricing->priceMinor(),
                'currency' => $this->pricing->currency(),
                'payment_reference' => 'mock_'.Str::uuid(),
                'paid_at' => now(),
            ]);
        });
    }
}
