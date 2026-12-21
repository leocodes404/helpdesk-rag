<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Estado extends Model
{
    public const REGISTRADO = 1;
    public const EN_ATENCION = 2;
    public const RESUELTO = 3;
    public const CERRADO = 4;

    protected $table = 'Estados';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
    ];

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'id_estado');
    }
}
