<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('EvidenciasTickets', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->unsignedInteger('id_ticket');
            $table->string('ruta_archivo', 255);
            $table->string('tipo_archivo', 50);
            $table->unsignedInteger('peso_kb');
            $table->timestamp('horaCreacion')->useCurrent();

            $table->foreign('id_ticket', 'fk_evidencias_tickets')
                ->references('id')
                ->on('Tickets')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('EvidenciasTickets');
    }
};
