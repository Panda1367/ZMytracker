<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Entry extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'tracker_id',
        'title',
        'description',
        'status',
        'progress_current',
        'progress_target',
        'progress_unit',
        'rating',
        'started_at',
        'completed_at',
        'metadata',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tracker_id' => 'integer',
            'progress_current' => 'decimal:2',
            'progress_target' => 'decimal:2',
            'rating' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function tracker(): BelongsTo
    {
        return $this->belongsTo(Tracker::class);
    }
}
