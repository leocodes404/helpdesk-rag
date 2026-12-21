<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenciaTicket extends Model
{
    protected $table = 'EvidenciasTickets';

    public const CREATED_AT = 'horaCreacion';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_ticket',
        'ruta_archivo',
        'tipo_archivo',
        'peso_kb',
    ];

    protected function casts(): array
    {
        return [
            'id_ticket' => 'integer',
            'peso_kb' => 'integer',
            'horaCreacion' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'id_ticket');
    }
}
