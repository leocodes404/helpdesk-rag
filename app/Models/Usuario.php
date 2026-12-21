<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'Usuarios';

    public const CREATED_AT = 'horaCreacion';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_Rol',
        'nombre',
        'apellido',
        'email',
        'password_hash',
        'telefono',
        'estado',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'id_Rol' => 'integer',
            'horaCreacion' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombre . ' ' . $this->apellido);
    }

    public function esAdmin(): bool
    {
        return (int) $this->id_Rol === Rol::ADMINISTRADOR;
    }

    public function esSupervisor(): bool
    {
        return (int) $this->id_Rol === Rol::SUPERVISOR;
    }

    public function esTecnico(): bool
    {
        return (int) $this->id_Rol === Rol::TECNICO;
    }

    public function esSolicitante(): bool
    {
        return (int) $this->id_Rol === Rol::SOLICITANTE;
    }

    public function estaActivo(): bool
    {
        return $this->estado === 'Activo';
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_Rol');
    }

    public function ticketsSolicitados(): HasMany
    {
        return $this->hasMany(Ticket::class, 'id_Solicitante');
    }

    public function ticketsAsignados(): HasMany
    {
        return $this->hasMany(Ticket::class, 'id_tecnico_asignado');
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(HistorialEstado::class, 'id_usuario_accion');
    }

    public function diagnosticos(): HasMany
    {
        return $this->hasMany(DiagnosticoSolucion::class, 'id_tecnico');
    }

    public function articulosConocimiento(): HasMany
    {
        return $this->hasMany(BaseConocimiento::class, 'id_usuario_creador');
    }

    public function evaluacionesIa(): HasMany
    {
        return $this->hasMany(EvaluacionIa::class, 'id_usuario_tecnico');
    }
}
