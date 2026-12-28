<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Un momento del programa de un evento: la ceremonia, la recepción, la fiesta...
 * Cada uno tiene su hora y su lugar.
 */
class Moment extends Model
{
    public const DEFAULT_NAME = 'Celebración';

    protected $table = 'ev_event_moments';

    protected $casts = [
        'starts_at' => 'datetime',
    ];

    protected $fillable = [
        'event_id',
        'name',
        'starts_at',
        'place',
        'address',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /** "3:00 p. m." */
    public function horaCorta(): string
    {
        return self::hora($this->starts_at);
    }

    public static function hora(?\DateTimeInterface $momento): string
    {
        if (! $momento) {
            return '';
        }

        return $momento->format('g:i').((int) $momento->format('G') < 12 ? ' a. m.' : ' p. m.');
    }

    /** "Parroquia San José, Cra 10 # 20-30" */
    public function lugarCompleto(): string
    {
        return implode(', ', array_filter([trim((string) $this->place), trim((string) $this->address)], fn ($t) => $t !== ''));
    }

    /**
     * Enlace para abrir el sitio en el mapa. Solo existe cuando se escribió la
     * dirección: el nombre del lugar por sí solo ("Casa de la familia") no
     * alcanza para ubicarlo.
     */
    public function mapUrl(): ?string
    {
        if (trim((string) $this->address) === '') {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->lugarCompleto());
    }

    /**
     * Emoji que acompaña al momento en el mensaje. Si el nombre ya empieza
     * con un emoji ("💒 Ceremonia"), se respeta ese y no se agrega otro.
     */
    public function emoji(): string
    {
        return self::emojiPara((string) $this->name);
    }

    public static function emojiPara(string $nombre): string
    {
        if (preg_match('/^\s*\p{Extended_Pictographic}/u', $nombre)) {
            return '';
        }

        $texto = strtr(mb_strtolower($nombre), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);

        return match (true) {
            (bool) preg_match('/grado|graduacion/', $texto) => '🎓',
            (bool) preg_match('/civil|notaria/', $texto) => '💍',
            (bool) preg_match('/ceremonia|misa|iglesia|eucarist|bautizo|bautismo|templo|culto|parroquia|capilla/', $texto) => '⛪',
            (bool) preg_match('/recepcion|brindis|coctel/', $texto) => '🥂',
            (bool) preg_match('/almuerzo|cena|comida|desayuno|banquete/', $texto) => '🍽️',
            (bool) preg_match('/fiesta|celebracion|baile|rumba|festejo/', $texto) => '🎉',
            default => '📍',
        };
    }
}
