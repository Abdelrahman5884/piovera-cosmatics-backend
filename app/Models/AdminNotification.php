<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'title',
        'body',
        'order_code',
        'meta',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }
}
