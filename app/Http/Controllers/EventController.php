<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Host;
use App\Models\Moment;
use App\Services\WhatsAppClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class EventController extends Controller
{
    // Dashboard principal
    public function dashboard()
    {
        $events = Event::with(['hosts', 'moments'])
                       ->where('event_date', '>=', now())
                       ->orderBy('event_date')
                       ->get();

        return view('dashboard', compact('events'));
    }

    public function index()
    {
        $events = Event::with(['hosts', 'moments'])->get();
        return view('events.index', compact('events'));
    }

    public function create()
    {
        return view('events.create');
    }

    public function store(Request $request, WhatsAppClient $whatsapp)
    {
        [$momentos, $anfitriones] = $this->validar($request);

        $event = DB::transaction(function () use ($request, $momentos, $anfitriones) {
            // La fecha y el lugar del evento son los del primer momento del programa
            $event = Event::create([
                'title'       => $request->title,
                'event_date'  => $momentos[0]['starts_at'],
                'location'    => $momentos[0]['place'],
                'gift_mode'   => $request->input('gift_mode') ?: Event::GIFTS_LIST,
                'description' => $request->description,
                'user_id'     => auth()->id(),
            ]);

            foreach ($momentos as $momento) {
                $event->moments()->create(collect($momento)->except('id')->all());
            }

            foreach ($anfitriones as $anfitrion) {
                $event->hosts()->create(['name' => $anfitrion['name']]);
            }

            return $event;
        });

        return $this->volver('Evento creado correctamente.', $this->guardarAdjunto($request, $event, $whatsapp));
    }

    public function show(Event $event)
    {
        return view('events.edit', compact('event'));
    }

    public function edit(Event $event)
    {
        $event->load(['hosts', 'moments']);

        return view('events.edit', compact('event'));
    }

    public function update(Request $request, Event $event, WhatsAppClient $whatsapp)
    {
        [$momentos, $anfitriones] = $this->validar($request);
        $quitados = collect();

        DB::transaction(function () use ($request, $event, $momentos, $anfitriones, &$quitados) {
            $event->update([
                'title'       => $request->title,
                'event_date'  => $momentos[0]['starts_at'],
                'location'    => $momentos[0]['place'],
                'gift_mode'   => $request->input('gift_mode') ?: $event->gift_mode,
                'description' => $request->description,
            ]);

            // Programa: se actualizan los momentos que siguen, se crean los nuevos y se borran los quitados
            $guardados = $event->moments()->get()->keyBy('id');
            $vigentes = [];

            foreach ($momentos as $momento) {
                $datos = collect($momento)->except('id')->all();
                $existente = $momento['id'] ? $guardados->get($momento['id']) : null;

                if ($existente) {
                    $existente->update($datos);
                    $vigentes[] = $existente->id;
                } else {
                    $vigentes[] = $event->moments()->create($datos)->id;
                }
            }

            Moment::where('event_id', $event->id)->whereNotIn('id', $vigentes)->delete();

            $actuales = $event->hosts()->get()->keyBy('id');
            $conservados = [];

            foreach ($anfitriones as $anfitrion) {
                $existente = $anfitrion['id'] ? $actuales->get($anfitrion['id']) : null;

                if ($existente) {
                    $existente->update(['name' => $anfitrion['name']]);
                    $conservados[] = $existente->id;
                } else {
                    $event->hosts()->create(['name' => $anfitrion['name']]);
                }
            }

            // Los que ya no están en la lista: sus invitados quedan sin anfitrión
            $quitados = $actuales->except($conservados)->values();
            Host::whereIn('id', $quitados->pluck('id'))->delete();
        });

        $this->desconectar($whatsapp, $quitados);

        return $this->volver('Evento actualizado.', $this->guardarAdjunto($request, $event, $whatsapp));
    }

    /**
     * Cambia solo lo que pueden regalar los invitados (lista, lluvia de sobres
     * o las dos). Se usa desde la pantalla de Regalos.
     */
    public function updateGiftMode(Request $request, Event $event)
    {
        $data = $request->validate([
            'gift_mode' => 'required|in:gifts,envelopes,both',
        ]);

        $event->update(['gift_mode' => $data['gift_mode']]);

        return redirect()->back()
                         ->with('success', "«{$event->title}» ahora usa: ".mb_strtolower($event->gift_mode_label).'.');
    }

    public function destroy(Event $event, WhatsAppClient $whatsapp)
    {
        $anfitriones = $event->hosts()->get();
        $adjunto = $event->media;
        $event->delete();
        $this->desconectar($whatsapp, $anfitriones);
        $this->borrarAdjunto($whatsapp, $adjunto);

        return redirect()->route('events.index')
                         ->with('success', 'Evento eliminado.');
    }

    /**
     * Revisa el formulario completo y muestra todos los errores de una vez
     * (datos del evento, programa y anfitriones).
     *
     * @return array{0: array, 1: array} el programa y los anfitriones, listos para guardar
     */
    private function validar(Request $request): array
    {
        $momentos = [];
        $anfitriones = [];

        $validador = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'event_day' => 'required|date_format:Y-m-d',
            'moments' => 'required|array|min:1|max:8',
            'moments.*.id' => 'nullable|integer',
            'moments.*.name' => 'nullable|string|max:80',
            'moments.*.time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'moments.*.date' => 'nullable|date_format:Y-m-d',
            'moments.*.place' => 'nullable|string|max:255',
            'moments.*.address' => 'nullable|string|max:255',
            'gift_mode' => 'nullable|in:gifts,envelopes,both',
            'description' => 'nullable|string|max:4000',
            'hosts' => 'nullable|array|max:10',
            'hosts.*.id' => 'nullable|integer',
            'hosts.*.name' => 'nullable|string|max:120',
            'attachment' => [
                'nullable', 'file',
                'mimetypes:'.implode(',', array_keys(Event::MEDIA_TYPES)),
                'max:'.(config('services.whatsapp.max_media_mb', 64) * 1024),
            ],
            'remove_attachment' => 'nullable|boolean',
        ], [
            'attachment.uploaded' => 'El archivo no se pudo subir. Revisa que no pese más de '.config('services.whatsapp.max_media_mb', 64).' MB.',
            'attachment.mimetypes' => 'El adjunto debe ser un video (MP4 o MOV), una imagen (JPG o PNG) o un PDF.',
            'attachment.max' => 'El adjunto no puede pesar más de '.config('services.whatsapp.max_media_mb', 64).' MB.',
        ]);

        $validador->after(function ($validador) use ($request, &$momentos, &$anfitriones) {
            $errores = $validador->errors();

            if (is_array($request->input('moments')) && ! $errores->has('moments.*')) {
                [$momentos, $faltantes] = $this->momentosDe($request);
                foreach ($faltantes as $campo => $mensaje) {
                    $errores->add($campo, $mensaje);
                }
            }

            $anfitriones = $this->anfitrionesDe($request);
            if ($anfitriones === []) {
                $errores->add('hosts', 'Agrega al menos un anfitrión: es quien invita y desde su WhatsApp salen las invitaciones.');
            }
        });

        $validador->validate();

        return [$momentos, $anfitriones];
    }

    /**
     * El programa escrito en el formulario, ordenado por fecha y hora. Cada
     * momento necesita hora y lugar; el día es el del evento salvo que el
     * momento traiga otro. Las filas que quedaron sin llenar se ignoran,
     * pero siempre queda al menos un momento.
     *
     * @return array{0: array<int, array{id: int|null, name: string, starts_at: string, place: string, address: string|null}>, 1: array<string, string>}
     *         los momentos y, si falta algo, los errores por campo
     */
    private function momentosDe(Request $request): array
    {
        $dia = (string) $request->input('event_day');

        $filas = collect($request->input('moments', []))->map(fn ($fila) => [
            'id' => isset($fila['id']) && $fila['id'] !== '' ? (int) $fila['id'] : null,
            'name' => trim((string) ($fila['name'] ?? '')),
            'time' => substr(trim((string) ($fila['time'] ?? '')), 0, 5),
            'date' => trim((string) ($fila['date'] ?? '')),
            'place' => trim((string) ($fila['place'] ?? '')),
            'address' => trim((string) ($fila['address'] ?? '')),
        ]);

        // Filas sin hora, lugar ni dirección: se agregaron y no se llenaron
        $llenas = $filas->filter(fn ($fila) => $fila['time'] !== '' || $fila['place'] !== '' || $fila['address'] !== '');
        $filas = $llenas->isNotEmpty() ? $llenas : $filas->take(1);

        $errores = [];
        $momentos = [];

        foreach ($filas as $i => $fila) {
            $nombre = $fila['name'] !== '' ? $fila['name'] : Moment::DEFAULT_NAME;
            $de = $filas->count() > 1 ? " de «{$nombre}»" : ' del evento';

            if ($fila['time'] === '') {
                $errores["moments.$i.time"] = "Falta la hora{$de}.";
            }
            if ($fila['place'] === '') {
                $errores["moments.$i.place"] = "Falta el lugar{$de}.";
            }

            $momentos[] = [
                'id' => $fila['id'],
                'name' => $nombre,
                'starts_at' => ($fila['date'] !== '' ? $fila['date'] : $dia).' '.($fila['time'] !== '' ? $fila['time'] : '00:00').':00',
                'place' => $fila['place'],
                'address' => $fila['address'] !== '' ? $fila['address'] : null,
            ];
        }

        usort($momentos, fn ($a, $b) => strcmp($a['starts_at'], $b['starts_at']));

        return [$momentos, $errores];
    }

    /**
     * Los anfitriones escritos en el formulario (las filas vacías se ignoran).
     *
     * @return array<int, array{id: int|null, name: string}>
     */
    private function anfitrionesDe(Request $request): array
    {
        return collect((array) $request->input('hosts', []))
            ->map(fn ($fila) => [
                'id' => isset($fila['id']) && $fila['id'] !== '' ? (int) $fila['id'] : null,
                'name' => trim((string) ($fila['name'] ?? '')),
            ])
            ->filter(fn ($fila) => $fila['name'] !== '')
            ->values()
            ->all();
    }

    /** Cierra el WhatsApp de los anfitriones que dejaron de existir (si falla, no bloquea). */
    private function volver(string $mensaje, ?string $aviso)
    {
        $respuesta = redirect()->route('events.index')->with('success', $mensaje);

        return $aviso ? $respuesta->with('warning', $aviso) : $respuesta;
    }

    /**
     * Guarda, cambia o quita el adjunto de la invitación. El archivo se entrega al
     * servicio de WhatsApp, que es quien lo envía; aquí queda solo su nombre.
     * El evento ya está guardado: si esto falla, se avisa y el evento sigue igual.
     *
     * @return string|null aviso para mostrar, si algo no salió bien o falta esperar
     */
    private function guardarAdjunto(Request $request, Event $event, WhatsAppClient $whatsapp): ?string
    {
        $archivo = $request->file('attachment');

        if (! $archivo) {
            if ($request->boolean('remove_attachment') && $event->media) {
                $this->borrarAdjunto($whatsapp, $event->media);
                $event->update(['media' => null]);
            }

            return null;
        }

        $extension = Event::MEDIA_TYPES[$archivo->getMimeType()] ?? null;
        if (! $extension) {
            return 'El adjunto no se guardó: el tipo de archivo no se reconoce.';
        }

        try {
            $respuesta = $whatsapp->uploadMedia($event->mediaName($extension), $archivo->getRealPath());
        } catch (Throwable $e) {
            Log::warning('No se pudo subir el adjunto del evento', ['event' => $event->id, 'error' => $e->getMessage()]);

            return 'El evento se guardó, pero el adjunto no: no se pudo contactar el servicio de WhatsApp. Vuelve a cargarlo desde «Editar».';
        }

        $nombre = $respuesta->json('name');
        if (! $respuesta->successful() || ! is_string($nombre) || ! Event::esAdjuntoDeEvento($nombre)) {
            $motivo = $respuesta->status() === 404
                ? 'el servicio de WhatsApp instalado es anterior y no recibe adjuntos. Publica la versión nueva de whatsapp-service.'
                : ($respuesta->json('error') ?: 'el servicio de WhatsApp respondió '.$respuesta->status().'.');

            return 'El evento se guardó, pero el adjunto no: '.$motivo;
        }

        $event->update(['media' => $nombre]);

        return $respuesta->json('state') === 'convirtiendo'
            ? 'El video se está preparando para que se reproduzca dentro del chat. Tarda uno o dos minutos; mientras tanto no se puede enviar.'
            : null;
    }

    private function borrarAdjunto(WhatsAppClient $whatsapp, ?string $nombre): void
    {
        if (! Event::esAdjuntoDeEvento($nombre)) {
            return;
        }

        try {
            $whatsapp->deleteMedia($nombre);
        } catch (Throwable $e) {
            Log::warning('No se pudo borrar el adjunto del evento', ['error' => $e->getMessage()]);
        }
    }

    private function desconectar(WhatsAppClient $whatsapp, $anfitriones): void
    {
        foreach ($anfitriones as $anfitrion) {
            try {
                $whatsapp->logout($anfitrion->whatsappSession());
            } catch (Throwable $e) {
                // El servicio puede estar apagado; el número se cierra solo o a mano después.
            }
        }
    }
}
