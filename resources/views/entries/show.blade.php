@extends('layouts.zmytrack')

@section('title', $entry->title)

@section('content')
    @php
        use App\Support\TrackerSchema;
        $key = TrackerSchema::key($tracker->template_key);
        $progress = TrackerSchema::progressEnabled($tracker);
        $definitions = TrackerSchema::fields($key, $progress);
        $formatProgress = fn ($value) => rtrim(rtrim($value, '0'), '.');
    @endphp
    <a class="back-link" href="{{ route('trackers.show', $tracker) }}">← {{ $tracker->name }}</a>

    <article class="panel entry-detail">
        <div class="detail-poster"><x-poster :path="$entry->cover_path" :title="$entry->title" /></div>
        <div class="tracker-details">
            <h1>{{ $entry->title }}</h1>
            @if ($entry->description)
                <p class="description review-text">{{ $entry->description }}</p>
            @endif

            <div class="tracker-meta">
                <x-entry-status :entry="$entry" />
                @if (in_array($key, ['movies', 'series'], true))
                    <span>{{ $key === 'series' ? 'Serie' : 'Película' }}</span>
                @endif
                @if ($entry->rating >= 1 && $entry->rating <= 10)
                    <span>Puntuación {{ $entry->rating }}/10</span>
                @endif
            </div>

            @if ($progress)
                <p class="detail-progress">
                    {{ TrackerSchema::progressLabels($key)[0] }}: {{ $formatProgress($entry->progress_current) }}
                    @if ($entry->progress_target !== null) / {{ $formatProgress($entry->progress_target) }} @endif
                    {{ TrackerSchema::unit($tracker) ?? $entry->progress_unit }}
                </p>
            @endif

            <dl class="detail-fields">
                @foreach ($definitions as $name => $field)
                    @php($value = $entry->templateValue($key, $name))
                    @if ($value !== null && $value !== '')
                        <div><dt>{{ $field['label'] }}</dt><dd>{{ in_array($name, ['progress_current', 'progress_target'], true) ? $formatProgress($value) : $value }}</dd></div>
                    @endif
                @endforeach
                @foreach (TrackerSchema::customFields($tracker) as $id => $field)
                    @php($value = $entry->libraryDetails()['custom'][$id] ?? null)
                    @if ($value !== null && $value !== '')
                        <div><dt>{{ $field['label'] }}</dt><dd>{{ $field['type'] === 'checkbox' ? ($value ? 'Sí' : 'No') : $value }}</dd></div>
                    @endif
                @endforeach
            </dl>

            @if ($entry->review)
                <section class="detail-review">
                    <h2>Reseña</h2>
                    <p class="review-text">{{ $entry->review }}</p>
                </section>
            @endif

            @php($legacy = array_diff_key(TrackerSchema::data($entry->metadata), ['_zmytrack' => true]))
            @if ($legacy)
                <details class="entry-data">
                    <summary>Datos adicionales</summary>
                    <dl class="detail-fields">
                        @foreach ($legacy as $label => $value)
                            <div><dt>{{ $label }}</dt><dd>{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd></div>
                        @endforeach
                    </dl>
                </details>
            @endif

            <div class="actions form-actions">
                <a class="button" href="{{ route('trackers.entries.edit', [$tracker, $entry]) }}">Editar entrada</a>
                <form method="POST" action="{{ route('trackers.entries.destroy', [$tracker, $entry]) }}" onsubmit="return confirm('¿Eliminar esta entrada?');">
                    @csrf
                    @method('DELETE')
                    <button class="button danger" type="submit">Eliminar entrada</button>
                </form>
            </div>
        </div>
    </article>
@endsection
