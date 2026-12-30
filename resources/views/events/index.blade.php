@extends('layouts.app')

@section('titulo', 'Eventos')

@section('content')
@php
    // Próximos: de ahora en adelante, el más cercano primero. Pasados: el más reciente primero.
    $proximos = $events->filter(fn ($event) => $event->event_date->isFuture())->sortBy('event_date');
    $pasados = $events->filter(fn ($event) => $event->event_date->isPast())->sortByDesc('event_date');
@endphp

<div class="pagina">
    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">Eventos</h1>
            <p class="encabezado__texto">Cada evento tiene su lista de invitados, sus regalos y su mensaje de invitación.</p>
        </div>
        <div class="encabezado__acciones">
            <a href="{{ route('events.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Crear evento
            </a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    <ul class="nav nav-tabs mb-4" id="eventTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="upcoming-tab" data-bs-toggle="tab" data-bs-target="#upcoming"
                    type="button" role="tab" aria-controls="upcoming" aria-selected="true">
                Próximos ({{ $proximos->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past"
                    type="button" role="tab" aria-controls="past" aria-selected="false">
                Pasados ({{ $pasados->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="eventTabsContent">
        {{-- Próximos --}}
        <div class="tab-pane fade show active" id="upcoming" role="tabpanel" aria-labelledby="upcoming-tab">
            @if ($proximos->isEmpty())
                <div class="vacio">
                    <i class="bi bi-calendar-plus"></i>
                    <p>No hay eventos por venir.</p>
                    <a href="{{ route('events.create') }}" class="btn btn-primary">Crear evento</a>
                </div>
            @else
                <div class="row g-3">
                    @foreach ($proximos as $event)
                        <div class="col-lg-6">
                            @include('events._tarjeta', ['event' => $event, 'eliminar' => true])
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Pasados --}}
        <div class="tab-pane fade" id="past" role="tabpanel" aria-labelledby="past-tab">
            @if ($pasados->isEmpty())
                <div class="vacio">
                    <i class="bi bi-hourglass"></i>
                    <p>Aquí quedan los eventos cuando pasa su fecha.</p>
                </div>
            @else
                <div class="row g-3">
                    @foreach ($pasados as $event)
                        <div class="col-lg-6">
                            @include('events._tarjeta', ['event' => $event, 'pasado' => true, 'eliminar' => true])
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
