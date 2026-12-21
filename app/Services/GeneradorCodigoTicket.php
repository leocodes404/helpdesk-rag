<?php

namespace App\Services;

use App\Models\SecuenciaTicket;
use Illuminate\Support\Facades\DB;

class GeneradorCodigoTicket
{
    /**
     * Genera el siguiente código correlativo TCK-XXXX de forma atómica,
     * creando o autosincronizando la fila id = 1 de SecuenciaTickets
     * contra el máximo correlativo ya almacenado en Tickets.
     */
    public function siguienteCodigo(): string
    {
        return DB::transaction(function (): string {
            $secuencia = SecuenciaTicket::where('id', 1)
                ->lockForUpdate()
                ->first();

            if (! $secuencia) {
                DB::table('SecuenciaTickets')->insertOrIgnore([
                    'id' => 1,
                    'ultimo_numero' => 0,
                ]);

                $secuencia = SecuenciaTicket::where('id', 1)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $maxActual = (int) (DB::table('Tickets')
                ->whereRaw("codigo_ticket REGEXP '^TCK-[0-9]+$'")
                ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(codigo_ticket, 5) AS UNSIGNED)), 0) AS max_num')
                ->value('max_num') ?? 0);

            $base = max((int) $secuencia->ultimo_numero, $maxActual);
            $siguiente = $base + 1;

            $secuencia->ultimo_numero = $siguiente;
            $secuencia->save();

            return 'TCK-' . str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
        });
    }
}
