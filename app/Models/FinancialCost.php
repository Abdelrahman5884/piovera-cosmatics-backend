<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FinancialCost extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORIES = [
        'ads',
        'packaging',
        'shipping',
        'inventory',
        'operations',
        'other',
    ];

    protected $fillable = [
        'code',
        'title',
        'category',
        'amount',
        'cost_date',
        'is_recurring',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'cost_date' => 'date:Y-m-d',
            'is_recurring' => 'boolean',
        ];
    }
}
