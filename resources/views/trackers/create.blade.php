@extends('layouts.zmytrack')

@section('title', 'Nuevo tracker')

@section('content')
    <h1 class="page-heading">Nuevo tracker</h1>

    <form class="panel tracker-form" method="POST" enctype="multipart/form-data" action="{{ route('trackers.store') }}">
        @include('trackers._form', ['submitLabel' => 'Crear tracker'])
    </form>
@endsection
