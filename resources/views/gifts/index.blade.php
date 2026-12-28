@extends('layouts.app')

@section('content')
@php
    use Illuminate\Support\Str;
@endphp

<div class="pagina">
    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">Regalos</h1>
            <p class="encabezado__texto">Elige qué pueden regalar los invitados de cada evento y arma la lista que ven al confirmar.</p>
        </div>
        <div class="encabezado__acciones">
            <a href="{{ route('gifts.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Agregar regalo
            </a>
        </div>
    </header>

    {{-- Mensaje de éxito --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Qué pueden regalar los invitados de cada evento --}}
    @if($events->isNotEmpty())
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="seccion__titulo mt-0">¿Qué pueden regalar?</h2>
                <ul class="modos">
                    @foreach($events as $event)
                        <li class="modos__evento">
                            <div class="modos__nombre">
                                <strong>{{ $event->title }}</strong>
                                <span>{{ $event->event_date->translatedFormat('j \d\e F \d\e Y') }}</span>
                            </div>
                            <form action="{{ route('events.giftMode', $event) }}" method="POST" class="modos__opciones"
                                  role="group" aria-label="Regalos de {{ $event->title }}">
                                @csrf
                                @method('PATCH')
                                @foreach(['gifts' => ['bi-gift', 'Lista de regalos'], 'envelopes' => ['bi-envelope-heart', 'Lluvia de sobres'], 'both' => ['bi-stars', 'Las dos']] as $valor => [$icono, $nombre])
                                    <button type="submit" name="gift_mode" value="{{ $valor }}"
                                            class="modos__opcion {{ $event->gift_mode === $valor ? 'modos__opcion--activa' : '' }}"
                                            aria-pressed="{{ $event->gift_mode === $valor ? 'true' : 'false' }}">
                                        <i class="bi {{ $icono }}" aria-hidden="true"></i>{{ $nombre }}
                                    </button>
                                @endforeach
                            </form>
                        </li>
                    @endforeach
                </ul>
                <p class="form-text mb-0 mt-3">
                    Con <b>lluvia de sobres</b> la invitación le cuenta al invitado que puede llevar su detalle en un sobre.
                    La lista de abajo solo se muestra en los eventos que usan lista.
                </p>
            </div>
        </div>
    @endif

    {{-- Sin registros --}}
    @if($gifts->isEmpty())
        <div class="vacio">
            <i class="bi bi-gift"></i>
            <p class="vacio__titulo">Todavía no hay regalos en la lista</p>
            <p>Agrega el primero con «Agregar regalo». Si tu evento solo usa lluvia de sobres, no necesitas lista.</p>
        </div>
    @else
    <div class="card shadow-sm border-0">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="tablaRegalos" class="table table-hover align-middle nowrap mb-0" style="width:100%;">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Imagen</th>
                            <th>Regalo</th>
                            <th>Evento</th>
                            <th>Cantidad</th>
                            <th>Reservados</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($gifts as $gift)
                            {{-- Mostrar según hide_when_reserved y disponibilidad --}}
                            @if(!$gift->hide_when_reserved || !method_exists($gift, 'isFullyReserved') || !$gift->isFullyReserved())
                            <tr>
                                <td>{{ $gift->id }}</td>
                                <td style="width: 90px;">
                                    @php
                                        $imagePath = $gift->image_path;
                                        // Priorizar URL absoluta (http/https)
                                        if ($imagePath && Str::startsWith($imagePath, ['http://', 'https://'])) {
                                            $imageUrl = $imagePath;
                                        }
                                        // Si viene con prefijo /storage/ o storage/ (Storage::url/Storage::disk('public'))
                                        elseif ($imagePath && Str::startsWith($imagePath, ['/storage/', 'storage/'])) {
                                            // asset() maneja bien ambas variantes, pero limpiamos doble slash por si acaso
                                            $imageUrl = asset(ltrim($imagePath, '/'));
                                        }
                                        // Ruta relativa dentro de public (ej. images/...)
                                        elseif ($imagePath) {
                                            $imageUrl = asset($imagePath);
                                        }
                                        // Fallback por defecto
                                        else {
                                            $imageUrl = asset('images/no-image.png');
                                        }
                                    @endphp

                                    <img src="{{ $imageUrl }}"
                                        alt="{{ $gift->name }}"
                                        class="img-fluid rounded shadow-sm"
                                        style="width: 50px; height: 50px; object-fit: cover;">
                                </td>
                                <td class="fw-semibold">{{ $gift->name }}</td>
                                <td>
                                    {{ $gift->event->title ?? 'Sin evento' }}
                                    @if($gift->event && ! $gift->event->showsGiftList())
                                        <span class="badge bg-secondary ms-1" title="Este evento usa lluvia de sobres: la lista no se muestra en la invitación">No se muestra</span>
                                    @endif
                                </td>
                                <td>{{ $gift->quantity }}</td>
                                <td>{{ $gift->reserved_count }}</td>
                                <td>
                                    @if($gift->is_required)
                                        <span class="badge bg-primary">Obligatorio</span>
                                    @elseif(method_exists($gift, 'isFullyReserved') && $gift->isFullyReserved())
                                        <span class="badge bg-danger">Agotado</span>
                                    @elseif($gift->is_reserved)
                                        <span class="badge bg-warning text-dark">Parcial</span>
                                    @else
                                        <span class="badge bg-success">Disponible</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                                        <a href="{{ route('gifts.edit', $gift) }}" class="btn btn-sm btn-warning" aria-label="Editar" title="Editar">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form action="{{ route('gifts.destroy', $gift) }}" method="POST" class="d-inline"
                                              data-confirmar="¿Eliminar «{{ $gift->name }}»?"
                                              data-detalle="Se quita de la lista de regalos. No se puede deshacer.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" title="Eliminar" aria-label="Eliminar">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

{{-- 🔹 Script DataTables Responsive --}}
@push('scripts')
<script>
$(document).ready(function() {
    $('#tablaRegalos').DataTable({
        responsive: {
            details: {
                type: 'column',
                target: 'tr'
            }
        },
        language: {
            search: "🔍 Buscar:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ regalos",
            infoEmpty: "No hay registros disponibles",
            infoFiltered: "(filtrado de _MAX_ registros en total)",
            zeroRecords: "No se encontraron coincidencias",
            paginate: {
                first: "Primero",
                last: "Último",
                next: "Siguiente",
                previous: "Anterior"
            }
        },
        columnDefs: [
            { responsivePriority: 1, targets: 2 }, // Regalo
            { responsivePriority: 2, targets: -1 } // Acciones
        ],
        pageLength: 10,
        order: [[0, 'asc']]
    });
});
</script>
@endpush

{{-- CSS adicional para vista responsiva --}}
<style>
.table thead th {
    white-space: nowrap;
}
.table td {
    vertical-align: middle;
}
</style>
@endsection
