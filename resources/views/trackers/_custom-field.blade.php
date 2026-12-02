@php($base = 'fields.'.$row)
<div class="custom-field" data-field-row>
    <input type="hidden" name="fields[{{ $row }}][id]" value="{{ is_string($field['id'] ?? null) ? $field['id'] : '' }}">
    @error($base.'.id') <p class="field-error">{{ $message }}</p> @enderror
    <div class="form-grid">
        <x-library-field :name="$base.'.label'" label="Nombre del campo" :value="$field['label'] ?? null" :maxlength="80" required />
        <x-library-field :name="$base.'.type'" label="Tipo" type="select" :value="$field['type'] ?? 'text'" :options="\App\Support\TrackerSchema::TYPES" required data-field-type />
        <div class="full-width" data-field-options>
            <x-library-field :name="$base.'.options'" label="Opciones (una por línea)" type="textarea" :maxlength="2000" :value="$field['options'] ?? null" full />
        </div>
    </div>
    <button class="card-action danger" type="button" data-remove-field>Eliminar campo</button>
</div>
