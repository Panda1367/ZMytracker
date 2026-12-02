@php
    use App\Support\TrackerSchema;
    $definitions = TrackerSchema::fields($key, $progress);
    $labels = TrackerSchema::progressLabels($key);
@endphp
<div class="form-grid">
    @foreach ($definitions as $name => $field)
        @php
            $value = $entry->templateValue($key, $name);
            if (in_array($name, ['progress_current', 'progress_target'], true) && $value !== null && str_ends_with($value, '.00')) {
                $value = substr($value, 0, -3);
            }
        @endphp
        <x-library-field :name="'template.'.$name" :label="$field['label']" :value="$value"
            :type="$field['type'] === 'integer' ? 'number' : 'text'" :min="$field['min'] ?? null" :max="$field['max'] ?? null"
            :step="is_string($value) && str_contains($value, '.') ? 'any' : '1'" />
    @endforeach
    @if ($progress)
        @foreach (['progress_current', 'progress_target'] as $index => $name)
            @php
                $value = $entry->{$name};
                $legacy = $value !== null && ! str_ends_with($value, '.00');
                $value = $value !== null && ! $legacy ? substr($value, 0, -3) : $value;
            @endphp
            <x-library-field :name="'template.'.$name" :label="$labels[$index]" :value="$value" type="number"
                :min="$index" :max="9999999999" :step="$legacy ? 'any' : '1'" />
        @endforeach
        @if ($unit = TrackerSchema::unit($tracker) ?? $entry->progress_unit)
            <p class="field-hint full-width">Unidad: {{ $unit }}</p>
        @endif
    @endif
</div>
