<?php

namespace App\Http\Controllers;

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
 */
class WhatsAppController extends Controller
{
    /** Estado de la sesión y QR para vincular. */
    public function qr(WhatsAppClient $whatsapp): JsonResponse
    {
        try {
            $response = $whatsapp->qr();

            if ($response->successful()) {
                return response()->json($response->json());
            }

            return response()->json([
                'connected' => false,
                'message' => $this->motivo($response->status()),
            ], 502);
        } catch (Throwable $e) {
            Log::warning('No se pudo consultar el API de WhatsApp', ['error' => $e->getMessage()]);

            return response()->json([
                'connected' => false,
                'message' => 'No se pudo contactar el servicio de WhatsApp.',
            ], 502);
        }
    }

    /** Archivos disponibles para adjuntar a la invitación. */
    public function media(WhatsAppClient $whatsapp): JsonResponse
    {
        try {
            $response = $whatsapp->media();

            return response()->json([
                'files' => $response->successful() ? ($response->json('files') ?? []) : [],
            ]);
        } catch (Throwable $e) {
            return response()->json(['files' => []]);
        }
    }

    /**
     * Reiniciar la conexión cuando la vinculación se queda a medias.
     * Con "wipe" se borra lo guardado y sale un código QR nuevo.
     */
    public function restart(Request $request, WhatsAppClient $whatsapp): JsonResponse
    {
        try {
            $response = $whatsapp->restart($request->boolean('wipe'));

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
                    : $this->motivo($response->status()),
            ], 502);
        } catch (Throwable $e) {
            Log::warning('No se pudo reiniciar la conexión de WhatsApp', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo contactar el servicio de WhatsApp.',
            ], 502);
        }
    }

    /** Cerrar la sesión de WhatsApp. */
    public function logout(WhatsAppClient $whatsapp): JsonResponse
    {
        try {
            $response = $whatsapp->logout();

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
