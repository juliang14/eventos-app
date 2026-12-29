{{--
    WhatsApp de los anfitriones, común a todo el panel.

    Cada anfitrión vincula su propio número, y sus invitados reciben la
    invitación desde ese número (nunca desde el de otro anfitrión).

    - El botón de la barra (#waEstado) resume cuántos anfitriones de los eventos
      que vienen ya están conectados.
    - La ventana lista a los anfitriones con su estado; «Conectar» muestra el QR
      de ese anfitrión y cuenta en qué va la vinculación.
    - Avisa a las demás pantallas con el evento "whatsapp:lineas" y con
      window.EventosWhatsApp (lineas, consultar, abrir, abrirLinea).
--}}
<div class="modal fade" id="modalWhatsapp" tabindex="-1" aria-labelledby="modalWhatsappLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalWhatsappLabel">WhatsApp de los anfitriones</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                {{-- Vista 1: todos los anfitriones --}}
                <div id="waLista">
                    <p class="text-muted">
                        Cada invitación sale desde el WhatsApp del anfitrión que invita. Conecta aquí el número de cada uno.
                    </p>
                    <div id="waAviso" class="alert alert-warning" role="status" hidden></div>
                    <div id="waLineas" aria-live="polite"></div>
                    <p class="qr__detalle" id="waCupo" hidden></p>

                    <details class="wa-general">
                        <summary>Número general (otros sistemas)</summary>
                        <div class="linea">
                            <div class="linea__quien">
                                <strong>Número general</strong>
                                <span id="waGeneralEstado">Sin conectar</span>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" id="waGeneralBoton">Conectar</button>
                        </div>
                        <p class="form-text mb-0">Lo usan otros sistemas del servidor, como n8n. No envía invitaciones.</p>
                    </details>
                </div>

                {{-- Vista 2: vincular el número de un anfitrión --}}
                <div id="waVincular" hidden>
                    <button type="button" class="volver border-0 bg-transparent p-0" id="waVolver">
                        <i class="bi bi-arrow-left"></i>Todos los anfitriones
                    </button>
                    <p class="text-muted">
                        En el celular de <b id="waDe"></b> abre WhatsApp, entra a <b>Dispositivos vinculados</b>, toca
                        <b>Vincular un dispositivo</b> y escanea este código. <span id="waPara"></span>
                    </p>
                    <div class="qr" id="qrContainer" aria-live="polite">
                        <div class="spinner-border text-secondary" role="status" aria-label="Cargando"></div>
                    </div>
                    {{-- Cuánto le queda al código que está en pantalla --}}
                    <div class="qr__vigencia" id="qrVigencia" hidden>
                        <div class="qr__barra"><span id="qrBarra"></span></div>
                        <p id="qrVigenciaTexto" aria-live="off"></p>
                    </div>
                    <p class="qr__detalle" id="qrDetalle" hidden></p>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-primary" id="waNuevoCodigo" hidden>
                    <i class="bi bi-arrow-repeat me-1"></i>Generar un código nuevo
                </button>
                <button type="button" class="btn btn-secondary ms-auto" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
window.EventosWhatsApp = (function () {
    const urls = {
        lineas: "{{ route('whatsapp.lines') }}",
        anfitrion: {
            qr: "{{ route('whatsapp.host.qr', ['host' => '__ID__']) }}",
            restart: "{{ route('whatsapp.host.restart', ['host' => '__ID__']) }}",
            logout: "{{ route('whatsapp.host.logout', ['host' => '__ID__']) }}",
        },
        general: {
            qr: "{{ route('whatsapp.qr') }}",
            restart: "{{ route('whatsapp.restart') }}",
            logout: "{{ route('whatsapp.logout') }}",
        },
        eventos: "{{ route('events.index') }}",
    };
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (id) => document.getElementById(id);
    const boton = $('waEstado');
    const texto = $('waTexto');
    const ventana = $('modalWhatsapp');
    const titulo = $('modalWhatsappLabel');
    const vistaLista = $('waLista');
    const vistaVincular = $('waVincular');
    const cajaLineas = $('waLineas');
    const cajaQr = $('qrContainer');
    const detalle = $('qrDetalle');
    const nuevoCodigo = $('waNuevoCodigo');

    // Lo que dice cada número según su estado en el servicio
    const estados = {
        listo: 'Conectado',
        vinculando: 'Vinculando…',
        qr: 'Esperando que escaneen el código',
        iniciando: 'Abriendo…',
        reiniciando: 'Reiniciando…',
        desconectado: 'Reconectando…',
        apagado: 'Sin conectar',
        error: 'No se pudo consultar',
    };
    // Lo que dice la ventana mientras no hay un código para escanear
    const pasos = {
        iniciando: ['Preparando el código…', 'El servidor está abriendo WhatsApp Web. Suele tardar menos de un minuto.'],
        qr: ['Preparando el código…', ''],
        vinculando: ['Código leído. Vinculando el WhatsApp…', 'Puede tardar un par de minutos. Deja WhatsApp abierto en ese celular.'],
        reiniciando: ['Reiniciando la conexión…', 'En un momento aparece un código nuevo.'],
        desconectado: ['Reconectando…', 'WhatsApp se desconectó; el servidor lo está intentando de nuevo.'],
        apagado: ['Preparando el código…', ''],
    };

    let datos = { available: true, lines: [], general: { state: 'apagado' } };
    let abierta = null;      // el número que se está vinculando: { id (null = general), nombre }
    let reloj = null;
    let pendiente = null;

    const rutasDe = (id) => {
        if (id === null) return urls.general;
        return Object.fromEntries(Object.entries(urls.anfitrion).map(([clave, url]) => [clave, url.replace('__ID__', id)]));
    };
    const numeroLegible = (n) => (n ? '+' + n.replace(/^(\d{2})(\d{3})(\d{3})(\d+)$/, '$1 $2 $3 $4') : '');

    async function pedir(url, opciones) {
        try {
            const respuesta = await fetch(url, { headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }, ...opciones });
            const cuerpo = await respuesta.json();
            if (!respuesta.ok) cuerpo.fallo = true;
            return cuerpo;
        } catch (error) {
            return { fallo: true, connected: false, success: false, message: 'No se pudo contactar el servicio de WhatsApp.' };
        }
    }

    /* ---------- Botón de la barra ---------- */

    function pintarBoton() {
        const lineas = datos.lines || [];
        const conectadas = lineas.filter((l) => l.connected).length;
        let estado = 'consultando';
        let etiqueta = 'WhatsApp';
        let ayuda = 'WhatsApp de los anfitriones.';

        if (!datos.available) {
            estado = 'error'; etiqueta = 'WhatsApp no disponible'; ayuda = datos.message || etiqueta;
        } else if (lineas.length === 0) {
            ayuda = 'Los anfitriones de tus próximos eventos aparecerán aquí para conectar su WhatsApp.';
        } else if (conectadas === lineas.length) {
            estado = 'conectado'; etiqueta = 'WhatsApp conectado';
            ayuda = lineas.length === 1 ? 'El anfitrión ya tiene su WhatsApp conectado.' : `Los ${lineas.length} anfitriones tienen su WhatsApp conectado.`;
        } else if (conectadas > 0) {
            estado = 'vinculando'; etiqueta = `WhatsApp ${conectadas} de ${lineas.length}`;
            ayuda = `Falta conectar ${lineas.length - conectadas} de ${lineas.length} anfitriones.`;
        } else {
            estado = 'desconectado'; etiqueta = 'Conectar WhatsApp';
            ayuda = 'Ningún anfitrión ha conectado su WhatsApp todavía.';
        }

        boton.dataset.estado = estado;
        texto.textContent = etiqueta;
        boton.title = ayuda;
    }

    /* ---------- Lista de anfitriones ---------- */

    function fila(linea) {
        const elemento = document.createElement('div');
        elemento.className = 'linea';

        const quien = document.createElement('div');
        quien.className = 'linea__quien';
        const nombre = document.createElement('strong');
        nombre.textContent = linea.name;
        const estado = document.createElement('span');
        estado.className = linea.connected ? 'linea__ok' : '';
        estado.textContent = linea.connected
            ? `Conectado${linea.number ? ' · ' + numeroLegible(linea.number) : ''}`
            : (estados[linea.state] || 'Sin conectar');
        quien.append(nombre, estado);

        const accion = document.createElement('button');
        accion.type = 'button';
        accion.className = 'btn btn-sm ' + (linea.connected ? 'btn-secondary' : 'btn-primary');
        accion.textContent = linea.connected ? 'Desconectar' : (linea.state === 'apagado' || linea.state === 'error' ? 'Conectar' : 'Ver');
        accion.disabled = linea.state === 'error';
        accion.addEventListener('click', () => (linea.connected
            ? desconectar(linea.host_id, linea.name)
            : vincular(linea.host_id, linea.name)));

        elemento.append(quien, accion);
        return elemento;
    }

    function pintarLista() {
        const lineas = datos.lines || [];
        const aviso = $('waAviso');
        aviso.hidden = datos.available !== false;
        aviso.textContent = datos.message || '';

        cajaLineas.replaceChildren();

        if (lineas.length === 0) {
            const vacio = document.createElement('div');
            vacio.className = 'vacio';
            vacio.innerHTML = '<i class="bi bi-people"></i><p class="vacio__titulo">Todavía no hay anfitriones</p>'
                + '<p>Al crear o editar un evento se escriben sus anfitriones. Después aparecen aquí para conectar su WhatsApp.</p>';
            const enlace = document.createElement('a');
            enlace.href = urls.eventos;
            enlace.className = 'btn btn-secondary btn-sm';
            enlace.textContent = 'Ir a Eventos';
            vacio.append(enlace);
            cajaLineas.append(vacio);
        }

        // Agrupados por evento
        const eventos = new Map();
        lineas.forEach((linea) => {
            if (!eventos.has(linea.event_id)) eventos.set(linea.event_id, { nombre: linea.event, lineas: [] });
            eventos.get(linea.event_id).lineas.push(linea);
        });
        eventos.forEach((evento) => {
            const encabezado = document.createElement('p');
            encabezado.className = 'linea__evento';
            encabezado.textContent = evento.nombre || 'Evento';
            cajaLineas.append(encabezado, ...evento.lineas.map(fila));
        });

        const cupo = $('waCupo');
        cupo.hidden = !datos.max;
        cupo.textContent = datos.max ? `Números abiertos en el servidor: ${datos.open || 0} de ${datos.max}.` : '';

        const general = datos.general || {};
        $('waGeneralEstado').textContent = general.connected
            ? `Conectado${general.number ? ' · ' + numeroLegible(general.number) : ''}`
            : (estados[general.state] || 'Sin conectar');
        $('waGeneralBoton').textContent = general.connected ? 'Desconectar' : 'Conectar';
    }

    // Pregunta a Laravel el estado de todos los anfitriones (y Laravel al servicio)
    async function consultar() {
        const respuesta = await pedir(urls.lineas);
        datos = respuesta.fallo && !respuesta.lines
            ? { available: false, message: respuesta.message || 'No se pudo consultar WhatsApp.', lines: datos.lines || [], general: { state: 'error' } }
            : respuesta;

        pintarBoton();
        if (!vistaLista.hidden) pintarLista();
        document.dispatchEvent(new CustomEvent('whatsapp:lineas', { detail: datos }));

        // Con la ventana cerrada, una vinculación en curso se sigue de lejos
        clearTimeout(pendiente);
        const enCurso = (datos.lines || []).some((l) => ['vinculando', 'qr', 'iniciando', 'reiniciando'].includes(l.state));
        if (enCurso && !reloj) pendiente = setTimeout(consultar, 10000);

        return datos;
    }

    /* ---------- Vincular un número ---------- */

    function aviso(tituloDelAviso, nota, clase) {
        const caja = document.createElement('div');
        caja.className = 'qr__aviso';

        if (clase === 'espera') {
            const giro = document.createElement('div');
            giro.className = 'spinner-border text-secondary';
            giro.setAttribute('role', 'status');
            giro.setAttribute('aria-hidden', 'true');
            caja.append(giro);
        }

        const p = document.createElement('p');
        p.className = 'qr__titulo' + (clase === 'listo' ? ' text-success' : '');
        p.textContent = tituloDelAviso;
        caja.append(p);

        if (nota) {
            const small = document.createElement('p');
            small.className = 'qr__nota';
            small.textContent = nota;
            caja.append(small);
        }

        cajaQr.replaceChildren(caja);
    }

    async function refrescarQr() {
        if (!abierta) return;
        const actual = abierta;
        const d = await pedir(rutasDe(actual.id).qr);
        if (abierta !== actual) return;

        // El último tropiezo del servicio, por si sirve para entender una demora
        detalle.hidden = !d.error || !!d.connected || !!d.full;
        detalle.textContent = d.error ? 'Último intento: ' + d.error : '';

        if (d.connected) {
            aviso(`Listo: quedó vinculado${d.number ? ' el ' + numeroLegible(d.number) : ''}.`, '', 'listo');
            nuevoCodigo.hidden = true;
            detenerQr();
            setTimeout(() => { if (abierta === actual) mostrarLista(); }, 1600);
            return;
        }

        if (d.qr) {
            // Solo se cambia la imagen cuando llega un código distinto
            const puesta = cajaQr.querySelector('img');
            if (!puesta || puesta.src !== d.qr) {
                const imagen = document.createElement('img');
                imagen.src = d.qr;
                imagen.alt = 'Código QR para vincular WhatsApp';
                cajaQr.replaceChildren(imagen);
            }
            medirVigencia(d);
            return;
        }
        ocultarVigencia();

        if (d.fallo) {
            aviso(d.message || 'No se pudo contactar el servicio de WhatsApp.', d.full ? '' : 'Se vuelve a intentar cada pocos segundos.', 'error');
            return;
        }

        const paso = pasos[d.state];
        if (!paso) {
            aviso(d.message || 'Esperando el código QR…', '', 'espera');
            return;
        }

        let nota = paso[1];
        if (d.state === 'vinculando' && d.progress) nota = `Cargando los chats: ${d.progress} %. ` + nota;
        if (d.state === 'iniciando' && d.seconds > 90) nota = 'Está tardando más de lo normal. Si sigue así, usa «Generar un código nuevo».';
        aviso(paso[0], nota, 'espera');
    }

    /* ---------- Cuánto dura el código en pantalla ---------- */

    // WhatsApp cambia el código cada cierto tiempo y solo sirve el que está a la vista.
    // El servicio dice cuánto lleva y cuánto suele durar; aquí se muestra la cuenta regresiva.
    const vigencia = $('qrVigencia');
    const barra = $('qrBarra');
    const vigenciaTexto = $('qrVigenciaTexto');
    let vence = 0;
    let dura = 0;
    let relojVigencia = null;

    function pintarVigencia() {
        const queda = Math.max(0, Math.ceil((vence - Date.now()) / 1000));
        barra.style.width = `${Math.max(0, Math.min(100, ((vence - Date.now()) / (dura * 1000)) * 100))}%`;
        vigencia.classList.toggle('qr__vigencia--poco', queda <= 5);
        vigenciaTexto.textContent = queda > 5
            ? `Este código cambia en unos ${queda} s`
            : (queda > 0 ? `Cambia en ${queda} s: mejor espera el siguiente` : 'Cambiando el código… espera el nuevo antes de escanear');
    }

    function medirVigencia(d) {
        if (typeof d.qrLifetime !== 'number' || typeof d.qrAge !== 'number') {
            ocultarVigencia();
            return;
        }
        dura = Math.max(1, d.qrLifetime);
        vence = Date.now() + (dura - d.qrAge) * 1000;
        vigencia.hidden = false;
        pintarVigencia();
        if (!relojVigencia) relojVigencia = setInterval(pintarVigencia, 250);
    }

    function ocultarVigencia() {
        vigencia.hidden = true;
        clearInterval(relojVigencia);
        relojVigencia = null;
    }

    function detenerQr() {
        clearInterval(reloj);
        reloj = null;
        ocultarVigencia();
    }

    function vincular(id, nombre) {
        abierta = { id, nombre };
        detenerQr();
        vistaLista.hidden = true;
        vistaVincular.hidden = false;
        nuevoCodigo.hidden = false;
        titulo.textContent = id === null ? 'Conectar el número general' : `Conectar a ${nombre}`;
        $('waDe').textContent = id === null ? 'ese número' : nombre;
        $('waPara').textContent = id === null
            ? 'Lo usarán otros sistemas del servidor.'
            : `Las invitaciones de sus invitados saldrán desde ese número.`;
        detalle.hidden = true;
        aviso('Preparando el código…', '', 'espera');
        refrescarQr();
        reloj = setInterval(refrescarQr, 2000);
    }

    function mostrarLista() {
        abierta = null;
        detenerQr();
        vistaVincular.hidden = true;
        vistaLista.hidden = false;
        nuevoCodigo.hidden = true;
        titulo.textContent = 'WhatsApp de los anfitriones';
        pintarLista();
        consultar();
        reloj = setInterval(consultar, 5000);
    }

    $('waVolver').addEventListener('click', mostrarLista);

    ventana.addEventListener('shown.bs.modal', () => {
        clearTimeout(pendiente);
        if (!abierta) mostrarLista();
    });
    ventana.addEventListener('hidden.bs.modal', () => {
        detenerQr();
        abierta = null;
        vistaVincular.hidden = true;
        vistaLista.hidden = false;
        nuevoCodigo.hidden = true;
        consultar();
    });

    function abrir() {
        bootstrap.Modal.getOrCreateInstance(ventana).show();
    }

    // Abre la ventana directamente en el QR de un anfitrión
    function abrirLinea(id, nombre) {
        vincular(id, nombre);
        abrir();
    }

    // Empieza de cero: borra una vinculación a medias y pide otro código
    nuevoCodigo.addEventListener('click', async () => {
        if (!abierta) return;
        const confirmacion = await Swal.fire({
            title: '¿Generar un código nuevo?',
            text: 'Se reinicia la conexión de este número y aparece un código nuevo para escanear.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, generar',
            cancelButtonText: 'Cancelar',
        });
        if (!confirmacion.isConfirmed || !abierta) return;

        nuevoCodigo.disabled = true;
        aviso('Reiniciando la conexión…', 'En un momento aparece un código nuevo.', 'espera');
        const d = await pedir(rutasDe(abierta.id).restart, { method: 'POST', body: JSON.stringify({ wipe: true }) });
        if (!d.success) Swal.fire('No se pudo reiniciar', d.message || '', 'error');
        nuevoCodigo.disabled = false;
    });

    async function desconectar(id, nombre) {
        const confirmacion = await Swal.fire({
            title: id === null ? '¿Desconectar el número general?' : `¿Desconectar el WhatsApp de ${nombre}?`,
            text: id === null
                ? 'Los sistemas que lo usan dejarán de enviar hasta que se vuelva a vincular.'
                : 'Sus invitaciones no saldrán hasta que vuelva a escanear el código.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, desconectar',
            cancelButtonText: 'Cancelar',
        });
        if (!confirmacion.isConfirmed) return;

        const d = await pedir(rutasDe(id).logout, { method: 'POST' });
        if (d.success) {
            Swal.fire({ title: 'Número desconectado', icon: 'success', timer: 1400, showConfirmButton: false });
        } else {
            Swal.fire('No se pudo desconectar', d.message || '', 'error');
        }
        consultar();
    }

    $('waGeneralBoton').addEventListener('click', () => ((datos.general || {}).connected
        ? desconectar(null, 'Número general')
        : vincular(null, 'Número general')));

    boton.addEventListener('click', abrir);

    consultar();

    return {
        lineas: () => datos,
        consultar: consultar,
        abrir: abrir,
        abrirLinea: abrirLinea,
    };
})();
</script>
