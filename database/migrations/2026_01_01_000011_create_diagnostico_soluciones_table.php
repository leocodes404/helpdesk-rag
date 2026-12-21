<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('DiagnosticoSoluciones', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->unsignedInteger('id_ticket')->unique('uq_diagnostico_ticket');
            $table->unsignedInteger('id_tecnico');
            $table->text('diagnostico_tecnico');
            $table->text('solucionAplicada');
            $table->timestamp('horaCreacion')->useCurrent();

            $table->foreign('id_ticket', 'fk_diagnostico_tickets')
                ->references('id')
                ->on('Tickets')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_tecnico', 'fk_diagnostico_tecnico')
                ->references('id')
                ->on('Usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('DiagnosticoSoluciones');
    }
};
