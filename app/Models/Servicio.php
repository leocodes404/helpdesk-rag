<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servicio extends Model
{
    protected $table = 'Servicios';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
        'estado',
    ];

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class, 'id_servicios');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'id_servicio');
    }

    public function casosExperimento(): HasMany
    {
        return $this->hasMany(CasoExperimento::class, 'id_servicio_esperado');
    }
}
