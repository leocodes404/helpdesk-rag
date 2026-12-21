<?php

namespace App\Console\Commands;

use App\Exceptions\RagServiceException;
use App\Models\CasoExperimento;
use App\Models\EvaluacionIa;
use App\Services\Ia\ExperimentoRagService;
use Illuminate\Console\Command;
use Throwable;

class EjecutarExperimentoRag extends Command
{
    protected $signature = 'experimento:ejecutar
                            {--modo=ambos : Modo de evaluación (ambos, sin_rag, con_rag)}
                            {--limite=50 : Número máximo de casos a procesar}
                            {--pausa=4 : Segundos de pausa entre llamadas a Gemini API}
                            {--solo-pendientes : Omite pares caso+modo ya existentes en EvaluacionesIA}
                            {--caso= : Código específico de caso a ejecutar (ej. EXP-001)}';

    protected $description = 'Ejecuta el experimento controlado HelpDesk RAG (sin_rag vs. con_rag) sobre el banco de casos sintéticos';

    public function handle(ExperimentoRagService $experimento): int
    {
        $modoOpt = strtolower(trim((string) $this->option('modo')));
        if (! in_array($modoOpt, ['ambos', 'sin_rag', 'con_rag'], true)) {
            $this->error('Opción --modo inválida. Usa: ambos, sin_rag o con_rag.');
            return self::INVALID;
        }

        $limite = max(1, (int) $this->option('limite'));
        $pausa = max(0, (int) $this->option('pausa'));
        $soloPendientes = (bool) $this->option('solo-pendientes');
        $codigoFiltro = strtoupper(trim((string) ($this->option('caso') ?? '')));

        $query = CasoExperimento::query()
            ->with(['servicioEsperado', 'categoriaEsperada', 'prioridadEsperada', 'articuloEsperado'])
            ->activos()
            ->orderBy('codigo_caso');

        if ($codigoFiltro !== '') {
            $query->where('codigo_caso', $codigoFiltro);
        }

        $casos = $query->limit($limite)->get();

        if ($casos->isEmpty()) {
            $this->warn('No se encontraron casos experimentales activos con los filtros indicados.');
            return self::FAILURE;
        }

        $modos = $modoOpt === 'ambos' ? ['sin_rag', 'con_rag'] : [$modoOpt];
        $totalCasos = $casos->count();
        $guardadas = 0;
        $omitidas = 0;
        $errores = 0;

        $this->info("Iniciando experimento HelpDesk RAG | Casos: {$totalCasos} | Modos: " . implode(', ', $modos) . " | Pausa: {$pausa}s");

        foreach ($casos as $idx => $caso) {
            $num = $idx + 1;

            foreach ($modos as $modo) {
                if ($soloPendientes) {
                    $yaExiste = EvaluacionIa::where('id_caso_experimento', $caso->id)
                        ->where('modo_evaluacion', $modo)
                        ->exists();

                    if ($yaExiste) {
                        $omitidas++;
                        $this->line("[{$num}/{$totalCasos}] {$caso->codigo_caso} ({$modo}) -> OMITIDO (ya registrado)");
                        continue;
                    }
                }

                $ev = $this->ejecutarConReintento429($experimento, $caso, $modo, $pausa, $num, $totalCasos, $detenerPorCuota);

                if ($detenerPorCuota) {
                    $this->error("Cuota HTTP 429 persistente en {$caso->codigo_caso} ({$modo}).");
                    $this->warn("Corridas guardadas hasta ahora: {$guardadas} (omitidas: {$omitidas}). Reanuda luego con --solo-pendientes.");
                    return self::FAILURE;
                }

                if ($ev !== null) {
                    $guardadas++;
                    $clf = $ev->clasificacion_correcta ? 'CLF=OK' : 'CLF=FAIL';
                    $this->info("[{$num}/{$totalCasos}] {$caso->codigo_caso} ({$modo}) -> {$ev->latencia_ms} ms | {$clf} | OK");
                } else {
                    $errores++;
                }

                if ($pausa > 0) {
                    sleep($pausa);
                }
            }
        }

        $this->newLine();
        $this->info("Experimento finalizado | Guardadas: {$guardadas} | Omitidas: {$omitidas} | Errores: {$errores}");

        return $errores > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function ejecutarConReintento429(
        ExperimentoRagService $experimento,
        CasoExperimento $caso,
        string $modo,
        int $pausa,
        int $num,
        int $totalCasos,
        ?bool &$detenerPorCuota
    ): ?EvaluacionIa {
        $detenerPorCuota = false;

        try {
            return $experimento->ejecutarCaso($caso, $modo, null);
        } catch (RagServiceException $e) {
            if ($e->getHttpStatus() === 429) {
                $esperaExtendida = $pausa > 0 ? max(15, $pausa * 3) : 0;
                $this->warn("[{$num}/{$totalCasos}] {$caso->codigo_caso} ({$modo}) -> HTTP 429. Reintentando tras {$esperaExtendida}s...");
                if ($esperaExtendida > 0) {
                    sleep($esperaExtendida);
                }

                try {
                    return $experimento->ejecutarCaso($caso, $modo, null);
                } catch (RagServiceException $e2) {
                    if ($e2->getHttpStatus() === 429) {
                        $detenerPorCuota = true;
                        return null;
                    }
                    $this->error("[{$num}/{$totalCasos}] {$caso->codigo_caso} ({$modo}) -> ERROR ({$e2->getHttpStatus()}): {$e2->getMessage()}");
                    return null;
                }
            }

            $this->error("[{$num}/{$totalCasos}] {$caso->codigo_caso} ({$modo}) -> ERROR ({$e->getHttpStatus()}): {$e->getMessage()}");
            return null;
        } catch (Throwable $e) {
            $this->error("[{$num}/{$totalCasos}] {$caso->codigo_caso} ({$modo}) -> ERROR: {$e->getMessage()}");
            return null;
        }
    }
}
