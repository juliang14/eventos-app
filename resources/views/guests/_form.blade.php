{{--
    Campos de un invitado, para crear y para editar.
    Recibe: $guest (null al crear), $events y $boton (texto del botón principal).
--}}
@php
    $acompanantes = $guest?->companions_names ? array_filter(array_map('trim', explode('|', $guest->companions_names))) : [];
    // Anfitriones de cada evento, para llenar el selector según el evento elegido
    $anfitrionesPorEvento = $events->mapWithKeys(fn ($e) => [$e->id => $e->hosts->map(fn ($h) => ['id' => $h->id, 'name' => $h->name])->values()]);
    $anfitrionActual = old('host_id', $guest?->host_id);
@endphp

<div class="card">
    <div class="formulario">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Nombre del invitado</label>
                <input type="text" id="name" name="name" required
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $guest?->name) }}">
            </div>
            <div class="col-md-6">
                <label for="event_id" class="form-label">Evento</label>
                <select id="event_id" name="event_id" required
                        class="form-select @error('event_id') is-invalid @enderror">
                    <option value="">Selecciona un evento</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" {{ old('event_id', $guest?->event_id) == $event->id ? 'selected' : '' }}>
                            {{ $event->title }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="host_id" class="form-label">Anfitrión que lo invita</label>
                <select id="host_id" name="host_id" class="form-select @error('host_id') is-invalid @enderror"
                        data-actual="{{ $anfitrionActual }}">
                    <option value="">Elige primero el evento</option>
                </select>
                <p class="form-text mb-0" id="ayudaAnfitrion">Su invitación sale desde el WhatsApp de este anfitrión.</p>
            </div>
            <div class="col-md-6">
                <label for="phone" class="form-label">Celular con WhatsApp</label>
                <input type="tel" id="phone" name="phone" inputmode="tel"
                       class="form-control @error('phone') is-invalid @enderror"
                       value="{{ old('phone', $guest?->phone) }}" placeholder="300 123 4567">
                <p class="form-text mb-0">A los números colombianos de 10 dígitos se les agrega el 57.</p>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="email" class="form-label">Correo (opcional)</label>
                <input type="email" id="email" name="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email', $guest?->email) }}">
            </div>
        </div>

        {{-- Acompañantes: sus nombres salen en el saludo de la invitación --}}
        <div>
            <label class="form-label" id="etiquetaAcompanantes">Acompañantes</label>
            <div id="companionsList" aria-labelledby="etiquetaAcompanantes">
                @foreach ($acompanantes as $acompanante)
                    <div class="acompanante">
                        <input type="text" name="companion[]" class="form-control" value="{{ $acompanante }}"
                               placeholder="Nombre del acompañante" aria-label="Nombre del acompañante">
                        <button type="button" class="btn btn-danger removeCompanion" aria-label="Quitar acompañante">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                @endforeach
            </div>
            <button type="button" id="addCompanionBtn" class="btn btn-secondary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Agregar acompañante
            </button>
            <p class="form-text mb-0 mt-2">Sus nombres aparecen en el saludo: «Hola Ana, Luis y Marta».</p>

            {{-- Campos ocultos que recibe el servidor --}}
            <input type="hidden" name="companions_names" id="companions_names">
            <input type="hidden" name="companions_count" id="companions_count">
        </div>

        <div class="formulario__pie">
            <button type="submit" class="btn btn-primary">{{ $boton }}</button>
            <a href="{{ route('guests.index') }}" class="btn btn-secondary">Cancelar</a>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const lista = document.getElementById('companionsList');
    const formulario = document.getElementById('guestForm');

    function nuevaFila() {
        const fila = document.createElement('div');
        fila.className = 'acompanante';
        fila.innerHTML = `
            <input type="text" name="companion[]" class="form-control"
                   placeholder="Nombre del acompañante" aria-label="Nombre del acompañante">
            <button type="button" class="btn btn-danger removeCompanion" aria-label="Quitar acompañante">
                <i class="bi bi-x-lg"></i>
            </button>`;
        lista.appendChild(fila);
        fila.querySelector('input').focus();
    }

    document.getElementById('addCompanionBtn').addEventListener('click', nuevaFila);

    // El selector de anfitrión muestra los del evento elegido
    const anfitriones = @json($anfitrionesPorEvento);
    const evento = document.getElementById('event_id');
    const anfitrion = document.getElementById('host_id');
    const ayuda = document.getElementById('ayudaAnfitrion');

    function llenarAnfitriones(preferido) {
        const delEvento = anfitriones[evento.value] || [];
        anfitrion.replaceChildren();

        const vacia = document.createElement('option');
        vacia.value = '';
        vacia.textContent = !evento.value ? 'Elige primero el evento'
            : delEvento.length === 0 ? 'Este evento no tiene anfitriones' : 'Sin anfitrión';
        anfitrion.append(vacia);

        delEvento.forEach((a) => {
            const opcion = document.createElement('option');
            opcion.value = a.id;
            opcion.textContent = a.name;
            anfitrion.append(opcion);
        });

        // Se respeta el que tenía; si el evento tiene uno solo, queda ese
        const elegido = delEvento.find((a) => String(a.id) === String(preferido)) || (delEvento.length === 1 ? delEvento[0] : null);
        anfitrion.value = elegido ? elegido.id : '';
        ayuda.textContent = evento.value && delEvento.length === 0
            ? 'Escribe los anfitriones en el evento para poder enviarle la invitación por WhatsApp.'
            : 'Su invitación sale desde el WhatsApp de este anfitrión.';
    }

    evento.addEventListener('change', () => llenarAnfitriones(null));
    llenarAnfitriones(anfitrion.dataset.actual);

    // Quitar un acompañante (sirve para las filas que ya venían y para las nuevas)
    lista.addEventListener('click', (evento) => {
        const boton = evento.target.closest('.removeCompanion');
        if (boton) boton.closest('.acompanante').remove();
    });

    // Antes de enviar, junta los nombres en los campos ocultos
    formulario.addEventListener('submit', () => {
        const nombres = Array.from(lista.querySelectorAll('input[name="companion[]"]'))
            .map((campo) => campo.value.trim())
            .filter((nombre) => nombre !== '');

        document.getElementById('companions_names').value = nombres.join('|');
        document.getElementById('companions_count').value = nombres.length;
    });
})();
</script>
@endpush
