@csrf

@php
    use App\Support\EntryStatus;
    use App\Support\TrackerSchema;
    $key = TrackerSchema::key($tracker->template_key);
    $progress = TrackerSchema::progressEnabled($tracker);
    $details = $entry->libraryDetails();
    $state = $progress && ($details['status_mode'] ?? ($entry->exists ? 'manual' : 'auto')) === 'auto'
        ? 'auto' : $entry->statusKey();
    $states = ($progress ? ['auto' => 'Automático según el progreso'] : []) + EntryStatus::LABELS;
    $customFields = TrackerSchema::customFields($tracker);
@endphp

<div class="form-grid">
    <x-library-field name="title" label="Título" :value="$entry->title" required />
    <x-library-field name="status" label="Estado" type="select" :options="$states" :value="$state" required />
    @if ($progress)
        <p class="field-hint full-width">Si eliges un estado manual, se conservará aunque cambie el avance.</p>
    @endif
    <x-library-field name="description" label="Descripción" type="textarea" :maxlength="10000" :value="$entry->description" full />
    <x-cover-field :path="$entry->cover_path" />

    <div class="full-width">
        @include('entries._template-fields')
    </div>

    @if ($customFields)
        <fieldset class="form-section full-width">
            <legend>Campos personalizados</legend>
            <div class="form-grid">
                @foreach ($customFields as $id => $field)
                    <x-library-field :name="'custom.'.$id" :label="$field['label']"
                        :type="$field['type']" :value="$details['custom'][$id] ?? null"
                        :options="array_combine($field['options'], $field['options'])" :maxlength="1000" step="any" />
                @endforeach
            </div>
        </fieldset>
    @endif

    <x-library-field name="rating" label="Puntuación (1 a 10)" type="number" :min="1" :max="10" :value="$entry->rating ?: null" />
    <x-library-field name="review" label="Reseña" type="textarea" :maxlength="10000" :value="$entry->review" full />
</div>

<div class="actions form-actions">
    <button class="button primary" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ $entry->exists ? route('trackers.entries.show', [$tracker, $entry]) : route('trackers.show', $tracker) }}">Cancelar</a>
</div>
