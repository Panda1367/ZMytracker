@extends('layouts.zmytrack')
@section('title', 'Actividad')

@section('content')
    <h1 class="page-heading">Actividad</h1>
    <div class="section-grid">
        @foreach (['Creadas recientemente' => [$created, 'created_at'], 'Modificadas recientemente' => [$updated, 'updated_at']] as $label => [$entries, $date])
            <section class="panel">
                <h2>{{ $label }}</h2>
                <ul class="summary-list">
                    @forelse ($entries as $entry)
                        <li>
                            <div><a href="{{ route('trackers.entries.show', [$entry->tracker, $entry]) }}">{{ $entry->title }}</a><p class="field-hint">{{ $entry->tracker->name }}</p></div>
                            <time datetime="{{ $entry->{$date}->toAtomString() }}">{{ $entry->{$date}->format('d/m/Y H:i') }}</time>
                        </li>
                    @empty
                        <li class="field-hint">Todavía no hay entradas.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
@endsection
