{{--
    Campos de un evento, para crear y para editar.
    Recibe: $event (null al crear) y $boton (texto del botón principal).
--}}
@php
    $fechaInicial = old('event_date', $event?->event_date?->format('Y-m-d\TH:i'));
@endphp

<div class="row g-4">
    <div class="col-lg-7">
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

                <div class="mb-3">
                    <label for="title" class="form-label">Nombre del evento</label>
                    <input type="text" id="title" name="title" maxlength="255" required
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title', $event?->title) }}" placeholder="Baby shower de Martina">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="event_date" class="form-label">Fecha y hora</label>
                        <input type="datetime-local" id="event_date" name="event_date" required
                               class="form-control @error('event_date') is-invalid @enderror"
                               value="{{ $fechaInicial }}">
                    </div>
                    <div class="col-md-6">
                        <label for="location" class="form-label">Lugar</label>
                        <input type="text" id="location" name="location" maxlength="255" required
                               class="form-control @error('location') is-invalid @enderror"
                               value="{{ old('location', $event?->location) }}" placeholder="Salón comunal, Bogotá">
                    </div>
                </div>

                <div>
                    <label for="description" class="form-label">Mensaje de la invitación</label>
                    <textarea id="description" name="description" rows="6"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Hola @{{NOMBRES_COMPLETOS}}, los invitamos a…">{{ old('description', $event?->description) }}</textarea>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-insertar="@{{NOMBRES_COMPLETOS}}">
                            <i class="bi bi-person me-1"></i>Insertar nombres
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" data-insertar="@{{URL}}">
                            <i class="bi bi-link-45deg me-1"></i>Insertar enlace
                        </button>
                    </div>
                    <p class="form-text mb-0 mt-2">
                        Es el texto que llega por WhatsApp. <span class="comodin">@{{NOMBRES_COMPLETOS}}</span> se cambia
                        por el invitado y sus acompañantes, y <span class="comodin">@{{URL}}</span> por su enlace
                        personal para confirmar. Si lo dejas vacío se envía un mensaje corto con esos datos.
                    </p>
                </div>

                <div class="formulario__pie">
                    <button type="submit" class="btn btn-primary">{{ $boton }}</button>
                    <a href="{{ route('events.index') }}" class="btn btn-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Así se ve el mensaje con datos de ejemplo --}}
    <div class="col-lg-5">
        <div class="vista-previa">
            <p class="vista-previa__titulo"><i class="bi bi-whatsapp me-1"></i>Así le llega a un invitado</p>
            <div class="vista-previa__burbuja" id="vistaPrevia"></div>
            <p class="vista-previa__nota" id="vistaPreviaNota"></p>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const titulo = document.getElementById('title');
    const fecha = document.getElementById('event_date');
    const mensaje = document.getElementById('description');
    const burbuja = document.getElementById('vistaPrevia');
    const nota = document.getElementById('vistaPreviaNota');
    const ejemplo = {
        nombres: 'Ana y Luis',
        enlace: @json(url('/invitations/AbC123xyz789')),
    };
    // Comodines de la plantilla (se arman por partes para que Blade no los interprete)
    const COMODIN_NOMBRES = '{' + '{NOMBRES_COMPLETOS}}';
    const COMODIN_ENLACE = '{' + '{URL}}';

    function fechaLegible() {
        if (!fecha.value) return '';
        const [dia, hora] = fecha.value.split('T');
        const [a, m, d] = dia.split('-');
        return `${d}/${m}/${a} ${hora}`;
    }

    function pintar() {
        const plantilla = mensaje.value.trim();
        let texto;

        if (plantilla === '') {
            // El mismo mensaje corto que arma la app cuando no hay plantilla
            const cuando = fechaLegible();
            texto = `Hola ${ejemplo.nombres}, tienes una invitación a "${titulo.value || 'tu evento'}"`
                + (cuando ? ` el ${cuando}` : '')
                + `.\nConfirma tu asistencia aquí: ${ejemplo.enlace}`;
            nota.textContent = 'No has escrito un mensaje: se enviará este texto corto.';
        } else {
            texto = plantilla
                .replaceAll(COMODIN_NOMBRES, ejemplo.nombres)
                .replaceAll(COMODIN_ENLACE, ejemplo.enlace);
            nota.textContent = plantilla.includes(COMODIN_ENLACE)
                ? 'Los nombres y el enlace son de ejemplo; cada invitado recibe los suyos.'
                : 'Tu mensaje no tiene el enlace: sin él, el invitado no podrá confirmar. Usa «Insertar enlace».';
        }

        burbuja.textContent = texto;
    }

    // Inserta un comodín donde está el cursor
    document.querySelectorAll('[data-insertar]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const inicio = mensaje.selectionStart ?? mensaje.value.length;
            const fin = mensaje.selectionEnd ?? mensaje.value.length;
            mensaje.setRangeText(boton.dataset.insertar, inicio, fin, 'end');
            mensaje.focus();
            pintar();
        });
    });

    [titulo, fecha, mensaje].forEach((campo) => campo.addEventListener('input', pintar));
    pintar();
})();
</script>
@endpush
