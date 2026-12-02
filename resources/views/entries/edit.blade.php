@extends('layouts.zmytrack')

@section('title', 'Editar entrada')

@section('content')
    <a class="back-link" href="{{ route('trackers.entries.show', [$tracker, $entry]) }}">← {{ $entry->title }}</a>
    <h1 class="page-heading">Editar entrada</h1>

    <form class="panel tracker-form" method="POST" enctype="multipart/form-data" action="{{ route('trackers.entries.update', [$tracker, $entry]) }}">
        @method('PUT')
        @include('entries._form', ['submitLabel' => 'Guardar cambios'])
    </form>
@endsection
