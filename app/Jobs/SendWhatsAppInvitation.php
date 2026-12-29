<?php

namespace App\Jobs;

use App\Models\Event;
use App\Models\Guest;
use App\Models\SendInvitation;
use App\Services\WhatsAppClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envía la invitación de un invitado por WhatsApp.
 *
 * Va en cola (un invitado por trabajo, con pausa entre uno y otro) para que
 * el envío no dependa de una sola petición web larga ni salga en ráfaga.
 */
class SendWhatsAppInvitation implements ShouldQueue
{
    use Queueable;

    /** Un solo intento del trabajo: si falla queda como "failed" y se reenvía a mano. */
    public int $tries = 1;

    /** Debe ser menor que DB_QUEUE_RETRY_AFTER para que no se tome dos veces. */
    public int $timeout = 180;

    public function __construct(
        public int $eventId,
        public int $guestId,
        public ?string $media = null,
    ) {
    }

    public function handle(WhatsAppClient $whatsapp): void
    {
        $event = Event::find($this->eventId);
        $guest = Guest::find($this->guestId);

        if (! $event || ! $guest || (int) $guest->event_id !== (int) $event->id) {
            return;
        }

        // Si ya salió (por ejemplo, el trabajo se encoló dos veces), no se repite.
        $previa = SendInvitation::where('event_id', $event->id)
            ->where('guest_id', $guest->id)
            ->first();

        if ($previa
            && $previa->channel === SendInvitation::CHANNEL_WHATSAPP
            && $previa->status === SendInvitation::STATUS_SENT) {
            return;
        }

        $status = SendInvitation::STATUS_FAILED;
        $detalle = 'El invitado no tiene teléfono.';

        // La invitación sale SOLO por el WhatsApp del anfitrión del invitado.
        // Si no tiene anfitrión, o su número no está conectado, no se envía por otro.
        $anfitrion = $guest->host;
        if ($anfitrion && (int) $anfitrion->event_id !== (int) $event->id) {
            $anfitrion = null;
        }

        try {
            $phone = self::normalizePhone($guest->phone);

            if (! $anfitrion) {
                $detalle = 'No enviado: el invitado no tiene anfitrión asignado.';
            } elseif ($phone !== '') {
                $mensaje = self::buildMessage($event, $guest);
                $inicio = microtime(true);
                $response = $whatsapp->send($phone, $mensaje, $this->media, $anfitrion->whatsappSession());

                // WhatsApp Web a veces se recarga solo justo durante un envío. Es
                // pasajero: se espera a que vuelva y se intenta una vez más. Solo
                // si el fallo llegó enseguida, para no pasarse del tiempo del trabajo.
                if (self::fueRecarga($response) && microtime(true) - $inicio < 15) {
                    sleep((int) config('services.whatsapp.retry_wait', 8));
                    $response = $whatsapp->send($phone, $mensaje, $this->media, $anfitrion->whatsappSession());
                }

                if ($response->successful() && $response->json('success') === true) {
                    $status = SendInvitation::STATUS_SENT;
                    $detalle = $mensaje;
                } elseif ($response->status() === 503) {
                    $detalle = "No enviado: el WhatsApp de {$anfitrion->name} no está conectado.";
                } else {
                    $detalle = 'No enviado: '.($response->json('error') ?? 'HTTP '.$response->status());
                }
            }
        } catch (Throwable $e) {
            Log::error('Error enviando invitación por WhatsApp', [
                'guest' => $guest->id,
                'error' => $e->getMessage(),
            ]);
            $detalle = 'No enviado: '.$e->getMessage();
        }

        SendInvitation::updateOrCreate(
            ['event_id' => $event->id, 'guest_id' => $guest->id],
            [
                'channel' => SendInvitation::CHANNEL_WHATSAPP,
                'status' => $status,
                'message' => $detalle,
            ]
        );
    }

    /** ¿El envío falló porque la página de WhatsApp Web se recargó a mitad de camino? */
    public static function fueRecarga(Response $response): bool
    {
        if ($response->successful()) {
            return false;
        }

        return (bool) preg_match(
            '/Execution context was destroyed|Cannot find context|detached Frame|Target closed|Session closed/i',
            (string) $response->json('error')
        );
    }

    /**
     * Si el trabajo muere sin terminar (tiempo agotado, worker reiniciado),
     * la invitación no se queda como "pending" para siempre.
     */
    public function failed(?Throwable $e): void
    {
        SendInvitation::where('event_id', $this->eventId)
            ->where('guest_id', $this->guestId)
            ->where('status', SendInvitation::STATUS_PENDING)
            ->update([
                'status' => SendInvitation::STATUS_FAILED,
                'message' => 'No enviado: '.($e?->getMessage() ?? 'el trabajo no terminó'),
            ]);
    }

    /**
     * Arma el texto de la invitación con la plantilla del evento. En la
     * descripción se pueden usar: {{NOMBRES_COMPLETOS}}, {{EVENTO}}, {{FECHA}},
     * {{HORA}}, {{LUGAR}}, {{PROGRAMA}} (todos los momentos, cada uno con su hora
     * y su lugar), {{URL}}, {{ANFITRION}} (quien invita a este invitado) y
     * {{ANFITRIONES}} (todos los del evento). {{HORA}} y {{LUGAR}} son los del
     * primer momento del programa.
     */
    public static function buildMessage(Event $event, Guest $guest): string
    {
        // Enlace personal de confirmación, armado con APP_URL.
        $url = route('invitations.show', ['code' => $guest->invite_code]);

        // Nombre del invitado y de sus acompañantes: "Ana, Luis y Marta".
        $names = [$guest->name];
        if (! empty($guest->companions_names)) {
            $names = array_merge($names, array_filter(array_map('trim', explode('|', $guest->companions_names))));
        }

        $fullNames = count($names) > 1
            ? implode(', ', array_slice($names, 0, -1)).' y '.end($names)
            : $names[0];

        // El formulario guarda los saltos de línea como \r\n: se dejan todos iguales
        $plantilla = trim(str_replace(["\r\n", "\r"], "\n", (string) $event->description));

        if ($plantilla === '') {
            $fecha = $event->event_date ? $event->event_date->format('d/m/Y H:i') : '';

            return "Hola {$fullNames}, tienes una invitación a \"{$event->title}\""
                .($fecha !== '' ? " el {$fecha}" : '')
                .".\nConfirma tu asistencia aquí: {$url}";
        }

        $anfitriones = $event->hostNames();

        return str_replace(
            ['{{NOMBRES_COMPLETOS}}', '{{EVENTO}}', '{{FECHA}}', '{{HORA}}', '{{LUGAR}}', '{{PROGRAMA}}', '{{URL}}', '{{ANFITRIONES}}', '{{ANFITRION}}'],
            [
                $fullNames,
                (string) $event->title,
                $event->fechaLarga(),
                $event->horaCorta(),
                (string) $event->location,
                $event->programa(),
                $url,
                $anfitriones,
                // Sin anfitrión propio se nombra a todos, para que la frase no quede coja
                (string) ($guest->host?->name ?? $anfitriones),
            ],
            $plantilla
        );
    }

    /** Deja solo dígitos y agrega el 57 a los celulares colombianos de 10 dígitos. */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) === 10 ? '57'.$digits : $digits;
    }
}
