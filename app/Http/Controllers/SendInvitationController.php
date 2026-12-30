<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsAppInvitation;
use App\Models\Event;
use App\Models\Guest;
use App\Models\SendInvitation;
use App\Services\WhatsAppClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendInvitationController extends Controller
{
    /**
     * Validación del adjunto: solo el nombre de un archivo de la carpeta de
     * medios del API de WhatsApp (sin rutas). El API revisa que exista.
     */
    private const MEDIA_RULES = ['nullable', 'string', 'max:150', 'not_regex:#[/\\\\]#'];

    /**
     * Mostrar vista principal (lista de eventos / UI).
     */
    public function index()
    {
        $events = Event::orderBy('event_date', 'desc')->get();
        return view('sendInvitations.index', compact('events'));
    }

    /**
     * Retorna los invitados de un evento (JSON) — pensado para fetch/ajax.
     * Ruta esperada: GET /send-invitations/event/{event_id}/guests
     */
    public function getGuestsByEvent($event_id)
    {
        $event = Event::findOrFail($event_id);

        // Traer invitados del evento con su rsvp y el registro de envío (si existe)
        $guests = Guest::where('event_id', $event->id)
            ->with(['rsvp', 'host'])
            ->get()
            ->map(function ($g) use ($event) {
                // buscar un SendInvitation existente (si existe)
                $inv = SendInvitation::where('event_id', $g->event_id)
                    ->where('guest_id', $g->id)
                    ->first();

                return [
                    'guest_id' => $g->id,
                    'guest_name' => $g->name,
                    'host_id' => $g->host_id,
                    'host' => $g->host?->name,
                    'email' => $g->email,
                    'phone' => $g->phone,
                    'invite_code' => $g->invite_code,
                    'rsvp' => $g->rsvp ? $g->rsvp->status : null,
                    'invitation' => $inv ? [
                        'id' => $inv->id,
                        'channel' => $inv->channel,
                        'status' => $inv->status,
                        'message' => $inv->message,
                        'updated_at' => $inv->updated_at ? $inv->updated_at->toDateTimeString() : null,
                    ] : null,
                ];
            });

        return response()->json($guests);
    }

    /**
     * Enviar invitaciones.
     * Acepta:
     * - event_id (required)
     * - channel (email|whatsapp|both)
     * - guest_ids (optional) array -> lista específica de invitados
     * - resend_failed (optional boolean) -> reenviar sólo fallidas
     * - media (optional) -> archivo de la carpeta de medios del API de WhatsApp
     *
     * El correo sale en la misma petición. WhatsApp va a la cola: cada invitado
     * es un trabajo aparte, con pausa entre uno y otro.
     *
     * Ruta esperada: POST /send-invitations/send
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'event_id' => 'required|exists:ev_events,id',
            'channel' => 'required|in:email,whatsapp,both',
            'guest_ids' => 'sometimes|array|max:2000',
            'guest_ids.*' => 'integer|exists:ev_guests,id',
            'resend_failed' => 'sometimes|boolean',
            'host_id' => 'nullable|integer',
            'media' => self::MEDIA_RULES,
        ]);

        $event = Event::findOrFail($data['event_id']);
        $channel = $data['channel'];
        $porCorreo = in_array($channel, ['email', 'both'], true);
        $porWhatsApp = in_array($channel, ['whatsapp', 'both'], true);

        // Cada invitación sale por el WhatsApp de su anfitrión: primero se mira cuáles están conectados
        $conectados = [];
        if ($porWhatsApp) {
            $conectados = $this->numerosConectados();
            if ($conectados instanceof JsonResponse) {
                return $conectados;
            }
        }

        $guestsQuery = Guest::where('event_id', $event->id);

        if (!empty($data['host_id'])) {
            $guestsQuery->where('host_id', $data['host_id']);
        }

        // Envío o reenvío a personas elegidas: entran aunque ya la hayan recibido,
        // menos quien todavía está en cola (para que no le salga dos veces seguidas)
        if (!empty($data['guest_ids'])) {
            $enCola = SendInvitation::where('event_id', $event->id)
                ->where('status', SendInvitation::STATUS_PENDING)
                ->where('updated_at', '>=', now()->subHours(3))
                ->pluck('guest_id');

            $guestsQuery->whereIn('id', $data['guest_ids'])->whereNotIn('id', $enCola);
        }

        // Envío general: solo a quienes faltan (ver idsYaAtendidos)
        if (empty($data['guest_ids']) && empty($data['resend_failed'])) {
            $excludedIds = $this->idsYaAtendidos($event);

            if (!empty($excludedIds)) {
                $guestsQuery->whereNotIn('id', $excludedIds);
            }
        }

        if (!empty($data['resend_failed'])) {
            $failedGuestIds = SendInvitation::where('event_id', $event->id)
                ->where('status', SendInvitation::STATUS_FAILED)
                ->pluck('guest_id')
                ->toArray();

            if (empty($failedGuestIds)) {
                return response()->json([
                    'success' => true,
                    'message' => 'No hay invitaciones fallidas para reenviar.',
                    'sent' => 0,
                    'failed' => 0,
                    'queued' => 0,
                    'processed' => 0,
                ]);
            }

            $guestsQuery->whereIn('id', $failedGuestIds);
        }

        $guests = $guestsQuery->get();
        $sentCount = 0;
        $failedCount = 0;
        $queuedCount = 0;

        try {
            // 📧 Correo: se envía en esta misma petición
            if ($porCorreo) {
                foreach ($guests as $guest) {
                    $baseMessage = "Hola {$guest->name},\nEstás invitado al evento \"{$event->title}\" el día {$event->event_date->format('d/m/Y H:i')}.\nVerifica tu invitación: "
                        . route('invitations.show', ['code' => $guest->invite_code]);

                    $status = SendInvitation::STATUS_SENT;

                    if (!empty($guest->email)) {
                        try {
                            Mail::raw($baseMessage, function ($m) use ($guest, $event) {
                                $m->to($guest->email)
                                    ->subject("Invitación: {$event->title}");
                            });
                        } catch (Throwable $e) {
                            $status = SendInvitation::STATUS_FAILED;
                        }
                    } else {
                        $status = SendInvitation::STATUS_FAILED;
                    }

                    SendInvitation::updateOrCreate(
                        [
                            'event_id' => $event->id,
                            'guest_id' => $guest->id,
                        ],
                        [
                            'channel' => $channel,
                            'status' => $status,
                            'message' => $baseMessage,
                        ]
                    );

                    if ($status === SendInvitation::STATUS_SENT) {
                        $sentCount++;
                    } else {
                        $failedCount++;
                    }
                }
            }

            // 💬 WhatsApp: se encola (el estado pasa a "sent" o "failed" cuando sale cada mensaje)
            $cola = ['queued' => 0, 'sin_anfitrion' => 0, 'sin_conectar' => []];
            if ($porWhatsApp) {
                $cola = $this->queueWhatsApp($event, $guests, $this->adjuntoPermitido($event, $data['media'] ?? null), $conectados);
                $queuedCount = $cola['queued'];
            }

            return $this->respuestaDeEnvio($cola, [
                'message' => 'Proceso finalizado',
                'sent' => $sentCount,
                'failed' => $failedCount,
                'processed' => $guests->count(),
            ], $porCorreo);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error procesando invitaciones: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enviar todas las invitaciones por WhatsApp.
     *
     * Encola a los invitados con teléfono a quienes todavía no se les ha enviado.
     * Ruta esperada: POST /send-invitations/whatsapp
     */
    public function sendAllWhatsApp(Request $request)
    {
        $data = $request->validate([
            'event_id' => 'required|exists:ev_events,id',
            'host_id' => 'nullable|integer',
            'media' => self::MEDIA_RULES,
        ]);

        $event = Event::findOrFail($data['event_id']);

        // Cada invitación sale por el WhatsApp de su anfitrión: primero se mira cuáles están conectados
        $conectados = $this->numerosConectados();
        if ($conectados instanceof JsonResponse) {
            return $conectados;
        }

        // 🔹 Solo a quienes faltan (ver idsYaAtendidos)
        $excludedIds = $this->idsYaAtendidos($event);

        // 🔹 Traer solo invitados con teléfono
        $guests = Guest::where('event_id', $event->id)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->when(!empty($data['host_id']), fn ($query) => $query->where('host_id', $data['host_id']))
            ->when(!empty($excludedIds), function ($query) use ($excludedIds) {
                $query->whereNotIn('id', $excludedIds);
            })
            ->get();

        if ($guests->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'No hay invitados pendientes por enviar. Las que fallaron se reenvían con «Reenviar las que fallaron».',
                'sent' => 0,
                'failed' => 0,
                'queued' => 0,
                'processed' => 0,
            ]);
        }

        try {
            $cola = $this->queueWhatsApp($event, $guests, $this->adjuntoPermitido($event, $data['media'] ?? null), $conectados);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudieron encolar las invitaciones: ' . $e->getMessage(),
            ], 500);
        }

        return $this->respuestaDeEnvio($cola, [
            'message' => "{$cola['queued']} invitaciones en cola de WhatsApp.",
            'sent' => 0,
            'failed' => 0,
            'processed' => $cola['queued'],
        ], false);
    }

    /**
     * Invitados que NO entran en un envío general ("Enviar a quienes faltan"):
     * los que ya la recibieron, los que siguen en cola y los que fallaron
     * (esos se reenvían aparte, con "Reenviar las que fallaron").
     * Un "pending" de más de 3 horas se considera perdido y vuelve a entrar.
     */
    private function idsYaAtendidos(Event $event): array
    {
        return SendInvitation::where('event_id', $event->id)
            ->where(function ($query) {
                $query->whereIn('status', [SendInvitation::STATUS_SENT, SendInvitation::STATUS_FAILED])
                    ->orWhere(function ($query) {
                        $query->where('status', SendInvitation::STATUS_PENDING)
                            ->where('updated_at', '>=', now()->subHours(3));
                    });
            })
            ->pluck('guest_id')
            ->toArray();
    }

    /**
     * Los números de WhatsApp que están conectados ahora mismo en el servicio,
     * como [nombre del número => true]. Si no se puede saber, devuelve la
     * respuesta de error: sin esa certeza no se encola nada.
     *
     * @return array<string, bool>|JsonResponse
     */
    private function numerosConectados()
    {
        $mensaje = 'No se pudo consultar el servicio de WhatsApp. Revisa la conexión de los anfitriones y vuelve a intentar.';

        try {
            $respuesta = app(WhatsAppClient::class)->sessions();

            if ($respuesta->successful()) {
                return collect($respuesta->json('sessions') ?? [])
                    ->filter(fn ($sesion) => ($sesion['connected'] ?? false) === true)
                    ->mapWithKeys(fn ($sesion) => [(string) $sesion['id'] => true])
                    ->all();
            }

            if ($respuesta->status() === 404) {
                $mensaje = 'El servicio de WhatsApp instalado es anterior y no maneja un número por anfitrión. Publica la versión nueva de whatsapp-service.';
            }
        } catch (Throwable $e) {
            // Se responde con el mensaje general.
        }

        return response()->json(['success' => false, 'message' => $mensaje], 409);
    }

    /**
     * Respuesta de un envío, contando lo que no salió y por qué: invitados sin
     * anfitrión y anfitriones con el WhatsApp sin conectar.
     */
    private function respuestaDeEnvio(array $cola, array $datos, bool $huboCorreo): JsonResponse
    {
        $motivos = [];
        foreach ($cola['sin_conectar'] as $nombre => $cuantos) {
            $motivos[] = "{$cuantos} de {$nombre} (su WhatsApp no está conectado)";
        }
        if ($cola['sin_anfitrion'] > 0) {
            $motivos[] = "{$cola['sin_anfitrion']} sin anfitrión asignado";
        }

        $aviso = $motivos ? 'No salieron por WhatsApp: '.implode('; ', $motivos).'.' : null;

        // No se encoló nada y fue por eso: es un error que hay que resolver antes de enviar
        if ($aviso && $cola['queued'] === 0 && ! $huboCorreo) {
            return response()->json([
                'success' => false,
                'message' => 'No se envió ninguna invitación. '.$aviso,
            ], 409);
        }

        return response()->json(array_merge($datos, [
            'success' => true,
            'queued' => $cola['queued'],
            'warning' => $aviso,
            'skipped' => [
                'no_host' => $cola['sin_anfitrion'],
                'offline' => collect($cola['sin_conectar'])->map(fn ($n, $nombre) => ['host' => $nombre, 'count' => $n])->values(),
            ],
        ]));
    }

    /**
     * Encola un trabajo de WhatsApp por invitado. Cada uno sale por el número
     * de su anfitrión, con pausa entre los mensajes de un mismo número.
     *
     * No se encolan (y se cuentan aparte) los invitados sin anfitrión y los de
     * un anfitrión cuyo WhatsApp no está conectado: nunca salen por otro número.
     *
     * @param  array<string, bool>  $conectados  números conectados (ver numerosConectados)
     * @return array{queued: int, sin_anfitrion: int, sin_conectar: array<string, int>}
     */
    /**
     * El adjunto de un evento solo sale con las invitaciones de ese evento: si el
     * navegador pide el de otro, se envía sin adjunto. Los archivos copiados a
     * mano al servidor se pueden usar en cualquiera.
     */
    private function adjuntoPermitido(Event $event, ?string $media): ?string
    {
        if ($media === null || $media === '') {
            return null;
        }

        return Event::esAdjuntoDeEvento($media) && $media !== $event->media ? null : $media;
    }

    private function queueWhatsApp(Event $event, $guests, ?string $media, array $conectados): array
    {
        $pause = max(5, (int) config('services.whatsapp.gap_seconds', 20));
        $esperas = [];
        $queued = 0;
        $sinAnfitrion = 0;
        $sinConectar = [];

        $guests->loadMissing('host');

        foreach ($guests as $guest) {
            if (SendWhatsAppInvitation::normalizePhone($guest->phone) === '') {
                continue;
            }

            $anfitrion = $guest->host;

            if (! $anfitrion || (int) $anfitrion->event_id !== (int) $event->id) {
                $sinAnfitrion++;
                continue;
            }

            if (! isset($conectados[$anfitrion->whatsappSession()])) {
                $sinConectar[$anfitrion->name] = ($sinConectar[$anfitrion->name] ?? 0) + 1;
                continue;
            }

            SendInvitation::updateOrCreate(
                ['event_id' => $event->id, 'guest_id' => $guest->id],
                [
                    'channel' => SendInvitation::CHANNEL_WHATSAPP,
                    'status' => SendInvitation::STATUS_PENDING,
                    'message' => 'En cola de envío por WhatsApp',
                ]
            );

            $espera = $esperas[$anfitrion->id] ?? 0;

            SendWhatsAppInvitation::dispatch($event->id, $guest->id, $media)
                ->delay(now()->addSeconds($espera));

            // Pausa variable entre mensajes del mismo número: evita una ráfaga
            $esperas[$anfitrion->id] = $espera + $pause + random_int(0, 10);
            $queued++;
        }

        return ['queued' => $queued, 'sin_anfitrion' => $sinAnfitrion, 'sin_conectar' => $sinConectar];
    }

}
