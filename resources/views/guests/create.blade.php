@extends('layouts.app')

@section('titulo', 'Nuevo invitado')

@section('content')
<div class="pagina pagina--angosta">
    <a class="volver" href="{{ route('guests.index') }}"><i class="bi bi-arrow-left"></i>Invitados</a>

    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">Nuevo invitado</h1>
            <p class="encabezado__texto">Con su celular puede recibir la invitación por WhatsApp.</p>
        </div>
    </header>

    <form id="guestForm" action="{{ route('guests.store') }}" method="POST">
        @csrf
        @include('guests._form', ['guest' => null, 'boton' => 'Guardar invitado'])
    </form>
</div>
@endsection
