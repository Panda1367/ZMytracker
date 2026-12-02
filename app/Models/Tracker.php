<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tracker extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'description',
        'cover_path',
        'review',
        'type',
        'template_key',
        'icon',
        'color',
        'fields_config',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fields_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }
}
