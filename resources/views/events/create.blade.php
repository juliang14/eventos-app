@extends('layouts.app')

@section('titulo', 'Crear evento')

@section('content')
<div class="pagina pagina--media">
    <a class="volver" href="{{ route('events.index') }}"><i class="bi bi-arrow-left"></i>Eventos</a>

    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">Crear evento</h1>
            <p class="encabezado__texto">Define cuándo y dónde es, y escribe el mensaje que recibirán tus invitados.</p>
        </div>
    </header>

    <form action="{{ route('events.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('events._form', ['event' => null, 'boton' => 'Crear evento'])
    </form>
</div>
@endsection
