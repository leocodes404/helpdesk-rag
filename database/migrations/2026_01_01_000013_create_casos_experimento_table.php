<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('CasosExperimento', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->string('codigo_caso', 20)->unique('uq_casos_experimento_codigo');
            $table->string('titulo', 200);
            $table->text('descripcion');
            $table->unsignedInteger('id_servicio_esperado');
            $table->unsignedInteger('id_categoria_esperada');
            $table->unsignedInteger('id_prioridad_esperada');
            $table->unsignedInteger('id_articulo_esperado')->nullable();
            $table->text('solucion_esperada');
            $table->tinyInteger('activo')->default(1);
            $table->timestamp('horaCreacion')->useCurrent();

            $table->index(['activo', 'id_servicio_esperado'], 'idx_casos_activo_servicio');

            $table->foreign('id_servicio_esperado', 'fk_casos_servicio')
                ->references('id')
                ->on('Servicios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_categoria_esperada', 'fk_casos_categoria')
                ->references('id')
                ->on('Categorias')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_prioridad_esperada', 'fk_casos_prioridad')
                ->references('id')
                ->on('Prioridades')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_articulo_esperado', 'fk_casos_articulo')
                ->references('id')
                ->on('BaseConocimiento')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('CasosExperimento');
    }
};
