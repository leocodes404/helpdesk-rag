<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Tickets', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->string('codigo_ticket', 20)->unique('uq_tickets_codigo');
            $table->unsignedInteger('id_Solicitante');
            $table->unsignedInteger('id_tecnico_asignado')->nullable();
            $table->unsignedInteger('id_servicio');
            $table->unsignedInteger('id_categoria');
            $table->unsignedInteger('id_prioridad');
            $table->unsignedInteger('id_estado');
            $table->string('titulo', 200);
            $table->text('descripcion');
            $table->text('posibleCausa')->nullable();
            $table->timestamp('horaCreacion')->useCurrent();
            $table->timestamp('horaModificar')->nullable()->useCurrentOnUpdate();
            $table->dateTime('fechaCierre')->nullable();

            $table->index(['id_estado', 'id_prioridad'], 'idx_tickets_estado_prioridad');
            $table->index(['id_tecnico_asignado', 'id_estado'], 'idx_tickets_tecnico_estado');
            $table->index(['id_Solicitante', 'horaCreacion'], 'idx_tickets_solicitante_creacion');
            $table->index('horaCreacion', 'idx_tickets_hora_creacion');

            $table->foreign('id_Solicitante', 'fk_tickets_solicitante')
                ->references('id')
                ->on('Usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_tecnico_asignado', 'fk_tickets_tecnico')
                ->references('id')
                ->on('Usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_servicio', 'fk_tickets_servicios')
                ->references('id')
                ->on('Servicios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign(['id_servicio', 'id_categoria'], 'fk_tickets_servicio_categoria')
                ->references(['id_servicios', 'id'])
                ->on('Categorias')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_prioridad', 'fk_tickets_prioridades')
                ->references('id')
                ->on('Prioridades')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_estado', 'fk_tickets_estados')
                ->references('id')
                ->on('Estados')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Tickets');
    }
};
