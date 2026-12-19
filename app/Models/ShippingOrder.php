<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingOrder extends Model
{
    protected $fillable = [
        'booking_id',
        'sender_name',
        'recipient_name',
        'item_description',
        'origin_city',
        'destination_city',
        'courier',
        'service',
        'weight_gram',
        'cost',
        'etd',
        'tracking_number',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'weight_gram' => 'integer',
            'cost' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
