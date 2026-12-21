<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluacionIa extends Model
{
    protected $table = 'EvaluacionesIA';

    public const CREATED_AT = 'horaCreacion';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_ticket',
        'id_caso_experimento',
        'id_usuario_tecnico',
        'modo_evaluacion',
        'consulta_anonimizada',
        'fuentes_recuperadas_json',
        'respuesta_generada',
        'categoria_sugerida',
        'prioridad_sugerida',
        'modelo_ia',
        'latencia_ms',
        'decision_tecnico',
        'clasificacion_correcta',
        'cumple_manual',
        'sin_alucinacion',
        'resuelve_caso',
        'es_fiel',
        'comentario_evaluador',
    ];

    protected function casts(): array
    {
        return [
            'id_ticket' => 'integer',
            'id_caso_experimento' => 'integer',
            'id_usuario_tecnico' => 'integer',
            'fuentes_recuperadas_json' => 'array',
            'latencia_ms' => 'integer',
            'clasificacion_correcta' => 'boolean',
            'cumple_manual' => 'boolean',
            'sin_alucinacion' => 'boolean',
            'resuelve_caso' => 'boolean',
            'es_fiel' => 'boolean',
            'horaCreacion' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'id_ticket');
    }

    public function casoExperimento(): BelongsTo
    {
        return $this->belongsTo(CasoExperimento::class, 'id_caso_experimento');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_tecnico');
    }
}
