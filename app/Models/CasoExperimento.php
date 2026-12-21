<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CasoExperimento extends Model
{
    protected $table = 'CasosExperimento';

    public const CREATED_AT = 'horaCreacion';
    public const UPDATED_AT = null;

    protected $fillable = [
        'codigo_caso',
        'titulo',
        'descripcion',
        'id_servicio_esperado',
        'id_categoria_esperada',
        'id_prioridad_esperada',
        'id_articulo_esperado',
        'solucion_esperada',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'id_servicio_esperado' => 'integer',
            'id_categoria_esperada' => 'integer',
            'id_prioridad_esperada' => 'integer',
            'id_articulo_esperado' => 'integer',
            'activo' => 'integer',
            'horaCreacion' => 'datetime',
        ];
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', 1);
    }

    public function servicioEsperado(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'id_servicio_esperado');
    }

    public function categoriaEsperada(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria_esperada');
    }

    public function prioridadEsperada(): BelongsTo
    {
        return $this->belongsTo(Prioridad::class, 'id_prioridad_esperada');
    }

    public function articuloEsperado(): BelongsTo
    {
        return $this->belongsTo(BaseConocimiento::class, 'id_articulo_esperado');
    }

    public function evaluacionesIa(): HasMany
    {
        return $this->hasMany(EvaluacionIa::class, 'id_caso_experimento')->latest('horaCreacion');
    }
}
