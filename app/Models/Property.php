<?php

namespace App\Models;

use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RoomType;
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
    'property_type',
    'room_type',
    'city',
    'country',
    'address_area',
    'google_maps_url',
    'monthly_rent',
    'currency',
    'bills_included',
    'deposit',
    'available_from',
    'minimum_stay_months',
    'bedrooms',
    'bathrooms',
    'area_dimension',
    'max_guests',
    'amenities',
    'house_rules',
    'status',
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
            'property_type' => PropertyType::class,
            'room_type' => RoomType::class,
            'monthly_rent' => 'integer',
            'bills_included' => 'boolean',
            'deposit' => 'integer',
            'available_from' => 'date',
            'minimum_stay_months' => 'integer',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'max_guests' => 'integer',
            'amenities' => 'array',
            'status' => PropertyStatus::class,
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

    public function isOwnedBy(User $user): bool
    {
        return $this->hostProfile->user_id === $user->id;
    }

    public function rentLabel(): string
    {
        $currency = config('livwork.currencies.'.$this->currency, $this->currency);

        return $currency.number_format($this->monthly_rent).' '.__('per month');
    }
}
