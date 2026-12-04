<?php

namespace App\Support;

use App\Models\Tracker;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TrackerWrites
{
    public static function save(Request $request, ?Tracker $tracker = null, bool $api = false): Tracker
    {
        $tracker ??= new Tracker(['icon' => 'book', 'color' => '#A78BFA']);

        return CoverImage::save($tracker, fn (Tracker $locked) => self::validated($request, $locked, $api));
    }

    public static function remove(Tracker $tracker): void
    {
        CoverImage::remove($tracker, fn (Tracker $locked) => $locked->entries()->lockForUpdate()->pluck('cover_path')->all());
    }

    private static function validated(Request $request, Tracker $tracker, bool $api): array
    {
        if ($api) {
            ApiWriteInput::validate($request, ['name', 'description', 'cover', 'template_key', 'progress_enabled', 'progress_unit', 'fields']);
        }

        $partial = $api && $request->isMethod('PATCH');
        $required = $partial ? ['sometimes', 'required'] : ['required'];
        $existing = TrackerSchema::customFields($tracker);
        $data = $request->validate([
            'name' => [...$required, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'cover' => [...CoverImage::RULES, Rule::requiredIf(! $tracker->cover_path)],
            'template_key' => [...$required, Rule::in(array_keys(TrackerSchema::TEMPLATES))],
            'progress_enabled' => [...$required, 'boolean'],
            'progress_unit' => ['nullable', 'string', 'max:80'],
            'fields' => ['nullable', 'array', 'max:30'],
            'fields.*' => ['required', 'array:id,label,type,options'],
            'fields.*.id' => ['nullable', 'string', 'distinct', Rule::in(array_keys($existing))],
            'fields.*.label' => ['required', 'string', 'max:80'],
            'fields.*.type' => ['required', Rule::in(array_keys(TrackerSchema::TYPES))],
            'fields.*.options' => ['required_if:fields.*.type,select', 'nullable', 'string', 'max:2000'],
        ], [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'cover.required' => 'La portada es obligatoria.',
            'cover.*' => 'Sube una portada JPG, PNG o WebP de hasta 2 MB.',
            'max.string' => 'El campo :attribute admite hasta :max caracteres.',
            'fields.*.options.required_if' => 'Escribe al menos una opción para cada campo de selección.',
        ], [
            'name' => 'nombre',
            'description' => 'descripción',
            'template_key' => 'plantilla',
            'fields.*.label' => 'nombre del campo',
        ]);

        $fields = $partial && ! array_key_exists('fields', $data) ? $existing : [];
        foreach ($data['fields'] ?? [] as $field) {
            $id = $field['id'] ?? (string) Str::uuid();
            $fields[$id] = [
                'label' => $field['label'],
                'type' => $field['type'],
                'options' => $field['type'] === 'select' ? array_values(array_unique(array_filter(
                    array_map('trim', preg_split('/\R/u', $field['options'])), fn ($option) => $option !== ''
                ))) : [],
            ];
        }

        if (! $partial || array_intersect(['fields', 'progress_enabled', 'progress_unit', 'template_key'], array_keys($data))) {
            $config = TrackerSchema::data($tracker->fields_config);
            $settings = TrackerSchema::settings($tracker);
            $settings['fields'] = $fields;
            if (array_key_exists('progress_enabled', $data)) {
                $settings['progress_enabled'] = (bool) $data['progress_enabled'];
            }
            if (! $partial || array_key_exists('progress_unit', $data)) {
                $settings['progress_unit'] = $data['progress_unit'] ?? null;
            }
            if ($tracker->template_key && ! array_key_exists($tracker->template_key, TrackerSchema::TEMPLATES)) {
                $settings['legacy_template'] = $tracker->template_key;
            }
            $config['_zmytrack'] = $settings;
            $data['fields_config'] = $config;
        }
        if (array_key_exists('template_key', $data)) {
            $data['type'] = $data['template_key'] === 'custom' ? 'custom' : 'predefined';
        }
        unset($data['fields'], $data['progress_enabled'], $data['progress_unit']);

        return $data;
    }
}
