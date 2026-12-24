<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $fillable = [
        'user_id',
        'kost_id',
        'tanggal_masuk',
        'tipe_sewa',
        'durasi',
        'durasi_bulan',
        'total_harga',
        'status',
        'batas_bayar',
        'metode_pembayaran',
        'bukti_bayar',
        'tenant_name',
        'tenant_email',
        'tenant_phone',
        'room_number',
        'start_date',
        'end_date',
        'monthly_price',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'durasi' => 'integer',
            'durasi_bulan' => 'integer',
            'total_harga' => 'integer',
            'batas_bayar' => 'datetime',
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_price' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function shippingOrders(): HasMany
    {
        return $this->hasMany(ShippingOrder::class);
    }
}
