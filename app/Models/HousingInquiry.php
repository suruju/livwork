<?php

namespace App\Models;

use App\Enums\HousingInquiryStatus;
use Database\Factories\HousingInquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'property_id',
    'student_profile_id',
    'status',
    'message',
    'move_in_date',
    'stay_months',
    'guests',
    'host_response',
    'status_updated_at',
])]
class HousingInquiry extends Model
{
    /** @use HasFactory<HousingInquiryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => HousingInquiryStatus::class,
            'move_in_date' => 'date',
            'stay_months' => 'integer',
            'guests' => 'integer',
            'status_updated_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(HousingInquiryMessage::class)->oldest();
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function isOwnedByStudent(User $user): bool
    {
        return $this->studentProfile->user_id === $user->id;
    }

    public function isOwnedByHost(User $user): bool
    {
        return $this->property->hostProfile->user_id === $user->id;
    }

    public function isWithdrawable(): bool
    {
        return $this->status->isWithdrawable();
    }
}
