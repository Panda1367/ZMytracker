<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrackerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'template_key' => $this->template_key,
            'cover_url' => $this->cover_path ? route('covers.show', basename($this->cover_path)) : null,
            'fields_config' => $this->fields_config,
            'entries_count' => $this->whenCounted('entries'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
