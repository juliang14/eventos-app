<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente del API de WhatsApp (whatsapp-service, carpeta "servidor").
 *
 * El servicio maneja varios números a la vez. Cada anfitrión tiene el suyo
 * ("host-<id>", ver Host::whatsappSession()); sin sesión se habla con el
 * número general, que usan otros sistemas.
 *
 * La dirección y la clave salen de config/services.php (WHATSAPP_URL y
 * WHATSAPP_API_KEY). Nada de esto llega al navegador.
 */
class WhatsAppClient
{
    private function http(int $timeout = 15): PendingRequest
    {
        return Http::baseUrl((string) config('services.whatsapp.url'))
            ->withToken((string) config('services.whatsapp.key'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout($timeout);
    }

    /** La ruta de una acción para un número (o para el general si no se indica). */
    private function ruta(?string $sesion, string $accion): string
    {
        return $sesion === null ? "/{$accion}" : "/sessions/{$sesion}/{$accion}";
    }

    /** Todos los números abiertos en el servicio, con su estado. */
    public function sessions(): Response
    {
        return $this->http()->get('/sessions');
    }

    /** Estado de un número y, si falta vincular, el QR como imagen. Abre el número si estaba cerrado. */
    public function qr(?string $sesion = null): Response
    {
        return $this->http()->get($this->ruta($sesion, 'qr'));
    }

    /** Archivos de la carpeta de medios del servicio que se pueden adjuntar. */
    public function media(): Response
    {
        return $this->http()->get('/media');
    }

    /**
     * Reinicia la conexión de un número. Con $borrar también olvida la
     * vinculación guardada, para empezar con un código QR nuevo.
     */
    public function restart(bool $borrar = false, ?string $sesion = null): Response
    {
        return $this->http(20)->post($this->ruta($sesion, 'restart'), ['wipe' => $borrar]);
    }

    /** Desconecta un número: cierra su sesión de WhatsApp y lo borra del servicio. */
    public function logout(?string $sesion = null): Response
    {
        return $this->http(45)->post($this->ruta($sesion, 'logout'));
    }

    /**
     * Sube un adjunto al servicio con el nombre indicado (lo decide la aplicación,
     * nunca el navegador). El servicio responde con el nombre final y si un video
     * quedó listo o se está convirtiendo.
     */
    public function uploadMedia(string $nombre, string $ruta): Response
    {
        $archivo = fopen($ruta, 'rb');

        try {
            return $this->http(120)
                ->withBody($archivo, 'application/octet-stream')
                ->put('/media/'.rawurlencode($nombre));
        } finally {
            if (is_resource($archivo)) {
                fclose($archivo);
            }
        }
    }

    public function deleteMedia(string $nombre): Response
    {
        return $this->http()->delete('/media/'.rawurlencode($nombre));
    }

    /**
     * Envía un mensaje por el número indicado. $media es el nombre de un archivo
     * de la carpeta de medios del servicio (por ejemplo "invitacion.mp4"), o null
     * para solo texto.
     */
    public function send(string $to, string $message, ?string $media = null, ?string $sesion = null): Response
    {
        $payload = ['to' => $to, 'message' => $message];

        if ($media !== null && $media !== '') {
            $payload['media'] = $media;
        }

        return $this->http((int) config('services.whatsapp.timeout', 150))->post($this->ruta($sesion, 'send'), $payload);
    }
}
