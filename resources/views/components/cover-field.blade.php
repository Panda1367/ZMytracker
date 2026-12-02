@props(['path' => null])

<div class="field full-width">
    <label for="cover">Portada</label>
    @if ($path)
        <div class="cover-preview"><x-poster :path="$path" title="Portada actual" /></div>
    @endif
    <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" @required(! $path)
        aria-describedby="cover-hint{{ $errors->has('cover') ? ' cover-error' : '' }}"
        @error('cover') aria-invalid="true" @enderror>
    <p id="cover-hint" class="field-hint">JPG, PNG o WebP · hasta 2 MB</p>
    @error('cover') <p id="cover-error" class="field-error" role="alert">{{ $message }}</p> @enderror
</div>
