@extends('layouts.zmytrack')
@section('title', 'Estadísticas')

@section('content')
    <h1 class="page-heading">Estadísticas</h1>
    <p class="statistics-total"><strong>{{ $trackerCount }}</strong> trackers <span aria-hidden="true">·</span> <strong>{{ array_sum($statuses) }}</strong> entradas</p>
    <div class="section-grid">
        @foreach (['Entradas por estado' => [$statuses, \App\Support\EntryStatus::LABELS], 'Entradas por categoría' => [$categories, \App\Support\TrackerSchema::TEMPLATES]] as $label => [$values, $labels])
            <section class="panel">
                <h2>{{ $label }}</h2>
                <dl class="summary-list">
                    @foreach ($values as $key => $count)
                        <div><dt>{{ $labels[$key] }}</dt><dd>{{ $count }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
@endsection
