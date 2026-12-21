<?php
declare(strict_types=1);

namespace App\Traits;

/**
 * Comportamiento reutilizable para saneamiento y escape seguro de cadenas.
 */
trait SanitizableTrait
{
    protected function limpiarTexto(?string $valor, int $maxLongitud = 255): string
    {
        $limpio = trim((string)($valor ?? ''));
        $limpio = preg_replace('/[\x00-\x1F\x7F]/u', '', $limpio) ?? $limpio;
        if ($maxLongitud > 0 && mb_strlen($limpio, 'UTF-8') > $maxLongitud) {
            $limpio = mb_substr($limpio, 0, $maxLongitud, 'UTF-8');
        }
        return $limpio;
    }

    protected function limpiarOpcional(?string $valor, int $maxLongitud = 255): ?string
    {
        $limpio = $this->limpiarTexto($valor, $maxLongitud);
        return $limpio === '' ? null : $limpio;
    }

    public static function escaparHtml(?string $texto): string
    {
        return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
