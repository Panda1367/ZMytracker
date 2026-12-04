<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\Tracker;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EntryWrites
{
    public static function create(Request $request, Tracker $tracker, bool $api = false): Entry
    {
        return CoverImage::save($tracker->entries()->make(), fn () => self::validated($request, $tracker, null, $api));
    }

    public static function update(Request $request, Entry $entry, bool $api = false): Entry
    {
        return CoverImage::save($entry, fn (Entry $locked) => self::validated($request, $locked->tracker()->firstOrFail(), $locked, $api));
    }

    private static function validated(Request $request, Tracker $tracker, ?Entry $entry, bool $api): array
    {
        if ($api) {
            ApiWriteInput::validate($request, ['title', 'description', 'review', 'cover', 'status', 'rating', 'template', 'custom']);
        }

        $required = $api && $request->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];
        $key = TrackerSchema::key($tracker->template_key);
        $progress = TrackerSchema::progressEnabled($tracker);
        $fields = TrackerSchema::fields($key, $progress);
        $customFields = TrackerSchema::customFields($tracker);
        $rules = [
            'title' => [...$required, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'review' => ['nullable', 'string', 'max:10000'],
            'cover' => [...CoverImage::RULES, Rule::requiredIf(! $entry?->cover_path)],
            'status' => [...$required, Rule::in([...array_keys(EntryStatus::LABELS), ...($progress ? ['auto'] : [])])],
            'rating' => ['nullable', 'integer', 'between:1,10'],
        ];
        if ($progress) {
            $labels = TrackerSchema::progressLabels($key);
            $fields += [
                'progress_current' => ['label' => $labels[0], 'type' => 'integer', 'min' => 0, 'max' => 9999999999],
                'progress_target' => ['label' => $labels[1], 'type' => 'integer', 'min' => 1, 'max' => 9999999999],
            ];
        }
        if ($api) {
            $rules['template'] = ['sometimes', 'array', $fields ? 'array:'.implode(',', array_keys($fields)) : 'max:0'];
            $rules['custom'] = ['sometimes', 'array', $customFields ? 'array:'.implode(',', array_keys($customFields)) : 'max:0'];
        }
        $attributes = ['title' => 'título', 'description' => 'descripción', 'review' => 'reseña', 'template' => 'campos de la plantilla', 'custom' => 'campos personalizados'];
        foreach ($fields as $name => $field) {
            $input = 'template.'.$name;
            $attributes[$input] = $field['label'];
            $rules[$input] = $field['type'] === 'integer'
                ? ['nullable', 'integer', "between:{$field['min']},{$field['max']}"]
                : ['nullable', 'string', 'max:255'];
            if (in_array($name, ['progress_current', 'progress_target'], true) && $entry?->{$name} !== null
                && $request->input($input) === $entry->{$name} && ! str_ends_with($entry->{$name}, '.00')) {
                $rules[$input] = ['exclude'];
            }
        }
        foreach ($customFields as $id => $field) {
            $input = 'custom.'.$id;
            $attributes[$input] = $field['label'];
            $rules[$input] = ['nullable', ...match ($field['type']) {
                'number' => ['numeric', 'between:-9999999999,9999999999'],
                'date' => ['date_format:Y-m-d'],
                'select' => ['string', Rule::in($field['options'])],
                'checkbox' => ['boolean'],
                default => ['string', 'max:1000'],
            }];
        }

        $data = $request->validate($rules, [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'max.string' => 'El campo :attribute admite hasta :max caracteres.',
            'cover.required' => 'La portada es obligatoria.',
            'cover.*' => 'Sube una portada JPG, PNG o WebP de hasta 2 MB.',
            'between' => 'El campo :attribute debe estar entre :min y :max.',
            'rating.between' => 'La puntuación debe estar entre 1 y 10.',
            'integer' => 'El campo :attribute debe ser un entero.',
            'array' => 'El campo :attribute debe agrupar únicamente campos definidos para este tracker.',
            'max.array' => 'El tracker no tiene :attribute disponibles.',
            'in' => 'Selecciona un valor válido para :attribute.',
            'numeric' => 'El campo :attribute debe ser numérico.',
            'date_format' => 'El campo :attribute debe contener una fecha válida.',
        ], $attributes);

        $metadata = TrackerSchema::data($entry?->metadata);
        $details = TrackerSchema::data($metadata['_zmytrack'] ?? null);
        foreach ($data['template'] ?? [] as $name => $value) {
            if (in_array($name, ['seasons', 'progress_current', 'progress_target'], true)) {
                $data[$name] = $name === 'progress_current' ? ($value ?? 0) : $value;
            } else {
                $details['template'][$key][$name] = $value !== null && $fields[$name]['type'] === 'integer' ? (int) $value : $value;
            }
        }
        foreach ($data['custom'] ?? [] as $id => $value) {
            $details['custom'][$id] = $value === null ? null : match ($customFields[$id]['type']) {
                'number' => (float) $value,
                'checkbox' => (bool) $value,
                default => $value,
            };
        }
        if ($entry && ! array_key_exists($entry->status, EntryStatus::LABELS)) {
            $details['legacy_status'] ??= $entry->status;
        }
        if ($entry) {
            $details['edited'] = true;
        }
        if ($entry?->rating === 0 && ($data['rating'] ?? null) === null) {
            unset($data['rating']);
        }

        if (array_key_exists('status', $data)) {
            $details['status_mode'] = $data['status'] === 'auto' ? 'auto' : 'manual';
        }
        if (($details['status_mode'] ?? null) === 'auto' && $progress) {
            $current = $data['progress_current'] ?? $entry?->progress_current ?? 0;
            $target = array_key_exists('progress_target', $data) ? $data['progress_target'] : $entry?->progress_target;
            $data['status'] = $target > 0 && $current >= $target ? 'completed' : ($current > 0 ? 'in_progress' : 'pending');
        }
        $metadata['_zmytrack'] = $details;
        $data['metadata'] = $metadata;
        unset($data['template'], $data['custom']);

        return $data;
    }
}
