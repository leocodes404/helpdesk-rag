<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('HistorialEstados', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->unsignedInteger('id_ticket');
            $table->unsignedInteger('id_usuario_accion');
            $table->unsignedInteger('id_estado_anterior')->nullable();
            $table->unsignedInteger('id_estado_nuevo');
            $table->text('comentario_cambio')->nullable();
            $table->timestamp('hora_creacion')->useCurrent();

            $table->index(['id_ticket', 'hora_creacion'], 'idx_historial_ticket_creacion');

            $table->foreign('id_ticket', 'fk_historial_tickets')
                ->references('id')
                ->on('Tickets')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_usuario_accion', 'fk_historial_usuario')
                ->references('id')
                ->on('Usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_estado_anterior', 'fk_historial_est_ant')
                ->references('id')
                ->on('Estados')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_estado_nuevo', 'fk_historial_est_nue')
                ->references('id')
                ->on('Estados')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('HistorialEstados');
    }
};
