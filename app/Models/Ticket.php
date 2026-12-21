<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    protected $table = 'Tickets';

    public const CREATED_AT = 'horaCreacion';
    public const UPDATED_AT = 'horaModificar';

    protected $fillable = [
        'codigo_ticket',
        'id_Solicitante',
        'id_tecnico_asignado',
        'id_servicio',
        'id_categoria',
        'id_prioridad',
        'id_estado',
        'titulo',
        'descripcion',
        'posibleCausa',
        'fechaCierre',
    ];

    protected function casts(): array
    {
        return [
            'id_Solicitante' => 'integer',
            'id_tecnico_asignado' => 'integer',
            'id_servicio' => 'integer',
            'id_categoria' => 'integer',
            'id_prioridad' => 'integer',
            'id_estado' => 'integer',
            'horaCreacion' => 'datetime',
            'horaModificar' => 'datetime',
            'fechaCierre' => 'datetime',
        ];
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_Solicitante');
    }

    public function tecnicoAsignado(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_tecnico_asignado');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'id_servicio');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }

    public function prioridad(): BelongsTo
    {
        return $this->belongsTo(Prioridad::class, 'id_prioridad');
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class, 'id_estado');
    }

    public function evidencias(): HasMany
    {
        return $this->hasMany(EvidenciaTicket::class, 'id_ticket');
    }

    public function historialEstados(): HasMany
    {
        return $this->hasMany(HistorialEstado::class, 'id_ticket')->orderBy('hora_creacion');
    }

    public function diagnosticoSolucion(): HasOne
    {
        return $this->hasOne(DiagnosticoSolucion::class, 'id_ticket');
    }

    public function evaluacionesIa(): HasMany
    {
        return $this->hasMany(EvaluacionIa::class, 'id_ticket')->latest('horaCreacion');
    }
}
