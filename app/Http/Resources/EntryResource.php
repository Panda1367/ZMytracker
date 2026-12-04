<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tracker_id' => $this->tracker_id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->resource->statusKey(),
            'rating' => $this->rating,
            'review' => $this->review,
            'seasons' => $this->seasons,
            'progress_current' => $this->progress_current,
            'progress_target' => $this->progress_target,
            'progress_unit' => $this->progress_unit,
            'cover_url' => $this->cover_path ? route('covers.show', basename($this->cover_path)) : null,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
