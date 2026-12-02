@extends('layouts.zmytrack')

@section('title', 'Nueva entrada')

@section('content')
    <a class="back-link" href="{{ route('trackers.show', $tracker) }}">← {{ $tracker->name }}</a>
    <h1 class="page-heading">Nueva entrada</h1>

    <form class="panel tracker-form" method="POST" enctype="multipart/form-data" action="{{ route('trackers.entries.store', $tracker) }}">
        @include('entries._form', ['submitLabel' => 'Crear entrada'])
    </form>
@endsection
