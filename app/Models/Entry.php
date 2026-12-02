<?php

namespace App\Models;

use App\Support\EntryStatus;
use App\Support\TrackerSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Entry extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'tracker_id',
        'title',
        'description',
        'cover_path',
        'review',
        'seasons',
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
            'seasons' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function tracker(): BelongsTo
    {
        return $this->belongsTo(Tracker::class);
    }

    public function libraryDetails(): array
    {
        return TrackerSchema::data(TrackerSchema::data($this->metadata)['_zmytrack'] ?? null);
    }

    public function statusKey(): string
    {
        return EntryStatus::normalize($this->status);
    }

    public function templateValue(string $scope, string $name): mixed
    {
        if (in_array($name, ['seasons', 'progress_current', 'progress_target'], true)) {
            return $this->{$name};
        }

        $templates = $this->libraryDetails()['template'] ?? [];
        $fields = $templates[$scope] ?? [];
        if (array_key_exists($name, $fields)) {
            return $fields[$name];
        }

        return match ($scope) {
            'movies' => $templates['film_tv_movie'][$name] ?? null,
            'series' => $templates['film_tv_series'][$name] ?? null,
            default => null,
        };
    }
}
