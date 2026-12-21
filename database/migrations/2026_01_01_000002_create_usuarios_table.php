<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Usuarios', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->unsignedInteger('id_Rol');
            $table->string('nombre', 100);
            $table->string('apellido', 100);
            $table->string('email', 150)->unique('uq_usuarios_email');
            $table->string('password_hash', 255);
            $table->string('telefono', 20)->nullable();
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->rememberToken();
            $table->timestamp('horaCreacion')->useCurrent();

            $table->index(['id_Rol', 'estado'], 'idx_usuarios_rol_estado');
            $table->foreign('id_Rol', 'fk_usuarios_roles')
                ->references('id')
                ->on('Roles')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Usuarios');
    }
};
