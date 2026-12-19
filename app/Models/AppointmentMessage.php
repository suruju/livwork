<?php

namespace App\Models;

use Database\Factories\AppointmentMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['appointment_payment_id', 'sender_id', 'body'])]
class AppointmentMessage extends Model
{
    /** @use HasFactory<AppointmentMessageFactory> */
    use HasFactory;

    public function payment(): BelongsTo
    {
        return $this->belongsTo(AppointmentPayment::class, 'appointment_payment_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
