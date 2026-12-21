<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BaseConocimiento extends Model
{
    protected $table = 'BaseConocimiento';

    public const CREATED_AT = 'horaCreacion';
    public const UPDATED_AT = 'horaModificar';

    protected $fillable = [
        'id_categoria',
        'id_usuario_creador',
        'titulo',
        'tipo_recurso',
        'contenido',
        'palabras_clave',
        'ruta_archivo',
        'version',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'id_categoria' => 'integer',
            'id_usuario_creador' => 'integer',
            'version' => 'integer',
            'estado' => 'integer',
            'horaCreacion' => 'datetime',
            'horaModificar' => 'datetime',
        ];
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estado', 1);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_creador');
    }

    public function casosExperimento(): HasMany
    {
        return $this->hasMany(CasoExperimento::class, 'id_articulo_esperado');
    }
}
