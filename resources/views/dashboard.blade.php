@extends('layouts.app')

@section('titulo', 'Inicio')

@section('content')
<div class="pagina">

    {{-- Saludo --}}
    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">Hola, {{ explode(' ', trim(Auth::user()->name))[0] }}</h1>
            <p class="encabezado__texto">
                @if ($events->isEmpty())
                    Todavía no tienes eventos por venir. Crea el primero y empieza a invitar.
                @elseif ($events->count() === 1)
                    Tienes un evento por venir.
                @else
                    Tienes {{ $events->count() }} eventos por venir.
                @endif
            </p>
        </div>
        <div class="encabezado__acciones">
            <a href="{{ route('events.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Crear evento
            </a>
        </div>
    </header>

    {{-- Atajos a cada sección --}}
    <div class="row g-3">
        <div class="col-sm-6 col-lg-3">
            <a href="{{ route('events.index') }}" class="atajo">
                <span class="atajo__icono"><i class="bi bi-calendar-event"></i></span>
                <span>
                    <span class="atajo__titulo">Eventos</span>
                    <span class="atajo__texto">Fecha, lugar y mensaje</span>
                </span>
            </a>
        </div>
        <div class="col-sm-6 col-lg-3">
            <a href="{{ route('guests.index') }}" class="atajo">
                <span class="atajo__icono"><i class="bi bi-people"></i></span>
                <span>
                    <span class="atajo__titulo">Invitados</span>
                    <span class="atajo__texto">Agrégalos o impórtalos de Excel</span>
                </span>
            </a>
        </div>
        <div class="col-sm-6 col-lg-3">
            <a href="{{ route('gifts.index') }}" class="atajo">
                <span class="atajo__icono"><i class="bi bi-gift"></i></span>
                <span>
                    <span class="atajo__titulo">Regalos</span>
                    <span class="atajo__texto">La lista que ven tus invitados</span>
                </span>
            </a>
        </div>
        <div class="col-sm-6 col-lg-3">
            <a href="{{ route('sendInvitations.index') }}" class="atajo">
                <span class="atajo__icono"><i class="bi bi-send"></i></span>
                <span>
                    <span class="atajo__titulo">Enviar invitaciones</span>
                    <span class="atajo__texto">Por WhatsApp o por correo</span>
                </span>
            </a>
        </div>
    </div>

    {{-- Próximos eventos --}}
    <h2 class="seccion__titulo">Próximos eventos</h2>

    @if ($events->isEmpty())
        <div class="vacio">
            <i class="bi bi-calendar-plus"></i>
            <p>No hay eventos por venir.</p>
            <a href="{{ route('events.create') }}" class="btn btn-primary">Crear evento</a>
        </div>
    @else
        <div class="row g-3">
            @foreach ($events as $event)
                <div class="col-lg-6">
                    @include('events._tarjeta', ['event' => $event])
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
