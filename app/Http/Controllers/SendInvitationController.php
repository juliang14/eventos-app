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
            ->with(['rsvp'])
            ->get()
            ->map(function ($g) use ($event) {
                // buscar un SendInvitation existente (si existe)
                $inv = SendInvitation::where('event_id', $g->event_id)
                    ->where('guest_id', $g->id)
                    ->first();

                return [
                    'guest_id' => $g->id,
                    'guest_name' => $g->name,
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
            'guest_ids' => 'sometimes|array',
            'guest_ids.*' => 'integer|exists:ev_guests,id',
            'resend_failed' => 'sometimes|boolean',
            'media' => self::MEDIA_RULES,
        ]);

        $event = Event::findOrFail($data['event_id']);
        $channel = $data['channel'];
        $porCorreo = in_array($channel, ['email', 'both'], true);
        $porWhatsApp = in_array($channel, ['whatsapp', 'both'], true);

        // Sin WhatsApp conectado no se encola nada: todos los envíos fallarían
        if ($porWhatsApp && ($respuesta = $this->whatsappDesconectado())) {
            return $respuesta;
        }

        $guestsQuery = Guest::where('event_id', $event->id);

        if (!empty($data['guest_ids'])) {
            $guestsQuery->whereIn('id', $data['guest_ids']);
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
            if ($porWhatsApp) {
                $queuedCount = $this->queueWhatsApp($event, $guests, $data['media'] ?? null);
            }

            return response()->json([
                'success' => true,
                'message' => 'Proceso finalizado',
                'sent' => $sentCount,
                'failed' => $failedCount,
                'queued' => $queuedCount,
                'processed' => $guests->count(),
            ]);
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
            'media' => self::MEDIA_RULES,
        ]);

        $event = Event::findOrFail($data['event_id']);

        // Sin WhatsApp conectado no se encola nada: todos los envíos fallarían
        if ($respuesta = $this->whatsappDesconectado()) {
            return $respuesta;
        }

        // 🔹 Solo a quienes faltan (ver idsYaAtendidos)
        $excludedIds = $this->idsYaAtendidos($event);

        // 🔹 Traer solo invitados con teléfono
        $guests = Guest::where('event_id', $event->id)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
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
            $queued = $this->queueWhatsApp($event, $guests, $data['media'] ?? null);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudieron encolar las invitaciones: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => "{$queued} invitaciones en cola de WhatsApp.",
            'sent' => 0,
            'failed' => 0,
            'queued' => $queued,
            'processed' => $queued,
        ]);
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
     * Devuelve la respuesta de error si WhatsApp no tiene un número vinculado
     * (o no responde), o null si se puede enviar.
     */
    private function whatsappDesconectado(): ?JsonResponse
    {
        try {
            $estado = app(WhatsAppClient::class)->qr();

            if ($estado->successful() && $estado->json('connected') === true) {
                return null;
            }
        } catch (Throwable $e) {
            // Se trata igual que "no conectado".
        }

        return response()->json([
            'success' => false,
            'message' => 'WhatsApp no está conectado. Conéctalo desde la barra superior y vuelve a intentar.',
        ], 409);
    }

    /**
     * Encola un trabajo de WhatsApp por invitado, separados por una pausa.
     * Devuelve cuántos quedaron en cola (los que no tienen teléfono se omiten).
     */
    private function queueWhatsApp(Event $event, $guests, ?string $media): int
    {
        $pause = max(5, (int) config('services.whatsapp.gap_seconds', 20));
        $delay = 0;
        $queued = 0;

        foreach ($guests as $guest) {
            if (SendWhatsAppInvitation::normalizePhone($guest->phone) === '') {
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

            SendWhatsAppInvitation::dispatch($event->id, $guest->id, $media)
                ->delay(now()->addSeconds($delay));

            // Pausa variable entre mensajes: evita una ráfaga desde el mismo número
            $delay += $pause + random_int(0, 10);
            $queued++;
        }

        return $queued;
    }

}
