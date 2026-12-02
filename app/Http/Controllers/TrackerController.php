<?php

namespace App\Http\Controllers;

use App\Models\Tracker;
use App\Support\CoverImage;
use App\Support\LibrarySettings;
use App\Support\TrackerSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrackerController extends Controller
{
    public function index(): View
    {
        $settings = LibrarySettings::get();
        $trackers = Tracker::withCount('entries');
        $settings['sort'] === 'recent' ? $trackers->latest('id') : $trackers->orderBy('name')->orderBy('id');

        return view('trackers.index', ['trackers' => $trackers->get(), 'settings' => $settings]);
    }

    public function create(): View
    {
        return view('trackers.create', [
            'tracker' => new Tracker(['type' => 'custom', 'color' => '#A78BFA']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tracker = new Tracker(['icon' => 'book', 'color' => '#A78BFA']);
        CoverImage::save($tracker, $this->validateTracker($request, $tracker));

        return to_route('trackers.index')->with('success', 'Tracker creado.');
    }

    public function show(Tracker $tracker): View
    {
        $entries = $tracker->entries()->latest('id')->get();

        return view('entries.index', ['tracker' => $tracker, 'entries' => $entries, 'settings' => LibrarySettings::get()]);
    }

    public function edit(Tracker $tracker): View
    {
        return view('trackers.edit', compact('tracker'));
    }

    public function update(Request $request, Tracker $tracker): RedirectResponse
    {
        CoverImage::save($tracker, $this->validateTracker($request, $tracker));

        return to_route('trackers.index')->with('success', 'Tracker actualizado.');
    }

    public function destroy(Tracker $tracker): RedirectResponse
    {
        CoverImage::remove($tracker, fn (Tracker $locked) => $locked->entries()->lockForUpdate()->pluck('cover_path')->all());

        return to_route('trackers.index')->with('success', 'Tracker eliminado.');
    }

    private function validateTracker(Request $request, Tracker $tracker): array
    {
        $existing = TrackerSchema::customFields($tracker);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'cover' => [...CoverImage::RULES, Rule::requiredIf(! $tracker->cover_path)],
            'template_key' => ['required', Rule::in(array_keys(TrackerSchema::TEMPLATES))],
            'progress_enabled' => ['required', 'boolean'],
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

        $fields = [];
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

        $config = TrackerSchema::data($tracker->fields_config);
        $config['_zmytrack'] = array_replace(TrackerSchema::settings($tracker), [
            'fields' => $fields,
            'progress_enabled' => (bool) $data['progress_enabled'],
            'progress_unit' => $data['progress_unit'] ?? null,
        ]);
        if ($tracker->template_key && ! array_key_exists($tracker->template_key, TrackerSchema::TEMPLATES)) {
            $config['_zmytrack']['legacy_template'] = $tracker->template_key;
        }
        $data['fields_config'] = $config;
        $data['type'] = $data['template_key'] === 'custom' ? 'custom' : 'predefined';
        unset($data['fields'], $data['progress_enabled'], $data['progress_unit']);

        return $data;
    }
}
