<?php

namespace App\Services\Ia;

use App\Models\BaseConocimiento;
use Illuminate\Support\Collection;

class RecuperadorConocimientoService
{
    private const STOPWORDS = [
        'para', 'como', 'pero', 'esta', 'este', 'estos', 'estas', 'desde', 'tiene', 'tengo',
        'cuando', 'porque', 'donde', 'sobre', 'entre', 'hacia', 'todo', 'todos', 'todas',
        'puede', 'puedo', 'hacer', 'unos', 'unas', 'aqui', 'tambien', 'solo', 'sido', 'esta',
        'estan', 'estoy', 'ellos', 'ellas', 'nosotros', 'ustedes', 'ahora', 'antes', 'despues',
        'favor', 'buenos', 'buenas', 'dias', 'tardes', 'noches', 'hola', 'gracias', 'ticket',
        'problema', 'ayuda', 'necesito', 'solicito', 'reporto', 'presenta', 'ocurre',
    ];

    /**
     * Recupera hasta $limite artículos activos (estado = 1) de BaseConocimiento
     * usando estrategia en 3 niveles: FULLTEXT -> LIKE -> categoría.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recuperar(string $consulta, ?int $idCategoria = null, int $limite = 3): array
    {
        $limite = max(1, min(5, $limite));
        $textoLimpio = trim(preg_replace('/\s+/u', ' ', $consulta) ?? '');

        // Nivel 1: MySQL FULLTEXT (con impulso ligero para misma categoría)
        if (mb_strlen($textoLimpio) >= 4) {
            $queryFt = BaseConocimiento::query()
                ->with('categoria')
                ->activos()
                ->select('BaseConocimiento.*')
                ->selectRaw(
                    'MATCH(titulo, contenido, palabras_clave) AGAINST(? IN NATURAL LANGUAGE MODE) AS score_ft',
                    [$textoLimpio]
                )
                ->whereRaw(
                    'MATCH(titulo, contenido, palabras_clave) AGAINST(? IN NATURAL LANGUAGE MODE)',
                    [$textoLimpio]
                );

            if ($idCategoria !== null && $idCategoria > 0) {
                $queryFt->orderByRaw(
                    '(MATCH(titulo, contenido, palabras_clave) AGAINST(? IN NATURAL LANGUAGE MODE) * CASE WHEN id_categoria = ? THEN 1.35 ELSE 1.0 END) DESC',
                    [$textoLimpio, $idCategoria]
                );
            } else {
                $queryFt->orderByDesc('score_ft');
            }

            $encontrados = $queryFt->limit($limite)->get();
            if ($encontrados->isNotEmpty()) {
                return $this->formatearArticulos($encontrados, 'fulltext');
            }
        }

        // Nivel 2: Respaldo LIKE sobre hasta 5 palabras clave (>= 3 chars, sin stopwords)
        $tokens = $this->extraerPalabrasClave($textoLimpio);
        if (! empty($tokens)) {
            $queryLike = BaseConocimiento::query()
                ->with('categoria')
                ->activos()
                ->where(function ($q) use ($tokens) {
                    foreach ($tokens as $token) {
                        $like = '%' . $token . '%';
                        $q->orWhere('titulo', 'LIKE', $like)
                            ->orWhere('palabras_clave', 'LIKE', $like)
                            ->orWhere('contenido', 'LIKE', $like);
                    }
                });

            if ($idCategoria !== null && $idCategoria > 0) {
                $queryLike->orderByRaw('CASE WHEN id_categoria = ? THEN 0 ELSE 1 END ASC', [$idCategoria]);
            }

            $encontradosLike = $queryLike->orderByDesc('horaCreacion')->limit($limite)->get();
            if ($encontradosLike->isNotEmpty()) {
                return $this->formatearArticulos($encontradosLike, 'like');
            }
        }

        // Nivel 3: Último respaldo por categoría activa
        if ($idCategoria !== null && $idCategoria > 0) {
            $porCategoria = BaseConocimiento::query()
                ->with('categoria')
                ->activos()
                ->where('id_categoria', $idCategoria)
                ->orderByDesc('horaCreacion')
                ->limit($limite)
                ->get();

            if ($porCategoria->isNotEmpty()) {
                return $this->formatearArticulos($porCategoria, 'categoria');
            }
        }

        return [];
    }

    /**
     * @return array<int, string>
     */
    private function extraerPalabrasClave(string $texto): array
    {
        $normalizado = mb_strtolower($texto);
        $normalizado = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n'],
            $normalizado
        );
        $palabras = preg_split('/[^a-z0-9.\-_]+/u', $normalizado) ?: [];

        $unicas = [];
        foreach ($palabras as $palabra) {
            $p = trim($palabra, '.-_');
            if (mb_strlen($p) < 3) {
                continue;
            }
            if (in_array($p, self::STOPWORDS, true)) {
                continue;
            }
            if (str_starts_with($p, '[') || in_array($p, ['correo_oculto', 'telefono_oculto', 'id_oculto', 'solicitante'], true)) {
                continue;
            }
            $unicas[$p] = true;
            if (count($unicas) >= 5) {
                break;
            }
        }

        return array_keys($unicas);
    }

    /**
     * @param Collection<int, BaseConocimiento> $articulos
     * @return array<int, array<string, mixed>>
     */
    private function formatearArticulos(Collection $articulos, string $nivel): array
    {
        return $articulos->map(function (BaseConocimiento $art) use ($nivel): array {
            $contenido = trim((string) $art->contenido);
            $fragmento = mb_strlen($contenido) > 750
                ? mb_substr($contenido, 0, 750) . '...'
                : $contenido;

            return [
                'id' => (int) $art->id,
                'codigo' => sprintf('KB-%02d', (int) $art->id),
                'titulo' => (string) $art->titulo,
                'tipo_recurso' => (string) $art->tipo_recurso,
                'version' => (int) ($art->version ?? 1),
                'id_categoria' => (int) $art->id_categoria,
                'categoria' => (string) ($art->categoria?->nombre ?? ''),
                'contenido' => $contenido,
                'fragmento' => $fragmento,
                'nivel_recuperacion' => $nivel,
            ];
        })->values()->all();
    }
}
