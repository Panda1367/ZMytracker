@props(['name', 'label', 'value' => null, 'type' => 'text', 'required' => false, 'full' => false,
    'options' => [], 'maxlength' => 255, 'min' => null, 'max' => null, 'step' => null])

@php
    $parts = explode('.', $name);
    $id = implode('-', $parts);
    $inputName = array_shift($parts).implode('', array_map(fn ($part) => '['.$part.']', $parts));
    $display = old($name, $value);
    $display = is_scalar($display) ? $display : '';
    $accessibility = $errors->has($name) ? 'true' : null;
@endphp
<div class="field {{ $full ? 'full-width' : '' }}">
    @if ($type === 'checkbox')
        <input type="hidden" name="{{ $inputName }}" value="0">
        <label class="cover-option" for="{{ $id }}">
            <input id="{{ $id }}" name="{{ $inputName }}" type="checkbox" value="1" @checked((bool) $display)> {{ $label }}
        </label>
    @else
        <label for="{{ $id }}">{{ $label }}</label>
        @if ($type === 'select')
            <select id="{{ $id }}" name="{{ $inputName }}" @required($required) aria-invalid="{{ $accessibility ?? 'false' }}" {{ $attributes }}>
                @unless($required)<option value="">Sin seleccionar</option>@endunless
                @foreach ($options as $key => $option)
                    <option value="{{ $key }}" @selected((string) $display === (string) $key)>{{ $option }}</option>
                @endforeach
            </select>
        @elseif ($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $inputName }}" maxlength="{{ $maxlength }}" rows="4" @required($required) aria-invalid="{{ $accessibility ?? 'false' }}" {{ $attributes }}>{{ $display }}</textarea>
        @else
            <input id="{{ $id }}" name="{{ $inputName }}" type="{{ $type }}" value="{{ $display }}" @required($required)
                @if($type === 'text') maxlength="{{ $maxlength }}" @endif
                @isset($min) min="{{ $min }}" @endisset @isset($max) max="{{ $max }}" @endisset @isset($step) step="{{ $step }}" @endisset
                aria-invalid="{{ $accessibility ?? 'false' }}" {{ $attributes }}>
        @endif
    @endif
    @error($name) <p class="field-error" role="alert">{{ $message }}</p> @enderror
</div>
