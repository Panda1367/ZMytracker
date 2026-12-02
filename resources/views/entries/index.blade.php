@extends('layouts.zmytrack')

@section('title', $tracker->name)

@section('content')
    <a class="back-link" href="{{ route('trackers.index') }}">← Biblioteca</a>
    <article class="panel entry-detail tracker-hero">
        <div class="detail-poster"><x-poster :path="$tracker->cover_path" :title="$tracker->name" /></div>
        <div class="tracker-details">
            <h1>{{ $tracker->name }}</h1>
            <div class="tracker-meta">
                <span class="badge">{{ \App\Support\TrackerSchema::TEMPLATES[\App\Support\TrackerSchema::key($tracker->template_key)] }}</span>
                <span>{{ $entries->count() }} {{ $entries->count() === 1 ? 'entrada' : 'entradas' }}</span>
            </div>
            @if ($tracker->description)
                <p class="description review-text">{{ $tracker->description }}</p>
            @endif
            <div class="actions form-actions">
                <a class="button" href="{{ route('trackers.edit', $tracker) }}">Editar tracker</a>
                <form method="POST" action="{{ route('trackers.destroy', $tracker) }}"
                    onsubmit="return confirm('¿Eliminar este tracker y todas sus entradas?');">
                    @csrf
                    @method('DELETE')
                    <button class="button danger" type="submit">Eliminar tracker</button>
                </form>
            </div>
        </div>
    </article>
    <div class="page-heading collection-heading">
        <h2>Entradas</h2>
        <a class="button primary" href="{{ route('trackers.entries.create', $tracker) }}">Nueva entrada</a>
    </div>

    <div class="poster-grid {{ $settings['density'] === 'compact' ? 'poster-grid-compact' : '' }}">
        @forelse ($entries as $entry)
            <article class="poster-card">
                <a class="poster-link" href="{{ route('trackers.entries.show', [$tracker, $entry]) }}">
                    <x-poster :path="$entry->cover_path" :title="$entry->title" />
                    <h2>{{ $entry->title }}</h2>
                </a>
                <div class="tracker-meta">
                    <x-entry-status :entry="$entry" />
                    @if ($entry->rating >= 1 && $entry->rating <= 10)
                        <span>{{ $entry->rating }}/10</span>
                    @endif
                </div>

                <div class="actions">
                    <a class="card-action" href="{{ route('trackers.entries.edit', [$tracker, $entry]) }}">Editar</a>
                    <form method="POST" action="{{ route('trackers.entries.destroy', [$tracker, $entry]) }}"
                        onsubmit="return confirm('¿Eliminar esta entrada?');">
                        @csrf
                        @method('DELETE')
                        <button class="card-action danger" type="submit">Eliminar</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="panel empty">Este tracker todavía no tiene entradas.</p>
        @endforelse
    </div>
@endsection
