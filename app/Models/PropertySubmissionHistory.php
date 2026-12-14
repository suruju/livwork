<?php

namespace App\Models;

use Database\Factories\PropertySubmissionHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'property_id',
    'actor_id',
    'action',
    'from_status',
    'to_status',
    'reason',
])]
class PropertySubmissionHistory extends Model
{
    /** @use HasFactory<PropertySubmissionHistoryFactory> */
    use HasFactory;

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
