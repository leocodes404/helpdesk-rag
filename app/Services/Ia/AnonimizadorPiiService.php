<?php

namespace App\Services\Ia;

class AnonimizadorPiiService
{
    /**
     * Anonimiza datos personales (PII) antes de enviarlos a la API externa de Gemini
     * o persistir la consulta en EvaluacionesIA.
     */
    public function anonimizar(string $texto, ?string $nombreSolicitante = null): string
    {
        $resultado = trim($texto);
        if ($resultado === '') {
            return '';
        }

        // 1. Correos electrónicos
        $resultado = (string) preg_replace(
            '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/u',
            '[CORREO_OCULTO]',
            $resultado
        );

        // 2. Teléfonos (con código país, paréntesis, separadores o celulares peruanos de 9 dígitos)
        $resultado = (string) preg_replace(
            '/(?:\+\d{1,3}[\s\-.]?)?(?:\(\d{2,4}\)[\s\-.]?)\d{3,4}[\s\-.]?\d{3,4}/u',
            '[TELEFONO_OCULTO]',
            $resultado
        );
        $resultado = (string) preg_replace(
            '/(?:\+\d{1,3}[\s\-.]?)?\b9\d{2}[\s\-.]?\d{3}[\s\-.]?\d{3}\b/u',
            '[TELEFONO_OCULTO]',
            $resultado
        );

        // 3. DNIs y códigos institucionales numéricos de 8 a 10 dígitos
        $resultado = (string) preg_replace(
            '/(?<!\d)\d{8,10}(?!\d)/u',
            '[ID_OCULTO]',
            $resultado
        );

        // 4. Nombre y apellido del solicitante (nombre completo primero, luego tokens >= 3 letras)
        if ($nombreSolicitante !== null && trim($nombreSolicitante) !== '') {
            $nombreLimpio = trim($nombreSolicitante);
            if (mb_strlen($nombreLimpio) >= 3) {
                $patronCompleto = '/\b' . preg_quote($nombreLimpio, '/') . '\b/iu';
                $resultado = (string) preg_replace($patronCompleto, '[SOLICITANTE]', $resultado);
            }

            $tokens = preg_split('/\s+/u', $nombreLimpio) ?: [];
            foreach ($tokens as $token) {
                $token = trim($token);
                if (mb_strlen($token) < 3) {
                    continue;
                }
                $patronToken = '/\b' . preg_quote($token, '/') . '\b/iu';
                $resultado = (string) preg_replace($patronToken, '[SOLICITANTE]', $resultado);
            }
        }

        return $resultado;
    }
}
