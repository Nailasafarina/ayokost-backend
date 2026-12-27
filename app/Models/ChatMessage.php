<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $fillable = [
        'tenant_name',
        'sender_role',
        'message',
        'voice_duration',
    ];

    protected function casts(): array
    {
        return [
            'voice_duration' => 'integer',
        ];
    }
}
