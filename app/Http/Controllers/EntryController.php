<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Tracker;
use App\Support\CoverImage;
use App\Support\EntryStatus;
use App\Support\TrackerSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EntryController extends Controller
{
    public function index(Tracker $tracker): RedirectResponse
    {
        return to_route('trackers.show', $tracker);
    }

    public function create(Tracker $tracker): View
    {
        return view('entries.create', [
            'tracker' => $tracker,
            'entry' => new Entry(['status' => 'pending', 'progress_current' => 0]),
        ]);
    }

    public function store(Request $request, Tracker $tracker): RedirectResponse
    {
        CoverImage::save($tracker->entries()->make(), $this->validateEntry($request, $tracker));

        return to_route('trackers.show', $tracker)->with('success', 'Entrada creada.');
    }

    public function show(Tracker $tracker, Entry $entry): View
    {
        return view('entries.show', compact('tracker', 'entry'));
    }

    public function edit(Tracker $tracker, Entry $entry): View
    {
        return view('entries.edit', compact('tracker', 'entry'));
    }

    public function update(Request $request, Tracker $tracker, Entry $entry): RedirectResponse
    {
        CoverImage::save($entry, $this->validateEntry($request, $tracker, $entry));

        return to_route('trackers.entries.show', [$tracker, $entry])->with('success', 'Entrada actualizada.');
    }

    public function destroy(Tracker $tracker, Entry $entry): RedirectResponse
    {
        CoverImage::remove($entry);

        return to_route('trackers.show', $tracker)->with('success', 'Entrada eliminada.');
    }

    private function validateEntry(Request $request, Tracker $tracker, ?Entry $entry = null): array
    {
        $key = TrackerSchema::key($tracker->template_key);
        $progress = TrackerSchema::progressEnabled($tracker);
        $fields = TrackerSchema::fields($key, $progress);
        $customFields = TrackerSchema::customFields($tracker);
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'review' => ['nullable', 'string', 'max:10000'],
            'cover' => [...CoverImage::RULES, Rule::requiredIf(! $entry?->cover_path)],
            'status' => ['required', Rule::in([...array_keys(EntryStatus::LABELS), ...($progress ? ['auto'] : [])])],
            'rating' => ['nullable', 'integer', 'between:1,10'],
        ];
        if ($progress) {
            $labels = TrackerSchema::progressLabels($key);
            $fields += [
                'progress_current' => ['label' => $labels[0], 'type' => 'integer', 'min' => 0, 'max' => 9999999999],
                'progress_target' => ['label' => $labels[1], 'type' => 'integer', 'min' => 1, 'max' => 9999999999],
            ];
        }
        $attributes = ['title' => 'título', 'description' => 'descripción', 'review' => 'reseña'];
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

        $details['status_mode'] = $data['status'] === 'auto' ? 'auto' : 'manual';
        if ($details['status_mode'] === 'auto') {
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
