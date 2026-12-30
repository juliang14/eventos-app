{{--
    Campos de un evento, para crear y para editar.
    Recibe: $event (null al crear) y $boton (texto del botón principal).
--}}
@php
    $diaInicial = old('event_day', $event?->event_date?->format('Y-m-d'));
    $modoRegalos = old('gift_mode', $event?->gift_mode ?? \App\Models\Event::GIFTS_LIST);
    $opcionesRegalos = [
        'gifts' => ['bi-gift', 'Lista de regalos', 'Cada invitado aparta un regalo de tu lista.'],
        'envelopes' => ['bi-envelope-heart', 'Lluvia de sobres', 'Los invitados llevan su detalle en un sobre.'],
        'both' => ['bi-stars', 'Las dos', 'Pueden elegir un regalo de la lista o llevar un sobre.'],
    ];
    // Etiquetas que se cambian solas al enviar (se escriben por partes para que Blade no las interprete)
    $etiquetas = [
        ['NOMBRES_COMPLETOS', 'bi-person', 'Nombres', 'El invitado y sus acompañantes'],
        ['EVENTO', 'bi-balloon', 'Evento', 'El nombre del evento'],
        ['FECHA', 'bi-calendar-event', 'Fecha', 'El día, escrito completo'],
        ['HORA', 'bi-clock', 'Hora', 'La hora de inicio'],
        ['LUGAR', 'bi-geo-alt', 'Lugar', 'El lugar del evento'],
        ['PROGRAMA', 'bi-list-ul', 'Programa', 'Todos los momentos, cada uno con su hora y su lugar'],
        ['URL', 'bi-link-45deg', 'Enlace', 'El enlace personal para confirmar'],
        ['ANFITRION', 'bi-person-heart', 'Anfitrión', 'El anfitrión que invita a ese invitado'],
        ['ANFITRIONES', 'bi-people', 'Anfitriones', 'Todos los anfitriones del evento'],
    ];
    // Adjunto de la invitación que ya tiene el evento
    $adjuntoMaximo = (int) config('services.whatsapp.max_media_mb', 64);
    [$adjuntoIcono, $adjuntoNombre] = match (pathinfo((string) $event?->media, PATHINFO_EXTENSION)) {
        'mp4' => ['bi-camera-video', 'un video'],
        'pdf' => ['bi-file-earmark-pdf', 'un PDF'],
        default => ['bi-image', 'una imagen'],
    };
    // Anfitriones: lo que venía escrito (si hubo un error) o los guardados; al crear, una fila vacía
    $anfitriones = old('hosts', $event?->hosts?->map(fn ($h) => ['id' => $h->id, 'name' => $h->name])->all() ?? []);
    if (count($anfitriones) === 0) {
        $anfitriones = [['id' => null, 'name' => '']];
    }
    // Programa: lo que venía escrito (si hubo un error), los momentos guardados o, al crear, uno solo
    $momentoVacio = ['id' => null, 'name' => \App\Models\Moment::DEFAULT_NAME, 'time' => '', 'date' => '', 'place' => '', 'address' => ''];
    $momentos = old('moments');
    if ($momentos === null) {
        $momentos = $event?->moments?->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'time' => $m->starts_at?->format('H:i'),
            'date' => $m->starts_at && $m->starts_at->format('Y-m-d') !== $diaInicial ? $m->starts_at->format('Y-m-d') : '',
            'place' => $m->place,
            'address' => $m->address,
        ])->all() ?? [];
        // Evento guardado sin programa: su fecha y su lugar hacen de único momento
        if ($momentos === [] && $event !== null) {
            $momentos = [array_merge($momentoVacio, ['time' => $event->event_date?->format('H:i'), 'place' => $event->location])];
        }
    }
    if (count($momentos) === 0) {
        $momentos = [$momentoVacio];
    }
    $siguienteMomento = max(array_map('intval', array_keys($momentos))) + 1;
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

                <div class="mb-3">
                    <label for="event_day" class="form-label">Fecha</label>
                    <input type="date" id="event_day" name="event_day" required
                           class="form-control fecha-evento @error('event_day') is-invalid @enderror"
                           value="{{ $diaInicial }}">
                </div>

                {{-- Programa: uno o varios momentos, cada uno con su hora y su lugar --}}
                <fieldset class="mb-4" id="programa">
                    <legend class="form-label {{ count($momentos) === 1 ? 'visually-hidden' : '' }}" id="tituloPrograma">Programa</legend>
                    <div id="listaMomentos" class="{{ count($momentos) === 1 ? 'solo' : '' }}">
                        @foreach ($momentos as $i => $momento)
                            @include('events._momento', ['i' => $i, 'momento' => $momento])
                        @endforeach
                    </div>
                    <button type="button" id="agregarMomento" class="btn btn-secondary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i><span id="agregarMomentoTexto">Agregar otro momento</span>
                    </button>
                    <p class="form-text mb-0 mt-2">
                        Si la ceremonia es en un sitio y la recepción en otro, agrega un momento por cada uno, con su hora y su lugar.
                        Con la dirección, la invitación trae un botón para abrir el mapa.
                    </p>
                    <template id="plantillaMomento">
                        @include('events._momento', ['i' => '__I__', 'momento' => array_merge($momentoVacio, ['name' => ''])])
                    </template>
                </fieldset>

                {{-- Quiénes invitan: desde el WhatsApp de cada uno salen sus invitaciones --}}
                <fieldset class="mb-4" id="anfitriones">
                    <legend class="form-label">Anfitriones</legend>
                    <div id="listaAnfitriones">
                        @foreach ($anfitriones as $i => $anfitrion)
                            <div class="anfitrion">
                                <input type="hidden" name="hosts[{{ $i }}][id]" value="{{ $anfitrion['id'] ?? '' }}">
                                <input type="text" name="hosts[{{ $i }}][name]" maxlength="120"
                                       class="form-control @error('hosts') is-invalid @enderror"
                                       value="{{ $anfitrion['name'] ?? '' }}" placeholder="Nombre de quien invita" aria-label="Nombre del anfitrión">
                                @if (! empty($anfitrion['id']))
                                    <span class="conexion" data-anfitrion="{{ $anfitrion['id'] }}" data-estado="consultando">WhatsApp…</span>
                                    <button type="button" class="btn btn-secondary btn-sm" data-conectar="{{ $anfitrion['id'] }}" data-nombre="{{ $anfitrion['name'] }}">
                                        <i class="bi bi-whatsapp me-1"></i>Conectar
                                    </button>
                                @endif
                                <button type="button" class="btn btn-danger btn-sm quitarAnfitrion" aria-label="Quitar anfitrión">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="agregarAnfitrion" class="btn btn-secondary btn-sm">
                        <i class="bi bi-plus-lg me-1"></i>Agregar anfitrión
                    </button>
                    <p class="form-text mb-0 mt-2">
                        Son quienes organizan e invitan. Cada invitado queda a nombre de un anfitrión y recibe la invitación
                        desde el WhatsApp de ese anfitrión.
                        @if ($event === null) Después de crear el evento podrás conectar el WhatsApp de cada uno. @endif
                    </p>
                </fieldset>

                {{-- Qué pueden regalar los invitados --}}
                <fieldset class="mb-4" id="regalos">
                    <legend class="form-label">Regalos</legend>
                    <div class="opciones">
                        @foreach ($opcionesRegalos as $valor => [$icono, $nombre, $ayuda])
                            <label class="opcion">
                                <input type="radio" name="gift_mode" value="{{ $valor }}" @checked($modoRegalos === $valor)>
                                <span class="opcion__caja">
                                    <i class="bi {{ $icono }}" aria-hidden="true"></i>
                                    <span class="opcion__nombre">{{ $nombre }}</span>
                                    <span class="opcion__ayuda">{{ $ayuda }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Mensaje de la invitación --}}
                <div>
                    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-2">
                        <label for="description" class="form-label mb-0">Mensaje de la invitación</label>
                        <button type="button" class="btn btn-secondary btn-sm" id="sugerirMensaje">
                            <i class="bi bi-magic me-1"></i><span id="sugerirMensajeTexto">Sugerir mensaje</span>
                        </button>
                    </div>

                    <div class="editor @error('description') is-invalid @enderror">
                        <div class="editor__barra" role="toolbar" aria-label="Formato del mensaje">
                            <button type="button" class="editor__boton" data-formato="*" title="Negrita" aria-label="Negrita"><i class="bi bi-type-bold" aria-hidden="true"></i></button>
                            <button type="button" class="editor__boton" data-formato="_" title="Cursiva" aria-label="Cursiva"><i class="bi bi-type-italic" aria-hidden="true"></i></button>
                            <button type="button" class="editor__boton" data-formato="~" title="Tachado" aria-label="Tachado"><i class="bi bi-type-strikethrough" aria-hidden="true"></i></button>
                            <button type="button" class="editor__boton" data-formato="```" title="Monoespaciado" aria-label="Monoespaciado"><i class="bi bi-code" aria-hidden="true"></i></button>
                            <span class="editor__separador" aria-hidden="true"></span>
                            <div class="editor__emojis">
                                <button type="button" class="editor__boton" id="abrirEmojis" title="Emojis" aria-label="Emojis"
                                        aria-haspopup="true" aria-expanded="false" aria-controls="panelEmojis">
                                    <i class="bi bi-emoji-smile" aria-hidden="true"></i>
                                </button>
                                <div class="emojis" id="panelEmojis" hidden></div>
                            </div>
                        </div>
                        <textarea id="description" name="description" rows="9" maxlength="4000"
                                  class="editor__texto"
                                  placeholder="Escribe aquí el mensaje o usa «Sugerir mensaje».">{{ old('description', $event?->description) }}</textarea>
                    </div>

                    <div class="etiquetas">
                        <span class="etiquetas__titulo">Insertar:</span>
                        @foreach ($etiquetas as [$clave, $icono, $nombre, $ayuda])
                            <button type="button" class="etiqueta" data-insertar="{{ '{'.'{'.$clave.'}'.'}' }}" title="{{ $ayuda }}">
                                <i class="bi {{ $icono }}" aria-hidden="true"></i>{{ $nombre }}
                            </button>
                        @endforeach
                    </div>
                    <p class="form-text mb-0 mt-2">
                        Es el texto que llega por WhatsApp. Lo que va entre llaves, como
                        <span class="comodin">{{ '{'.'{NOMBRES_COMPLETOS}'.'}' }}</span>, se cambia solo por los datos de
                        cada invitado y del evento. Si lo dejas vacío se envía un mensaje corto con el nombre del evento y el enlace.
                    </p>
                </div>

                {{-- Adjunto de la invitación --}}
                <div class="mt-4">
                    <label for="attachment" class="form-label">Video o imagen de la invitación <span class="text-muted fw-normal">(opcional)</span></label>

                    @if ($event?->media)
                        <div class="adjunto" id="adjuntoActual">
                            <i class="bi {{ $adjuntoIcono }}" aria-hidden="true"></i>
                            <span class="adjunto__texto">Este evento ya tiene {{ $adjuntoNombre }} cargado.</span>
                            <label class="adjunto__quitar">
                                <input type="checkbox" class="form-check-input" name="remove_attachment" value="1" @checked(old('remove_attachment'))>
                                Quitarlo
                            </label>
                        </div>
                    @endif

                    <input type="file" id="attachment" name="attachment"
                           class="form-control @error('attachment') is-invalid @enderror"
                           accept="video/mp4,video/quicktime,.mp4,.mov,.m4v,image/jpeg,image/png,application/pdf"
                           data-maximo="{{ $adjuntoMaximo }}">
                    @error('attachment')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    <div class="invalid-feedback" id="adjuntoError"></div>
                    <p class="form-text mb-0 mt-2">
                        Llega por WhatsApp junto con el mensaje. Puede ser un video (MP4 o MOV), una imagen o un PDF, de hasta {{ $adjuntoMaximo }} MB.
                        Los videos se ajustan solos para que se reproduzcan dentro del chat; después de guardar puede tardar uno o dos minutos.
                        @if ($event?->media) Si eliges otro archivo, reemplaza al actual. @endif
                    </p>
                </div>

                <div class="formulario__pie">
                    <button type="submit" class="btn btn-primary" id="guardarEvento">{{ $boton }}</button>
                    <a href="{{ route('events.index') }}" class="btn btn-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Así se ve el mensaje con datos de ejemplo --}}
    <div class="col-lg-5">
        <div class="vista-previa">
            <p class="vista-previa__titulo"><i class="bi bi-whatsapp me-1"></i>Así le llega a un invitado</p>
            <div class="vista-previa__burbuja" id="vistaPrevia" hidden></div>
            <p class="vista-previa__nota" id="vistaPreviaNota"></p>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const titulo = document.getElementById('title');
    const dia = document.getElementById('event_day');
    const esNuevo = @json($event === null);
    const mensaje = document.getElementById('description');
    const burbuja = document.getElementById('vistaPrevia');
    const nota = document.getElementById('vistaPreviaNota');
    const sugerir = document.getElementById('sugerirMensaje');
    const sugerirTexto = document.getElementById('sugerirMensajeTexto');
    const abrirEmojis = document.getElementById('abrirEmojis');
    const panelEmojis = document.getElementById('panelEmojis');

    const ejemplo = {
        nombres: 'Ana y Luis',
        enlace: @json(url('/invitations/AbC123xyz789')),
    };
    // Las etiquetas se arman por partes para que Blade no las interprete
    const etiqueta = (clave) => '{' + '{' + clave + '}}';
    const E = {
        nombres: etiqueta('NOMBRES_COMPLETOS'),
        evento: etiqueta('EVENTO'),
        fecha: etiqueta('FECHA'),
        hora: etiqueta('HORA'),
        lugar: etiqueta('LUGAR'),
        programa: etiqueta('PROGRAMA'),
        enlace: etiqueta('URL'),
        anfitrion: etiqueta('ANFITRION'),
        anfitriones: etiqueta('ANFITRIONES'),
    };

    /* ---------- Anfitriones ---------- */

    const listaAnfitriones = document.getElementById('listaAnfitriones');
    let filasDeAnfitrion = listaAnfitriones.querySelectorAll('.anfitrion').length;

    const nombresDeAnfitriones = () => Array.from(listaAnfitriones.querySelectorAll('input[type=text]'))
        .map((campo) => campo.value.trim())
        .filter((nombre) => nombre !== '');

    // "Carolay", "Carolay y Julián", "Ana, Luis y Marta"
    const enFrase = (nombres) => (nombres.length > 1
        ? nombres.slice(0, -1).join(', ') + ' y ' + nombres[nombres.length - 1]
        : (nombres[0] || ''));

    document.getElementById('agregarAnfitrion').addEventListener('click', () => {
        const fila = document.createElement('div');
        fila.className = 'anfitrion';
        fila.innerHTML = `
            <input type="hidden" name="hosts[${filasDeAnfitrion}][id]" value="">
            <input type="text" name="hosts[${filasDeAnfitrion}][name]" maxlength="120" class="form-control"
                   placeholder="Nombre de quien invita" aria-label="Nombre del anfitrión">
            <button type="button" class="btn btn-danger btn-sm quitarAnfitrion" aria-label="Quitar anfitrión">
                <i class="bi bi-x-lg"></i>
            </button>`;
        filasDeAnfitrion += 1;
        listaAnfitriones.append(fila);
        fila.querySelector('input[type=text]').focus();
    });

    listaAnfitriones.addEventListener('click', async (evento) => {
        const quitar = evento.target.closest('.quitarAnfitrion');
        if (quitar) {
            const fila = quitar.closest('.anfitrion');
            // Quitar a alguien que ya estaba guardado deja a sus invitados sin anfitrión: se avisa
            if (fila.querySelector('input[type=hidden]').value !== '') {
                const respuesta = await Swal.fire({
                    title: '¿Quitar a este anfitrión?',
                    text: 'Al guardar, sus invitados quedarán sin anfitrión y habrá que asignarles otro. También se desconecta su WhatsApp.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, quitar',
                    cancelButtonText: 'Cancelar',
                });
                if (!respuesta.isConfirmed) return;
            }
            fila.remove();
            pintar();
            return;
        }

        const conectar = evento.target.closest('[data-conectar]');
        if (conectar) window.EventosWhatsApp.abrirLinea(Number(conectar.dataset.conectar), conectar.dataset.nombre);
    });
    listaAnfitriones.addEventListener('input', () => pintar());

    // Estado del WhatsApp de los anfitriones ya guardados
    document.addEventListener('whatsapp:lineas', (evento) => {
        const lineas = new Map((evento.detail.lines || []).map((l) => [String(l.host_id), l]));
        listaAnfitriones.querySelectorAll('.conexion').forEach((chip) => {
            const linea = lineas.get(chip.dataset.anfitrion);
            const estado = linea ? linea.state : (evento.detail.available === false ? 'error' : 'apagado');
            chip.dataset.estado = estado;
            chip.textContent = estado === 'listo' ? 'WhatsApp conectado'
                : estado === 'apagado' ? 'WhatsApp sin conectar'
                : estado === 'error' ? 'WhatsApp no disponible' : 'Vinculando…';
            const boton = listaAnfitriones.querySelector(`[data-conectar="${chip.dataset.anfitrion}"]`);
            if (boton) boton.hidden = estado === 'listo';
        });
    });

    /* ---------- Fecha y hora como las escribe la app al enviar ---------- */

    const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    // "domingo 14 de marzo de 2027" (sin el año cuando acompaña a un momento del programa)
    function fechaLarga(iso, conAnio = true) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        if (!m) return '';
        const [, a, mes, d] = m.map(Number);
        const texto = `${DIAS[new Date(a, mes - 1, d).getDay()]} ${d} de ${MESES[mes - 1]}`;
        return conAnio ? `${texto} de ${a}` : texto;
    }

    // "3:00 p. m."
    function horaCorta(hhmm) {
        const m = /^(\d{2}):(\d{2})/.exec(hhmm || '');
        if (!m) return '';
        const h = Number(m[1]);
        return `${h % 12 === 0 ? 12 : h % 12}:${m[2]} ${h < 12 ? 'a. m.' : 'p. m.'}`;
    }

    const sinTildes = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    /* ---------- Programa: uno o varios momentos, cada uno con su hora y su lugar ---------- */

    const listaMomentos = document.getElementById('listaMomentos');
    const plantillaMomento = document.getElementById('plantillaMomento');
    const agregarMomento = document.getElementById('agregarMomento');
    const tituloPrograma = document.getElementById('tituloPrograma');
    const NOMBRE_UNICO = @json(\App\Models\Moment::DEFAULT_NAME);
    const MAXIMO_DE_MOMENTOS = 8;
    let siguienteMomento = @json($siguienteMomento);
    // Al crear, el programa se propone solo según el nombre del evento hasta que alguien lo cambia a mano
    let programaTocado = !esNuevo || @json(old('moments') !== null);

    const filasDeMomento = () => Array.from(listaMomentos.querySelectorAll('.momento'));
    const campo = (fila, nombre) => fila.querySelector(`[data-campo="${nombre}"]`);
    const hayVarios = () => filasDeMomento().length > 1;
    const sinLlenar = (fila) => ['time', 'place', 'address'].every((nombre) => campo(fila, nombre).value.trim() === '');

    function nuevoMomento(nombre = '') {
        listaMomentos.insertAdjacentHTML('beforeend', plantillaMomento.innerHTML.replaceAll('__I__', String(siguienteMomento)));
        siguienteMomento += 1;
        const fila = listaMomentos.lastElementChild;
        campo(fila, 'name').value = nombre;
        return fila;
    }

    // Con un solo momento el formulario se ve como siempre: hora, lugar y dirección
    function acomodarPrograma() {
        const varios = hayVarios();
        listaMomentos.classList.toggle('solo', !varios);
        tituloPrograma.classList.toggle('visually-hidden', !varios);
        agregarMomento.hidden = filasDeMomento().length >= MAXIMO_DE_MOMENTOS;
    }

    // Los momentos como quedarán guardados: ordenados por día y hora
    function momentos() {
        return filasDeMomento()
            .map((fila, orden) => {
                const otroDia = !fila.querySelector('.momento__otro-dia').hidden && campo(fila, 'date').value;
                return {
                    nombre: campo(fila, 'name').value.trim() || NOMBRE_UNICO,
                    hora: campo(fila, 'time').value,
                    dia: otroDia || dia.value,
                    lugar: campo(fila, 'place').value.trim(),
                    direccion: campo(fila, 'address').value.trim(),
                    orden,
                };
            })
            .sort((a, b) => `${a.dia}T${a.hora || '99'}`.localeCompare(`${b.dia}T${b.hora || '99'}`) || a.orden - b.orden);
    }

    // El emoji que acompaña a cada momento (el mismo criterio que usa la app al enviar)
    function emojiPara(nombre) {
        if (/^\s*\p{Extended_Pictographic}/u.test(nombre)) return '';
        const texto = sinTildes(nombre);
        if (/grado|graduacion/.test(texto)) return '🎓';
        if (/civil|notaria/.test(texto)) return '💍';
        if (/ceremonia|misa|iglesia|eucarist|bautizo|bautismo|templo|culto|parroquia|capilla/.test(texto)) return '⛪';
        if (/recepcion|brindis|coctel/.test(texto)) return '🥂';
        if (/almuerzo|cena|comida|desayuno|banquete/.test(texto)) return '🍽️';
        if (/fiesta|celebracion|baile|rumba|festejo/.test(texto)) return '🎉';
        return '📍';
    }

    // El programa escrito como llega por WhatsApp
    function programaEscrito(lista) {
        const diaDelEvento = lista[0] ? lista[0].dia : '';
        return lista.map((momento) => {
            let cuando = horaCorta(momento.hora) || '(la hora)';
            if (momento.dia && momento.dia !== diaDelEvento) cuando = `${fechaLarga(momento.dia, false)}, ${cuando}`;
            const titulo = `${emojiPara(momento.nombre)} *${momento.nombre}*`.trim() + ` · ${cuando}`;
            const sitio = [momento.lugar || '(el lugar)', momento.direccion].filter(Boolean).join(', ');
            return `${titulo}\n${sitio}`;
        }).join('\n\n');
    }

    // Eventos que suelen tener dos momentos en sitios distintos
    const PROGRAMAS = [
        { si: /aniversario|despedida/, momentos: [NOMBRE_UNICO] },
        { si: /boda|matrimonio|nos casamos|casamiento/, momentos: ['Ceremonia', 'Recepción'] },
        { si: /bautizo|bautismo/, momentos: ['Ceremonia', 'Celebración'] },
        { si: /comunion|confirmacion/, momentos: ['Misa', 'Celebración'] },
        { si: /quince|15 anos|xv anos/, momentos: ['Misa', 'Fiesta'] },
        { si: /grado|graduacion/, momentos: ['Ceremonia de grado', 'Celebración'] },
    ];

    function proponerPrograma() {
        if (programaTocado) return;
        const nombre = sinTildes(titulo.value);
        const propuesta = (PROGRAMAS.find((p) => p.si.test(nombre)) || { momentos: [NOMBRE_UNICO] }).momentos;

        // Si sobran momentos se quitan desde el final, pero nunca uno que ya tenga datos
        let filas = filasDeMomento();
        while (filas.length > propuesta.length && sinLlenar(filas[filas.length - 1])) {
            filas.pop().remove();
        }
        while (filasDeMomento().length < propuesta.length) nuevoMomento();
        filasDeMomento().forEach((fila, i) => {
            if (i < propuesta.length) campo(fila, 'name').value = propuesta[i];
        });
        acomodarPrograma();
    }

    // El mensaje sugerido cambia según haya uno o varios momentos
    function programaCambio() {
        acomodarPrograma();
        if (ultimaSugerencia !== null && esSugerido()) ponerSugerencia();
        else pintar();
    }

    agregarMomento.addEventListener('click', () => {
        programaTocado = true;
        const fila = nuevoMomento();
        programaCambio();
        campo(fila, 'name').focus();
    });

    listaMomentos.addEventListener('click', (evento) => {
        const fila = evento.target.closest('.momento');
        if (!fila) return;

        if (evento.target.closest('.quitarMomento')) {
            programaTocado = true;
            fila.remove();
            programaCambio();
        } else if (evento.target.closest('.otroDia')) {
            evento.target.closest('.otroDia').hidden = true;
            fila.querySelector('.momento__otro-dia').hidden = false;
            campo(fila, 'date').value = campo(fila, 'date').value || dia.value;
            campo(fila, 'date').focus();
            pintar();
        } else if (evento.target.closest('.mismoDia')) {
            campo(fila, 'date').value = '';
            fila.querySelector('.momento__otro-dia').hidden = true;
            fila.querySelector('.otroDia').hidden = false;
            pintar();
        }
    });

    listaMomentos.addEventListener('input', (evento) => {
        if (evento.target.dataset.campo === 'name') programaTocado = true;
        pintar();
    });

    /* ---------- Vista previa con el formato de WhatsApp ---------- */

    const escapar = (t) => t.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // *negrita*, _cursiva_, ~tachado~ y `código`: como en WhatsApp, la marca debe
    // ir pegada al texto y no en medio de una palabra.
    function formatoEnLinea(html) {
        const marca = (signo, etiquetaHtml) => {
            const s = signo === '*' ? '\\*' : signo;
            const patron = new RegExp(`(^|[^\\p{L}\\p{N}${s}])${s}([^\\s${s}](?:[^${s}\\n]*?[^\\s${s}])?)${s}(?![\\p{L}\\p{N}${s}])`, 'gu');
            html = html.replace(patron, `$1<${etiquetaHtml}>$2</${etiquetaHtml}>`);
        };
        html = html.replace(/`([^`\n]+)`/g, '<code>$1</code>');
        marca('*', 'strong');
        marca('_', 'em');
        marca('~', 's');
        return html;
    }

    function comoWhatsApp(texto) {
        // Los enlaces y los bloques ```monoespaciados``` se apartan para no tocarlos
        const guardados = [];
        const apartar = (html) => `\u0000${guardados.push(html) - 1}\u0000`;

        let html = escapar(texto)
            .replace(/```([\s\S]+?)```/g, (_, dentro) => apartar(`<code>${dentro}</code>`))
            .replace(/https?:\/\/[^\s<]+/g, (url) => apartar(`<span class="vista-previa__enlace">${url}</span>`));

        html = formatoEnLinea(html);
        return html.replace(/\u0000(\d+)\u0000/g, (_, i) => guardados[Number(i)]);
    }

    // El cuadro crece con el mensaje para que se vea completo
    function ajustarAlto() {
        mensaje.style.height = 'auto';
        mensaje.style.height = Math.min(mensaje.scrollHeight + 2, 480) + 'px';
    }

    function pintar() {
        const plantilla = mensaje.value.trim();
        ajustarAlto();

        if (plantilla === '') {
            burbuja.hidden = true;
            burbuja.replaceChildren();
            nota.textContent = 'Cuando escribas el mensaje, aquí verás cómo le llega a un invitado.';
            return;
        }

        // La fecha, la hora y el lugar del evento son los del primer momento del programa
        const programa = momentos();
        const primero = programa[0];
        const texto = plantilla
            .replaceAll(E.nombres, ejemplo.nombres)
            .replaceAll(E.evento, titulo.value.trim() || 'tu evento')
            .replaceAll(E.fecha, fechaLarga(primero.dia) || '(la fecha)')
            .replaceAll(E.hora, horaCorta(primero.hora) || '(la hora)')
            .replaceAll(E.lugar, primero.lugar || '(el lugar)')
            .replaceAll(E.programa, programaEscrito(programa))
            .replaceAll(E.enlace, ejemplo.enlace)
            .replaceAll(E.anfitriones, enFrase(nombresDeAnfitriones()) || '(los anfitriones)')
            .replaceAll(E.anfitrion, nombresDeAnfitriones()[0] || '(el anfitrión)');

        burbuja.hidden = false;
        burbuja.innerHTML = comoWhatsApp(texto);
        if (!plantilla.includes(E.enlace)) {
            nota.textContent = 'Tu mensaje no tiene el enlace: sin él, el invitado no podrá confirmar. Usa «Enlace» en Insertar.';
        } else if (programa.length > 1 && !plantilla.includes(E.programa)) {
            nota.textContent = 'Tu mensaje solo muestra la hora y el lugar del primer momento. Usa «Programa» en Insertar para que salgan todos.';
        } else {
            nota.textContent = 'Los nombres y el enlace son de ejemplo; cada invitado recibe los suyos.';
        }
    }

    /* ---------- Escribir en el mensaje ---------- */

    function avisarCambio() {
        mensaje.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function insertar(texto) {
        const inicio = mensaje.selectionStart ?? mensaje.value.length;
        const fin = mensaje.selectionEnd ?? mensaje.value.length;
        mensaje.setRangeText(texto, inicio, fin, 'end');
        mensaje.focus();
        avisarCambio();
    }

    // Negrita, cursiva, tachado y monoespaciado: envuelve lo seleccionado
    function envolver(marca) {
        const inicio = mensaje.selectionStart;
        const fin = mensaje.selectionEnd;
        const seleccion = mensaje.value.slice(inicio, fin);

        if (seleccion.trim() === '') {
            mensaje.setRangeText(marca + marca, inicio, fin, 'end');
            const cursor = inicio + marca.length;
            mensaje.setSelectionRange(cursor, cursor);
        } else {
            // WhatsApp no aplica el formato si la marca queda separada por espacios
            const antes = seleccion.length - seleccion.trimStart().length;
            const despues = seleccion.length - seleccion.trimEnd().length;
            const centro = seleccion.slice(antes, seleccion.length - despues);
            const nuevo = seleccion.slice(0, antes) + marca + centro + marca + seleccion.slice(seleccion.length - despues);
            mensaje.setRangeText(nuevo, inicio, fin, 'select');
        }
        mensaje.focus();
        avisarCambio();
    }

    document.querySelectorAll('[data-insertar]').forEach((boton) => {
        boton.addEventListener('click', () => insertar(boton.dataset.insertar));
    });
    document.querySelectorAll('[data-formato]').forEach((boton) => {
        boton.addEventListener('click', () => envolver(boton.dataset.formato));
    });

    /* ---------- Emojis ---------- */

    const EMOJIS = [
        ['Celebración', '🎉 🥳 🎊 🎈 🎁 🎂 🍰 🥂 🍾 🎶 💃 🕺 ✨ 🌟 🎀 🪅'],
        ['Cariño', '💙 💗 💛 💚 🤍 ❤️ 💜 🧡 💞 😍 🥰 🤗 😊 😄 😉 🙌'],
        ['Bebé y familia', '👶 🍼 🧸 🐣 👼 🤰 👨‍👩‍👧 👨‍👩‍👦 👵 👴 👧 👦 🎓 👑 💍 👰'],
        ['Fecha y lugar', '📅 🗓️ ⏰ 🕒 📍 🏡 ⛪ 🌳 🚗 📩 💌 👉 👇 ✅ 🙏 📞'],
    ];

    EMOJIS.forEach(([grupo, lista]) => {
        const nombre = document.createElement('p');
        nombre.className = 'emojis__grupo';
        nombre.textContent = grupo;
        const fila = document.createElement('div');
        fila.className = 'emojis__lista';
        lista.split(' ').forEach((emoji) => {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'emojis__emoji';
            boton.textContent = emoji;
            boton.setAttribute('aria-label', `Insertar ${emoji}`);
            boton.addEventListener('click', () => insertar(emoji));
            fila.append(boton);
        });
        panelEmojis.append(nombre, fila);
    });

    function mostrarEmojis(visible) {
        panelEmojis.hidden = !visible;
        abrirEmojis.setAttribute('aria-expanded', String(visible));
    }
    abrirEmojis.addEventListener('click', () => mostrarEmojis(panelEmojis.hidden));
    document.addEventListener('click', (evento) => {
        if (!panelEmojis.hidden && !evento.target.closest('.editor__emojis')) mostrarEmojis(false);
    });
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !panelEmojis.hidden) {
            mostrarEmojis(false);
            abrirEmojis.focus();
        }
    });

    /* ---------- Mensaje sugerido según el nombre del evento ---------- */

    // Cada tipo de evento tiene su tono. Los textos no dicen "te" ni "los":
    // sirven igual para un invitado que para varios.
    const TIPOS = [
        { si: /baby\s*-?\s*shower|babyshower|bienvenida.*bebe/, emojis: ['👶💙', '🍼✨'], frases: ['¡Viene en camino una gran alegría y queremos celebrarla juntos!', 'Con mucha ilusión esperamos este día para compartirlo.'] },
        { si: /revelacion|gender\s*reveal|nino o nina/, emojis: ['💙💗', '🎈✨'], frases: ['¿Niño o niña? ¡Lo descubrimos juntos!', 'Llegó el momento de la gran sorpresa y queremos vivirla en buena compañía.'] },
        { si: /quince|15 anos|xv anos/, emojis: ['👑✨', '💃🌟'], frases: ['Llegó una noche muy especial y queremos vivirla juntos.', 'Los quince se celebran una sola vez, y será un gusto compartirlos.'] },
        { si: /boda|matrimonio|nos casamos|casamiento/, emojis: ['💍🤍', '👰🥂'], frases: ['¡Nos casamos! Y queremos compartir ese día con las personas que más queremos.', 'Con mucha alegría compartimos la fecha de nuestra boda.'] },
        { si: /aniversario|bodas de (oro|plata)/, emojis: ['🥂💞', '🎉✨'], frases: ['Hay mucho que celebrar y queremos hacerlo en buena compañía.', 'Un año más juntos merece un brindis.'] },
        { si: /grado|graduacion/, emojis: ['🎓🎉', '🙌✨'], frases: ['¡Meta cumplida! Queremos celebrar este logro juntos.', 'Después de tanto esfuerzo, llegó el momento de celebrar.'] },
        { si: /bautizo|bautismo/, emojis: ['👼🤍', '🙏✨'], frases: ['Con mucha alegría celebramos este día tan especial.', 'Será un día de bendición y queremos compartirlo.'] },
        { si: /comunion|confirmacion/, emojis: ['🙏✨', '🤍🌟'], frases: ['Con mucha alegría celebramos este paso tan importante.', 'Será un día muy especial y queremos compartirlo.'] },
        { si: /despedida/, emojis: ['🥂🎉', '💃✨'], frases: ['Antes del gran día, ¡hay que celebrar!', 'Una despedida así se vive en buena compañía.'] },
        { si: /navidad|novena|fin de ano|ano nuevo|amigo secreto/, emojis: ['🎄✨', '🎁🌟'], frases: ['Llegó la época más linda del año para compartir.', 'Entre luces, buena comida y buena compañía, celebremos juntos.'] },
        { si: /inauguracion|casa nueva|open house|estrenamos/, emojis: ['🏡🎉', '🥂✨'], frases: ['¡Estrenamos! Y queremos compartir este nuevo comienzo.', 'Hay un nuevo comienzo que celebrar en buena compañía.'] },
        { si: /cumple|anos|birthday/, emojis: ['🎂🎉', '🥳🎈'], frases: ['¡Hay cumpleaños! Y la celebración no está completa sin buena compañía.', 'Un año más para celebrar, y qué mejor que hacerlo juntos.'] },
    ];
    const GENERAL = { emojis: ['🎉✨', '🥳🙌'], frases: ['Queremos compartir un momento muy especial en buena compañía.', 'Hay un plan que no está completo sin buena compañía.'] };

    function sugerencias() {
        const nombre = sinTildes(titulo.value);
        const tipo = TIPOS.find((t) => t.si.test(nombre)) || GENERAL;
        const [e1, e2] = tipo.emojis;
        const [f1, f2] = tipo.frases;

        // Con varios momentos el mensaje lleva el programa completo en vez de una sola hora y un solo lugar
        if (hayVarios()) {
            return [
                `Hola ${E.nombres} ${e1}\n\n${f1}\nEsta es la invitación a *${E.evento}*.\n\n📅 ${E.fecha}\n\n${E.programa}\n\nPara confirmar asistencia:\n${E.enlace}\n\nCon cariño,\n${E.anfitriones}`,
                `¡Hola ${E.nombres}! ${e2}\n\n${f2}\n*${E.evento}* será el ${E.fecha}.\n\n${E.programa}\n\nConfirmación de asistencia aquí 👇\n${E.enlace}\n\nUn abrazo,\n${E.anfitriones}`,
                `Hola ${E.nombres} ${e1} Hay invitación a *${E.evento}*, el ${E.fecha}.\n\n${E.programa}\n\nPara confirmar: ${E.enlace}\n— ${E.anfitriones}`,
            ];
        }

        return [
            `Hola ${E.nombres} ${e1}\n\n${f1}\nEsta es la invitación a *${E.evento}*.\n\n📅 ${E.fecha}\n⏰ ${E.hora}\n📍 ${E.lugar}\n\nPara confirmar asistencia:\n${E.enlace}\n\nCon cariño,\n${E.anfitriones}`,
            `¡Hola ${E.nombres}! ${e2}\n\n${f2}\n*${E.evento}* será el ${E.fecha}, ${E.hora}, en ${E.lugar}.\n\nConfirmación de asistencia aquí 👇\n${E.enlace}\n\nUn abrazo,\n${E.anfitriones}`,
            `Hola ${E.nombres} ${e1} Hay invitación a *${E.evento}*: ${E.fecha}, ${E.hora}, en ${E.lugar}.\nPara confirmar: ${E.enlace}\n— ${E.anfitriones}`,
        ];
    }

    let variante = 0;
    let ultimaSugerencia = null;

    function ponerSugerencia() {
        const opciones = sugerencias();
        ultimaSugerencia = opciones[variante % opciones.length];
        mensaje.value = ultimaSugerencia;
        sugerirTexto.textContent = 'Otra sugerencia';
        pintar();
    }

    // Mientras nadie haya escrito el mensaje a mano, se propone uno acorde al nombre
    const esSugerido = () => mensaje.value.trim() === '' || mensaje.value === ultimaSugerencia;

    titulo.addEventListener('input', () => {
        const escrito = titulo.value.trim().length >= 3;
        if (escrito) proponerPrograma();
        if (escrito && esSugerido() && (ultimaSugerencia !== null || esNuevo)) ponerSugerencia();
    });

    sugerir.addEventListener('click', async () => {
        if (!esSugerido()) {
            const respuesta = await Swal.fire({
                title: '¿Cambiar el mensaje?',
                text: 'Se reemplaza lo que escribiste por un mensaje sugerido.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, cambiarlo',
                cancelButtonText: 'Dejar el mío',
            });
            if (!respuesta.isConfirmed) return;
        } else if (ultimaSugerencia !== null) {
            variante += 1;
        }
        ponerSugerencia();
        mensaje.focus();
    });

    mensaje.addEventListener('input', () => {
        if (mensaje.value !== ultimaSugerencia) sugerirTexto.textContent = 'Sugerir mensaje';
        pintar();
    });
    [titulo, dia].forEach((entrada) => entrada.addEventListener('input', pintar));

    acomodarPrograma();

    // Al crear, si ya hay nombre (por ejemplo al volver con un error) y no hay mensaje, se propone uno
    if (esNuevo && mensaje.value.trim() === '' && titulo.value.trim().length >= 3) {
        proponerPrograma();
        ponerSugerencia();
    } else {
        pintar();
    }
})();

/* Adjunto: se revisa el peso antes de enviar y se avisa que la subida puede tardar */
(function () {
    const campo = document.getElementById('attachment');
    const error = document.getElementById('adjuntoError');
    const boton = document.getElementById('guardarEvento');
    const formulario = campo.form;
    const maximo = Number(campo.dataset.maximo) * 1048576;

    function revisar() {
        const archivo = campo.files[0];
        const pesado = !!archivo && archivo.size > maximo;
        campo.classList.toggle('is-invalid', pesado);
        error.classList.toggle('d-block', pesado);
        error.textContent = pesado
            ? `Ese archivo pesa ${(archivo.size / 1048576).toFixed(0)} MB y el máximo es ${campo.dataset.maximo} MB.`
            : '';
        return !pesado;
    }

    campo.addEventListener('change', revisar);
    formulario.addEventListener('submit', (evento) => {
        if (!revisar()) {
            evento.preventDefault();
            campo.scrollIntoView({ block: 'center' });
            return;
        }
        if (campo.files[0] && !evento.defaultPrevented) {
            boton.disabled = true;
            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Subiendo el archivo…';
        }
    });
})();
</script>
@endpush
