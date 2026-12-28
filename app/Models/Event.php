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
        'user_id',
    ];

    /** Quienes organizan el evento e invitan. */
    public function hosts()
    {
        return $this->hasMany(Host::class, 'event_id')->orderBy('id');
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

        return $this->event_date->format('g:i').($this->event_date->hour < 12 ? ' a. m.' : ' p. m.');
    }
}
