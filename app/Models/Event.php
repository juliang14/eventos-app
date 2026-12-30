<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    /** Qué pueden regalar los invitados. */
    public const GIFTS_LIST = 'gifts';
    public const GIFTS_ENVELOPES = 'envelopes';
    public const GIFTS_BOTH = 'both';

    public const GIFT_MODES = [
        self::GIFTS_LIST => 'Lista de regalos',
        self::GIFTS_ENVELOPES => 'Lluvia de sobres',
        self::GIFTS_BOTH => 'Lista y lluvia de sobres',
    ];

    protected $table = 'ev_events';
    protected $casts = [
        'event_date' => 'datetime',
    ];

    protected $attributes = [
        'gift_mode' => self::GIFTS_LIST,
    ];

    protected $fillable = [
        'title',
        'event_date',
        'location',
        'gift_mode',
        'description',
        'media',
        'user_id',
    ];

    /** Tipos de archivo que se pueden adjuntar a la invitación, con la extensión con que se guardan. */
    public const MEDIA_TYPES = [
        'video/mp4' => 'mp4',
        'video/quicktime' => 'mov',
        'video/x-m4v' => 'm4v',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    /** Nombre con que el adjunto de este evento se guarda en el servicio de WhatsApp. */
    public function mediaName(string $extension): string
    {
        return 'evento-'.$this->id.'.'.$extension;
    }

    /** ¿Este nombre es el adjunto de algún evento (y no un archivo copiado a mano al servidor)? */
    public static function esAdjuntoDeEvento(?string $nombre): bool
    {
        return (bool) preg_match('/^evento-\d+\.[a-z0-9]+$/', (string) $nombre);
    }

    public function mediaEsVideo(): bool
    {
        return str_ends_with((string) $this->media, '.mp4');
    }

    /** Quienes organizan el evento e invitan. */
    public function hosts()
    {
        return $this->hasMany(Host::class, 'event_id')->orderBy('id');
    }

    /**
     * El programa: uno o varios momentos (ceremonia, recepción...), en orden.
     * La fecha y el lugar del evento son siempre los del primero.
     */
    public function moments()
    {
        return $this->hasMany(Moment::class, 'event_id')->orderBy('starts_at')->orderBy('id');
    }

    /** Hay más de un momento (por ejemplo, misa en un sitio y recepción en otro). */
    public function tienePrograma(): bool
    {
        return $this->moments->count() > 1;
    }

    /**
     * El programa escrito para el mensaje de WhatsApp:
     *
     *   ⛪ *Ceremonia* · 3:00 p. m.
     *   Parroquia San José, Cra 10 # 20-30
     *
     *   🥂 *Recepción* · 6:00 p. m.
     *   Salón Los Arrayanes
     *
     * Si un momento es otro día, se escribe también la fecha.
     */
    public function programa(): string
    {
        $momentos = $this->moments;

        // Evento sin momentos guardados: se arma con su fecha y su lugar
        if ($momentos->isEmpty()) {
            $momentos = collect([new Moment([
                'name' => Moment::DEFAULT_NAME,
                'starts_at' => $this->event_date,
                'place' => $this->location,
            ])]);
        }

        $dia = $this->event_date?->format('Y-m-d');

        return $momentos->map(function (Moment $momento) use ($dia) {
            $cuando = $momento->horaCorta();

            if ($momento->starts_at && $momento->starts_at->format('Y-m-d') !== $dia) {
                $cuando = $momento->starts_at->translatedFormat('l j \d\e F').', '.$cuando;
            }

            $titulo = trim($momento->emoji().' *'.trim((string) $momento->name).'*').($cuando !== '' ? ' · '.$cuando : '');
            $sitio = $momento->lugarCompleto();

            return $sitio !== '' ? $titulo."\n".$sitio : $titulo;
        })->implode("\n\n");
    }

    /** "Carolay", "Carolay y Julián", "Ana, Luis y Marta". */
    public static function joinNames(array $names): string
    {
        $names = array_values(array_filter(array_map('trim', $names), fn ($n) => $n !== ''));

        return count($names) > 1
            ? implode(', ', array_slice($names, 0, -1)).' y '.end($names)
            : ($names[0] ?? '');
    }

    /** Los anfitriones en una frase, para la invitación. */
    public function hostNames(): string
    {
        return self::joinNames($this->hosts->pluck('name')->all());
    }

    /** La invitación muestra la lista para que cada invitado aparte un regalo. */
    public function showsGiftList(): bool
    {
        return $this->gift_mode !== self::GIFTS_ENVELOPES;
    }

    /** La invitación avisa que habrá lluvia de sobres. */
    public function showsEnvelopes(): bool
    {
        return in_array($this->gift_mode, [self::GIFTS_ENVELOPES, self::GIFTS_BOTH], true);
    }

    public function getGiftModeLabelAttribute(): string
    {
        return self::GIFT_MODES[$this->gift_mode] ?? self::GIFT_MODES[self::GIFTS_LIST];
    }

    /** "domingo 14 de marzo de 2027": así se escribe la fecha en la invitación. */
    public function fechaLarga(): string
    {
        return $this->event_date ? $this->event_date->translatedFormat('l j \d\e F \d\e Y') : '';
    }

    /** "3:00 p. m." */
    public function horaCorta(): string
    {
        if (! $this->event_date) {
            return '';
        }

        return Moment::hora($this->event_date);
    }
}
