<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosticoSolucion extends Model
{
    protected $table = 'DiagnosticoSoluciones';

    public const CREATED_AT = 'horaCreacion';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_ticket',
        'id_tecnico',
        'diagnostico_tecnico',
        'solucionAplicada',
    ];

    protected function casts(): array
    {
        return [
            'id_ticket' => 'integer',
            'id_tecnico' => 'integer',
            'horaCreacion' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'id_ticket');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_tecnico');
    }
}
