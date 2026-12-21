<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('EvaluacionesIA', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id');
            $table->unsignedInteger('id_ticket')->nullable();
            $table->unsignedInteger('id_caso_experimento')->nullable();
            $table->unsignedInteger('id_usuario_tecnico')->nullable();
            $table->enum('modo_evaluacion', ['sin_rag', 'con_rag'])->default('con_rag');
            $table->text('consulta_anonimizada');
            $table->json('fuentes_recuperadas_json')->nullable();
            $table->mediumText('respuesta_generada');
            $table->string('categoria_sugerida', 120)->nullable();
            $table->string('prioridad_sugerida', 40)->nullable();
            $table->string('modelo_ia', 80);
            $table->unsignedInteger('latencia_ms');
            $table->enum('decision_tecnico', ['pendiente', 'aceptada', 'modificada', 'descartada'])->default('pendiente');
            $table->boolean('clasificacion_correcta')->nullable();
            $table->boolean('cumple_manual')->nullable();
            $table->boolean('sin_alucinacion')->nullable();
            $table->boolean('resuelve_caso')->nullable();
            $table->boolean('es_fiel')->nullable();
            $table->text('comentario_evaluador')->nullable();
            $table->timestamp('horaCreacion')->useCurrent();

            $table->index(['id_ticket', 'horaCreacion'], 'idx_eval_ia_ticket_creacion');
            $table->index(['id_caso_experimento', 'modo_evaluacion'], 'idx_eval_ia_caso_modo');
            $table->index(['modo_evaluacion', 'decision_tecnico'], 'idx_eval_ia_modo_decision');

            $table->foreign('id_ticket', 'fk_eval_ia_ticket')
                ->references('id')
                ->on('Tickets')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_caso_experimento', 'fk_eval_ia_caso_experimento')
                ->references('id')
                ->on('CasosExperimento')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('id_usuario_tecnico', 'fk_eval_ia_tecnico')
                ->references('id')
                ->on('Usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('EvaluacionesIA');
    }
};
