<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
    ];

    public function typedValue(): mixed
    {
        return match ($this->type) {
            'integer', 'int' => (int) $this->value,
            'float', 'decimal' => (float) $this->value,
            'boolean', 'bool' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json', 'array' => json_decode((string) $this->value, true),
            default => (string) ($this->value ?? ''),
        };
    }
}
