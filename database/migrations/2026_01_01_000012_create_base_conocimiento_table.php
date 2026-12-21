<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('BaseConocimiento', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->unsignedInteger('id_categoria');
            $table->unsignedInteger('id_usuario_creador');
            $table->string('titulo', 200);
            $table->enum('tipo_recurso', ['manual', 'procedimiento', 'faq', 'solucion_previa'])->default('procedimiento');
            $table->mediumText('contenido');
            $table->string('palabras_clave', 255)->nullable();
            $table->string('ruta_archivo', 255)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->tinyInteger('estado')->default(1);
            $table->timestamp('horaCreacion')->useCurrent();
            $table->timestamp('horaModificar')->nullable()->useCurrentOnUpdate();

            $table->fullText(['titulo', 'contenido', 'palabras_clave'], 'ft_conocimiento_busqueda');
            $table->index(['estado', 'id_categoria'], 'idx_conocimiento_estado_categoria');

            $table->foreign('id_categoria', 'fk_conocimiento_categoria')
                ->references('id')
                ->on('Categorias')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_usuario_creador', 'fk_conocimiento_usuario')
                ->references('id')
                ->on('Usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('BaseConocimiento');
    }
};
