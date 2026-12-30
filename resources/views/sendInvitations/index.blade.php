@extends('layouts.app')

@section('titulo', 'Enviar invitaciones')

@section('content')
<div class="pagina">
    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">Enviar invitaciones</h1>
            <p class="encabezado__texto">Cada invitación sale desde el WhatsApp del anfitrión que invita. Elige un evento para ver cómo va y enviar las que faltan.</p>
        </div>
    </header>

    {{-- Evento --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-8 col-lg-6">
                    <label for="event_id" class="form-label">Evento</label>
                    <select id="event_id" class="form-select">
                        <option value="">Selecciona un evento</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" data-editar="{{ route('events.edit', $event->id) }}#anfitriones">
                                {{ $event->title }} ({{ $event->event_date->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 col-lg-6 d-flex justify-content-md-end">
                    <button type="button" id="loadInvitations" class="btn btn-secondary" disabled>
                        <i class="bi bi-arrow-clockwise me-1"></i>Actualizar
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Anfitriones del evento y el WhatsApp de cada uno --}}
    <div class="card mb-3" id="tarjetaAnfitriones" hidden>
        <div class="card-body">
            <h2 class="seccion__titulo mt-0">Desde qué WhatsApp sale cada invitación</h2>
            <ul class="anfitriones-envio" id="anfitrionesEnvio"></ul>
            <p class="form-text mb-0 mt-3" id="notaAnfitriones"></p>
        </div>
    </div>

    {{-- Invitados del evento y estado de su invitación --}}
    <div id="invitations-section" class="card" hidden>
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap gap-2" id="resumen"></div>
                <span class="small text-muted" id="avance" role="status" hidden></span>
            </div>

            <div class="table-responsive">
                <table id="tablaInvitaciones" class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Invitado</th>
                            <th>Invitación</th>
                            <th>Asistencia</th>
                            <th>Anfitrión</th>
                            <th>Celular</th>
                            <th>Correo</th>
                            <th>Canal</th>
                            <th>Actualizado</th>
                            <th><span class="visually-hidden">Enviar</span></th>
                        </tr>
                    </thead>
                    <tbody id="invitation-list"></tbody>
                </table>
            </div>

            {{-- Envío --}}
            <div class="formulario__pie align-items-end" id="action-buttons">
                <form id="sendAllForm" class="envio d-flex flex-wrap align-items-end gap-2">
                    @csrf
                    <input type="hidden" name="event_id" id="form_event_id">
                    <div>
                        <label for="channelSelect" class="form-label">Enviar por</label>
                        <select name="channel" id="channelSelect" class="form-select">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="email">Correo</option>
                            <option value="both">WhatsApp y correo</option>
                        </select>
                    </div>
                    <div>
                        <label for="hostSelect" class="form-label">Invitados de</label>
                        <select name="host_id" id="hostSelect" class="form-select">
                            <option value="">Todos los anfitriones</option>
                        </select>
                    </div>
                    <div>
                        <label for="mediaSelect" class="form-label">Adjunto de WhatsApp</label>
                        <select name="media" id="mediaSelect" class="form-select">
                            <option value="">Sin adjunto</option>
                        </select>
                    </div>
                    <p class="small text-muted w-100 mb-0 order-last" id="notaAdjunto" role="status" hidden></p>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-send me-1"></i>Enviar a quienes faltan
                    </button>
                </form>

                <form id="resendFailedForm" class="envio d-none flex-wrap align-items-end gap-2 ms-lg-auto">
                    @csrf
                    <input type="hidden" name="event_id" id="form_event_id_failed">
                    <input type="hidden" name="resend_failed" value="1">
                    <div>
                        <label for="channelSelectFailed" class="form-label">Reenviar por</label>
                        <select name="channel" id="channelSelectFailed" class="form-select">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="email">Correo</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-secondary">
                        <i class="bi bi-arrow-repeat me-1"></i>Reenviar las que fallaron
                    </button>
                </form>
            </div>
            <p class="form-text mb-0 mt-2">
                «Enviar a quienes faltan» solo incluye a quienes aparecen como <b>Sin enviar</b>; nadie recibe la invitación dos veces.
                Si cambiaste el mensaje o el adjunto, usa <b>Reenviar</b> en la fila de cada persona.
                <span class="d-none" id="reenviarEnviadasFrase">También puedes
                <button type="button" class="btn btn-link btn-sm p-0 align-baseline" id="reenviarEnviadas">reenviar a todas las que ya la recibieron</button>.</span>
                Si el WhatsApp de un anfitrión no está conectado, sus invitaciones se quedan sin enviar: nunca salen desde otro número.
            </p>
        </div>
    </div>

    <div class="vacio" id="sinEvento">
        <i class="bi bi-envelope-paper-heart"></i>
        <p>Selecciona un evento para ver sus invitaciones.</p>
    </div>
</div>

@push('scripts')
<script>
(function () {
    /* === RUTAS (las arma Laravel: sirven igual en el PC y en el servidor) === */
    const urls = {
        guests: "{{ route('sendInvitations.getGuestsByEvent', ['event_id' => '__ID__']) }}",
        send: "{{ route('sendInvitations.store') }}",
        sendWhatsApp: "{{ route('send.whatsapp') }}",
        media: "{{ route('whatsapp.media') }}",
        lineas: "{{ route('whatsapp.lines') }}",
    };
    const jsonHeaders = { 'Accept': 'application/json' };

    const selector = document.getElementById('event_id');
    const actualizar = document.getElementById('loadInvitations');
    const lista = document.getElementById('invitation-list');
    const seccion = document.getElementById('invitations-section');
    const sinEvento = document.getElementById('sinEvento');
    const resumen = document.getElementById('resumen');
    const reenviar = document.getElementById('resendFailedForm');
    const reenviarEnviadas = document.getElementById('reenviarEnviadas');
    const reenviarEnviadasFrase = document.getElementById('reenviarEnviadasFrase');
    const tarjetaAnfitriones = document.getElementById('tarjetaAnfitriones');
    const listaAnfitriones = document.getElementById('anfitrionesEnvio');
    const notaAnfitriones = document.getElementById('notaAnfitriones');
    const filtroAnfitrion = document.getElementById('hostSelect');

    let lineas = [];        // anfitriones del evento elegido, con el estado de su WhatsApp
    let invitados = [];
    let servicio = { available: true, message: null };

    const textos = {
        canal: { whatsapp: 'WhatsApp', email: 'Correo', both: 'WhatsApp y correo' },
        invitacion: {
            sent: ['Enviada', 'bg-success'],
            pending: ['En cola', 'bg-warning'],
            failed: ['Falló', 'bg-danger'],
            ninguna: ['Sin enviar', 'bg-secondary'],
        },
        asistencia: {
            confirmed: ['Confirmó', 'bg-success'],
            declined: ['No asiste', 'bg-danger'],
            pending: ['Sin respuesta', 'bg-secondary'],
        },
        linea: {
            listo: 'WhatsApp conectado',
            vinculando: 'Vinculando…',
            qr: 'Esperando que escaneen el código',
            iniciando: 'Abriendo…',
            reiniciando: 'Reiniciando…',
            desconectado: 'Reconectando…',
            apagado: 'WhatsApp sin conectar',
            error: 'No se pudo consultar',
        },
    };

    // Muestra u oculta un bloque que usa flex (en Bootstrap, d-none y d-flex se alternan)
    function mostrar(elemento, visible) {
        elemento.classList.toggle('d-none', !visible);
        elemento.classList.toggle('d-flex', visible);
    }

    // Los nombres vienen de lo que se escribe o se importa: se muestran como texto, nunca como HTML
    function esc(valor) {
        const span = document.createElement('span');
        span.textContent = valor ?? '';
        return span.innerHTML;
    }

    function etiqueta([texto, clase]) {
        return `<span class="badge ${clase}">${texto}</span>`;
    }

    const numeroLegible = (n) => (n ? '+' + n.replace(/^(\d{2})(\d{3})(\d{3})(\d+)$/, '$1 $2 $3 $4') : '');

    /* === ANFITRIONES DEL EVENTO Y SU WHATSAPP === */
    function pintarAnfitriones() {
        const eventId = selector.value;
        tarjetaAnfitriones.hidden = !eventId;
        if (!eventId) return;

        listaAnfitriones.replaceChildren();
        const editar = selector.selectedOptions[0]?.dataset.editar || '#';

        if (!servicio.available) {
            notaAnfitriones.textContent = servicio.message || 'No se pudo consultar el servicio de WhatsApp.';
        } else if (lineas.length === 0) {
            notaAnfitriones.innerHTML = `Este evento todavía no tiene anfitriones, así que no se puede enviar por WhatsApp. <a href="${editar}">Escribe quiénes invitan</a> y deja a cada invitado a nombre de uno.`;
        } else {
            const sinNadie = invitados.filter((i) => !i.host_id).length;
            notaAnfitriones.innerHTML = sinNadie > 0
                ? `<b>${sinNadie} ${sinNadie === 1 ? 'invitado no tiene' : 'invitados no tienen'} anfitrión</b> y no ${sinNadie === 1 ? 'recibirá' : 'recibirán'} la invitación por WhatsApp. Asígnalo en <a href="{{ route('guests.index') }}">Invitados</a>.`
                : 'Todos los invitados tienen anfitrión.';
        }

        lineas.forEach((linea) => {
            const suyos = invitados.filter((i) => i.host_id === linea.host_id).length;
            const li = document.createElement('li');

            const quien = document.createElement('div');
            quien.className = 'anfitriones-envio__quien';
            const nombre = document.createElement('strong');
            nombre.textContent = linea.name;
            const cuantos = document.createElement('span');
            cuantos.textContent = `${suyos} ${suyos === 1 ? 'invitado' : 'invitados'}`;
            quien.append(nombre, cuantos);

            const estado = document.createElement('div');
            estado.className = 'anfitriones-envio__estado';
            const chip = document.createElement('span');
            chip.className = 'conexion';
            chip.dataset.estado = linea.state;
            chip.textContent = linea.connected && linea.number
                ? `Conectado · ${numeroLegible(linea.number)}`
                : (textos.linea[linea.state] || 'WhatsApp sin conectar');
            estado.append(chip);

            if (!linea.connected && linea.state !== 'error') {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'btn btn-primary btn-sm';
                boton.textContent = linea.state === 'apagado' ? 'Conectar WhatsApp' : 'Ver';
                boton.addEventListener('click', () => window.EventosWhatsApp.abrirLinea(linea.host_id, linea.name));
                estado.append(boton);
            }

            li.append(quien, estado);
            listaAnfitriones.append(li);
        });

        // Filtro "Invitados de"
        const elegido = filtroAnfitrion.value;
        filtroAnfitrion.replaceChildren(new Option('Todos los anfitriones', ''));
        lineas.forEach((linea) => filtroAnfitrion.append(new Option(linea.name, linea.host_id)));
        filtroAnfitrion.value = lineas.some((l) => String(l.host_id) === elegido) ? elegido : '';
    }

    async function cargarLineas() {
        const eventId = selector.value;
        if (!eventId) return;
        try {
            const res = await fetch(`${urls.lineas}?event=${encodeURIComponent(eventId)}`, { headers: jsonHeaders });
            const datos = await res.json();
            if (selector.value !== eventId) return;
            lineas = datos.lines || [];
            servicio = { available: datos.available !== false, message: datos.message };
        } catch (error) {
            lineas = [];
            servicio = { available: false, message: 'No se pudo consultar el servicio de WhatsApp.' };
        }
        pintarAnfitriones();
    }

    // Cuando cambia el WhatsApp de alguien (se conectó, se desconectó), se refresca el panel
    document.addEventListener('whatsapp:lineas', () => { if (selector.value) cargarLineas(); });

    /* === CONSULTAR INVITACIONES === */
    // Mientras haya invitaciones en cola, la lista se consulta sola.
    const avance = document.getElementById('avance');
    const SEGUIR_CADA = 4000;
    const SEGUIR_MAXIMO = 30 * 60 * 1000;
    let seguimiento = null;      // temporizador de la siguiente consulta
    let siguiendoDesde = 0;
    let turno = 0;               // descarta respuestas de una consulta anterior

    function dejarDeSeguir() {
        clearTimeout(seguimiento);
        seguimiento = null;
        siguiendoDesde = 0;
        avance.hidden = true;
    }

    function seguir(cuenta) {
        clearTimeout(seguimiento);
        seguimiento = null;

        if (!cuenta.pending) {
            // Se acabó la cola mientras se miraba: se avisa cómo quedó
            if (siguiendoDesde) {
                Swal.fire({
                    toast: true, position: 'top-end', timer: 6000, showConfirmButton: false,
                    icon: cuenta.failed ? 'warning' : 'success',
                    title: cuenta.failed
                        ? `Terminó el envío: ${cuenta.failed} ${cuenta.failed === 1 ? 'falló' : 'fallaron'}`
                        : 'Terminó el envío: salieron todas',
                });
            }
            dejarDeSeguir();
            return;
        }

        if (!siguiendoDesde) siguiendoDesde = Date.now();
        if (Date.now() - siguiendoDesde > SEGUIR_MAXIMO) {
            avance.textContent = 'Sigue habiendo invitaciones en cola. Pulsa «Actualizar» para ver el avance.';
            avance.hidden = false;
            return;
        }

        avance.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>'
            + `Enviando: ${cuenta.pending === 1 ? 'falta 1' : 'faltan ' + cuenta.pending}. Esta lista se actualiza sola.`;
        avance.hidden = false;
        seguimiento = setTimeout(() => cargar(true), SEGUIR_CADA);
    }

    // Con la pestaña oculta no se consulta; al volver, se pone al día
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) { clearTimeout(seguimiento); seguimiento = null; }
        else if (siguiendoDesde && !seguimiento) cargar(true);
    });

    // silencioso: refresca sin borrar la tabla (lo usa el seguimiento de la cola)
    async function cargar(silencioso) {
        silencioso = silencioso === true;
        const miTurno = ++turno;
        if (!silencioso) dejarDeSeguir(); else clearTimeout(seguimiento);
        const eventId = selector.value;
        actualizar.disabled = !eventId;
        seccion.hidden = !eventId;
        sinEvento.hidden = !!eventId;
        tarjetaAnfitriones.hidden = !eventId;
        if (!eventId) return;

        document.getElementById('form_event_id').value = eventId;
        document.getElementById('form_event_id_failed').value = eventId;
        if (!silencioso) lista.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Cargando…</td></tr>';

        try {
            const res = await fetch(urls.guests.replace('__ID__', eventId), { headers: jsonHeaders });
            if (!res.ok) throw new Error('El servidor respondió ' + res.status);
            const datos = await res.json();
            if (miTurno !== turno) return;      // ya hay una consulta más nueva
            invitados = datos;

            const cuenta = { sent: 0, pending: 0, failed: 0, ninguna: 0 };
            lista.innerHTML = invitados.map((inv) => {
                const estado = inv.invitation?.status ?? 'ninguna';
                cuenta[estado] = (cuenta[estado] ?? 0) + 1;
                // Si falló, el motivo queda escrito debajo del estado
                const motivo = estado === 'failed' && inv.invitation?.message
                    ? `<div class="motivo">${esc(inv.invitation.message)}</div>` : '';
                return `
                    <tr>
                        <td class="fw-semibold">${esc(inv.guest_name)}</td>
                        <td>${etiqueta(textos.invitacion[estado] ?? textos.invitacion.ninguna)}${motivo}</td>
                        <td>${etiqueta(textos.asistencia[inv.rsvp] ?? textos.asistencia.pending)}</td>
                        <td>${inv.host ? esc(inv.host) : '<span class="badge bg-warning">Sin anfitrión</span>'}</td>
                        <td>${esc(inv.phone) || '—'}</td>
                        <td>${esc(inv.email) || '—'}</td>
                        <td>${textos.canal[inv.invitation?.channel] ?? '—'}</td>
                        <td class="text-muted text-nowrap">${esc(inv.invitation?.updated_at) || '—'}</td>
                        <td class="text-end text-nowrap">${botonDe(inv, estado)}</td>
                    </tr>`;
            }).join('') || '<tr><td colspan="9" class="text-center text-muted py-4">Este evento todavía no tiene invitados.</td></tr>';

            resumen.innerHTML = [
                [`${cuenta.sent} enviadas`, 'bg-success'],
                [`${cuenta.pending} en cola`, 'bg-warning'],
                [`${cuenta.failed} fallaron`, 'bg-danger'],
                [`${cuenta.ninguna} sin enviar`, 'bg-secondary'],
            ].map(etiqueta).join('');

            mostrar(reenviar, cuenta.failed > 0);
            reenviarEnviadasFrase.classList.toggle('d-none', cuenta.sent === 0);
            seguir(cuenta);
        } catch (error) {
            if (miTurno !== turno) return;
            if (silencioso) {
                // Un tropiezo de red no borra la tabla: se vuelve a intentar
                seguimiento = setTimeout(() => cargar(true), SEGUIR_CADA * 2);
                return;
            }
            invitados = [];
            lista.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">No se pudieron cargar las invitaciones. ${esc(error.message)}</td></tr>`;
        }

        if (!silencioso) {
            cargarAdjuntos(false);
            await cargarLineas();
        }
    }

    selector.addEventListener('change', () => cargar());
    actualizar.addEventListener('click', () => cargar());

    // Antes de enviar por WhatsApp: tiene que haber al menos un anfitrión conectado
    // (entre los elegidos). Devuelve true, y avisa, si no se puede enviar.
    function faltaWhatsApp(channel, hostId) {
        if (channel === 'email') return false;

        const elegidas = hostId ? lineas.filter((l) => String(l.host_id) === String(hostId)) : lineas;
        if (elegidas.some((l) => l.connected)) return false;

        const sinAnfitriones = lineas.length === 0;
        Swal.fire({
            icon: 'info',
            title: sinAnfitriones ? 'Faltan los anfitriones' : 'Conecta el WhatsApp del anfitrión',
            text: sinAnfitriones
                ? 'Escribe en el evento quiénes invitan y deja a cada invitado a nombre de uno.'
                : (elegidas.length === 1
                    ? `El WhatsApp de ${elegidas[0].name} no está conectado.`
                    : 'Ningún anfitrión de este evento tiene su WhatsApp conectado.'),
            showCancelButton: true,
            confirmButtonText: sinAnfitriones ? 'Editar el evento' : 'Conectar WhatsApp',
            cancelButtonText: 'Cancelar',
        }).then((respuesta) => {
            if (!respuesta.isConfirmed) return;
            if (sinAnfitriones) {
                window.location.href = selector.selectedOptions[0]?.dataset.editar || '#';
            } else if (elegidas.length === 1) {
                window.EventosWhatsApp.abrirLinea(elegidas[0].host_id, elegidas[0].name);
            } else {
                window.EventosWhatsApp.abrir();
            }
        });
        return true;
    }

    /* Resumen que se muestra al terminar un envío */
    function resumenEnvio(data) {
        let html = '';
        if (data.queued) {
            html += `<p><b>En cola de WhatsApp:</b> ${data.queued}</p>
                     <p class="small text-muted">Salen una por una desde el número de cada anfitrión, con pausa entre mensajes, para que WhatsApp no lo tome como envío masivo. La lista se actualiza sola y avisa al terminar.</p>`;
        }
        if (data.sent || data.failed) {
            html += `<p><b>Enviadas por correo:</b> ${data.sent}</p>
                     <p><b>Fallidas:</b> ${data.failed}</p>`;
        }
        if (data.warning) html += `<p class="text-danger">${esc(data.warning)}</p>`;
        return html || `<p>${esc(data.message) || 'No había nada por enviar.'}</p>`;
    }

    async function enviar(endpoint, formData, tituloEspera) {
        Swal.fire({
            title: tituloEspera,
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
        });

        try {
            const res = await fetch(endpoint, { method: 'POST', body: formData, headers: jsonHeaders });
            const data = await res.json();

            if (data.success) {
                Swal.fire({ icon: data.warning ? 'warning' : 'success', title: data.warning ? 'Enviado en parte' : 'Listo', html: resumenEnvio(data) }).then(() => cargar());
            } else {
                Swal.fire('No se pudo enviar', data.message || 'Hubo un problema en el envío.', 'error').then(() => cargar());
            }
        } catch (error) {
            Swal.fire('No se pudo enviar', 'No se pudo contactar con el servidor. ' + error.message, 'error');
        }
    }

    /* === ENVÍO DE INVITACIONES === */
    document.getElementById('sendAllForm').addEventListener('submit', (evento) => {
        evento.preventDefault();
        const formData = new FormData(evento.target);
        const channel = formData.get('channel');
        if (faltaWhatsApp(channel, formData.get('host_id'))) return;

        enviar(channel === 'whatsapp' ? urls.sendWhatsApp : urls.send, formData, 'Enviando invitaciones…');
    });

    /* === ENVIAR O REENVIAR A UNA PERSONA, O A TODAS LAS QUE YA LA RECIBIERON === */
    // El botón de cada fila: enviar si falta, reenviar si ya salió o falló
    function botonDe(inv, estado) {
        if (estado === 'pending') return '<span class="text-muted small">En cola</span>';
        const reenvio = estado === 'sent' || estado === 'failed';
        return `<button type="button" class="btn btn-secondary btn-sm" data-enviar="${inv.guest_id}">
                    <i class="bi ${reenvio ? 'bi-arrow-repeat' : 'bi-send'} me-1" aria-hidden="true"></i>${reenvio ? 'Reenviar' : 'Enviar'}
                </button>`;
    }

    function enviarA(ids, tituloEspera) {
        const formData = new FormData(document.getElementById('sendAllForm'));
        formData.delete('host_id');     // la lista ya dice a quiénes
        ids.forEach((id) => formData.append('guest_ids[]', id));
        if (faltaWhatsApp(formData.get('channel'), null)) return;

        enviar(urls.send, formData, tituloEspera);
    }

    lista.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('[data-enviar]');
        if (!boton) return;
        const inv = invitados.find((i) => String(i.guest_id) === boton.dataset.enviar);
        if (!inv) return;

        if (inv.invitation?.status === 'sent') {
            const respuesta = await Swal.fire({
                icon: 'question',
                title: `¿Reenviar a ${inv.guest_name}?`,
                text: 'Ya la recibió. Le llega otra vez, con el mensaje y el adjunto como están ahora.',
                showCancelButton: true, confirmButtonText: 'Reenviar', cancelButtonText: 'Cancelar',
            });
            if (!respuesta.isConfirmed) return;
        }
        enviarA([inv.guest_id], 'Enviando la invitación…');
    });

    reenviarEnviadas.addEventListener('click', async () => {
        const anfitrion = document.getElementById('hostSelect').value;
        const ya = invitados.filter((i) => i.invitation?.status === 'sent' && (!anfitrion || String(i.host_id) === anfitrion));
        if (!ya.length) {
            Swal.fire('Nada por reenviar', 'Con el anfitrión elegido no hay invitaciones enviadas.', 'info');
            return;
        }
        const respuesta = await Swal.fire({
            icon: 'warning',
            title: ya.length === 1 ? '¿Reenviar a 1 persona?' : `¿Reenviar a ${ya.length} personas?`,
            html: 'Ya recibieron la invitación y les llega otra vez, con el mensaje y el adjunto como están ahora.'
                + '<br>Salen una por una, con pausa. Repetir mensajes a muchas personas es lo que más expone un número a que WhatsApp lo bloquee.',
            showCancelButton: true, confirmButtonText: 'Sí, reenviar', cancelButtonText: 'Cancelar',
        });
        if (respuesta.isConfirmed) enviarA(ya.map((i) => i.guest_id), 'Reenviando las invitaciones…');
    });

    /* === REENVIAR FALLIDAS === */
    reenviar.addEventListener('submit', (evento) => {
        evento.preventDefault();
        const formData = new FormData(evento.target);
        formData.set('media', document.getElementById('mediaSelect').value);
        if (faltaWhatsApp(formData.get('channel'), null)) return;

        enviar(urls.send, formData, 'Reenviando las que fallaron…');
    });

    /* === ADJUNTO: el del evento y los copiados a mano al servidor === */
    const selectAdjunto = document.getElementById('mediaSelect');
    const notaAdjunto = document.getElementById('notaAdjunto');
    let esperaAdjunto = null;
    let turnoAdjunto = 0;

    async function cargarAdjuntos(conservar) {
        clearTimeout(esperaAdjunto);
        const miTurno = ++turnoAdjunto;
        const eventId = selector.value;
        if (!eventId) return;

        let data = { files: [] };
        try {
            const response = await fetch(`${urls.media}?event=${encodeURIComponent(eventId)}`, { headers: jsonHeaders });
            data = await response.json();
        } catch (error) {
            // Sin la lista se puede enviar igual, solo texto.
        }
        if (miTurno !== turnoAdjunto) return;

        const elegido = conservar ? selectAdjunto.value : null;
        selectAdjunto.innerHTML = '<option value="">Sin adjunto</option>';
        let propio = null;
        (data.files ?? []).forEach((file) => {
            const option = document.createElement('option');
            option.value = file.name;
            option.disabled = file.state !== 'listo';
            option.textContent = file.event
                ? (file.state === 'listo' ? `El del evento (${file.sizeMB} MB)` : 'El del evento (preparándose…)')
                : `${file.name} (${file.sizeMB} MB)`;
            if (file.event) propio = file;
            selectAdjunto.appendChild(option);
        });

        // Por defecto sale el adjunto del evento; si aún se convierte, se espera a que esté
        if (propio && propio.state === 'listo' && (elegido === null || elegido === '' )) selectAdjunto.value = propio.name;
        else if (elegido && [...selectAdjunto.options].some((o) => o.value === elegido && !o.disabled)) selectAdjunto.value = elegido;

        let nota = '';
        if (propio && propio.state === 'convirtiendo') {
            nota = 'El video del evento se está preparando para que se reproduzca dentro del chat. Queda elegido solo cuando termine.';
            esperaAdjunto = setTimeout(() => cargarAdjuntos(false), 5000);
        } else if (propio && propio.state === 'error') {
            nota = 'El video del evento no se pudo preparar. Vuelve a cargarlo desde «Editar» el evento.';
        } else if (data.event_media && !propio) {
            nota = 'El adjunto del evento no está en el servicio de WhatsApp. Vuelve a cargarlo desde «Editar» el evento.';
        }
        notaAdjunto.textContent = nota;
        notaAdjunto.hidden = !nota;
    }
})();
</script>
@endpush
@endsection
