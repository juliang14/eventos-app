<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Host;
use App\Models\Moment;
use App\Services\WhatsAppClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function store(Request $request)
    {
        [$momentos, $anfitriones] = $this->validar($request);

        DB::transaction(function () use ($request, $momentos, $anfitriones) {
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
        });

        return redirect()->route('events.index')
                         ->with('success', 'Evento creado correctamente.');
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

        return redirect()->route('events.index')
                         ->with('success', 'Evento actualizado.');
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
        $event->delete();
        $this->desconectar($whatsapp, $anfitriones);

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
