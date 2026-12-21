<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Categorias', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->unsignedInteger('id_servicios');
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');

            $table->unique(['id_servicios', 'id'], 'uq_categoria_servicio');
            $table->unique(['id_servicios', 'nombre'], 'uq_categoria_servicio_nombre');

            $table->foreign('id_servicios', 'fk_categorias_servicios')
                ->references('id')
                ->on('Servicios')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Categorias');
    }
};
