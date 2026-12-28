<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Cliente del API de WhatsApp (whatsapp-service, carpeta "servidor").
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

    /** Estado de la sesión y, si falta vincular, el QR como imagen. */
    public function qr(): Response
    {
        return $this->http()->get('/qr');
    }

    /** Archivos de la carpeta de medios del servicio que se pueden adjuntar. */
    public function media(): Response
    {
        return $this->http()->get('/media');
    }

    /**
     * Reinicia la conexión del servicio. Con $borrar también olvida la
     * vinculación guardada, para empezar con un código QR nuevo.
     */
    public function restart(bool $borrar = false): Response
    {
        return $this->http(20)->post('/restart', ['wipe' => $borrar]);
    }

    /** Cierra la sesión de WhatsApp vinculada. */
    public function logout(): Response
    {
        return $this->http(30)->post('/logout');
    }

    /**
     * Envía un mensaje. $media es el nombre de un archivo de la carpeta de
     * medios del servicio (por ejemplo "invitacion.mp4"), o null para solo texto.
     */
    public function send(string $to, string $message, ?string $media = null): Response
    {
        $payload = ['to' => $to, 'message' => $message];

        if ($media !== null && $media !== '') {
            $payload['media'] = $media;
        }

        return $this->http((int) config('services.whatsapp.timeout', 150))->post('/send', $payload);
    }
}
