{{--
    Conexión de WhatsApp, común a todo el panel.
    - El botón de la barra (#waEstado) muestra si hay un número vinculado.
    - Sin conexión, abre esta ventana con el QR; con conexión, ofrece cerrarla.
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
                <div class="qr" id="qrContainer">
                    <div class="spinner-border text-secondary" role="status" aria-label="Cargando"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
window.EventosWhatsApp = (function () {
    const urls = {
        qr: "{{ route('whatsapp.qr') }}",
        logout: "{{ route('whatsapp.logout') }}",
    };
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const boton = document.getElementById('waEstado');
    const texto = document.getElementById('waTexto');
    const ventana = document.getElementById('modalWhatsapp');
    const cajaQr = document.getElementById('qrContainer');
    const textos = {
        consultando: 'WhatsApp',
        conectado: 'WhatsApp conectado',
        desconectado: 'Conectar WhatsApp',
        error: 'WhatsApp no disponible',
    };
    let estado = 'consultando';
    let reloj = null;

    function pintar(nuevo) {
        estado = nuevo;
        boton.dataset.estado = nuevo;
        texto.textContent = textos[nuevo];
        boton.title = nuevo === 'conectado'
            ? 'Hay un número vinculado. Haz clic para desconectarlo.'
            : 'Haz clic para vincular un número de WhatsApp.';
        document.dispatchEvent(new CustomEvent('whatsapp:estado', { detail: { estado: nuevo } }));
    }

    // Pregunta el estado a Laravel, que a su vez consulta el API de WhatsApp
    async function consultar() {
        try {
            const respuesta = await fetch(urls.qr, { headers: { 'Accept': 'application/json' } });
            const datos = await respuesta.json();
            pintar(datos.connected ? 'conectado' : (respuesta.ok ? 'desconectado' : 'error'));
            return datos;
        } catch (error) {
            pintar('error');
            return { connected: false, message: 'No se pudo contactar el servicio de WhatsApp.' };
        }
    }

    function mensaje(textoDelMensaje, clase) {
        const p = document.createElement('p');
        p.className = 'mb-0 ' + clase;
        p.textContent = textoDelMensaje;
        cajaQr.replaceChildren(p);
    }

    async function refrescarQr() {
        const datos = await consultar();

        if (datos.connected) {
            mensaje('Listo: el número quedó vinculado.', 'text-success fw-semibold');
            detener();
            setTimeout(() => bootstrap.Modal.getInstance(ventana)?.hide(), 1200);
            return;
        }

        if (datos.qr) {
            const imagen = document.createElement('img');
            imagen.src = datos.qr;
            imagen.alt = 'Código QR para vincular WhatsApp';
            cajaQr.replaceChildren(imagen);
        } else {
            mensaje(datos.message || 'Esperando el código QR…', 'text-muted');
        }
    }

    function detener() {
        clearInterval(reloj);
        reloj = null;
    }

    // Mientras la ventana está abierta se renueva el QR y se detecta la conexión
    ventana.addEventListener('shown.bs.modal', () => {
        refrescarQr();
        reloj = setInterval(refrescarQr, 5000);
    });
    ventana.addEventListener('hidden.bs.modal', detener);

    function abrir() {
        bootstrap.Modal.getOrCreateInstance(ventana).show();
    }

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
