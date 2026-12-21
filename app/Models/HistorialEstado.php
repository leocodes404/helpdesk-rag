<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEstado extends Model
{
    protected $table = 'HistorialEstados';

    public const CREATED_AT = 'hora_creacion';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_ticket',
        'id_usuario_accion',
        'id_estado_anterior',
        'id_estado_nuevo',
        'comentario_cambio',
    ];

    protected function casts(): array
    {
        return [
            'id_ticket' => 'integer',
            'id_usuario_accion' => 'integer',
            'id_estado_anterior' => 'integer',
            'id_estado_nuevo' => 'integer',
            'hora_creacion' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'id_ticket');
    }

    public function usuarioAccion(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_accion');
    }

    public function estadoAnterior(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado_anterior');
    }

    public function estadoNuevo(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado_nuevo');
    }
}
