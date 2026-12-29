<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kost extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'address',
        'city',
        'type',
        'category',
        'price_per_month',
        'total_rooms',
        'available_rooms',
        'facilities',
        'description',
        'latitude',
        'longitude',
        'image_url',
        'status',
        'rating',
        'total_reviews',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'price_per_month' => 'integer',
            'total_rooms' => 'integer',
            'available_rooms' => 'integer',
            'rating' => 'float',
            'total_reviews' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(KostLike::class);
    }
}
