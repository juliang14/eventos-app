@extends('layouts.app')

@section('titulo', 'Editar invitado')

@section('content')
<div class="pagina pagina--angosta">
    <a class="volver" href="{{ route('guests.index') }}"><i class="bi bi-arrow-left"></i>Invitados</a>

    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">{{ $guest->name }}</h1>
            <p class="encabezado__texto">Actualiza sus datos o sus acompañantes.</p>
        </div>
    </header>

    <form id="guestForm" action="{{ route('guests.update', $guest->id) }}" method="POST">
        @csrf
        @method('PUT')
        @include('guests._form', ['guest' => $guest, 'boton' => 'Guardar cambios'])
    </form>
</div>
@endsection
