@extends('layouts.app')

@section('titulo', 'Enviar invitaciones')

@section('content')
<div class="pagina">
    <header class="encabezado">
        <div>
            <h1 class="encabezado__titulo">Enviar invitaciones</h1>
            <p class="encabezado__texto">Elige un evento para ver a quién le llegó la invitación y enviar las que faltan.</p>
        </div>
    </header>

    {{-- Sin WhatsApp conectado se puede consultar y enviar por correo, pero no por WhatsApp --}}
    <div class="alert alert-warning d-none flex-wrap align-items-center justify-content-between gap-2" id="avisoWhatsapp" role="status">
        <span><i class="bi bi-whatsapp me-1"></i>WhatsApp no está conectado. Conéctalo para enviar las invitaciones por ese canal.</span>
        <button type="button" class="btn btn-primary btn-sm" id="avisoWhatsappBoton">Conectar WhatsApp</button>
    </div>

    {{-- Evento --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-8 col-lg-6">
                    <label for="event_id" class="form-label">Evento</label>
                    <select id="event_id" class="form-select">
                        <option value="">Selecciona un evento</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}">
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

    {{-- Invitados del evento y estado de su invitación --}}
    <div id="invitations-section" class="card" hidden>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3" id="resumen"></div>

            <div class="table-responsive">
                <table id="tablaInvitaciones" class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Invitado</th>
                            <th>Invitación</th>
                            <th>Asistencia</th>
                            <th>Celular</th>
                            <th>Correo</th>
                            <th>Canal</th>
                            <th>Actualizado</th>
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
                        <label for="mediaSelect" class="form-label">Adjunto de WhatsApp</label>
                        <select name="media" id="mediaSelect" class="form-select">
                            <option value="">Sin adjunto</option>
                        </select>
                    </div>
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
            <p class="form-text mb-0 mt-2">«Enviar a quienes faltan» solo incluye a quienes aparecen como <b>Sin enviar</b>; nadie recibe la invitación dos veces.</p>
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
    };
    const jsonHeaders = { 'Accept': 'application/json' };

    const selector = document.getElementById('event_id');
    const actualizar = document.getElementById('loadInvitations');
    const lista = document.getElementById('invitation-list');
    const seccion = document.getElementById('invitations-section');
    const sinEvento = document.getElementById('sinEvento');
    const resumen = document.getElementById('resumen');
    const reenviar = document.getElementById('resendFailedForm');
    const aviso = document.getElementById('avisoWhatsapp');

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

    /* === CONSULTAR INVITACIONES === */
    async function cargar() {
        const eventId = selector.value;
        actualizar.disabled = !eventId;
        seccion.hidden = !eventId;
        sinEvento.hidden = !!eventId;
        if (!eventId) return;

        document.getElementById('form_event_id').value = eventId;
        document.getElementById('form_event_id_failed').value = eventId;
        lista.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Cargando…</td></tr>';

        try {
            const res = await fetch(urls.guests.replace('__ID__', eventId), { headers: jsonHeaders });
            if (!res.ok) throw new Error('El servidor respondió ' + res.status);
            const invitados = await res.json();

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
                        <td>${esc(inv.phone) || '—'}</td>
                        <td>${esc(inv.email) || '—'}</td>
                        <td>${textos.canal[inv.invitation?.channel] ?? '—'}</td>
                        <td class="text-muted text-nowrap">${esc(inv.invitation?.updated_at) || '—'}</td>
                    </tr>`;
            }).join('') || '<tr><td colspan="7" class="text-center text-muted py-4">Este evento todavía no tiene invitados.</td></tr>';

            resumen.innerHTML = [
                [`${cuenta.sent} enviadas`, 'bg-success'],
                [`${cuenta.pending} en cola`, 'bg-warning'],
                [`${cuenta.failed} fallaron`, 'bg-danger'],
                [`${cuenta.ninguna} sin enviar`, 'bg-secondary'],
            ].map(etiqueta).join('');

            mostrar(reenviar, cuenta.failed > 0);
        } catch (error) {
            lista.innerHTML = `<tr><td colspan="7" class="text-center text-danger py-4">No se pudieron cargar las invitaciones. ${esc(error.message)}</td></tr>`;
        }
    }

    selector.addEventListener('change', cargar);
    actualizar.addEventListener('click', cargar);

    /* === WHATSAPP: la conexión se maneja desde la barra superior === */
    document.addEventListener('whatsapp:estado', (evento) => {
        mostrar(aviso, !['conectado', 'consultando'].includes(evento.detail.estado));
    });
    document.getElementById('avisoWhatsappBoton').addEventListener('click', () => window.EventosWhatsApp.abrir());

    // Devuelve true (y avisa) si el envío necesita WhatsApp y no está conectado
    function faltaWhatsApp(channel) {
        if (channel === 'email' || window.EventosWhatsApp.estado() === 'conectado') return false;

        Swal.fire({
            icon: 'info',
            title: 'Conecta WhatsApp primero',
            text: 'Para enviar por WhatsApp necesitas vincular un número.',
            showCancelButton: true,
            confirmButtonText: 'Conectar WhatsApp',
            cancelButtonText: 'Cancelar',
        }).then((respuesta) => {
            if (respuesta.isConfirmed) window.EventosWhatsApp.abrir();
        });
        return true;
    }

    /* Resumen que se muestra al terminar un envío */
    function resumenEnvio(data) {
        let html = '';
        if (data.queued) {
            html += `<p><b>En cola de WhatsApp:</b> ${data.queued}</p>
                     <p class="small text-muted">Salen una por una, con pausa entre mensajes. Pulsa <b>Actualizar</b> para ver el avance.</p>`;
        }
        if (data.sent || data.failed) {
            html += `<p><b>Enviadas por correo:</b> ${data.sent}</p>
                     <p><b>Fallidas:</b> ${data.failed}</p>`;
        }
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
                Swal.fire({ icon: 'success', title: 'Listo', html: resumenEnvio(data) }).then(cargar);
            } else {
                Swal.fire('No se pudo enviar', data.message || 'Hubo un problema en el envío.', 'error');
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
        if (faltaWhatsApp(channel)) return;

        enviar(channel === 'whatsapp' ? urls.sendWhatsApp : urls.send, formData, 'Enviando invitaciones…');
    });

    /* === REENVIAR FALLIDAS === */
    reenviar.addEventListener('submit', (evento) => {
        evento.preventDefault();
        const formData = new FormData(evento.target);
        formData.set('media', document.getElementById('mediaSelect').value);
        if (faltaWhatsApp(formData.get('channel'))) return;

        enviar(urls.send, formData, 'Reenviando las que fallaron…');
    });

    /* Llena la lista de adjuntos con los archivos de la carpeta de medios del API */
    (async function () {
        const select = document.getElementById('mediaSelect');
        try {
            const response = await fetch(urls.media, { headers: jsonHeaders });
            const data = await response.json();
            (data.files ?? []).forEach((file) => {
                const option = document.createElement('option');
                option.value = file.name;
                option.textContent = `${file.name} (${file.sizeMB} MB)`;
                select.appendChild(option);
            });
        } catch (error) {
            // Sin la lista se puede enviar igual, solo texto.
        }
    })();
})();
</script>
@endpush
@endsection
