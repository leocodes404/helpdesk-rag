<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'Categorias';

    public $timestamps = false;

    protected $fillable = [
        'id_servicios',
        'nombre',
        'descripcion',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'id_servicios' => 'integer',
        ];
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'id_servicios');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'id_categoria');
    }

    public function articulosConocimiento(): HasMany
    {
        return $this->hasMany(BaseConocimiento::class, 'id_categoria');
    }

    public function casosExperimento(): HasMany
    {
        return $this->hasMany(CasoExperimento::class, 'id_categoria_esperada');
    }
}
