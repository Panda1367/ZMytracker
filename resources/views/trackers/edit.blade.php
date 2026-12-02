@extends('layouts.zmytrack')

@section('title', 'Editar tracker')

@section('content')
    <h1 class="page-heading">Editar tracker</h1>

    <form class="panel tracker-form" method="POST" enctype="multipart/form-data" action="{{ route('trackers.update', $tracker) }}">
        @method('PUT')
        @include('trackers._form', ['submitLabel' => 'Guardar cambios'])
    </form>
@endsection
