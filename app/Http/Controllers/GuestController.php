<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Event;
use App\Models\Host;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Validator;

class GuestController extends Controller
{
    /**
     * Mostrar lista de invitados.
     */
    public function index()
    {
        $events = Event::with('hosts')->orderBy('event_date', 'desc')->get();
        $guests = Guest::with(['event.hosts', 'host'])->get();

        return view('guests.index', compact('events', 'guests'));
    }

    /**
     * Mostrar formulario de creación de invitado.
     */
    public function create()
    {
        $events = Event::with('hosts')->orderBy('title')->get();
        return view('guests.create', compact('events'));
    }

    /**
     * Guardar un invitado nuevo.
     */
    public function store(Request $request)
    {
        $validator = $this->validador($request);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        Guest::create($request->all());

        return redirect()->route('guests.index')
            ->with('success', 'Invitado registrado correctamente.');
    }

    /**
     * Mostrar formulario de edición.
     */
    public function edit(Guest $guest)
    {
        $events = Event::with('hosts')->orderBy('title')->get();
        return view('guests.edit', compact('guest', 'events'));
    }

    /**
     * Actualizar un invitado existente.
     */
    public function update(Request $request, Guest $guest)
    {
        $validator = $this->validador($request);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $guest->update($request->all());

        return redirect()->route('guests.index')
            ->with('success', 'Invitado actualizado correctamente.');
    }

    /**
     * Cambiar solo el anfitrión de un invitado (desde la lista).
     */
    public function assignHost(Request $request, Guest $guest)
    {
        $data = $request->validate([
            'host_id' => ['nullable', 'integer', Rule::exists('ev_hosts', 'id')->where('event_id', $guest->event_id)],
        ], [
            'host_id.exists' => 'Ese anfitrión no es del evento del invitado.',
        ]);

        $guest->update(['host_id' => $data['host_id'] ?? null]);

        return response()->json([
            'success' => true,
            'host' => $guest->host?->name,
        ]);
    }

    /**
     * Dejar a nombre de un anfitrión a todos los invitados de su evento que no tienen.
     */
    public function assignHostToUnassigned(Request $request)
    {
        $data = $request->validate([
            'host_id' => 'required|integer|exists:ev_hosts,id',
        ]);

        $host = Host::findOrFail($data['host_id']);
        $cuantos = Guest::where('event_id', $host->event_id)->whereNull('host_id')->update(['host_id' => $host->id]);

        return redirect()->route('guests.index')->with(
            'success',
            $cuantos === 0
                ? 'No había invitados sin anfitrión en ese evento.'
                : "{$cuantos} ".($cuantos === 1 ? 'invitado quedó' : 'invitados quedaron')." a nombre de {$host->name}."
        );
    }

    /**
     * Eliminar un invitado.
     */
    public function destroy(Guest $guest)
    {
        $guest->delete();

        return redirect()->route('guests.index')
            ->with('success', 'Invitado eliminado correctamente.');
    }

    /**
     * Importar invitados desde archivo Excel (con respuesta JSON).
     * Columnas: name, email, phone, companions_names y, opcional, host (o
     * "anfitrion"): el nombre del anfitrión del evento que lo invita.
     */
    public function importarExcel(Request $request)
    {
        try {
            // ✅ Validación del formulario
            $request->validate([
                'event_id' => 'required|exists:ev_events,id',
                'excelFile' => 'required|file|mimes:xlsx,xls,csv'
            ]);

            $eventId = $request->event_id;
            $file = $request->file('excelFile');

            // Anfitriones del evento, por nombre sin tildes ni mayúsculas
            $anfitriones = Host::where('event_id', $eventId)->get();
            $porNombre = $anfitriones->keyBy(fn ($h) => $this->normalizar($h->name));
            $unico = $anfitriones->count() === 1 ? $anfitriones->first()->id : null;

            // ✅ Leemos el archivo completo
            $rows = Excel::toCollection(null, $file)[0];

            // Extraemos encabezados (primera fila) y limpiamos nombres
            $headers = $rows->shift()->map(fn($h) => strtolower(trim((string) $h)));

            $insertados = 0;
            $duplicados = 0;
            $errores = 0;
            $sinAnfitrion = 0;

            // ✅ Recorremos las filas restantes
            foreach ($rows as $row) {
                $data = $headers->combine($row); // Asocia encabezado → valor

                // Si no hay nombre, se omite la fila
                if (empty($data['name'])) continue;

                try {
                    // Evitar duplicados por correo + evento
                    $exists = Guest::where('email', $data['email'] ?? '')
                        ->where('event_id', $eventId)
                        ->exists();

                    if ($exists) {
                        $duplicados++;
                        continue;
                    }

                    // El anfitrión que lo invita: por la columna, o el único del evento
                    $escrito = trim((string) ($data['host'] ?? $data['anfitrion'] ?? $data['anfitrión'] ?? ''));
                    $hostId = $escrito !== ''
                        ? $porNombre->get($this->normalizar($escrito))?->id
                        : $unico;

                    if ($hostId === null) {
                        $sinAnfitrion++;
                    }

                    // Crear invitado
                    Guest::create([
                        'name' => $data['name'],
                        'email' => $data['email'] ?? null,
                        'phone' => $data['phone'] ?? null,
                        'companions_names' => $data['companions_names'] ?? null,
                        'companions_count' => !empty($data['companions_names'])
                            ? count(explode('|', $data['companions_names']))
                            : 0,
                        'event_id' => $eventId,
                        'host_id' => $hostId,
                    ]);

                    $insertados++;
                } catch (\Exception $e) {
                    $errores++;
                }
            }

            // ✅ Respuesta exitosa
            return response()->json([
                'success' => true,
                'message' => 'Importación completada correctamente',
                'total' => $rows->count(),
                'insertados' => $insertados,
                'duplicados' => $duplicados,
                'errores' => $errores,
                'sin_anfitrion' => $sinAnfitrion,
            ]);
        } catch (\Exception $e) {
            // ⚠️ Manejo de errores
            return response()->json([
                'success' => false,
                'message' => 'Error durante la importación: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Reglas de un invitado. El anfitrión debe ser del mismo evento; si el
     * evento tiene uno solo y no se eligió, se le asigna ese.
     */
    private function validador(Request $request)
    {
        $eventId = $request->input('event_id');
        $hostId = $request->input('host_id') ?: null;

        if ($hostId === null && $eventId) {
            $delEvento = Host::where('event_id', $eventId)->pluck('id');
            $hostId = $delEvento->count() === 1 ? $delEvento->first() : null;
        }

        $request->merge(['host_id' => $hostId]);

        return Validator::make($request->all(), [
            'event_id' => 'required|exists:ev_events,id',
            'host_id'  => ['nullable', 'integer', Rule::exists('ev_hosts', 'id')->where('event_id', $eventId)],
            'name'     => 'required|string|max:255',
            'email'    => 'nullable|email|max:255',
            'phone'    => 'nullable|string|max:20',
        ], [
            'host_id.exists' => 'Elige un anfitrión de ese mismo evento.',
        ]);
    }

    private function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }
}
