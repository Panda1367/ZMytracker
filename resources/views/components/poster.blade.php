@props(['path' => null, 'title'])

<div class="poster">
    @if ($path)
        <img src="{{ route('covers.show', basename($path)) }}" alt="" loading="lazy" decoding="async">
    @else
        <span>{{ $title }}</span>
    @endif
</div>
