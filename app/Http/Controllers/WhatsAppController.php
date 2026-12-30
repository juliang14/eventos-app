<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Host;
use App\Services\WhatsAppClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Puente entre el panel y el API de WhatsApp.
 *
 * El servicio vive en la red interna del servidor y pide una clave, así que el
 * navegador no lo llama directo: pregunta aquí y Laravel reenvía la consulta.
 * Estas rutas solo las ve el administrador (ver routes/web.php).
 *
 * Cada anfitrión tiene su propio número. El nombre del número dentro del
 * servicio lo decide siempre el servidor (Host::whatsappSession()), nunca el
 * navegador.
 */
class WhatsAppController extends Controller
{
    /**
     * Los anfitriones y el estado del WhatsApp de cada uno.
     * Sin filtro: los de eventos que no han pasado. Con ?event=ID: los de ese evento.
     */
    public function lines(Request $request, WhatsAppClient $whatsapp): JsonResponse
    {
        $consulta = Host::with('event:id,title,event_date')->withCount('guests');

        if ($request->filled('event')) {
            $consulta->where('event_id', (int) $request->query('event'));
        } else {
            $consulta->whereHas('event', fn ($q) => $q->where('event_date', '>=', now()->subDay()));
        }

        $anfitriones = $consulta->orderBy('event_id')->orderBy('id')->get();

        $abiertas = collect();
        $disponible = true;
        $mensaje = null;
        $maximo = null;

        try {
            $respuesta = $whatsapp->sessions();

            if ($respuesta->successful()) {
                $abiertas = collect($respuesta->json('sessions') ?? [])->keyBy('id');
                $maximo = $respuesta->json('max');
            } else {
                $disponible = false;
                $mensaje = $respuesta->status() === 404
                    ? 'El servicio de WhatsApp instalado es anterior y no maneja un número por anfitrión. Publica la versión nueva de whatsapp-service.'
                    : $this->motivo($respuesta->status());
            }
        } catch (Throwable $e) {
            Log::warning('No se pudo consultar el API de WhatsApp', ['error' => $e->getMessage()]);
            $disponible = false;
            $mensaje = 'No se pudo contactar el servicio de WhatsApp.';
        }

        $lineas = $anfitriones->map(function (Host $anfitrion) use ($abiertas, $disponible) {
            $sesion = $abiertas->get($anfitrion->whatsappSession());

            return [
                'host_id' => $anfitrion->id,
                'name' => $anfitrion->name,
                'event_id' => $anfitrion->event_id,
                'event' => $anfitrion->event?->title,
                'guests' => $anfitrion->guests_count,
                'state' => ! $disponible ? 'error' : ($sesion['state'] ?? 'apagado'),
                'connected' => (bool) ($sesion['connected'] ?? false),
                'number' => $sesion['number'] ?? null,
                'error' => $sesion['error'] ?? null,
            ];
        })->values();

        $general = $abiertas->get('whatsapp-service');

        return response()->json([
            'available' => $disponible,
            'message' => $mensaje,
            'max' => $maximo,
            'open' => $abiertas->count(),
            'lines' => $lineas,
            'general' => [
                'state' => ! $disponible ? 'error' : ($general['state'] ?? 'apagado'),
                'connected' => (bool) ($general['connected'] ?? false),
                'number' => $general['number'] ?? null,
            ],
        ]);
    }

    /** Estado y QR del número general (el que usan otros sistemas). */
    public function qr(WhatsAppClient $whatsapp): JsonResponse
    {
        return $this->verQr($whatsapp, null);
    }

    /** Estado y QR del número de un anfitrión. */
    public function hostQr(Host $host, WhatsAppClient $whatsapp): JsonResponse
    {
        return $this->verQr($whatsapp, $host->whatsappSession());
    }

    public function restart(Request $request, WhatsAppClient $whatsapp): JsonResponse
    {
        return $this->reiniciar($request, $whatsapp, null);
    }

    public function hostRestart(Request $request, Host $host, WhatsAppClient $whatsapp): JsonResponse
    {
        return $this->reiniciar($request, $whatsapp, $host->whatsappSession());
    }

    public function logout(WhatsAppClient $whatsapp): JsonResponse
    {
        return $this->cerrar($whatsapp, null);
    }

    public function hostLogout(Host $host, WhatsAppClient $whatsapp): JsonResponse
    {
        return $this->cerrar($whatsapp, $host->whatsappSession());
    }

    /**
     * Archivos disponibles para adjuntar a la invitación de un evento: el que se
     * cargó en ese evento (marcado como "event") y los copiados a mano al servidor.
     * Los adjuntos de otros eventos no se muestran.
     */
    public function media(Request $request, WhatsAppClient $whatsapp): JsonResponse
    {
        $propio = $request->filled('event') ? Event::find($request->integer('event'))?->media : null;

        try {
            $response = $whatsapp->media();
            $archivos = $response->successful() ? ($response->json('files') ?? []) : [];
        } catch (Throwable $e) {
            return response()->json(['files' => [], 'event_media' => $propio]);
        }

        $archivos = collect($archivos)
            ->filter(fn ($a) => is_array($a) && isset($a['name'])
                && (! Event::esAdjuntoDeEvento($a['name']) || $a['name'] === $propio))
            ->map(fn ($a) => [
                'name' => $a['name'],
                'sizeMB' => $a['sizeMB'] ?? 0,
                'state' => $a['state'] ?? 'listo',
                'event' => $a['name'] === $propio,
            ])
            ->values();

        return response()->json(['files' => $archivos, 'event_media' => $propio]);
    }

    private function verQr(WhatsAppClient $whatsapp, ?string $sesion): JsonResponse
    {
        try {
            $response = $whatsapp->qr($sesion);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            // 409: el servidor ya tiene abiertos todos los números que admite
            return response()->json([
                'connected' => false,
                'full' => $response->status() === 409,
                'message' => $response->status() === 409
                    ? 'El servidor ya tiene abiertos todos los números de WhatsApp que admite. Desconecta uno que no estés usando.'
                    : ($response->status() === 404 && $sesion !== null
                        ? 'El servicio de WhatsApp instalado es anterior y no maneja un número por anfitrión. Publica la versión nueva de whatsapp-service.'
                        : $this->motivo($response->status())),
            ], 502);
        } catch (Throwable $e) {
            Log::warning('No se pudo consultar el API de WhatsApp', ['error' => $e->getMessage()]);

            return response()->json([
                'connected' => false,
                'message' => 'No se pudo contactar el servicio de WhatsApp.',
            ], 502);
        }
    }

    /**
     * Reiniciar la conexión cuando la vinculación se queda a medias.
     * Con "wipe" se borra lo guardado y sale un código QR nuevo.
     */
    private function reiniciar(Request $request, WhatsAppClient $whatsapp, ?string $sesion): JsonResponse
    {
        try {
            $response = $whatsapp->restart($request->boolean('wipe'), $sesion);

            if ($response->successful()) {
                return response()->json([
                    'success' => (bool) $response->json('success'),
                    'message' => $response->json('message'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $response->status() === 404
                    ? 'El servicio de WhatsApp instalado todavía no permite reiniciar desde aquí. Publica la versión nueva de whatsapp-service.'
                    : ($response->json('message') ?: $this->motivo($response->status())),
            ], 502);
        } catch (Throwable $e) {
            Log::warning('No se pudo reiniciar la conexión de WhatsApp', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo contactar el servicio de WhatsApp.',
            ], 502);
        }
    }

    /** Desconectar un número. */
    private function cerrar(WhatsAppClient $whatsapp, ?string $sesion): JsonResponse
    {
        try {
            $response = $whatsapp->logout($sesion);

            if ($response->successful()) {
                return response()->json([
                    'success' => (bool) $response->json('success'),
                    'message' => $response->json('message'),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $this->motivo($response->status()),
            ], 502);
        } catch (Throwable $e) {
            Log::warning('No se pudo cerrar la sesión de WhatsApp', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo contactar el servicio de WhatsApp.',
            ], 502);
        }
    }

    private function motivo(int $status): string
    {
        return $status === 401
            ? 'El servicio de WhatsApp rechazó la clave (revisa WHATSAPP_API_KEY).'
            : "El servicio de WhatsApp respondió con error {$status}.";
    }
}
