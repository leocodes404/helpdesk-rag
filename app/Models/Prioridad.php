<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prioridad extends Model
{
    protected $table = 'Prioridades';

    public $timestamps = false;

    protected $fillable = [
        'nivel',
        'tiempoResolucionHoras',
        'color',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'tiempoResolucionHoras' => 'integer',
        ];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'id_prioridad');
    }

    public function casosExperimento(): HasMany
    {
        return $this->hasMany(CasoExperimento::class, 'id_prioridad_esperada');
    }
}
