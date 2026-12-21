<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    public const SOLICITANTE = 1;
    public const SUPERVISOR = 2;
    public const TECNICO = 3;
    public const ADMINISTRADOR = 4;

    protected $table = 'Roles';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'id_Rol');
    }
}
