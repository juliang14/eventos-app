@extends('layouts.app')

@section('titulo', 'Editar evento')

@section('content')
<div class="pagina pagina--media">
    <a class="volver" href="{{ route('events.index') }}"><i class="bi bi-arrow-left"></i>Eventos</a>

    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">{{ $event->title }}</h1>
            <p class="encabezado__texto">Cambia la fecha, el lugar o el mensaje. Las invitaciones ya enviadas no se modifican.</p>
        </div>
    </header>

    <form action="{{ route('events.update', $event->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('events._form', ['event' => $event, 'boton' => 'Guardar cambios'])
    </form>
</div>
@endsection
