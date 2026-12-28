<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Host;
use App\Services\WhatsAppClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Throwable;

class EventController extends Controller
{
    // Dashboard principal
    public function dashboard()
    {
        $events = Event::with('hosts')
                       ->where('event_date', '>=', now())
                       ->orderBy('event_date')
                       ->get();

        return view('dashboard', compact('events'));
    }

    public function index()
    {
        $events = Event::with('hosts')->get();
        return view('events.index', compact('events'));
    }

    public function create()
    {
        return view('events.create');
    }

    public function store(Request $request)
    {
        $this->validar($request);
        $anfitriones = $this->anfitrionesDe($request);

        DB::transaction(function () use ($request, $anfitriones) {
            $event = Event::create([
                'title'       => $request->title,
                'event_date'  => Carbon::parse($request->event_date)->format('Y-m-d H:i:s'),
                'location'    => $request->location,
                'gift_mode'   => $request->input('gift_mode') ?: Event::GIFTS_LIST,
                'description' => $request->description,
                'user_id'     => auth()->id(),
            ]);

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
        $event->load('hosts');

        return view('events.edit', compact('event'));
    }

    public function update(Request $request, Event $event, WhatsAppClient $whatsapp)
    {
        $this->validar($request);
        $anfitriones = $this->anfitrionesDe($request);
        $quitados = collect();

        DB::transaction(function () use ($request, $event, $anfitriones, &$quitados) {
            $event->update([
                'title'       => $request->title,
                'event_date'  => Carbon::parse($request->event_date)->format('Y-m-d H:i:s'),
                'location'    => $request->location,
                'gift_mode'   => $request->input('gift_mode') ?: $event->gift_mode,
                'description' => $request->description,
            ]);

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

    private function validar(Request $request): void
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'event_date' => 'required|date',
            'location' => 'required|string|max:255',
            'gift_mode' => 'nullable|in:gifts,envelopes,both',
            'description' => 'nullable|string|max:4000',
            'hosts' => 'nullable|array|max:10',
            'hosts.*.id' => 'nullable|integer',
            'hosts.*.name' => 'nullable|string|max:120',
        ]);
    }

    /**
     * Los anfitriones escritos en el formulario (las filas vacías se ignoran).
     * Todo evento necesita al menos uno: es quien invita y desde cuyo WhatsApp
     * salen las invitaciones.
     *
     * @return array<int, array{id: int|null, name: string}>
     */
    private function anfitrionesDe(Request $request): array
    {
        $anfitriones = collect($request->input('hosts', []))
            ->map(fn ($fila) => [
                'id' => isset($fila['id']) && $fila['id'] !== '' ? (int) $fila['id'] : null,
                'name' => trim((string) ($fila['name'] ?? '')),
            ])
            ->filter(fn ($fila) => $fila['name'] !== '')
            ->values()
            ->all();

        if (count($anfitriones) === 0) {
            throw ValidationException::withMessages([
                'hosts' => 'Agrega al menos un anfitrión: es quien invita y desde su WhatsApp salen las invitaciones.',
            ]);
        }

        return $anfitriones;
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
