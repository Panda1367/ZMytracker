@extends('layouts.zmytrack')
@section('title', 'Configuración')

@section('content')
    <h1 class="page-heading">Configuración</h1>
    <form class="panel tracker-form" method="POST" action="{{ route('library.settings.update') }}">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <x-library-field name="sort" label="Orden de la biblioteca" type="select" :options="['name' => 'Por nombre', 'recent' => 'Más recientes primero']" :value="$settings['sort']" required />
            <x-library-field name="density" label="Tamaño de las portadas" type="select" :options="['comfortable' => 'Amplias', 'compact' => 'Compactas']" :value="$settings['density']" required />
        </div>
        <div class="actions form-actions"><button class="button primary" type="submit">Guardar configuración</button></div>
    </form>
@endsection
