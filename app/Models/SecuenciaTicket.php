<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecuenciaTicket extends Model
{
    protected $table = 'SecuenciaTickets';

    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id',
        'ultimo_numero',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'ultimo_numero' => 'integer',
        ];
    }
}
