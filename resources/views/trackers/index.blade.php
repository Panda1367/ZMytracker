@extends('layouts.zmytrack')

@section('title', 'Biblioteca')

@section('content')
    <div class="page-heading">
        <h1>Biblioteca</h1>
        <a class="button primary" href="{{ route('trackers.create') }}">Nuevo tracker</a>
    </div>

    <div class="poster-grid {{ $settings['density'] === 'compact' ? 'poster-grid-compact' : '' }}">
        @forelse ($trackers as $tracker)
            <article class="poster-card">
                <a class="poster-link" href="{{ route('trackers.show', $tracker) }}" aria-label="Ver entradas de {{ $tracker->name }}">
                    <x-poster :path="$tracker->cover_path" :title="$tracker->name" />
                    <h2>{{ $tracker->name }}</h2>
                </a>
                <div>
                    <div class="tracker-meta">
                        <span>{{ \App\Support\TrackerSchema::TEMPLATES[\App\Support\TrackerSchema::key($tracker->template_key)] }}</span>
                        <span>{{ $tracker->entries_count }} {{ $tracker->entries_count === 1 ? 'entrada' : 'entradas' }}</span>
                    </div>
                </div>

                <div class="actions">
                    <a class="card-action" href="{{ route('trackers.edit', $tracker) }}">Editar</a>

                    <form method="POST" action="{{ route('trackers.destroy', $tracker) }}"
                        onsubmit="return confirm('¿Eliminar este tracker y todas sus entradas?');">
                        @csrf
                        @method('DELETE')
                        <button class="card-action danger" type="submit">Eliminar</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="panel empty">Todavía no tienes trackers.</p>
        @endforelse
    </div>
@endsection
