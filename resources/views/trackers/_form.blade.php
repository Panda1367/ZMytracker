@csrf
@php
    use App\Support\TrackerSchema;
    $customFields = [];
    foreach (TrackerSchema::customFields($tracker) as $id => $field) {
        $customFields[] = ['id' => $id] + $field;
        $customFields[array_key_last($customFields)]['options'] = implode("\n", $field['options']);
    }
    $customFields = old('fields', $errors->any() ? [] : $customFields);
@endphp

<div class="form-grid">
    <x-library-field name="name" label="Nombre" :value="$tracker->name" required />
    <x-library-field name="template_key" label="Plantilla" type="select" :options="TrackerSchema::TEMPLATES" :value="TrackerSchema::key($tracker->template_key)" required />
    <x-library-field name="description" label="Descripción" type="textarea" :value="$tracker->description" full />
    <x-cover-field :path="$tracker->cover_path" />
</div>

<fieldset class="form-section">
    <legend>Progreso</legend>
    <div class="form-grid">
        <x-library-field name="progress_enabled" label="Registrar progreso" type="checkbox" :value="TrackerSchema::progressEnabled($tracker)" />
        <x-library-field name="progress_unit" label="Unidad personalizada" :value="TrackerSchema::settings($tracker)['progress_unit'] ?? null" :maxlength="80" />
    </div>
</fieldset>

<fieldset class="form-section" data-custom-fields>
    <legend>Campos personalizados</legend>
    <div data-field-list>
        @foreach (is_array($customFields) ? $customFields : [] as $row => $field)
            @if (is_array($field))
                @include('trackers._custom-field', ['row' => $row, 'field' => $field])
            @endif
        @endforeach
    </div>
    <template data-field-template>
        @include('trackers._custom-field', ['row' => '__slot__', 'field' => []])
    </template>
    <button class="button" type="button" data-add-field>Agregar campo</button>
    @error('fields') <p class="field-error">{{ $message }}</p> @enderror
</fieldset>

<div class="actions form-actions">
    <button class="button primary" type="submit">{{ $submitLabel }}</button>
    <a class="button" href="{{ $tracker->exists ? route('trackers.show', $tracker) : route('trackers.index') }}">Cancelar</a>
</div>
