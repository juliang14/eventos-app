<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Anfitrión de un evento: quien invita. Sus invitados reciben la invitación
 * desde su propio WhatsApp.
 */
class Host extends Model
{
    protected $table = 'ev_hosts';

    protected $fillable = [
        'event_id',
        'name',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function guests()
    {
        return $this->hasMany(Guest::class, 'host_id');
    }

    /** Nombre de su número dentro del servicio de WhatsApp. */
    public function whatsappSession(): string
    {
        return 'host-'.$this->id;
    }
}
