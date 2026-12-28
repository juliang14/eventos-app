{{--
    Conexión de WhatsApp, común a todo el panel.
    - El botón de la barra (#waEstado) muestra si hay un número vinculado.
    - Sin conexión, abre esta ventana con el QR; con conexión, ofrece cerrarla.
    - La ventana cuenta en qué va el servicio (abriendo, código listo, vinculando…)
      y deja pedir un código nuevo si la vinculación se queda a medias.
    - Avisa a las demás pantallas con el evento "whatsapp:estado" y con
      window.EventosWhatsApp (estado, abrir, consultar).
--}}
<div class="modal fade" id="modalWhatsapp" tabindex="-1" aria-labelledby="modalWhatsappLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalWhatsappLabel">Conecta tu WhatsApp</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted">
                    En tu celular abre WhatsApp, entra a <b>Dispositivos vinculados</b>, toca
                    <b>Vincular un dispositivo</b> y escanea este código. Las invitaciones saldrán desde ese número.
                </p>
                <div class="qr" id="qrContainer" aria-live="polite">
                    <div class="spinner-border text-secondary" role="status" aria-label="Cargando"></div>
                </div>
                <p class="qr__detalle" id="qrDetalle" hidden></p>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-primary" id="waNuevoCodigo">
                    <i class="bi bi-arrow-repeat me-1"></i>Generar un código nuevo
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
window.EventosWhatsApp = (function () {
    const urls = {
        qr: "{{ route('whatsapp.qr') }}",
        restart: "{{ route('whatsapp.restart') }}",
        logout: "{{ route('whatsapp.logout') }}",
    };
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const boton = document.getElementById('waEstado');
    const texto = document.getElementById('waTexto');
    const ventana = document.getElementById('modalWhatsapp');
    const cajaQr = document.getElementById('qrContainer');
    const detalle = document.getElementById('qrDetalle');
    const nuevoCodigo = document.getElementById('waNuevoCodigo');

    // Lo que dice el botón de la barra
    const textos = {
        consultando: 'WhatsApp',
        conectado: 'WhatsApp conectado',
        vinculando: 'Vinculando WhatsApp…',
        desconectado: 'Conectar WhatsApp',
        error: 'WhatsApp no disponible',
    };
    const ayudas = {
        conectado: 'Hay un número vinculado. Haz clic para desconectarlo.',
        vinculando: 'Se está vinculando el número. Haz clic para ver cómo va.',
    };
    // Lo que dice la ventana mientras no hay un código para escanear
    const pasos = {
        iniciando: ['Preparando el código…', 'El servidor está abriendo WhatsApp Web. Suele tardar menos de un minuto.'],
        qr: ['Preparando el código…', ''],
        vinculando: ['Código leído. Vinculando tu WhatsApp…', 'Puede tardar un par de minutos. Deja WhatsApp abierto en el celular.'],
        reiniciando: ['Reiniciando la conexión…', 'En un momento aparece un código nuevo.'],
        desconectado: ['Reconectando…', 'WhatsApp se desconectó; el servidor lo está intentando de nuevo.'],
    };
    let estado = 'consultando';
    let reloj = null;
    let pendiente = null;

    function pintar(nuevo) {
        estado = nuevo;
        boton.dataset.estado = nuevo;
        texto.textContent = textos[nuevo];
        boton.title = ayudas[nuevo] || 'Haz clic para vincular un número de WhatsApp.';
        document.dispatchEvent(new CustomEvent('whatsapp:estado', { detail: { estado: nuevo } }));
    }

    // Pregunta el estado a Laravel, que a su vez consulta el API de WhatsApp
    async function consultar() {
        let datos;
        try {
            const respuesta = await fetch(urls.qr, { headers: { 'Accept': 'application/json' } });
            datos = await respuesta.json();
            if (!respuesta.ok) datos.fallo = true;
        } catch (error) {
            datos = { connected: false, fallo: true, message: 'No se pudo contactar el servicio de WhatsApp.' };
        }

        pintar(datos.connected ? 'conectado' : datos.fallo ? 'error' : datos.state === 'vinculando' ? 'vinculando' : 'desconectado');

        // Con la ventana cerrada, una vinculación en curso se sigue de lejos
        // para que el botón de la barra cambie solo cuando termine.
        clearTimeout(pendiente);
        if (estado === 'vinculando' && !reloj) pendiente = setTimeout(consultar, 10000);

        return datos;
    }

    function aviso(titulo, nota, clase) {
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
        p.textContent = titulo;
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
        const datos = await consultar();
        nuevoCodigo.hidden = !!datos.connected;

        // El último tropiezo del servicio, por si sirve para entender una demora
        detalle.hidden = !datos.error || !!datos.connected;
        detalle.textContent = datos.error ? 'Último intento: ' + datos.error : '';

        if (datos.connected) {
            aviso('Listo: el número quedó vinculado.', '', 'listo');
            detener();
            setTimeout(() => bootstrap.Modal.getInstance(ventana)?.hide(), 1200);
            return;
        }

        if (datos.qr) {
            const imagen = document.createElement('img');
            imagen.src = datos.qr;
            imagen.alt = 'Código QR para vincular WhatsApp';
            cajaQr.replaceChildren(imagen);
            return;
        }

        if (datos.fallo) {
            aviso(datos.message || 'No se pudo contactar el servicio de WhatsApp.', 'Se vuelve a intentar cada pocos segundos.', 'error');
            return;
        }

        const paso = pasos[datos.state];
        if (!paso) {
            // Servicio anterior, que solo manda un mensaje
            aviso(datos.message || 'Esperando el código QR…', '', 'espera');
            return;
        }

        let nota = paso[1];
        if (datos.state === 'vinculando' && datos.progress) nota = `Cargando tus chats: ${datos.progress} %. ` + nota;
        if (datos.state === 'iniciando' && datos.seconds > 90) nota = 'Está tardando más de lo normal. Si sigue así, usa «Generar un código nuevo».';
        aviso(paso[0], nota, 'espera');
    }

    function detener() {
        clearInterval(reloj);
        reloj = null;
    }

    // Mientras la ventana está abierta se renueva el QR y se detecta la conexión
    ventana.addEventListener('shown.bs.modal', () => {
        clearTimeout(pendiente);
        refrescarQr();
        reloj = setInterval(refrescarQr, 4000);
    });
    ventana.addEventListener('hidden.bs.modal', () => {
        detener();
        consultar();
    });

    function abrir() {
        bootstrap.Modal.getOrCreateInstance(ventana).show();
    }

    // Empieza de cero: borra una vinculación a medias y pide otro código
    nuevoCodigo.addEventListener('click', async () => {
        const confirmacion = await Swal.fire({
            title: '¿Generar un código nuevo?',
            text: estado === 'vinculando'
                ? 'Hay una vinculación en curso. Si la reinicias tendrás que escanear otra vez.'
                : 'Se reinicia la conexión con WhatsApp y aparece un código nuevo para escanear.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, generar',
            cancelButtonText: 'Cancelar',
        });
        if (!confirmacion.isConfirmed) return;

        nuevoCodigo.disabled = true;
        aviso('Reiniciando la conexión…', 'En un momento aparece un código nuevo.', 'espera');
        try {
            const respuesta = await fetch(urls.restart, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ wipe: true }),
            });
            const datos = await respuesta.json();
            if (!datos.success) Swal.fire('No se pudo reiniciar', datos.message || '', 'error');
        } catch (error) {
            Swal.fire('No se pudo reiniciar', 'No se pudo contactar el servicio de WhatsApp.', 'error');
        }
        nuevoCodigo.disabled = false;
    });

    async function desconectar() {
        const confirmacion = await Swal.fire({
            title: '¿Desconectar WhatsApp?',
            text: 'Para volver a enviar invitaciones tendrás que escanear el código otra vez.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, desconectar',
            cancelButtonText: 'Cancelar',
        });
        if (!confirmacion.isConfirmed) return;

        try {
            const respuesta = await fetch(urls.logout, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            const datos = await respuesta.json();
            if (datos.success) {
                pintar('desconectado');
                Swal.fire('WhatsApp desconectado', '', 'success');
            } else {
                Swal.fire('No se pudo desconectar', datos.message || '', 'error');
            }
        } catch (error) {
            Swal.fire('No se pudo desconectar', 'No se pudo contactar el servicio de WhatsApp.', 'error');
        }
    }

    boton.addEventListener('click', () => (estado === 'conectado' ? desconectar() : abrir()));

    consultar();

    return {
        estado: () => estado,
        abrir: abrir,
        consultar: consultar,
    };
})();
</script>
