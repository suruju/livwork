<?php

namespace App\Models;

use App\Enums\AccommodationCategory;
use App\Enums\CancellationPolicy;
use App\Enums\FurnishingStatus;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RoomType;
use App\Enums\SpaceArrangement;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'host_profile_id',
    'title',
    'slug',
    'summary',
    'description',
    'accommodation_category',
    'property_type',
    'room_type',
    'city',
    'country',
    'address_area',
    'address_line',
    'postal_code',
    'latitude',
    'longitude',
    'address_public',
    'google_maps_url',
    'monthly_rent',
    'weekly_rent',
    'daily_rent',
    'currency',
    'bills_included',
    'deposit',
    'utilities_amount',
    'internet_amount',
    'cleaning_amount',
    'other_fees_amount',
    'other_fees_label',
    'internet_speed_mbps',
    'available_from',
    'available_until',
    'minimum_stay_months',
    'maximum_stay_months',
    'advance_booking_allowed',
    'max_advance_booking_months',
    'bedrooms',
    'bathrooms',
    'area_dimension',
    'max_guests',
    'available_rooms',
    'current_residents',
    'people_sharing_room',
    'bathroom_arrangement',
    'kitchen_arrangement',
    'entrance_arrangement',
    'furnishing_status',
    'bed_type',
    'has_storage',
    'owner_lives_on_property',
    'shared_living_room',
    'cleaning_responsibility',
    'cleaning_frequency',
    'guest_policy',
    'overnight_guest_policy',
    'smoking_policy',
    'pet_policy',
    'alcohol_policy',
    'quiet_hours',
    'safety_features',
    'emergency_contact_available',
    'accepts_reservations',
    'max_advance_reservation_months',
    'cancellation_policy',
    'check_in_time',
    'latest_check_in_time',
    'check_out_time',
    'key_collection_arrangement',
    'manager_available_on_arrival',
    'arrival_communication_preference',
    'protection_agreement_accepted_at',
    'amenities',
    'house_rules',
    'status',
    'submitted_at',
    'reviewed_by',
    'reviewed_at',
    'review_reason',
    'published_at',
    'closed_at',
])]
#[RouteKey('slug')]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accommodation_category' => AccommodationCategory::class,
            'property_type' => PropertyType::class,
            'room_type' => RoomType::class,
            'monthly_rent' => 'integer',
            'weekly_rent' => 'integer',
            'daily_rent' => 'integer',
            'bills_included' => 'boolean',
            'address_public' => 'boolean',
            'deposit' => 'integer',
            'utilities_amount' => 'integer',
            'internet_amount' => 'integer',
            'cleaning_amount' => 'integer',
            'other_fees_amount' => 'integer',
            'internet_speed_mbps' => 'integer',
            'available_from' => 'date',
            'available_until' => 'date',
            'minimum_stay_months' => 'integer',
            'maximum_stay_months' => 'integer',
            'advance_booking_allowed' => 'boolean',
            'max_advance_booking_months' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'max_guests' => 'integer',
            'available_rooms' => 'integer',
            'current_residents' => 'integer',
            'people_sharing_room' => 'integer',
            'bathroom_arrangement' => SpaceArrangement::class,
            'kitchen_arrangement' => SpaceArrangement::class,
            'entrance_arrangement' => SpaceArrangement::class,
            'furnishing_status' => FurnishingStatus::class,
            'has_storage' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'owner_lives_on_property' => 'boolean',
            'shared_living_room' => 'boolean',
            'safety_features' => 'array',
            'emergency_contact_available' => 'boolean',
            'accepts_reservations' => 'boolean',
            'max_advance_reservation_months' => 'integer',
            'cancellation_policy' => CancellationPolicy::class,
            'manager_available_on_arrival' => 'boolean',
            'protection_agreement_accepted_at' => 'datetime',
            'amenities' => 'array',
            'status' => PropertyStatus::class,
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function hostProfile(): BelongsTo
    {
        return $this->belongsTo(HostProfile::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(HousingInquiry::class);
    }

    public function accommodationReservations(): HasMany
    {
        return $this->hasMany(AccommodationReservation::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function submissionHistory(): HasMany
    {
        return $this->hasMany(PropertySubmissionHistory::class)->latest('id');
    }

    #[Scope]
    protected function listed(Builder $query): Builder
    {
        return $query->where('status', PropertyStatus::Published);
    }

    #[Scope]
    protected function search(Builder $query, ?string $search): Builder
    {
        $term = trim((string) $search);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query
                ->where('title', 'like', $like)
                ->orWhere('summary', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('city', 'like', $like)
                ->orWhere('address_area', 'like', $like)
                ->orWhereHas('hostProfile.user', fn (Builder $query): Builder => $query->where('name', 'like', $like));
        });
    }

    public function isListed(): bool
    {
        return $this->status === PropertyStatus::Published;
    }

    /**
     * Whether this home is currently reserved: confirmed reservations for
     * current/future stays have reached the listing capacity
     * (`available_rooms`, default 1). Uses the
     * `confirmed_reservations_count` attribute when the board/detail
     * queries have added it via withCount, avoiding per-card queries.
     */
    public function isReserved(): bool
    {
        // Read the raw attributes array: getAttribute() throws under strict
        // attribute mode when the withCount alias was not selected.
        $confirmedCount = $this->attributes['confirmed_reservations_count'] ?? null;

        if ($confirmedCount === null) {
            $confirmedCount = $this->accommodationReservations()
                ->where('status', 'confirmed')
                ->whereDate('check_out', '>=', now()->toDateString())
                ->count();
        }

        return (int) $confirmedCount >= max(1, (int) ($this->available_rooms ?? 1));
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->hostProfile->user_id === $user->id;
    }

    /**
     * Platform-determined eligibility for protected reservations: the
     * listing is approved/published, the host is verified, the owner
     * accepts reservations, and the reservation commitment was agreed.
     * Owners cannot assign this themselves.
     */
    public function isProtectionEligible(): bool
    {
        if (! $this->isListed() || ! $this->accepts_reservations || $this->protection_agreement_accepted_at === null) {
            return false;
        }

        $hostProfile = $this->relationLoaded('hostProfile') ? $this->hostProfile : $this->hostProfile()->first();
        $hostUser = $hostProfile === null
            ? null
            : ($hostProfile->relationLoaded('user') ? $hostProfile->user : $hostProfile->user()->first());

        return $hostUser?->isVerifiedHost() === true;
    }

    public function rentLabel(): string
    {
        $currency = config('livwork.currencies.'.$this->currency, $this->currency);

        return $currency.number_format($this->monthly_rent).' '.__('per month');
    }

    public function moneyLabel(?int $amount): string
    {
        if ($amount === null) {
            return __('Not listed');
        }

        $currency = config('livwork.currencies.'.$this->currency, $this->currency);

        return $currency.number_format($amount);
    }

    /**
     * Itemised first-payment estimate (whole units, never combined into a
     * single misleading total): recurring rent, refundable deposit, and
     * one-time non-refundable charges are returned as separate lines.
     *
     * @return array<string, int>
     */
    public function moveInEstimate(): array
    {
        return array_filter([
            'first_month' => $this->monthly_rent,
            'deposit' => $this->deposit,
            'cleaning' => $this->cleaning_amount,
            'other_fees' => $this->other_fees_amount,
        ], fn (?int $amount): bool => $amount !== null);
    }
}
