<?php

namespace App\Models;

use App\Enums\VacancyUnlockStatus;
use Database\Factories\VacancyUnlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'vacancy_id',
    'company_id',
    'status',
    'amount',
    'currency',
    'gateway',
    'gateway_mode',
    'payment_reference',
    'gateway_reference',
    'capture_reference',
    'refund_reference',
    'prn',
    'paid_at',
])]
class VacancyUnlock extends Model
{
    /** @use HasFactory<VacancyUnlockFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VacancyUnlockStatus::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isPaid(): bool
    {
        return $this->status === VacancyUnlockStatus::Paid;
    }

    #[Scope]
    protected function paid(Builder $query): Builder
    {
        return $query->where('status', VacancyUnlockStatus::Paid);
    }
}
