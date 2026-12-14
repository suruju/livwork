<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['housing_inquiry_id', 'sender_id', 'body'])]
class HousingInquiryMessage extends Model
{
    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(HousingInquiry::class, 'housing_inquiry_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
