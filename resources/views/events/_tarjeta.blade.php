{{--
    Tarjeta de un evento. Se usa en Inicio y en Eventos.
    Recibe: $event, $pasado (true si ya ocurrió) y $eliminar (true para mostrar el botón de eliminar).
--}}
@php
    $fecha = $event->event_date;
    $pasado = $pasado ?? false;
    $eliminar = $eliminar ?? false;
@endphp

<article class="evento {{ $pasado ? 'evento--pasado' : '' }}">
    <div class="evento__fecha" aria-hidden="true">
        <span class="evento__dia">{{ $fecha->format('j') }}</span>
        <span class="evento__mes">{{ rtrim($fecha->translatedFormat('M'), '.') }} {{ $fecha->format('Y') }}</span>
    </div>

    <div class="evento__cuerpo">
        <h3 class="evento__titulo">{{ $event->title }}</h3>
        @if ($event->tienePrograma())
            {{-- Varios momentos: el día y, debajo, cada uno con su hora y su lugar --}}
            <p class="evento__dato"><i class="bi bi-calendar-event"></i>{{ ucfirst($fecha->translatedFormat('l j \d\e F')) }}</p>
            <ul class="evento__programa">
                @foreach ($event->moments as $momento)
                    <li>
                        <strong>{{ $momento->horaCorta() }}</strong> {{ $momento->name }}@if ($momento->place) · {{ $momento->place }}@endif
                        @if ($momento->starts_at->format('Y-m-d') !== $fecha->format('Y-m-d'))
                            ({{ $momento->starts_at->translatedFormat('l j \d\e F') }})
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="evento__dato"><i class="bi bi-clock"></i>{{ ucfirst($fecha->translatedFormat('l j \d\e F, g:i a')) }}</p>
            @if ($event->location)
                <p class="evento__dato"><i class="bi bi-geo-alt"></i>{{ $event->location }}</p>
            @endif
        @endif
        <p class="evento__dato">
            <i class="bi bi-person-hearts"></i>
            @if ($event->hosts->isNotEmpty())
                Invitan: {{ $event->hostNames() }}
            @else
                <a href="{{ route('events.edit', $event->id) }}#anfitriones">Falta escribir los anfitriones</a>
            @endif
        </p>
        <p class="evento__dato">
            <i class="bi {{ $event->gift_mode === 'envelopes' ? 'bi-envelope-heart' : 'bi-gift' }}"></i>{{ $event->gift_mode_label }}
        </p>

        <div class="evento__acciones">
            <a href="{{ route('events.edit', $event->id) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil me-1"></i>Editar
            </a>
            @unless ($pasado)
                <a href="{{ route('sendInvitations.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-send me-1"></i>Enviar invitaciones
                </a>
            @endunless
            @if ($eliminar)
                <form action="{{ route('events.destroy', $event->id) }}" method="POST" class="ms-auto"
                      data-confirmar="¿Eliminar «{{ $event->title }}»?"
                      data-detalle="También se borran sus invitados, regalos y confirmaciones. No se puede deshacer.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-trash3 me-1"></i>Eliminar
                    </button>
                </form>
            @endif
        </div>
    </div>
</article>
